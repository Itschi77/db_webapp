<?php

namespace App\Http\Controllers;

use App\Models\AdminConnectionProfile;
use App\Models\Kunde;
use App\Services\InvoiceBatchTestRunService;
use App\Services\InvoiceConsistencyCheckService;
use App\Services\InvoiceDocumentEditService;
use App\Services\InvoiceDocumentPreviewService;
use App\Services\InvoiceEInvoiceService;
use App\Services\InvoiceHistoricalParityBatchService;
use App\Services\InvoiceHistoricalParityService;
use App\Services\InvoiceMailService;
use App\Services\InvoiceNumberSimulationService;
use App\Services\InvoiceOfficePdfService;
use App\Services\InvoiceStorageService;
use App\Services\InvoiceOrderTestRunService;
use App\Services\InvoicePreviewCalculationService;
use App\Services\InvoiceTemplatePdfService;
use App\Services\InvoiceWordTemplateService;
use App\Services\InvoiceWriteService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class FakturierungController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'von' => ['nullable', 'date'],
            'bis' => ['nullable', 'date', 'after_or_equal:von'],
            'art' => ['nullable', 'in:nachtraeglich,voraus,domain,sonderfaelle'],
            'q' => ['nullable', 'string', 'max:100'],
            'auftragsnr' => ['nullable', 'integer', 'min:0'],
            'kundennr' => ['nullable', 'integer', 'min:0'],
            'auftrag' => ['nullable', 'integer', 'min:1'],
            'accountings' => ['nullable', 'in:0,1'],
            'rechnungsdatum' => ['nullable', 'date'],
            'lauf' => ['nullable', 'in:auto,kunde,gesamt,auftrag'],
            'ansicht' => ['nullable', 'in:classic,modern'],
            'vergleich' => ['nullable', 'integer', 'min:1'],
            'anzeige' => ['nullable', 'in:abrechenbar,alle'],
            'paritaetslauf' => ['nullable', 'in:1'],
            'liste' => ['nullable', 'in:1'],
            'info' => ['nullable', 'in:paritaet,konsistenz'],
        ]);

        $today = CarbonImmutable::today();
        $previousMonth = $today->subMonthNoOverflow();
        $von = CarbonImmutable::parse($request->input('von', $previousMonth->startOfMonth()->toDateString()))->startOfDay();
        $bis = CarbonImmutable::parse($request->input('bis', $previousMonth->endOfMonth()->toDateString()))->endOfDay();
        $art = $request->input('art', 'nachtraeglich');
        $info = $request->input('info');
        $q = trim((string) $request->input('q', ''));
        $auftragsnr = (int) $request->input('auftragsnr', 0);
        $kundennr = (int) $request->input('kundennr', 0);
        $accountings = $request->input('accountings') === '1';
        $rechnungsdatum = CarbonImmutable::parse($request->input('rechnungsdatum', $today->toDateString()))->startOfDay();
        $lauf = $request->input('lauf');
        $anzeige = $request->input('anzeige', 'abrechenbar');
        $mode = $request->input('ansicht', session('frontend_mode', 'classic'));

        $db = DB::connection('sqlsrv_accountings');
        $grammar = $db->getQueryGrammar();
        $latestInvoice = $db->table('tblRechnung')
            ->selectRaw(
                $grammar->wrap('intAufNr')
                .', MAX('.$grammar->wrap('datRechnungsDatum').') AS '
                .$grammar->wrap('letztesRechnungsdatum')
            )
            ->groupBy('intAufNr');

        $query = $db->table('tblAuftrag as a')
            ->join('tblRechnungsanschrift as ra', function ($join) {
                $join->on('ra.intID', '=', 'a.intAnschriftID')
                    ->on('ra.intKID', '=', 'a.intKID');
            })
            ->leftJoinSub($latestInvoice, 'lr', fn ($join) => $join->on('lr.intAufNr', '=', 'a.intAufNr'))
            ->select([
                'a.intAufNr', 'a.intKID', 'a.datFakturierAb', 'a.datStorniereAb',
                'a.strBeschreibung', 'a.boolEmailRechnung', 'a.strAbrechnungshinweis',
                'a.boolVoraus', 'a.boolDomainrechnung', 'a.boolEingefroren',
                'ra.strEmail as rechnungEmail', 'lr.letztesRechnungsdatum',
            ]);

        if ($auftragsnr <= 0) {
            $query->where('a.boolRechnungstool', 1);
        }

        $query->where(function ($builder) {
                $builder->whereNull('a.boolSponsoring')->orWhere('a.boolSponsoring', 0);
            })
            ->whereDate('a.datFakturierAb', '<=', $bis->toDateString())
            ->where(function ($builder) use ($von) {
                $builder->whereNull('a.datStorniereAb')
                    ->orWhereDate('a.datStorniereAb', '>', $von->toDateString());
            });

        $withoutQuarterDates = function ($builder) {
            foreach (['a.datErstesQuartal', 'a.datZweitesQuartal', 'a.datDrittesQuartal', 'a.datViertesQuartal'] as $field) {
                $builder->whereNull($field);
            }
        };

        $specialDates = collect();
        for ($day = $von->startOfDay(); $day->lte($bis); $day = $day->addDay()) {
            $specialDates->push($day->format('d.m.'));
        }
        $specialDates = $specialDates->unique()->values()->all();

        match ($art) {
            'voraus' => $query->where('a.boolVoraus', 1)->where($withoutQuarterDates),
            'domain' => $query->where('a.boolVoraus', 0)
                ->where('a.boolDomainrechnung', 1)
                ->where($withoutQuarterDates),
            'sonderfaelle' => $query->where(function ($builder) use ($specialDates) {
                foreach (['a.datErstesQuartal', 'a.datZweitesQuartal', 'a.datDrittesQuartal', 'a.datViertesQuartal'] as $field) {
                    $builder->orWhereIn($field, $specialDates);
                }
            }),
            default => $query->where('a.boolVoraus', 0)
                ->where(function ($builder) {
                    $builder->whereNull('a.boolDomainrechnung')->orWhere('a.boolDomainrechnung', 0);
                })
                ->where($withoutQuarterDates),
        };

        // Ungefilterte Kandidaten des gewählten Zeitraums/Abrechnungstyps für Kunden- und Gesamttestlauf.
        $runBaseQuery = clone $query;

        if ($auftragsnr > 0) {
            $query->where('a.intAufNr', $auftragsnr);
        }
        if ($kundennr > 0) {
            $query->where('a.intKID', $kundennr);
        }

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                \App\Support\CaseInsensitiveSearch::whereLike($builder, 'a.strBeschreibung', "%{$q}%");
                \App\Support\CaseInsensitiveSearch::whereLike($builder, 'ra.strName', "%{$q}%", 'or');
                if (ctype_digit($q)) {
                    $builder->orWhere('a.intAufNr', (int) $q)->orWhere('a.intKID', (int) $q);
                }
            });
        }

        $auftraege = $query->orderBy('a.intKID')->orderBy('a.intAufNr')->limit(500)->get();
        $alleAuftraegeCount = $auftraege->count();
        $orderFilterHint = null;
        if ($auftragsnr > 0 && $alleAuftraegeCount === 0) {
            $rawOrder = $db->table('tblAuftrag')->where('intAufNr', $auftragsnr)
                ->first([
                    'intAufNr', 'boolVoraus', 'boolDomainrechnung',
                    'datErstesQuartal', 'datZweitesQuartal', 'datDrittesQuartal', 'datViertesQuartal',
                ]);
            if ($rawOrder) {
                $hasQuarterDates = collect([
                    $rawOrder->datErstesQuartal,
                    $rawOrder->datZweitesQuartal,
                    $rawOrder->datDrittesQuartal,
                    $rawOrder->datViertesQuartal,
                ])->contains(fn ($value) => $value !== null && trim((string) $value) !== '');

                $expectedArt = $hasQuarterDates
                    ? 'sonderfaelle'
                    : ((bool) $rawOrder->boolVoraus
                        ? 'voraus'
                        : ((bool) $rawOrder->boolDomainrechnung ? 'domain' : 'nachtraeglich'));
                if ($expectedArt !== $art) {
                    $labels = [
                        'nachtraeglich' => 'Nachträglich',
                        'voraus' => 'Im Voraus',
                        'domain' => 'Domains',
                        'sonderfaelle' => 'Sonderfälle',
                    ];
                    $orderFilterHint = 'Auftrag #'.$auftragsnr.' gehört zur Abrechnungsart „'.$labels[$expectedArt].'“ und wird deshalb mit „'.$labels[$art].'“ nicht angezeigt.';
                }
            }
        }
        $abrechenbareIds = collect();

        if ($mode === 'modern' && $auftraege->isNotEmpty()) {
            $classificationKey = 'invoice.billable-orders.'.sha1(json_encode([
                $von->toDateString(), $bis->toDateString(), $rechnungsdatum->toDateString(),
                $art, $accountings, $auftraege->pluck('intAufNr')->all(),
            ]));
            $abrechenbareIds = collect(Cache::remember(
                $classificationKey,
                now()->addMinutes(5),
                function () use ($auftraege, $von, $bis, $rechnungsdatum, $accountings) {
                    return app(InvoiceBatchTestRunService::class)
                        ->build($auftraege, $von, $bis, $rechnungsdatum, $accountings, 'liste')['rows']
                        ->filter(fn ($row) => $row->status === 'ready' && $row->documentRows > 0)
                        ->pluck('order.intAufNr')
                        ->values()
                        ->all();
                },
            ));
            if ($anzeige === 'abrechenbar') {
                $auftraege = $auftraege
                    ->filter(fn ($order) => $abrechenbareIds->contains((int) $order->intAufNr))
                    ->values();
            }
        }

        $abrechenbareAuftraegeCount = $abrechenbareIds->count();

        $classicList = $mode === 'classic' && $request->input('liste') === '1';
        $classicListKey = $this->classicListKey($von->toDateString(), $bis->toDateString(), $rechnungsdatum->toDateString(), $art, $accountings, $q, $auftragsnr, $kundennr);
        $classicCheckedIds = collect();
        if ($classicList) {
            $candidateIds = $auftraege->pluck('intAufNr')->map(fn ($id) => (int) $id)->values();
            $storedIds = session()->get('invoice_classic_lists.'.$classicListKey);
            if (! is_array($storedIds)) {
                $storedIds = $candidateIds->all();
                session()->put('invoice_classic_lists.'.$classicListKey, $storedIds);
            }
            $classicCheckedIds = collect($storedIds)
                ->map(fn ($id) => (int) $id)
                ->intersect($candidateIds)
                ->values();
        }

        $batchTestRun = null;
        $batchRunError = null;
        if ($lauf) {
            $resolvedScope = $lauf === 'auto'
                ? ($auftragsnr > 0 ? 'auftrag' : ($kundennr > 0 ? 'kunde' : 'gesamt'))
                : $lauf;
            $batchQuery = clone $runBaseQuery;
            if ($resolvedScope === 'kunde') {
                if ($kundennr <= 0) {
                    $batchRunError = 'Für einen Kunden-Testlauf muss eine Kundennummer angegeben werden.';
                } else {
                    $batchQuery->where('a.intKID', $kundennr);
                }
            } elseif ($resolvedScope === 'auftrag') {
                if ($auftragsnr <= 0) {
                    $batchRunError = 'Für einen Auftrags-Testlauf muss eine Auftragsnummer angegeben werden.';
                } else {
                    $batchQuery->where('a.intAufNr', $auftragsnr);
                }
            }
            if (! $batchRunError) {
                $batchOrders = $batchQuery->orderBy('a.intKID')->orderBy('a.intAufNr')->get();
                $batchTestRun = app(InvoiceBatchTestRunService::class)
                    ->build($batchOrders, $von, $bis, $rechnungsdatum, $accountings, $resolvedScope);
            }
        }

        $kunden = Kunde::whereIn('intID', $auftraege->pluck('intKID')->unique()->values())
            ->get(['intID', 'strName'])
            ->keyBy('intID');

        $auftraege = $auftraege
            ->sort(function ($left, $right) use ($kunden) {
                $leftName = trim((string) ($kunden->get($left->intKID)?->strName ?? ''));
                $rightName = trim((string) ($kunden->get($right->intKID)?->strName ?? ''));
                $nameCompare = strnatcasecmp($leftName, $rightName);

                return $nameCompare !== 0
                    ? $nameCompare
                    : ((int) $left->intAufNr <=> (int) $right->intAufNr);
            })
            ->values();

        $selected = null;
        $positionen = collect();
        $berechnet = collect();
        $calculationPreview = null;
        $calculationError = null;
        $orderTestRun = null;
        $einvoiceReadiness = null;
        if ($request->filled('auftrag')) {
            $selectedOrderNumber = (int) $request->integer('auftrag');
            $selected = $auftraege->firstWhere('intAufNr', $selectedOrderNumber);

            // A consistency-report link must open its order even when the order is
            // outside the currently selected billing type, period, or list filters.
            if (! $selected) {
                $selected = $db->table('tblAuftrag as a')
                    ->leftJoin('tblRechnungsanschrift as ra', 'ra.intID', '=', 'a.intAnschriftID')
                    ->leftJoinSub($latestInvoice, 'lr', fn ($join) => $join->on('lr.intAufNr', '=', 'a.intAufNr'))
                    ->where('a.intAufNr', $selectedOrderNumber)
                    ->first([
                        'a.intAufNr', 'a.intKID', 'a.datFakturierAb', 'a.datStorniereAb',
                        'a.strBeschreibung', 'a.boolEmailRechnung', 'a.strAbrechnungshinweis',
                        'a.boolVoraus', 'a.boolDomainrechnung', 'a.boolEingefroren',
                        'ra.strEmail as rechnungEmail', 'lr.letztesRechnungsdatum',
                    ]);

                if ($selected && ! $kunden->has($selected->intKID)) {
                    $selectedCustomer = Kunde::find($selected->intKID, ['intID', 'strName']);
                    if ($selectedCustomer) {
                        $kunden->put($selectedCustomer->intID, $selectedCustomer);
                    }
                }
            }

            if ($selected) {
                $positionen = $db->table('tblAuftragPos')
                    ->where('intAufNr', $selected->intAufNr)
                    ->orderBy('intID')
                    ->get([
                        'intID', 'strBeschreibung', 'intMenge', 'fEndpreis', 'fRabattInProzent',
                        'intMwstsatz', 'intAbrechnungsArt', 'intStaffelTyp', 'intStaffelgruppe',
                        'datFakturierAb', 'datFakturierBis', 'datVorberechnenBis', 'boolIstAnbindung',
                    ]);

                $positionIds = $positionen->pluck('intID');
                if ($positionIds->isNotEmpty()) {
                    $berechnet = $db->table('tblAuftragPosBerechnet')
                        ->whereIn('intAufPosID', $positionIds)
                        ->selectRaw(
                            $grammar->wrap('intAufPosID')
                            .', COUNT(*) AS '.$grammar->wrap('anzahl')
                            .', MAX('.$grammar->wrap('BerechnetZum').') AS '.$grammar->wrap('zuletztBerechnet')
                        )
                        ->groupBy('intAufPosID')
                        ->get()
                        ->keyBy('intAufPosID');
                }

                try {
                    $calculationPreview = app(InvoicePreviewCalculationService::class)
                        ->calculate($selected, $positionen, $von, $bis, $accountings);
                    $orderTestRun = app(InvoiceOrderTestRunService::class)
                        ->build($selected, $calculationPreview, $rechnungsdatum);
                    $draft = app(InvoiceDocumentEditService::class)->get((int) $selected->intAufNr);
                    if ($draft) {
                        try {
                            $orderTestRun = app(InvoiceDocumentEditService::class)->apply($orderTestRun, $draft);
                        } catch (RuntimeException $exception) {
                            session()->forget('invoice_document_draft.'.(int) $selected->intAufNr);
                            $orderTestRun['warnings']->push($exception->getMessage().' Der Bearbeitungsstand wurde verworfen.');
                        }
                    }
                    $einvoiceDocument = ['order' => $selected, 'testRun' => $orderTestRun];
                    $einvoiceReadiness = [
                        'xrechnung' => app(InvoiceEInvoiceService::class)->readiness($einvoiceDocument, InvoiceEInvoiceService::FORMAT_XRECHNUNG),
                        'zugferd' => app(InvoiceEInvoiceService::class)->readiness($einvoiceDocument, InvoiceEInvoiceService::FORMAT_ZUGFERD),
                    ];
                } catch (QueryException $e) {
                    $calculationError = str_contains($e->getMessage(), 'BETAtblAbrechnungsArt')
                        ? 'Für die Intervallberechnung fehlt dem Webapp-SQL-Benutzer noch SELECT auf BETAtblAbrechnungsArt.'
                        : 'Die lesende Berechnungsvorschau konnte nicht ausgeführt werden.';
                }
            }
        }

        $manualReviewReport = Cache::get(
            InvoiceConsistencyCheckService::CACHE_KEY,
            [
                'generated_at' => null,
                'period_from' => null,
                'period_to' => null,
                'issues' => [],
            ],
        );
        $manualReviewIssues = collect($manualReviewReport['issues']);

        $parityIdentifier = $request->integer('vergleich');
        $parityComparison = $parityIdentifier
            ? app(InvoiceHistoricalParityService::class)->compare($parityIdentifier)
            : null;
        $parityBatch = $request->input('paritaetslauf') === '1'
            ? app(InvoiceHistoricalParityBatchService::class)->run()
            : null;
        $invoiceNumberSimulation = app(InvoiceNumberSimulationService::class)
            ->simulate($rechnungsdatum);
        $invoiceWriteReadiness = app(InvoiceWriteService::class)->readiness();

        return view($mode.'.fakturierung.index', [
            'adUsername' => $request->attributes->get('ad_username'),
            'auftraege' => $auftraege,
            'kunden' => $kunden,
            'selected' => $selected,
            'positionen' => $positionen,
            'berechnet' => $berechnet,
            'calculationPreview' => $calculationPreview,
            'calculationError' => $calculationError,
            'orderTestRun' => $orderTestRun,
            'einvoiceReadiness' => $einvoiceReadiness,
            'batchTestRun' => $batchTestRun,
            'batchRunError' => $batchRunError,
            'orderFilterHint' => $orderFilterHint,
            'manualReviewIssues' => $manualReviewIssues,
            'manualReviewReport' => $manualReviewReport,
            'parityIdentifier' => $parityIdentifier,
            'parityComparison' => $parityComparison,
            'parityBatch' => $parityBatch,
            'invoiceNumberSimulation' => $invoiceNumberSimulation,
            'invoiceWriteReadiness' => $invoiceWriteReadiness,
            'von' => $von->toDateString(),
            'bis' => $bis->toDateString(),
            'art' => $art,
            'q' => $q,
            'auftragsnr' => $auftragsnr,
            'kundennr' => $kundennr,
            'accountings' => $accountings,
            'rechnungsdatum' => $rechnungsdatum->toDateString(),
            'lauf' => $lauf,
            'anzeige' => $anzeige,
            'alleAuftraegeCount' => $alleAuftraegeCount,
            'abrechenbareAuftraegeCount' => $abrechenbareAuftraegeCount,
            'info' => $info,
            'classicList' => $classicList,
            'classicListKey' => $classicListKey,
            'classicCheckedIds' => $classicCheckedIds,
        ]);
    }

    public function saveClassicListSelection(Request $request)
    {
        $validated = $request->validate([
            'list_key' => ['required', 'string', 'size:40'],
            'checked' => ['nullable', 'array'],
            'checked.*' => ['integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'art' => ['required', 'in:nachtraeglich,voraus,domain,sonderfaelle'],
            'q' => ['nullable', 'string', 'max:100'],
            'auftragsnr' => ['nullable', 'integer', 'min:0'],
            'kundennr' => ['nullable', 'integer', 'min:0'],
            'accountings' => ['nullable', 'in:0,1'],
        ]);

        $checked = collect($validated['checked'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        session()->put('invoice_classic_lists.'.$validated['list_key'], $checked);

        return redirect()->route('fakturierung.index', array_filter([
            'ansicht' => 'classic',
            'liste' => '1',
            'von' => $validated['von'],
            'bis' => $validated['bis'],
            'rechnungsdatum' => $validated['rechnungsdatum'],
            'art' => $validated['art'],
            'q' => $validated['q'] ?? null,
            'auftragsnr' => (int) ($validated['auftragsnr'] ?? 0) ?: null,
            'kundennr' => (int) ($validated['kundennr'] ?? 0) ?: null,
            'accountings' => ($validated['accountings'] ?? '0') === '1' ? '1' : null,
        ]))->with('status', 'Auswahl für diesen Rechnungslauf gespeichert.');
    }

    public function nextClassicInvoice(Request $request)
    {
        $validated = $request->validate([
            'list_key' => ['required', 'string', 'size:40'],
            'checked' => ['nullable', 'array'],
            'checked.*' => ['integer', 'min:1'],
            'candidate_order' => ['required', 'array'],
            'candidate_order.*' => ['integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'art' => ['required', 'in:nachtraeglich,voraus,domain,sonderfaelle'],
            'q' => ['nullable', 'string', 'max:100'],
            'auftragsnr' => ['nullable', 'integer', 'min:0'],
            'kundennr' => ['nullable', 'integer', 'min:0'],
            'accountings' => ['nullable', 'in:0,1'],
        ]);

        $checked = collect($validated['checked'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        session()->put('invoice_classic_lists.'.$validated['list_key'], $checked->all());

        $next = collect($validated['candidate_order'])
            ->map(fn ($id) => (int) $id)
            ->first(fn ($id) => $checked->contains($id));

        $params = array_filter([
            'ansicht' => 'classic',
            'liste' => '1',
            'von' => $validated['von'],
            'bis' => $validated['bis'],
            'rechnungsdatum' => $validated['rechnungsdatum'],
            'art' => $validated['art'],
            'q' => $validated['q'] ?? null,
            'auftragsnr' => (int) ($validated['auftragsnr'] ?? 0) ?: null,
            'kundennr' => (int) ($validated['kundennr'] ?? 0) ?: null,
            'accountings' => ($validated['accountings'] ?? '0') === '1' ? '1' : null,
        ]);

        if (! $next) {
            return redirect()->route('fakturierung.index', $params)
                ->with('status', 'Kein angehak­ter Auftrag mehr in dieser Liste.');
        }

        $params['auftrag'] = $next;

        return redirect()->to(route('fakturierung.index', $params).'#auftrag-preview');
    }

    public function commitInvoice(Request $request, InvoiceWriteService $writer)
    {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'accountings' => ['nullable', 'in:0,1'],
            'classic_list_key' => ['nullable', 'string', 'size:40'],
            'art' => ['nullable', 'in:nachtraeglich,voraus,domain,sonderfaelle'],
            'q' => ['nullable', 'string', 'max:100'],
            'auftragsnr' => ['nullable', 'integer', 'min:0'],
            'kundennr' => ['nullable', 'integer', 'min:0'],
            'bestaetigung' => ['nullable', 'string'],
            'guided_ui' => ['nullable', 'in:1'],
            'buyer_reference_source' => ['nullable', 'in:leitweg,bt10'],
        ]);

        if (empty($validated['classic_list_key']) && empty($validated['guided_ui']) && ! hash_equals((string) config('invoicing.confirmation_phrase'), (string) ($validated['bestaetigung'] ?? ''))) {
            return back()->withErrors(['bestaetigung' => 'Der Bestätigungstext stimmt nicht.'])->withInput();
        }

        $manualPdfMeta = session()->get('invoice_manual_pdf.'.(int) $validated['auftrag']);
        $manualPdf = null;
        $expectedInvoiceNumber = null;
        if (is_array($manualPdfMeta) && ! empty($manualPdfMeta['path']) && is_file($manualPdfMeta['path'])) {
            $manualPdf = file_get_contents($manualPdfMeta['path']);
            $expectedInvoiceNumber = (int) ($manualPdfMeta['expected_invoice_number'] ?? 0) ?: null;
        }

        try {
            $result = $writer->commit(
                (int) $validated['auftrag'],
                CarbonImmutable::parse($validated['von'])->startOfDay(),
                CarbonImmutable::parse($validated['bis'])->endOfDay(),
                CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay(),
                ($validated['accountings'] ?? '0') === '1',
                (string) $request->attributes->get('ad_username', 'unbekannt'),
                $manualPdf,
                $expectedInvoiceNumber,
                $validated['buyer_reference_source'] ?? null,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['rechnung' => $exception->getMessage()])->withInput();
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['rechnung' => 'Der Schreibvorgang wurde vollständig zurückgerollt. Details stehen im Anwendungslog.'])->withInput();
        }

        if (is_array($manualPdfMeta)) {
            session()->forget('invoice_manual_pdf.'.(int) $validated['auftrag']);
            if (! empty($manualPdfMeta['path']) && is_file($manualPdfMeta['path'])) {
                @unlink($manualPdfMeta['path']);
            }
        }

        if (! empty($validated['classic_list_key'])) {
            $sessionKey = 'invoice_classic_lists.'.$validated['classic_list_key'];
            $remaining = collect(session()->get($sessionKey, []))
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => $id === (int) $validated['auftrag'])
                ->values()
                ->all();
            session()->put($sessionKey, $remaining);
        }

        if (! empty($validated['classic_list_key'])) {
            $returnParams = array_filter([
                'ansicht' => 'classic',
                'liste' => '1',
                'von' => $validated['von'],
                'bis' => $validated['bis'],
                'rechnungsdatum' => $validated['rechnungsdatum'],
                'art' => $validated['art'] ?? 'nachtraeglich',
                'q' => $validated['q'] ?? null,
                'auftragsnr' => (int) ($validated['auftragsnr'] ?? 0) ?: null,
                'kundennr' => (int) ($validated['kundennr'] ?? 0) ?: null,
                'accountings' => ($validated['accountings'] ?? '0') === '1' ? '1' : null,
            ]);
            session()->put('invoice_classic_return.'.$result['invoiceId'], $returnParams);

            return redirect()->route('fakturierung.mail-prompt', $result['invoiceId'])
                ->with('status', 'Rechnung '.$result['invoiceNumber'].' wurde erzeugt. Der Auftrag ist im klassischen Rechnungslauf als erledigt markiert.');
        }

        return redirect()->route('rechnungen.show', $result['invoiceId'])
            ->with('status', 'Rechnung '.$result['invoiceNumber'].' wurde transaktionssicher erzeugt.');
    }

    public function invoiceMailPrompt(Request $request, int $rechnung)
    {
        $invoice = DB::connection('sqlsrv_accountings')->table('tblRechnung')->where('intID', $rechnung)->first();
        abort_unless($invoice, 404);

        $order = DB::connection('sqlsrv_accountings')->table('tblAuftrag')->where('intAufNr', $invoice->intAufNr)->first();
        $address = $order
            ? DB::connection('sqlsrv_accountings')->table('tblRechnungsanschrift')->where('intID', $order->intAnschriftID)->first()
            : null;

        $returnParams = session()->get('invoice_classic_return.'.$rechnung, ['ansicht' => 'classic']);
        $mailProfile = AdminConnectionProfile::query()
            ->where('key', 'smtp.primary')
            ->where('type', 'smtp')
            ->first();
        $mailFrom = trim((string) ($mailProfile?->options['from_address'] ?? $mailProfile?->username ?? ''));
        $mailFromName = trim((string) ($mailProfile?->options['from_name'] ?? ''));
        $hasXRechnungXml = app(InvoiceStorageService::class)
            ->existingXmlPath(
                (int) $invoice->intRechNr,
                \App\Support\LegacyDbDate::parse($invoice->datRechnungsDatum),
            ) !== null;

        return view('classic.fakturierung.mail-prompt', [
            'invoice' => $invoice,
            'order' => $order,
            'address' => $address,
            'externalDelivery' => (bool) config('invoicing.mail.external_delivery_enabled', false),
            'forcedRecipient' => trim((string) config('invoicing.mail.force_recipient', '')),
            'mailFrom' => $mailFrom,
            'mailFromName' => $mailFromName,
            'invoiceFileUrl' => route('rechnungen.file', $invoice->intID),
            'hasXRechnungXml' => $hasXRechnungXml,
            'invoiceXmlUrl' => $hasXRechnungXml ? route('rechnungen.xml', $invoice->intID) : null,
            'returnUrl' => route('fakturierung.index', $returnParams),
        ]);
    }

    public function sendInvoiceMail(Request $request, int $rechnung, InvoiceMailService $mail)
    {
        $invoice = DB::connection('sqlsrv_accountings')->table('tblRechnung')->where('intID', $rechnung)->first();
        abort_unless($invoice, 404);

        try {
            $result = $mail->send((int) $invoice->intRechNr, (string) $request->attributes->get('ad_username', 'unbekannt'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['mail' => $exception->getMessage()]);
        }

        $returnParams = session()->pull('invoice_classic_return.'.$rechnung, ['ansicht' => 'classic']);

        $redirect = redirect()->route('fakturierung.index', $returnParams)
            ->with('status', 'Rechnung '.$result['invoiceNumber'].' wurde per E-Mail an '.$result['recipient'].' gesendet. Nächster angehak­ter Auftrag kann abgerechnet werden.');

        if (! empty($result['sentCopyWarning'])) {
            $redirect->with('warning', $result['sentCopyWarning']);
        }

        return $redirect;
    }

    public function saveDocumentEdit(
        Request $request,
        InvoiceDocumentPreviewService $previewService,
        InvoiceDocumentEditService $editService,
    ) {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'accountings' => ['nullable', 'in:0,1'],
            'invoice_note' => ['nullable', 'string', 'max:2000'],
            'descriptions' => ['nullable', 'array'],
            'descriptions.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $from = CarbonImmutable::parse($validated['von'])->startOfDay();
        $to = CarbonImmutable::parse($validated['bis'])->endOfDay();
        $invoiceDate = CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay();
        $document = $previewService->build(
            (int) $validated['auftrag'],
            $from,
            $to,
            $invoiceDate,
            ($validated['accountings'] ?? '0') === '1',
        );

        try {
            $draft = $editService->save(
                (int) $validated['auftrag'],
                $document['testRun'],
                $validated,
                (string) $request->attributes->get('ad_username', 'unbekannt'),
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['document_edit' => $exception->getMessage()])->withInput();
        }

        return back()->with(
            'status',
            'Bearbeitungsstand bestätigt und protokolliert · '
            .CarbonImmutable::parse($draft['confirmed_at'])->timezone('Europe/Berlin')->format('d.m.Y H:i').' Uhr.'
        );
    }

    public function clearDocumentEdit(Request $request, InvoiceDocumentEditService $editService)
    {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
        ]);

        $editService->clear(
            (int) $validated['auftrag'],
            (string) $request->attributes->get('ad_username', 'unbekannt'),
        );

        return back()->with('status', 'Bearbeitungsstand wurde verworfen.');
    }

    public function einvoiceXml(
        Request $request,
        InvoiceDocumentPreviewService $previewService,
        InvoiceDocumentEditService $editService,
        InvoiceEInvoiceService $einvoice,
    ) {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'accountings' => ['nullable', 'in:0,1'],
            'format' => ['required', 'in:xrechnung,zugferd'],
        ]);

        $from = CarbonImmutable::parse($validated['von'])->startOfDay();
        $to = CarbonImmutable::parse($validated['bis'])->endOfDay();
        $invoiceDate = CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay();
        $document = $previewService->build(
            (int) $validated['auftrag'], $from, $to, $invoiceDate,
            ($validated['accountings'] ?? '0') === '1',
        );
        $document['testRun'] = $editService->apply(
            $document['testRun'],
            $editService->get((int) $validated['auftrag']),
        );
        $number = (int) app(InvoiceNumberSimulationService::class)->simulate($invoiceDate)['next'];

        try {
            $result = $einvoice->buildXml($document, $number, $from, $to, $validated['format']);
        } catch (RuntimeException $e) {
            return response($e->getMessage(), 422, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $validation = $result['validation'];
        $valid = ($validation['xsd_valid'] ?? false) && ($validation['semantic_valid'] ?? false);
        if ($validated['format'] === InvoiceEInvoiceService::FORMAT_XRECHNUNG) {
            $valid = $valid && ($validation['kosit']['valid'] ?? false);
        }
        if (! $valid) {
            $errors = array_merge(
                $validation['xsd_errors'] ?? [],
                $validation['semantic_errors'] ?? [],
                $validation['kosit']['errors'] ?? [],
            );
            return response("E-Rechnung ist nicht valide:\n".implode("\n", $errors), 422, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $filename = $validated['format'] === InvoiceEInvoiceService::FORMAT_XRECHNUNG
            ? 'XRechnung-Vorschau-'.$number.'.xml'
            : 'ZUGFeRD-Vorschau-'.$number.'.xml';

        return response($result['xml'], 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function zugferdPreview(
        Request $request,
        InvoiceDocumentPreviewService $previewService,
        InvoiceDocumentEditService $editService,
        InvoiceTemplatePdfService $templatePdf,
        InvoiceEInvoiceService $einvoice,
    ) {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'accountings' => ['nullable', 'in:0,1'],
        ]);

        $from = CarbonImmutable::parse($validated['von'])->startOfDay();
        $to = CarbonImmutable::parse($validated['bis'])->endOfDay();
        $invoiceDate = CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay();
        $document = $previewService->build(
            (int) $validated['auftrag'], $from, $to, $invoiceDate,
            ($validated['accountings'] ?? '0') === '1',
        );
        $document['testRun'] = $editService->apply(
            $document['testRun'],
            $editService->get((int) $validated['auftrag']),
        );
        $number = (int) app(InvoiceNumberSimulationService::class)->simulate($invoiceDate)['next'];

        try {
            $xml = $einvoice->buildXml(
                $document, $number, $from, $to, InvoiceEInvoiceService::FORMAT_ZUGFERD
            );
            if (!($xml['validation']['xsd_valid'] ?? false) || !($xml['validation']['semantic_valid'] ?? false)) {
                throw new RuntimeException('Das ZUGFeRD-XML hat die EN16931-Prüfung nicht bestanden.');
            }
            $visualPdf = $templatePdf->render($document, $number, $from, $to, true);
            $pdf = $einvoice->mergeZugferdPdf($visualPdf, $xml['xml']);
            $pdfValidation = $einvoice->validateZugferdPdf($pdf);
            if (!($pdfValidation['valid'] ?? false)) {
                throw new RuntimeException('Das ZUGFeRD-PDF hat die PDF/A-3u-Prüfung nicht bestanden: '.implode(' ', $pdfValidation['errors'] ?? []));
            }
        } catch (RuntimeException $e) {
            return response($e->getMessage(), 422, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="ZUGFeRD-Vorschau-'.$number.'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function classicListKey(string $von, string $bis, string $rechnungsdatum, string $art, bool $accountings, string $q, int $auftragsnr, int $kundennr): string
    {
        return sha1(json_encode([$von, $bis, $rechnungsdatum, $art, $accountings, $q, $auftragsnr, $kundennr]));
    }

    public function wordPreview(
        Request $request,
        InvoiceDocumentPreviewService $previewService,
        InvoiceDocumentEditService $editService,
        InvoiceWordTemplateService $word,
        InvoiceOfficePdfService $office,
    ) {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'accountings' => ['nullable', 'in:0,1'],
        ]);

        $from = CarbonImmutable::parse($validated['von'])->startOfDay();
        $to = CarbonImmutable::parse($validated['bis'])->endOfDay();
        $invoiceDate = CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay();
        $document = $previewService->build(
            (int) $validated['auftrag'],
            $from,
            $to,
            $invoiceDate,
            ($validated['accountings'] ?? '0') === '1',
        );
        if (($document['testRun']['status'] ?? null) !== 'ready' || $document['testRun']['documentRows']->isEmpty()) {
            return response(
                'Für diesen Auftrag und Zeitraum gibt es keine neuen Rechnungspositionen. Es wird keine leere Word-Rechnung erzeugt.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8'],
            );
        }

        $document['testRun'] = $editService->apply(
            $document['testRun'],
            $editService->get((int) $validated['auftrag']),
        );

        $number = (int) app(InvoiceNumberSimulationService::class)->simulate($invoiceDate)['next'];
        $path = $word->build($document, $number, $from, $to, false);
        $normalized = $office->normalizeDocx($path);
        $bytes = file_get_contents($normalized);
        @unlink($path);
        @unlink($normalized);

        if ($bytes === false || $bytes === '') {
            abort(500, 'Die Word-Vorschau konnte nicht gelesen werden.');
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="Rechnung-'.$number.'-Auftrag-'.$validated['auftrag'].'-zur-Korrektur.docx"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function uploadCorrectedPdf(Request $request)
    {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'rechnungsdatum' => ['required', 'date'],
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $file = $validated['pdf'];
        $bytes = file_get_contents($file->getRealPath());
        if ($bytes === false || ! str_starts_with($bytes, '%PDF-')) {
            return back()->withErrors(['corrected_pdf' => 'Die Datei ist kein lesbares PDF.']);
        }

        $invoiceDate = CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay();
        $expectedNumber = (int) app(InvoiceNumberSimulationService::class)->simulate($invoiceDate)['next'];
        $dir = storage_path('app/manual-invoice-pdf');
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return back()->withErrors(['corrected_pdf' => 'Temporäres PDF-Verzeichnis konnte nicht angelegt werden.']);
        }

        $order = (int) $validated['auftrag'];
        $path = $dir.'/'.sha1($request->session()->getId().'|'.$order).'.pdf';
        file_put_contents($path, $bytes);

        session()->put('invoice_manual_pdf.'.$order, [
            'path' => $path,
            'expected_invoice_number' => $expectedNumber,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_at' => now()->toIso8601String(),
        ]);

        return back()->with('status', 'Korrigierte PDF wurde für diesen Auftrag übernommen.');
    }

    public function clearCorrectedPdf(Request $request)
    {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
        ]);
        $key = 'invoice_manual_pdf.'.(int) $validated['auftrag'];
        $stored = session()->pull($key);
        if (is_array($stored) && ! empty($stored['path']) && is_file($stored['path'])) {
            @unlink($stored['path']);
        }

        return back()->with('status', 'Korrigierte PDF wurde verworfen; JANUS verwendet wieder die automatische Ausgabe.');
    }

    public function documentPreview(
        Request $request,
        InvoiceDocumentPreviewService $previewService,
        InvoiceDocumentEditService $editService,
        InvoiceTemplatePdfService $templatePdf,
    )
    {
        $validated = $request->validate([
            'auftrag' => ['required', 'integer', 'min:1'],
            'von' => ['required', 'date'],
            'bis' => ['required', 'date', 'after_or_equal:von'],
            'rechnungsdatum' => ['required', 'date'],
            'accountings' => ['nullable', 'in:0,1'],
        ]);

        $from = CarbonImmutable::parse($validated['von'])->startOfDay();
        $to = CarbonImmutable::parse($validated['bis'])->endOfDay();
        $invoiceDate = CarbonImmutable::parse($validated['rechnungsdatum'])->startOfDay();
        $document = $previewService->build(
            (int) $validated['auftrag'],
            $from,
            $to,
            $invoiceDate,
            ($validated['accountings'] ?? '0') === '1',
        );
        if (($document['testRun']['status'] ?? null) !== 'ready' || $document['testRun']['documentRows']->isEmpty()) {
            return response(
                'Für diesen Auftrag und Zeitraum gibt es keine neuen Rechnungspositionen. Es wird keine leere PDF-Rechnung erzeugt.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8'],
            );
        }

        $document['testRun'] = $editService->apply(
            $document['testRun'],
            $editService->get((int) $validated['auftrag']),
        );
        $numberSimulation = app(InvoiceNumberSimulationService::class)->simulate($invoiceDate);
        $pdf = $templatePdf->render(
            $document,
            (int) $numberSimulation['next'],
            $from,
            $to,
            true,
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Rechnungsvorschau-Auftrag-'.$validated['auftrag'].'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}

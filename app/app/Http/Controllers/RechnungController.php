<?php

namespace App\Http\Controllers;

use App\Models\AdminConnectionProfile;
use App\Models\AdminInvoiceMailLog;
use App\Services\InvoiceStorageService;
use App\Support\LegacyDbDate;
use App\Models\Kunde;
use App\Models\Zahlungsbedingung;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RechnungController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::connection('sqlsrv_accountings')->table('tblRechnung as r')
            ->join('tblAuftrag as a','r.intAufNr','=','a.intAufNr')
            ->select('r.intID','r.intRechNr','r.intAufNr','r.datRechnungsDatum','r.datVersendeDatum','r.datFaelligkeitsDatum',
                'r.boolBezahlt','r.datBezahlDatum','r.fRechnungsbetrag','r.fBezahlterBetrag','r.intMahnstufe',
                'r.bolRechnungStrittig','r.strKundenNameAufRechnung','a.intKID');

        $status = $request->get('status','all');
        if ($status === 'open') $query->where('r.boolBezahlt',0);
        if ($status === 'paid') $query->where('r.boolBezahlt','<>',0);
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($b) use ($q) {
                \App\Support\CaseInsensitiveSearch::whereLike($b, 'r.strKundenNameAufRechnung', "%{$q}%");
                if (ctype_digit($q)) {
                    $b->orWhere('r.intRechNr',(int)$q)->orWhere('r.intAufNr',(int)$q)->orWhere('a.intKID',(int)$q);
                }
            });
        }

        $rechnungen = $query->orderByDesc('r.datRechnungsDatum')->orderByDesc('r.intRechNr')->paginate(100)->withQueryString();
        $kunden = Kunde::whereIn('intID', collect($rechnungen->items())->pluck('intKID')->unique())->get()->keyBy('intID');
        $mode = session('frontend_mode','classic');
        return view($mode.'.rechnungen.index', compact('rechnungen','kunden','status'));
    }

    public function show(int $rechnung)
    {
        $c = DB::connection('sqlsrv_accountings');
        $rechnung = $c->table('tblRechnung')->where('intID',$rechnung)->first();
        abort_unless($rechnung,404);
        $auftrag = $c->table('tblAuftrag')->where('intAufNr',$rechnung->intAufNr)->first();
        $kunde = $auftrag ? Kunde::find($auftrag->intKID) : null;
        $zahlungsbedingung = ($auftrag && $auftrag->intZahlungsbedingungID)
            ? Zahlungsbedingung::find($auftrag->intZahlungsbedingungID)
            : null;
        $mailLogs = AdminInvoiceMailLog::query()
            ->where('invoice_number', (int) $rechnung->intRechNr)
            ->orderByDesc('sent_at')
            ->get();
        $invoiceDate = LegacyDbDate::parse($rechnung->datRechnungsDatum);
        $hasXRechnungXml = app(InvoiceStorageService::class)
            ->existingXmlPath((int) $rechnung->intRechNr, $invoiceDate) !== null;
        $mode = session('frontend_mode','classic');
        return view($mode.'.rechnungen.show', compact('rechnung','auftrag','kunde','zahlungsbedingung','mailLogs','hasXRechnungXml'));
    }
    public function markPaid(Request $request, int $rechnung)
    {
        $data = $request->validate([
            'paid_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $db = DB::connection('sqlsrv_accountings');

        $result = $db->transaction(function () use ($db, $rechnung, $data) {
            $row = $db->table('tblRechnung')
                ->where('intID', $rechnung)
                ->lockForUpdate()
                ->first();

            abort_unless($row, 404);

            if ((int) ($row->boolBezahlt ?? 0) !== 0) {
                return [
                    'already_paid' => true,
                    'invoice_number' => $row->intRechNr,
                    'paid_date' => $row->datBezahlDatum,
                    'amount' => (float) ($row->fBezahlterBetrag ?? 0),
                ];
            }

            $paidDate = Carbon::createFromFormat('Y-m-d', $data['paid_date'])->format('Ymd');
            $amount = (float) $row->fRechnungsbetrag;

            $updated = $db->table('tblRechnung')
                ->where('intID', $rechnung)
                ->where('boolBezahlt', 0)
                ->update([
                    'datBezahlDatum' => $paidDate,
                    'fBezahlterBetrag' => $amount,
                    'boolBezahlt' => 1,
                ]);

            abort_unless($updated === 1, 409, 'Rechnung wurde zwischenzeitlich geändert.');

            return [
                'already_paid' => false,
                'invoice_number' => $row->intRechNr,
                'paid_date' => $paidDate,
                'amount' => $amount,
            ];
        });

        if ($result['already_paid']) {
            return back()->with('warning', 'Rechnung '.$result['invoice_number'].' war bereits als bezahlt markiert und wurde nicht verändert.');
        }

        Log::notice('Rechnung manuell als bezahlt markiert', [
            'rechnung_id' => $rechnung,
            'rechnungsnummer' => $result['invoice_number'],
            'bezahlt_am' => $result['paid_date'],
            'betrag' => $result['amount'],
            'actor' => $request->attributes->get('ad_username'),
        ]);

        return back()->with(
            'status',
            'Rechnung '.$result['invoice_number'].' wurde als bezahlt markiert. Bezahlter Betrag: '.number_format($result['amount'], 2, ',', '.').' €.'
        );
    }

    public function markUnpaid(Request $request, int $rechnung)
    {
        $db = DB::connection('sqlsrv_accountings');

        $result = $db->transaction(function () use ($db, $rechnung) {
            $row = $db->table('tblRechnung')
                ->where('intID', $rechnung)
                ->lockForUpdate()
                ->first();

            abort_unless($row, 404);

            if ((int) ($row->boolBezahlt ?? 0) === 0) {
                return [
                    'already_open' => true,
                    'invoice_number' => $row->intRechNr,
                    'previous_paid_date' => $row->datBezahlDatum,
                    'previous_amount' => (float) ($row->fBezahlterBetrag ?? 0),
                ];
            }

            $previousPaidDate = $row->datBezahlDatum;
            $previousAmount = (float) ($row->fBezahlterBetrag ?? 0);

            $updated = $db->table('tblRechnung')
                ->where('intID', $rechnung)
                ->where('boolBezahlt', '<>', 0)
                ->update([
                    'boolBezahlt' => 0,
                    'datBezahlDatum' => null,
                    'fBezahlterBetrag' => 0,
                ]);

            abort_unless($updated === 1, 409, 'Rechnung wurde zwischenzeitlich geändert.');

            return [
                'already_open' => false,
                'invoice_number' => $row->intRechNr,
                'previous_paid_date' => $previousPaidDate,
                'previous_amount' => $previousAmount,
            ];
        });

        if ($result['already_open']) {
            return back()->with('warning', 'Rechnung '.$result['invoice_number'].' war bereits offen und wurde nicht verändert.');
        }

        Log::warning('Rechnung manuell wieder auf offen gesetzt', [
            'rechnung_id' => $rechnung,
            'rechnungsnummer' => $result['invoice_number'],
            'vorher_bezahlt_am' => $result['previous_paid_date'],
            'vorher_bezahlter_betrag' => $result['previous_amount'],
            'actor' => $request->attributes->get('ad_username'),
        ]);

        return back()->with(
            'status',
            'Rechnung '.$result['invoice_number'].' wurde wieder auf offen gesetzt. Bezahldatum und bezahlter Betrag wurden zurückgesetzt.'
        );
    }

    public function xml(int $rechnung, InvoiceStorageService $storage)
    {
        $record = DB::connection('sqlsrv_accountings')->table('tblRechnung')->where('intID', $rechnung)->first();
        abort_unless($record, 404);

        $path = $storage->existingXmlPath(
            (int) $record->intRechNr,
            LegacyDbDate::parse($record->datRechnungsDatum),
        );
        abort_unless($path, 404, 'Für diese Rechnung ist keine XRechnungs-XML in der Rechnungsablage vorhanden.');

        return response()->download(
            $path,
            (int) $record->intRechNr.'.xrechnung.xml',
            [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function file(int $rechnung)
    {
        $record = DB::connection('sqlsrv_accountings')->table('tblRechnung')->where('intID', $rechnung)->first();
        abort_unless($record && $record->strPfadZurRechnung, 404);

        $slash = chr(92);
        $unc = str_replace('/', $slash, trim((string) $record->strPfadZurRechnung));
        $legacyPrefix = $slash.$slash.'midas'.$slash.'bh';
        $localRoot = null;
        $uncRoot = null;

        if (str_starts_with(strtolower($unc), strtolower($legacyPrefix.$slash))) {
            $localRoot = '/mnt/midas-bh';
            $uncRoot = $legacyPrefix;
        } else {
            $profile = AdminConnectionProfile::where('key', 'storage.rechnungen')
                ->where('active', true)
                ->where('last_test_status', 'ok')
                ->first();
            $configuredUnc = rtrim((string) ($profile?->options['unc_root'] ?? ''), $slash.'/');
            if ($profile && $configuredUnc !== '' && str_starts_with(strtolower($unc), strtolower($configuredUnc.$slash))) {
                $localRoot = $profile->host;
                $uncRoot = $configuredUnc;
            }
        }

        abort_unless($localRoot && $uncRoot, 403);
        $relative = str_replace($slash, '/', substr($unc, strlen($uncRoot)));
        $base = realpath($localRoot);
        $path = realpath(rtrim($localRoot, '/').'/'.ltrim($relative, '/'));

        abort_unless(
            $base && $path && str_starts_with($path, $base.DIRECTORY_SEPARATOR) && is_file($path) && is_readable($path),
            404,
        );

        return response()->file($path, [
            'Content-Disposition' => 'inline; filename="' . addslashes(basename($path)) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}

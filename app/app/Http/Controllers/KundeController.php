<?php

namespace App\Http\Controllers;

use App\Models\Bankverbindung;
use App\Models\Kunde;
use App\Models\Rechnungsanschrift;
use App\Models\Zahlungsbedingung;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KundeController extends Controller
{
    public function index(Request $request)
    {
        $query = Kunde::query();

        if ($request->filled('q')) {
            $q = trim($request->q);

            $needle = '%'.mb_strtolower($q).'%';
            $grammar = $query->getQuery()->getGrammar();
            $query->where(function ($builder) use ($q, $needle, $grammar) {
                $textColumns = ['strName', 'strOrt', 'strPLZ', 'strEmail', 'strTelefon', 'strKuerzel'];
                foreach ($textColumns as $index => $column) {
                    $sql = 'LOWER('.$grammar->wrap($column).') LIKE ?';
                    if ($index === 0) {
                        $builder->whereRaw($sql, [$needle]);
                    } else {
                        $builder->orWhereRaw($sql, [$needle]);
                    }
                }

                if (ctype_digit($q)) {
                    $builder->orWhere('intID', '=', (int) $q);
                }
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'aktiv') {
                $query->where('boolAktiverKunde', 1);
            }

            if ($request->status === 'inaktiv') {
                $query->where(function ($builder) {
                    $builder
                        ->where('boolAktiverKunde', 0)
                        ->orWhereNull('boolAktiverKunde');
                });
            }
        }

        $kunden = $query
            ->orderBy('strName')
            ->paginate(50)
            ->withQueryString();

        $mode = session('frontend_mode', 'classic');
        return view($mode . '.kunden.index', compact('kunden'));
    }

    public function folderPicker(Request $request, int $kunde)
    {
        $kunde = Kunde::findOrFail($kunde);
        $root = '/mnt/kamino-safe/Kunden+Interessenten';
        $relative = trim(str_replace('\\', '/', (string) $request->query('path', '')), '/');
        $segments = array_values(array_filter(explode('/', $relative), fn ($segment) => $segment !== ''));
        foreach ($segments as $segment) {
            abort_if($segment === '..' || str_contains($segment, "\0"), 400, 'Ungültiger Ordnerpfad.');
        }
        $current = $root.($segments ? '/'.implode('/', $segments) : '');
        $folders = collect();
        $available = is_dir($current) && is_readable($current);
        if ($available) {
            $entries = scandir($current) ?: [];
            $folders = collect($entries)
                ->reject(fn ($name) => $name === '.' || $name === '..')
                ->filter(fn ($name) => is_dir($current.'/'.$name))
                ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
                ->values();
        }
        $windowsPath = 'S:\\Kunden+Interessenten'.($segments ? '\\'.implode('\\', $segments) : '');
        $parent = count($segments) > 0 ? implode('/', array_slice($segments, 0, -1)) : null;
        return view('kunden.folder-picker', compact('kunde','folders','available','relative','windowsPath','parent'));
    }

    public function updateFolder(Request $request, int $kunde)
    {
        $kunde = Kunde::findOrFail($kunde);
        $data = $request->validate([
            'strIntranetFolderPath' => ['nullable','string','max:500','regex:/^S:\\\\Kunden\\+Interessenten(?:\\\\.*)?$/i'],
        ]);
        $kunde->strIntranetFolderPath = $data['strIntranetFolderPath'] ?? null;
        $kunde->save();
        return back()->with('status', 'Kundenordner gespeichert.');
    }

    public function exportVcard(int $kunde)
    {
        $kunde = Kunde::findOrFail($kunde);
        $directory = '/mnt/visitenkarten';

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            return back()->with('warning', 'Visitenkarten-Verzeichnis konnte nicht angelegt werden.');
        }

        if (! is_writable($directory)) {
            return back()->with('warning', 'Visitenkarten-Verzeichnis ist derzeit nicht beschreibbar.');
        }

        $escape = static function (?string $value): string {
            $value = trim((string) ($value ?? ''));
            return str_replace(
                ["\\", ";", ",", "\r\n", "\r", "\n"],
                ["\\\\", "\\;", "\\,", "\\n", "\\n", "\\n"],
                $value
            );
        };

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'FN:'.$escape($kunde->strName),
            'N:'.$escape($kunde->strName).';;;;',
        ];

        if ($kunde->boolIstFirma) {
            $lines[] = 'ORG:'.$escape($kunde->strName);
        }

        $lines[] = 'ADR;TYPE=WORK:;;'.$escape($kunde->strStrasse).';'.$escape($kunde->strOrt).';;'.$escape($kunde->strPLZ).';';
        if (filled($kunde->strTelefon)) {
            $lines[] = 'TEL;TYPE=WORK,VOICE:'.$escape($kunde->strTelefon);
        }
        if (filled($kunde->strTelefax)) {
            $lines[] = 'TEL;TYPE=WORK,FAX:'.$escape($kunde->strTelefax);
        }
        if (filled($kunde->strEmail)) {
            $lines[] = 'EMAIL;TYPE=INTERNET,WORK:'.$escape($kunde->strEmail);
        }
        if (filled($kunde->strZuHaenden)) {
            $lines[] = 'X-TOPSNET-ZUHAENDEN:'.$escape($kunde->strZuHaenden);
        }
        $lines[] = 'NOTE:tops.net Kundennummer '.$kunde->intID;
        $lines[] = 'END:VCARD';

        $safeName = Str::slug((string) $kunde->strName, '_');
        if ($safeName === '') {
            $safeName = 'kunde';
        }
        $filename = $kunde->intID.'_'.$safeName.'.vcf';
        $path = $directory.'/'.$filename;

        if (file_put_contents($path, implode("\r\n", $lines)."\r\n", LOCK_EX) === false) {
            return back()->with('warning', 'Visitenkarte konnte nicht gespeichert werden.');
        }

        // Pro Kunde bleibt nur die aktuelle vCard bestehen. So sammeln sich nach
        // Namensänderungen oder erneutem Export keine veralteten Dateien an.
        foreach (glob($directory.'/'.$kunde->intID.'_*.vcf') ?: [] as $oldPath) {
            if ($oldPath !== $path && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $uncPath = '\\\\janus-smb\\Visitenkarten\\'.$filename;

        Log::info('Kunden-Visitenkarte exportiert', [
            'kunde' => $kunde->intID,
            'datei' => $filename,
            'unc' => $uncPath,
        ]);

        return back()
            ->with('success', 'Visitenkarte wurde gespeichert.')
            ->with('vcard_path', $uncPath);
    }

    public function show(int $id)
    {
        $kunde = Kunde::with([
            'ansprechpartner',
            'projekte',
            'zahlungsbedingung',
        ])->findOrFail($id);

        try {
            $branchen = DB::connection('sqlsrv_topsnetdb_safe')
                ->table('tblKundenBranchen as kb')
                ->join('tblBranchen as b', 'b.strCode', '=', 'kb.strBranchenCode')
                ->where('kb.intKundeID', $kunde->intID)
                ->orderBy('b.strBezeichnung')
                ->get(['b.strCode', 'b.strBezeichnung']);
        } catch (QueryException $exception) {
            // Die Kundenseite darf bei einer fehlenden Lookup-Berechtigung nicht komplett ausfallen.
            // Bis SELECT auf tblBranchen freigegeben ist, zeigen wir wenigstens die gespeicherten Codes.
            $branchen = DB::connection('sqlsrv_topsnetdb_safe')
                ->table('tblKundenBranchen')
                ->where('intKundeID', $kunde->intID)
                ->orderBy('strBranchenCode')
                ->get(['strBranchenCode'])
                ->map(fn ($row) => (object) [
                    'strCode' => $row->strBranchenCode,
                    'strBezeichnung' => $row->strBranchenCode.' (Bezeichnung derzeit nicht lesbar)',
                ]);

            Log::warning('Kundenansicht: Branchen-Lookup nicht lesbar', [
                'kunde_id' => $kunde->intID,
                'error' => $exception->getMessage(),
            ]);
        }

        $mode = session('frontend_mode', 'classic');
        return view($mode . '.kunden.show', compact('kunde', 'branchen'));
    }

    public function create(Request $request)
    {
        // Access springt bei "Neuer Kunde" lediglich auf einen leeren Datensatz.
        // Gespeichert wird erst durch "Kunde speichern".
        $kunde = new Kunde([
            'boolAktiverKunde' => 1,
            'boolLastschrift' => 1,
            'rahmenvertragda' => 0,
            'bWEBDNSistErlaubt' => 0,
            'bolwebfreischaltung' => 0,
            'boolInsolventOderBeimRechtsanwalt' => 0,
            'strAngenommenVon' => $this->currentAdIdentity($request),
        ]);

        // Ein noch nicht gespeicherter Kunde hat naturgemaess keine Unterdatensaetze.
        $kunde->setRelation('ansprechpartner', collect());
        $kunde->setRelation('projekte', collect());
        $kunde->setRelation('zahlungsbedingung', null);

        $zahlungsbedingungen = Zahlungsbedingung::orderBy('intID')->get();
        $mode = session('frontend_mode', 'classic');
        return view($mode . '.kunden.create', compact('kunde', 'zahlungsbedingungen'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->customerRules());
        $this->applyCheckboxValues($request, $validated);

        $validated += [
            'strPasswortFuerStatistiken' => '',
            'fOffeneMahngebühren' => 0,
            'intSyncStatus' => 2,
            'rowguid' => (string) Str::uuid(),
            'fJahresUmsatz' => 0,
        ];

        $kunde = Kunde::create($validated);
        $this->ensureStandardRechnungsanschrift($kunde);

        $redirect = redirect()->route('kunden.show', $kunde->intID)
            ->with('success', 'Neuer Kunde wurde angelegt.');

        if (empty($kunde->intZahlungsbedingungID)) {
            $redirect->with('warning', 'Hopla! Da fehlt doch glatt die Zahlungsbedingung!');
        }

        return $redirect;
    }

    public function edit(int $id)
    {
        $kunde = Kunde::with([
            'ansprechpartner',
            'projekte',
            'zahlungsbedingung',
        ])->findOrFail($id);

        $zahlungsbedingungen = Zahlungsbedingung::orderBy('intID')->get();
        $mode = session('frontend_mode', 'classic');
        return view($mode . '.kunden.edit', compact('kunde', 'zahlungsbedingungen'));
    }

    public function update(Request $request, int $id)
    {
        $kunde = Kunde::findOrFail($id);

        $validated = $request->validate($this->customerRules());
        $this->applyCheckboxValues($request, $validated);

        $kunde->fill($validated);
        $kunde->save();
        $this->ensureStandardRechnungsanschrift($kunde);

        $redirect = redirect()->route('kunden.show', $kunde->intID)
            ->with('success', 'Kundendaten wurden gespeichert.');

        if (empty($kunde->intZahlungsbedingungID)) {
            $redirect->with('warning', 'Hopla! Da fehlt doch glatt die Zahlungsbedingung!');
        }

        return $redirect;
    }

    private function ensureStandardRechnungsanschrift(Kunde $kunde): void
    {
        if (Rechnungsanschrift::where('intKID', $kunde->intID)->exists()) {
            return;
        }

        $data = [
            'intKID' => $kunde->intID,
            'strName' => $kunde->strName,
            'strStrasse' => $kunde->strStrasse,
            'strOrt' => $kunde->strOrt,
            'strPLZ' => $kunde->strPLZ,
            'boolErstlastschrift' => 0,
            'boolSEPA' => 0,
            'boolXRechnung' => 0,
            'strLieferantenId' => '',
            'strLeitwegId' => '',
        ];

        // Das Access-Unterformular hat keine feste Sortierung. Bei mehreren
        // Bankverbindungen verwenden wir reproduzierbar den ältesten Datensatz.
        $bankverbindung = Bankverbindung::where('intKID', $kunde->intID)
            ->orderBy('intID')
            ->first();

        if ($bankverbindung && collect([
            $bankverbindung->strInhaber,
            $bankverbindung->strKontoNr,
            $bankverbindung->strBLZ,
            $bankverbindung->strInstitut,
        ])->contains(fn ($value) => trim((string) $value) !== '')) {
            $data += [
                'strInhaber' => $bankverbindung->strInhaber,
                'strKontoNr' => $bankverbindung->strKontoNr,
                'strBLZ' => $bankverbindung->strBLZ,
                'strInstitut' => $bankverbindung->strInstitut,
            ];
        }

        Rechnungsanschrift::create($data);
    }

    private function customerRules(): array
    {
        return [
            'strAnrede' => ['nullable', 'string', 'max:10'],
            'boolIstFirma' => ['nullable', 'boolean'],
            'strName' => ['required', 'string', 'max:100'],
            'strZuHaenden' => ['nullable', 'string', 'max:100'],
            'strStrasse' => ['nullable', 'string', 'max:100'],
            'strOrt' => ['nullable', 'string', 'max:100'],
            'strPLZ' => ['nullable', 'string', 'max:15'],
            'strTelefax' => ['nullable', 'string', 'max:50'],
            'strTelefon' => ['nullable', 'string', 'max:50'],
            'strEmail' => ['nullable', 'string', 'max:255'],
            'datGeburtsDatum' => ['nullable', 'date'],
            'boolLastschrift' => ['nullable', 'boolean'],
            'datKundeSeit' => ['nullable', 'date'],
            'strKuerzel' => ['nullable', 'string', 'max:50'],
            'intZahlungsbedingungID' => ['nullable', 'integer'],
            'strAngenommenVon' => ['nullable', 'string', 'max:255'],
            'strDatevKundenKonto' => ['nullable', 'string', 'max:10'],
            'boolAktiverKunde' => ['nullable', 'boolean'],
            'boolInsolventOderBeimRechtsanwalt' => ['nullable', 'boolean'],
            'strGrundInsolventOderRA' => ['nullable', 'string', 'max:50'],
            'txtInfo' => ['nullable', 'string'],
            'strIntranetFolderPath' => ['nullable', 'string', 'max:500'],
            'boolVertriebsnachfrage' => ['nullable', 'boolean'],
            'txtServiceinfo' => ['nullable', 'string'],
            'rahmenvertragda' => ['nullable', 'boolean'],
            'bWEBDNSistErlaubt' => ['nullable', 'boolean'],
            'bolwebfreischaltung' => ['nullable', 'boolean'],
        ];
    }

    private function currentAdIdentity(Request $request): string
    {
        $principal = trim((string) $request->attributes->get('ad_principal', ''));
        $username = trim((string) $request->attributes->get('ad_username', ''));
        if (str_contains($principal, '\\')) return $principal;
        if ($username === '') return '';
        if (str_contains($principal, '@')) {
            $domain = strtoupper(explode('.', substr(strrchr($principal, '@'), 1))[0] ?? '');
            if ($domain !== '') return $domain.'\\'.$username;
        }
        return $username;
    }

    private function applyCheckboxValues(Request $request, array &$validated): void
    {
        foreach ([
            'boolIstFirma',
            'boolLastschrift',
            'boolAktiverKunde',
            'boolInsolventOderBeimRechtsanwalt',
            'boolVertriebsnachfrage',
            'rahmenvertragda',
            'bWEBDNSistErlaubt',
            'bolwebfreischaltung',
        ] as $field) {
            $validated[$field] = $request->boolean($field) ? 1 : 0;
        }
    }
}

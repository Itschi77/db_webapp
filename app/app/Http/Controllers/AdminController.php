<?php

namespace App\Http\Controllers;

use App\Jobs\RunJanusBackup;
use App\Jobs\RunJanusDatabaseRefresh;
use App\Jobs\RunSqlServerBackup;
use App\Models\AdminBackupRun;
use App\Models\AdminConnectionProfile;
use App\Models\AdminDatabaseRefreshRun;
use App\Services\DatabaseBackendSwitchService;
use App\Services\DatabaseRefreshProgressService;
use App\Services\CutoverWriteLockService;
use App\Services\JanusDbRefreshService;
use App\Services\DunningSystemTestService;
use App\Services\InvoiceEInvoiceSystemTestService;
use App\Services\InvoiceEndToEndTestService;
use App\Services\JanusBackupService;
use App\Services\KerioSentCopyService;
use App\Services\SqlServerBackupService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PDO;
use Throwable;

class AdminController extends Controller
{
    public function index(Request $request, SqlServerBackupService $backupService, InvoiceEndToEndTestService $invoiceEndTestService, InvoiceEInvoiceSystemTestService $einvoiceTestService, DunningSystemTestService $dunningTestService, DatabaseBackendSwitchService $backendSwitchService, JanusDbRefreshService $refreshService, CutoverWriteLockService $writeLockService, JanusBackupService $janusBackupService)
    {
        $request->validate([
            'invoice_endtest' => ['nullable', 'in:1'],
            'endtest_von' => ['nullable', 'date'],
            'endtest_bis' => ['nullable', 'date', 'after_or_equal:endtest_von'],
            'endtest_rechnungsdatum' => ['nullable', 'date'],
            'einvoice_test' => ['nullable', 'in:1'],
            'einvoice_von' => ['nullable', 'date'],
            'einvoice_bis' => ['nullable', 'date', 'after_or_equal:einvoice_von'],
            'einvoice_rechnungsdatum' => ['nullable', 'date'],
            'dunning_test' => ['nullable', 'in:1'],
        ]);
        $previousMonth = CarbonImmutable::today()->subMonthNoOverflow();
        $endtestVon = CarbonImmutable::parse($request->input('endtest_von', $previousMonth->startOfMonth()->toDateString()))->startOfDay();
        $endtestBis = CarbonImmutable::parse($request->input('endtest_bis', $previousMonth->endOfMonth()->toDateString()))->endOfDay();
        $endtestRechnungsdatum = CarbonImmutable::parse($request->input('endtest_rechnungsdatum', $endtestBis->toDateString()))->startOfDay();
        $invoiceEndTest = $request->input('invoice_endtest') === '1'
            ? $invoiceEndTestService->run($endtestVon, $endtestBis, $endtestRechnungsdatum)
            : null;

        $einvoiceVon = CarbonImmutable::parse($request->input('einvoice_von', $previousMonth->startOfMonth()->toDateString()))->startOfDay();
        $einvoiceBis = CarbonImmutable::parse($request->input('einvoice_bis', $previousMonth->endOfMonth()->toDateString()))->endOfDay();
        $einvoiceRechnungsdatum = CarbonImmutable::parse($request->input('einvoice_rechnungsdatum', $einvoiceBis->toDateString()))->startOfDay();
        $einvoiceTest = $request->input('einvoice_test') === '1'
            ? $einvoiceTestService->run($einvoiceVon, $einvoiceBis, $einvoiceRechnungsdatum)
            : null;
        $dunningTest = $request->input('dunning_test') === '1'
            ? $dunningTestService->run()
            : null;

        $vcardPaths = collect(glob('/mnt/visitenkarten/*.vcf') ?: [])
            ->filter(fn ($path) => is_file($path))
            ->sortByDesc(fn ($path) => filemtime($path) ?: 0)
            ->values();

        $vcardCustomerIds = $vcardPaths
            ->map(function ($path) {
                return preg_match('/^(\d+)_/', basename($path), $match) ? (int) $match[1] : null;
            })
            ->filter()
            ->unique()
            ->values();

        $vcardCustomerNames = $vcardCustomerIds->isEmpty()
            ? collect()
            : DB::connection('sqlsrv_topsnetdb_safe')
                ->table('tblKunde')
                ->whereIn('intID', $vcardCustomerIds->all())
                ->pluck('strName', 'intID');

        $vcardFiles = $vcardPaths->map(function ($path) use ($vcardCustomerNames) {
            $filename = basename($path);
            $customerId = preg_match('/^(\d+)_/', $filename, $match) ? (int) $match[1] : null;

            return [
                'name' => $filename,
                'size' => filesize($path) ?: 0,
                'modified' => filemtime($path) ?: 0,
                'customer_id' => $customerId,
                'customer_name' => $customerId ? trim((string) ($vcardCustomerNames[$customerId] ?? '')) : '',
                'unc' => '\\\\janus-smb\\Visitenkarten\\'.$filename,
            ];
        });

        return view('admin.index', [
            'profiles' => AdminConnectionProfile::orderBy('type')->orderBy('name')->get(),
            'logFiles' => collect(glob(storage_path('logs/*.log')) ?: [])
                ->map(fn ($path) => ['name' => basename($path), 'size' => filesize($path), 'modified' => filemtime($path)])
                ->sortByDesc('modified')->values(),
            'backupStatus' => $backupService->status(),
            'recentBackups' => $backupService->recentBackups(),
            'queuedBackups' => DB::table('jobs')->where('queue', 'backups')->count(),
            'invoiceEndTest' => $invoiceEndTest,
            'endtestVon' => $endtestVon->toDateString(),
            'endtestBis' => $endtestBis->toDateString(),
            'endtestRechnungsdatum' => $endtestRechnungsdatum->toDateString(),
            'einvoiceTest' => $einvoiceTest,
            'einvoiceVon' => $einvoiceVon->toDateString(),
            'einvoiceBis' => $einvoiceBis->toDateString(),
            'einvoiceRechnungsdatum' => $einvoiceRechnungsdatum->toDateString(),
            'dunningTest' => $dunningTest,
            'vcardFiles' => $vcardFiles,
            'backendSwitch' => $backendSwitchService->status(),
            'refreshStatus' => $refreshService->status(),
            'refreshRuns' => AdminDatabaseRefreshRun::query()->latest('id')->limit(10)->get(),
            'queuedRefreshes' => DB::table('jobs')->where('queue', 'migrations')->count(),
            'cutoverWriteLock' => $writeLockService->status(),
            'janusBackup' => $janusBackupService->status(),
            'janusBackupRuns' => AdminBackupRun::query()->latest('id')->limit(12)->get(),
        ]);
    }

    public function toggleCutoverWriteLock(Request $request, CutoverWriteLockService $writeLockService)
    {
        $data = $request->validate([
            'enabled' => ['required', 'in:0,1'],
            'confirmation' => ['required', 'string', 'max:40'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $enabled = $data['enabled'] === '1';
        $expected = $enabled ? 'SCHREIBSPERRE' : 'FREIGEBEN';
        if (strtoupper(trim($data['confirmation'])) !== $expected) {
            return redirect()->route('admin.index')->with('error', 'Schreibsperre nicht geändert: Bestätigung muss exakt '.$expected.' lauten.');
        }

        $actor = (string) ($request->attributes->get('ad_username') ?: 'admin');
        $writeLockService->setEnabled($enabled, $actor, $data['reason'] ?? null);

        return redirect()->route('admin.index')->with(
            'status',
            $enabled
                ? 'Cutover-Schreibsperre ist aktiv. Fachliche Änderungen außerhalb des Adminbereichs sind jetzt blockiert.'
                : 'Cutover-Schreibsperre wurde aufgehoben. Fachliche Änderungen sind wieder möglich.'
        );
    }

    public function databaseRefreshProgress(DatabaseRefreshProgressService $progressService)
    {
        return response()->json($progressService->snapshot());
    }

    public function startDatabaseRefresh(Request $request, DatabaseBackendSwitchService $backendSwitchService, JanusDbRefreshService $refreshService)
    {
        $data = $request->validate([
            'scope' => ['required', 'in:all,domains,accountings,topsnetdb_safe'],
            'confirmation' => ['required', 'string', 'max:40'],
        ]);

        if (strtoupper(trim($data['confirmation'])) !== 'REFRESH') {
            return redirect()->route('admin.index')->with('error', 'Datenübernahme nicht gestartet: Bestätigung muss exakt REFRESH lauten.');
        }

        $backends = $backendSwitchService->currentBackends();
        if (collect($backends)->contains(fn (string $backend) => $backend !== 'sqlserver')) {
            return redirect()->route('admin.index')->with('error', 'Datenübernahme gesperrt: JANUS muss für alle drei Fachdatenbanken auf SQL Server laufen.');
        }

        $remote = $refreshService->status();
        if (! $remote['reachable']) {
            return redirect()->route('admin.index')->with('error', 'Datenübernahme nicht gestartet: janus-db ist über den eingeschränkten SSH-Zugang nicht erreichbar.');
        }
        if ($remote['running']) {
            return redirect()->route('admin.index')->with('error', 'Datenübernahme nicht gestartet: Auf janus-db läuft bereits ein Refresh oder pgloader-Prozess.');
        }
        if (AdminDatabaseRefreshRun::query()->whereIn('status', ['queued', 'running'])->exists()) {
            return redirect()->route('admin.index')->with('error', 'Datenübernahme nicht gestartet: In JANUS ist bereits ein Refresh eingeplant oder aktiv.');
        }

        $actor = (string) ($request->attributes->get('ad_username') ?: 'admin');
        $run = AdminDatabaseRefreshRun::create([
            'scope' => $data['scope'],
            'status' => 'queued',
            'actor' => $actor,
            'message' => 'Datenübernahme wurde in die Hintergrundwarteschlange gestellt.',
        ]);

        RunJanusDatabaseRefresh::dispatch($run->id);

        Log::notice('JANUS database refresh queued', [
            'run_id' => $run->id,
            'scope' => $run->scope,
            'actor' => $actor,
        ]);

        return redirect()->route('admin.index')->with('status', 'Datenübernahme CARDEA → janus-db wurde gestartet. Lauf #'.$run->id.'.');
    }

    public function switchDatabaseBackend(Request $request, DatabaseBackendSwitchService $backendSwitchService)
    {
        $data = $request->validate([
            'backend' => ['required', 'in:sqlserver,postgres'],
            'confirmation' => ['required', 'string', 'max:40'],
        ]);

        $expected = $data['backend'] === 'postgres' ? 'POSTGRESQL' : 'SQLSERVER';
        if (strtoupper(trim($data['confirmation'])) !== $expected) {
            return redirect()->route('admin.index')->with('error', 'Umschaltung nicht ausgeführt: Bestätigung muss exakt '.$expected.' lauten.');
        }

        $actor = (string) ($request->attributes->get('ad_username') ?: 'admin');

        try {
            $backendSwitchService->switchAll($data['backend'], $actor);
        } catch (Throwable $e) {
            Log::error('JANUS database backend switch blocked or failed', [
                'target' => $data['backend'],
                'actor' => $actor,
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('admin.index')->with('error', $e->getMessage());
        }

        $label = $data['backend'] === 'postgres' ? 'PostgreSQL' : 'SQL Server';
        return redirect()->route('admin.index')->with('status', 'Alle drei JANUS-Fachdatenbanken wurden auf '.$label.' umgeschaltet.');
    }

    public function deleteVcard(Request $request, string $filename)
    {
        $filename = basename($filename);
        abort_unless((bool) preg_match('/^[A-Za-z0-9._-]+\.vcf$/', $filename), 400, 'Ungültiger Dateiname.');

        $path = '/mnt/visitenkarten/'.$filename;
        if (! is_file($path)) {
            return redirect()->route('admin.index')->with('error', 'Visitenkarte wurde nicht gefunden.');
        }

        if (! @unlink($path)) {
            return redirect()->route('admin.index')->with('error', 'Visitenkarte konnte nicht gelöscht werden.');
        }

        Log::notice('Admin deleted customer vCard', [
            'file' => $filename,
            'actor' => $request->attributes->get('ad_username'),
        ]);

        return redirect()->route('admin.index')->with('status', 'Visitenkarte '.$filename.' wurde gelöscht.');
    }

    public function deleteAllVcards(Request $request)
    {
        $paths = collect(glob('/mnt/visitenkarten/*.vcf') ?: [])->filter(fn ($path) => is_file($path));
        $failed = [];
        $deleted = 0;

        foreach ($paths as $path) {
            if (@unlink($path)) {
                $deleted++;
            } else {
                $failed[] = basename($path);
            }
        }

        Log::notice('Admin deleted customer vCards', [
            'deleted' => $deleted,
            'failed' => $failed,
            'actor' => $request->attributes->get('ad_username'),
        ]);

        if ($failed !== []) {
            return redirect()->route('admin.index')->with(
                'error',
                $deleted.' Visitenkarte(n) gelöscht, '.count($failed).' Datei(en) konnten nicht gelöscht werden.'
            );
        }

        return redirect()->route('admin.index')->with(
            'status',
            $deleted > 0 ? $deleted.' Visitenkarte(n) wurden gelöscht.' : 'Es waren keine Visitenkarten zum Löschen vorhanden.'
        );
    }

    public function backup(Request $request, SqlServerBackupService $backupService)
    {
        $data = $request->validate([
            'database' => ['required', 'in:accountings,domains,topsnetdb_safe,all'],
        ]);
        $actor = (string) ($request->attributes->get('ad_username') ?: 'admin');
        $databases = $data['database'] === 'all'
            ? ['accountings', 'domains', 'topsnetdb_safe']
            : [$data['database']];

        $status = $backupService->status();
        foreach ($databases as $database) {
            $dbStatus = $status['databases'][$database] ?? null;
            if (! $dbStatus || ! ($dbStatus['ready'] ?? false)) {
                return redirect()->route('admin.index')->with(
                    'error',
                    'Backup nicht gestartet: Für '.$database.' sind SQL-Verbindung, Backuprecht oder CARDEA-Zielpfad noch nicht bereit.'
                );
            }
        }
        foreach ($databases as $database) {
            RunSqlServerBackup::dispatch($database, $actor);
        }

        Log::notice('Manual SQL Server backup queued', [
            'databases' => $databases,
            'actor' => $actor,
        ]);

        return redirect()->route('admin.index')->with(
            'status',
            count($databases).' Datenbank-Backup(s) wurden zur Hintergrundverarbeitung eingeplant.'
        );
    }

    public function saveJanusBackupSettings(Request $request, JanusBackupService $service)
    {
        $data = $request->validate([
            'smb_share' => ['required','string','max:255'],
            'db_directory' => ['required','string','max:120','regex:/^[\pL\pN ._\/-]+$/u'],
            'webapp_directory' => ['required','string','max:120','regex:/^[\pL\pN ._\/-]+$/u'],
            'db_enabled' => ['nullable','in:1'],
            'webapp_enabled' => ['nullable','in:1'],
            'db_time' => ['required','date_format:H:i'],
            'webapp_time' => ['required','date_format:H:i'],
            'db_weekdays' => ['required','array','min:1'],
            'db_weekdays.*' => ['integer','between:1,7'],
            'webapp_weekdays' => ['required','array','min:1'],
            'webapp_weekdays.*' => ['integer','between:1,7'],
            'db_retention_days' => ['required','integer','between:1,3650'],
            'webapp_retention_days' => ['required','integer','between:1,3650'],
            'compression' => ['nullable','in:1'],
        ]);

        $share = rtrim(str_replace('\\','/',trim($data['smb_share'])),'/');
        if (! preg_match('#^//[^/]+/[^/]+$#', $share)) {
            return back()->withErrors(['smb_share'=>'Bitte eine SMB-Freigabe wie //alderaan/Backup_Janus oder \\\\alderaan\\Backup_Janus angeben.'])->withInput();
        }

        $settings = $service->settings();
        $settings->update([
            'smb_share' => $share,
            'db_directory' => trim($data['db_directory'],'/'),
            'webapp_directory' => trim($data['webapp_directory'],'/'),
            'db_enabled' => $request->boolean('db_enabled'),
            'webapp_enabled' => $request->boolean('webapp_enabled'),
            'db_time' => $data['db_time'],
            'webapp_time' => $data['webapp_time'],
            'db_weekdays' => array_map('intval',$data['db_weekdays']),
            'webapp_weekdays' => array_map('intval',$data['webapp_weekdays']),
            'db_retention_days' => (int)$data['db_retention_days'],
            'webapp_retention_days' => (int)$data['webapp_retention_days'],
            'compression' => $request->boolean('compression'),
            'updated_by' => (string)($request->attributes->get('ad_username') ?: 'admin'),
        ]);

        return redirect()->route('admin.index')->with('status','JANUS-Backupkonfiguration wurde gespeichert.');
    }

    public function testJanusBackupTarget(JanusBackupService $service)
    {
        try {
            $result = $service->testTarget();
            return redirect()->route('admin.index')->with('status',$result['message']);
        } catch (Throwable $e) {
            return redirect()->route('admin.index')->with('error','Backupziel-Test fehlgeschlagen: '.$e->getMessage());
        }
    }

    public function startJanusBackup(Request $request)
    {
        $data=$request->validate(['type'=>['required','in:db,webapp,all']]);
        $types=$data['type']==='all'?['db','webapp']:[$data['type']];
        $actor=(string)($request->attributes->get('ad_username') ?: 'admin');

        foreach($types as $type){
            if(AdminBackupRun::where('type',$type)->whereIn('status',['queued','running'])->exists()){
                return redirect()->route('admin.index')->with('error','Für '.($type==='db'?'Datenbanken':'Webapp').' läuft bereits eine Sicherung.');
            }
        }

        foreach($types as $type){
            $run=AdminBackupRun::create([
                'type'=>$type,'status'=>'queued','progress'=>0,'phase'=>'Warteschlange',
                'actor'=>$actor,'message'=>'Manuell im Adminbereich gestartet.',
            ]);
            RunJanusBackup::dispatch($run->id);
        }

        return redirect()->route('admin.index')->with('status',count($types).' JANUS-Backup(s) wurden gestartet.');
    }

    public function janusBackupProgress()
    {
        $run=AdminBackupRun::where('status','running')->latest('id')->first()
            ?: AdminBackupRun::where('status','queued')->oldest('id')->first()
            ?: AdminBackupRun::latest('id')->first();

        return response()->json([
            'run'=>$run ? [
                'id'=>$run->id,'type'=>$run->type,'status'=>$run->status,
                'progress'=>(int)$run->progress,'phase'=>$run->phase,'message'=>$run->message,
                'bytes_written'=>(int)$run->bytes_written,'expected_bytes'=>(int)$run->expected_bytes,
                'started_at'=>optional($run->started_at)->toIso8601String(),
                'updated_at'=>optional($run->updated_at)->toIso8601String(),
                'finished_at'=>optional($run->finished_at)->toIso8601String(),
            ] : null,
            'queued'=>DB::table('jobs')->where('queue','backups')->count(),
        ]);
    }

    public function create()
    {
        return view('admin.form', ['profile' => new AdminConnectionProfile()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->attributes->get('ad_username');
        AdminConnectionProfile::create($data);

        return redirect()->route('admin.index')->with('status', 'Verbindung wurde angelegt.');
    }

    public function edit(AdminConnectionProfile $profile)
    {
        return view('admin.form', compact('profile'));
    }

    public function update(Request $request, AdminConnectionProfile $profile)
    {
        $data = $this->validated($request, $profile);
        if (($data['secret'] ?? '') === '') {
            unset($data['secret']);
        }
        $data['updated_by'] = $request->attributes->get('ad_username');
        $data['last_test_at'] = null;
        $data['last_test_status'] = null;
        $data['last_test_message'] = 'Nach der Änderung ist ein neuer Verbindungstest erforderlich.';
        $profile->update($data);

        return redirect()->route('admin.index')->with('status', 'Verbindung wurde aktualisiert.');
    }
    public function updateInvoiceMailTemplate(Request $request)
    {
        $profile = AdminConnectionProfile::where('key', 'smtp.primary')
            ->where('type', 'smtp')
            ->firstOrFail();

        $data = $request->validate([
            'invoice_subject' => ['required', 'string', 'max:500'],
            'invoice_body' => ['required', 'string', 'max:12000'],
            'invoice_signature' => ['nullable', 'string', 'max:6000'],
            'invoice_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120'],
            'invoice_signature_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120'],
            'remove_invoice_logo' => ['nullable', 'boolean'],
            'remove_invoice_signature_image' => ['nullable', 'boolean'],
        ]);

        $options = is_array($profile->options) ? $profile->options : [];
        $options['invoice_subject'] = $data['invoice_subject'];
        $options['invoice_body'] = $data['invoice_body'];
        $options['invoice_signature'] = $data['invoice_signature'] ?? '';

        $imageDirectory = storage_path('app/invoice-mail');
        if (! is_dir($imageDirectory)) {
            mkdir($imageDirectory, 0775, true);
        }

        foreach ([
            'invoice_logo' => ['path' => 'invoice_logo_path', 'name' => 'invoice_logo_name', 'mime' => 'invoice_logo_mime'],
            'invoice_signature_image' => ['path' => 'invoice_signature_image_path', 'name' => 'invoice_signature_image_name', 'mime' => 'invoice_signature_image_mime'],
        ] as $field => $keys) {
            $removeField = $field === 'invoice_logo' ? 'remove_invoice_logo' : 'remove_invoice_signature_image';
            if ($request->boolean($removeField)) {
                $oldRelative = (string) ($options[$keys['path']] ?? '');
                if ($oldRelative !== '') {
                    @unlink(storage_path('app/'.$oldRelative));
                }
                unset($options[$keys['path']], $options[$keys['name']], $options[$keys['mime']]);
            }

            if ($request->hasFile($field)) {
                $file = $request->file($field);
                $oldRelative = (string) ($options[$keys['path']] ?? '');
                if ($oldRelative !== '') {
                    @unlink(storage_path('app/'.$oldRelative));
                }
                $extension = strtolower((string) $file->getClientOriginalExtension());
                $filename = $field.'-'.Str::uuid().'.'.$extension;
                $file->move($imageDirectory, $filename);
                $options[$keys['path']] = 'invoice-mail/'.$filename;
                $options[$keys['name']] = $file->getClientOriginalName();
                $options[$keys['mime']] = $file->getClientMimeType() ?: 'application/octet-stream';
            }
        }

        $profile->update([
            'options' => $options,
            'updated_by' => $request->attributes->get('ad_username'),
        ]);

        return redirect()->to(route('admin.index').'#admin-connections-e-mail-versand')
            ->with('status', 'Vorlage für Rechnungs-E-Mails wurde gespeichert.');
    }

    public function test(Request $request, AdminConnectionProfile $profile)
    {
        [$ok, $message] = $this->testProfile($profile);
        $profile->update([
            'last_test_at' => now(),
            'last_test_status' => $ok ? 'ok' : 'error',
            'last_test_message' => $message,
            'updated_by' => $request->attributes->get('ad_username'),
        ]);

        return redirect()->route('admin.index')->with($ok ? 'status' : 'error', $message);
    }

    public function testMail(Request $request, AdminConnectionProfile $profile)
    {
        abort_unless($profile->type === 'smtp', 404);
        $data = $request->validate(['recipient' => ['required', 'email:rfc', 'max:255']]);

        try {
            $this->configureMailer($profile);
            $sentMessage = null;
            Mail::mailer('smtp')->raw(
                'Dies ist eine Testnachricht der DB-Webapp. Der SMTP-Versand wurde erfolgreich geprüft.',
                function ($message) use ($profile, $data, &$sentMessage) {
                    $message->to($data['recipient'])
                        ->from(
                            (string) ($profile->options['from_address'] ?? $profile->username),
                            (string) ($profile->options['from_name'] ?? 'DB-Webapp')
                        )
                        ->subject('DB-Webapp: SMTP-Test erfolgreich');
                    $sentMessage = $message->getSymfonyMessage();
                }
            );

            try {
                $sentFolder = app(KerioSentCopyService::class)->append($profile, $sentMessage?->toString() ?? '');
            } catch (Throwable $e) {
                throw new \RuntimeException('SMTP-Versand war erfolgreich, aber die IMAP-Kopie in Kerio Gesendet ist fehlgeschlagen: '.$e->getMessage(), previous: $e);
            }

            $message = 'SMTP-Anmeldung, Testversand an '.$data['recipient'].' und IMAP-Kopie nach Kerio '.$sentFolder.' waren erfolgreich.';
            $profile->update([
                'last_test_at' => now(), 'last_test_status' => 'ok', 'last_test_message' => $message,
                'updated_by' => $request->attributes->get('ad_username'),
            ]);
            Log::notice('Admin SMTP test mail sent', [
                'profile' => $profile->key, 'recipient' => $data['recipient'],
                'actor' => $request->attributes->get('ad_username'),
            ]);
            return redirect()->route('admin.index')->with('status', $message);
        } catch (Throwable $e) {
            $message = 'SMTP-Testversand fehlgeschlagen: '.$e->getMessage();
            $profile->update([
                'last_test_at' => now(), 'last_test_status' => 'error', 'last_test_message' => $message,
                'updated_by' => $request->attributes->get('ad_username'),
            ]);
            Log::error('Admin SMTP test mail failed', [
                'profile' => $profile->key, 'recipient' => $data['recipient'],
                'actor' => $request->attributes->get('ad_username'), 'error' => $e->getMessage(),
            ]);
            return redirect()->route('admin.index')->with('error', $message);
        }
    }

    public function log(string $filename)
    {
        abort_unless(preg_match('/^[A-Za-z0-9._-]+\.log$/', $filename), 404);
        $path = storage_path('logs/'.$filename);
        abort_unless(is_file($path), 404);

        $lines = file($path, FILE_IGNORE_NEW_LINES) ?: [];
        return view('admin.log', [
            'filename' => $filename,
            'content' => implode("\n", array_slice($lines, -500)),
        ]);
    }

    private function validated(Request $request, ?AdminConnectionProfile $profile = null): array
    {
        $id = $profile?->id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9._-]+$/', 'unique:admin_connection_profiles,key,'.$id],
            'type' => ['required', 'in:sqlserver,postgres,smtp,filesystem,http'],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'database' => ['nullable', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'secret' => [$profile?->exists ? 'nullable' : 'nullable', 'string', 'max:4000'],
            'options_text' => ['nullable', 'json', 'max:30000'],
            'filesystem_mode' => ['nullable', 'in:read-only,read-write'],
            'unc_root' => ['nullable', 'string', 'max:255'],
            'filename_pattern' => ['nullable', 'string', 'max:255'],
            'smtp_encryption' => ['nullable', 'in:none,starttls,smtps'],
            'smtp_authentication' => ['nullable', 'in:credentials,none'],
            'smtp_from_address' => ['nullable', 'email:rfc', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
            'smtp_invoice_subject' => ['nullable', 'string', 'max:500'],
            'smtp_invoice_body' => ['nullable', 'string', 'max:12000'],
            'smtp_invoice_signature' => ['nullable', 'string', 'max:6000'],
            'active' => ['nullable', 'boolean'],
        ]);
        $optionsText = trim((string) ($data['options_text'] ?? ''));
        $options = $optionsText === '' ? [] : json_decode($optionsText, true, flags: JSON_THROW_ON_ERROR);
        if ($data['type'] === 'filesystem') {
            $options['mode'] = $data['filesystem_mode'] ?? ($options['mode'] ?? 'read-only');
            if (trim((string) ($data['unc_root'] ?? '')) !== '') {
                $options['unc_root'] = trim($data['unc_root']);
            }
            if (trim((string) ($data['filename_pattern'] ?? '')) !== '') {
                $options['filename_pattern'] = trim($data['filename_pattern']);
            }
        }
        if ($data['type'] === 'smtp') {
            $options['encryption'] = $data['smtp_encryption'] ?? ($options['encryption'] ?? 'starttls');
            $options['authentication'] = $data['smtp_authentication'] ?? ($options['authentication'] ?? 'credentials');
            unset($options['auth_mode']);
            $options['from_address'] = trim((string) ($data['smtp_from_address'] ?? ($options['from_address'] ?? '')));
            $options['from_name'] = trim((string) ($data['smtp_from_name'] ?? ($options['from_name'] ?? 'DB-Webapp')));
            $options['invoice_subject'] = (string) ($data['smtp_invoice_subject'] ?? ($options['invoice_subject'] ?? ''));
            $options['invoice_body'] = (string) ($data['smtp_invoice_body'] ?? ($options['invoice_body'] ?? ''));
            $options['invoice_signature'] = (string) ($data['smtp_invoice_signature'] ?? ($options['invoice_signature'] ?? ''));
        }
        unset(
            $data['options_text'], $data['filesystem_mode'], $data['unc_root'], $data['filename_pattern'],
            $data['smtp_encryption'], $data['smtp_authentication'], $data['smtp_from_address'], $data['smtp_from_name'],
            $data['smtp_invoice_subject'], $data['smtp_invoice_body'], $data['smtp_invoice_signature']
        );
        $data['options'] = $options ?: null;
        $data['active'] = $request->boolean('active');

        return $data;
    }
    private function testProfile(AdminConnectionProfile $profile): array
    {
        try {
            return match ($profile->type) {
                'sqlserver' => $this->testPdo(
                    'sqlsrv:Server='.$profile->host.($profile->port ? ','.$profile->port : '').';Database='.$profile->database.';Encrypt=yes;TrustServerCertificate=yes',
                    $profile
                ),
                'postgres' => $this->testPdo(
                    'pgsql:host='.$profile->host.';port='.($profile->port ?: 5432).';dbname='.$profile->database,
                    $profile
                ),
                'smtp' => $this->testSocket($profile),
                'filesystem' => $this->testFilesystem($profile),
                'http' => $this->testHttp($profile),
                default => [false, 'Unbekannter Verbindungstyp.'],
            };
        } catch (Throwable $e) {
            return [false, 'Verbindung fehlgeschlagen: '.$e->getMessage()];
        }
    }

    private function testPdo(string $dsn, AdminConnectionProfile $profile): array
    {
        $pdo = new PDO($dsn, $profile->username, $profile->secret, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->query('SELECT 1');
        return [true, 'Datenbankverbindung erfolgreich getestet.'];
    }

    private function testSocket(AdminConnectionProfile $profile): array
    {
        $encryption = $profile->options['encryption'] ?? (($profile->options['tls'] ?? false) ? 'smtps' : 'none');
        $target = $encryption === 'smtps' ? 'ssl://'.$profile->host : $profile->host;
        $socket = @fsockopen($target, $profile->port ?: 25, $errno, $error, 5);
        if (! $socket) {
            return [false, "SMTP-Verbindung fehlgeschlagen: {$error} ({$errno})."];
        }
        fclose($socket);
        return [true, 'SMTP-Server ist erreichbar. Anmeldung und Versand wurden nicht ausgeführt.'];
    }

    private function configureMailer(AdminConnectionProfile $profile): void
    {
        $encryption = $profile->options['encryption'] ?? 'starttls';
        $authentication = $profile->options['authentication'] ?? 'credentials';
        $fromAddress = trim((string) ($profile->options['from_address'] ?? $profile->username));
        if (! filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Für das SMTP-Profil fehlt eine gültige Absenderadresse.');
        }
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $encryption === 'smtps' ? 'smtps' : null,
            'mail.mailers.smtp.auto_tls' => $encryption !== 'none',
            'mail.mailers.smtp.host' => $profile->host,
            'mail.mailers.smtp.port' => $profile->port ?: ($encryption === 'smtps' ? 465 : 587),
            'mail.mailers.smtp.username' => $authentication === 'none' ? null : $profile->username,
            'mail.mailers.smtp.password' => $authentication === 'none' ? null : $profile->secret,
            'mail.from.address' => $fromAddress,
            'mail.from.name' => (string) ($profile->options['from_name'] ?? 'DB-Webapp'),
        ]);
        app('mail.manager')->purge('smtp');
    }

    private function testFilesystem(AdminConnectionProfile $profile): array
    {
        $path = $profile->host;
        if (! $path || ! str_starts_with($path, '/') || ! is_dir($path)) {
            return [false, 'Das konfigurierte absolute Verzeichnis ist nicht vorhanden.'];
        }
        if (! is_readable($path)) {
            return [false, "Verzeichnis ist nicht lesbar: {$path}"];
        }

        $requiredMode = $profile->options['mode'] ?? 'read-only';
        if ($requiredMode !== 'read-write') {
            return [true, "Read-only-Verzeichnis erfolgreich geprüft: {$path}"];
        }
        if (! is_writable($path)) {
            return [false, "Rechnungsablage ist nicht schreibbar: {$path}"];
        }

        $testFile = rtrim($path, '/').'/.db-webapp-write-test-'.Str::uuid();
        try {
            if (file_put_contents($testFile, 'write-test') === false || file_get_contents($testFile) !== 'write-test') {
                return [false, 'Testdatei konnte nicht verifiziert werden.'];
            }
        } finally {
            if (is_file($testFile)) {
                unlink($testFile);
            }
        }
        return [true, "Schreibtest erfolgreich; Testdatei wurde entfernt: {$path}"];
    }

    private function testHttp(AdminConnectionProfile $profile): array
    {
        $url = $profile->host;
        $response = Http::timeout(5)->withOptions(['verify' => $profile->options['verify_tls'] ?? true])->get($url);
        return [$response->successful(), 'HTTP-Test lieferte Status '.$response->status().'.'];
    }
}

<?php

use App\Jobs\RunJanusBackup;
use App\Models\AdminBackupRun;
use App\Services\InvoiceConsistencyCheckService;
use App\Services\JanusBackupService;
use App\Services\PostgresCompatibilityService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('invoice:check-consistency', function (
    InvoiceConsistencyCheckService $service
) {
    $report = $service->run();

    $this->info(
        'Rechnungsprüfung abgeschlossen: '.count($report['issues']).' Auffälligkeiten.'
    );
})->purpose('Prüft die Rechnungsdaten rein lesend auf aktuelle Inkonsistenzen');

Schedule::command('invoice:check-consistency')
    ->dailyAt('08:00')
    ->timezone('Europe/Berlin')
    ->withoutOverlapping();



Artisan::command('janus:backup-schedule', function (JanusBackupService $service) {
    $settings = $service->settings();
    foreach (['db','webapp'] as $type) {
        if (! $service->due($type, $settings)) continue;
        if (AdminBackupRun::where('type',$type)->whereIn('status',['queued','running'])->exists()) continue;

        $run = AdminBackupRun::create([
            'type'=>$type,
            'status'=>'queued',
            'progress'=>0,
            'phase'=>'Warteschlange',
            'actor'=>'scheduler',
            'message'=>'Automatisch nach Backupzeitplan gestartet.',
        ]);
        RunJanusBackup::dispatch($run->id);
        $this->info('Backup '.$type.' eingeplant, Lauf #'.$run->id);
    }
})->purpose('Plant fällige JANUS PostgreSQL-/Webapp-Sicherungen ein');

Schedule::command('janus:backup-schedule')
    ->everyMinute()
    ->timezone('Europe/Berlin')
    ->withoutOverlapping();

Artisan::command('db:postgres-compat {database?}', function (
    PostgresCompatibilityService $service
) {
    $database = $this->argument('database');
    $result = $service->rebuild($database ?: null);

    foreach ($result as $name => $stats) {
        $this->info(sprintf(
            '%s: %d Compatibility-Views mit %d Spalten neu aufgebaut.',
            $name,
            $stats['views'],
            $stats['columns'],
        ));
    }
})->purpose('Erzeugt die PostgreSQL-Kompatibilitätsviews mit MSSQL-Tabellen- und Spaltennamen neu');

Artisan::command('db:postgres-parity {database?}', function (
    PostgresCompatibilityService $service
) {
    $database = $this->argument('database');
    $result = $service->parity($database ?: null);
    $failed = 0;

    foreach ($result as $name => $tables) {
        $this->newLine();
        $this->info($name);

        foreach ($tables as $table => $counts) {
            $status = $counts['match'] ? 'OK' : 'DIFF';
            $this->line(sprintf(
                '  %-32s MSSQL=%-12d PostgreSQL=%-12d %s',
                $table,
                $counts['mssql'],
                $counts['pgsql'],
                $status,
            ));

            if (! $counts['match']) {
                $failed++;
            }
        }
    }

    if ($failed > 0) {
        $this->error("Paritätsprüfung: {$failed} Abweichung(en).");
        return 1;
    }

    $this->info('Paritätsprüfung: alle geprüften Tabellen stimmen.');
    return 0;
})->purpose('Vergleicht kritische Tabellen read-only zwischen MSSQL und PostgreSQL');

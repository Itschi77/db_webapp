<?php

namespace App\Jobs;

use App\Models\AdminDatabaseRefreshRun;
use App\Services\JanusDbRefreshService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunJanusDatabaseRefresh implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 21600;
    public int $tries = 1;

    public function __construct(public int $runId)
    {
        $this->onConnection('database');
        $this->onQueue('migrations');
    }

    public function handle(JanusDbRefreshService $service): void
    {
        $run = AdminDatabaseRefreshRun::findOrFail($this->runId);
        $run->update([
            'status' => 'running',
            'started_at' => now(),
            'message' => 'Datenübernahme läuft auf janus-db.',
        ]);

        try {
            $result = $service->refresh($run->scope);
            $output = trim($result['stdout']."\n".$result['stderr']);

            if ($result['exit_code'] !== 0) {
                throw new \RuntimeException('Remote-Refresh endete mit Exit-Code '.$result['exit_code'].".\n".$output);
            }

            $compatCode = Artisan::call('db:postgres-compat');
            $compatOutput = trim(Artisan::output());
            if ($compatCode !== 0) {
                throw new \RuntimeException("Refresh erfolgreich, aber Compatibility-Views konnten nicht aufgebaut werden.\n".$compatOutput);
            }

            $parityCode = Artisan::call('db:postgres-parity');
            $parityOutput = trim(Artisan::output());
            if ($parityCode !== 0) {
                throw new \RuntimeException("Refresh erfolgreich, aber Paritätsprüfung fehlgeschlagen.\n".$parityOutput);
            }

            $run->update([
                'status' => 'succeeded',
                'finished_at' => now(),
                'message' => 'Datenübernahme, Compatibility-Views und Paritätsprüfung erfolgreich.',
                'output' => mb_substr($output."\n\n=== POSTGRES COMPAT ===\n".$compatOutput."\n\n=== POSTGRES PARITY ===\n".$parityOutput, -120000),
            ]);

            Log::notice('JANUS database refresh completed', [
                'run_id' => $run->id,
                'scope' => $run->scope,
                'actor' => $run->actor,
            ]);
        } catch (Throwable $e) {
            $run->update([
                'status' => 'failed',
                'finished_at' => now(),
                'message' => mb_substr($e->getMessage(), 0, 2000),
                'output' => mb_substr(($run->output ?? '')."\n".$e->getMessage(), -120000),
            ]);

            Log::error('JANUS database refresh failed', [
                'run_id' => $run->id,
                'scope' => $run->scope,
                'actor' => $run->actor,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}

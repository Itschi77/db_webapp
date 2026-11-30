<?php

namespace App\Jobs;

use App\Models\AdminBackupRun;
use App\Services\JanusBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunJanusBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 21600;
    public int $tries = 1;

    public function __construct(public int $runId)
    {
        $this->onConnection('database');
        $this->onQueue('backups');
    }

    public function handle(JanusBackupService $service): void
    {
        $run = AdminBackupRun::findOrFail($this->runId);
        $service->execute($run);
    }
}

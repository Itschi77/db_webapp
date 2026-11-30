<?php

namespace App\Services;

use App\Models\AdminBackupRun;
use RuntimeException;

class JanusDbBackupRemoteService
{
    private const HOST = '10.79.160.154';
    private const USER = 'janus-backup';
    private const KEY = '/run/janus-ssh/janus_db_backup';
    private const KNOWN_HOSTS = '/run/janus-ssh/known_hosts';

    public function test(string $share, string $directory): array
    {
        return $this->run('test', $share, $directory, null, null, 60);
    }

    public function backup(string $share, string $directory, int $retentionDays, AdminBackupRun $run): array
    {
        return $this->run(
            'run',
            $share,
            $directory,
            $retentionDays,
            function (string $line) use ($run): void {
                if (! str_starts_with($line, 'PROGRESS|')) {
                    return;
                }

                $parts = explode('|', $line, 5);
                if (count($parts) < 5) {
                    return;
                }

                $run->update([
                    'progress' => max(0, min(100, (int) $parts[1])),
                    'phase' => trim($parts[2]),
                    'bytes_written' => max(0, (int) $parts[3]),
                    'expected_bytes' => max(0, (int) $parts[4]),
                    'message' => 'DB-Sicherung läuft direkt auf janus-db.',
                ]);
            },
            21600
        );
    }

    private function run(
        string $action,
        string $share,
        string $directory,
        ?int $retentionDays,
        ?callable $onLine,
        int $timeoutSeconds
    ): array {
        foreach ([self::KEY, self::KNOWN_HOSTS] as $file) {
            if (! is_readable($file)) {
                throw new RuntimeException('SSH-Datei nicht lesbar: '.$file);
            }
        }

        $remote = $action.' '.base64_encode($share).' '.base64_encode($directory);
        if ($retentionDays !== null) {
            $remote .= ' '.$retentionDays;
        }

        $command = [
            '/usr/bin/ssh',
            '-i', self::KEY,
            '-o', 'BatchMode=yes',
            '-o', 'StrictHostKeyChecking=yes',
            '-o', 'UserKnownHostsFile='.self::KNOWN_HOSTS,
            '-o', 'ConnectTimeout=8',
            self::USER.'@'.self::HOST,
            $remote,
        ];

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('SSH-Prozess für DB-Backup konnte nicht gestartet werden.');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $lineBuffer = '';
        $started = microtime(true);
        $status = null;

        try {
            while (true) {
                $out = stream_get_contents($pipes[1]);
                $err = stream_get_contents($pipes[2]);

                if ($out !== false && $out !== '') {
                    $stdout .= $out;
                    $lineBuffer .= $out;

                    while (($pos = strpos($lineBuffer, "\n")) !== false) {
                        $line = trim(substr($lineBuffer, 0, $pos));
                        $lineBuffer = substr($lineBuffer, $pos + 1);
                        if ($line !== '' && $onLine) {
                            $onLine($line);
                        }
                    }
                }

                if ($err !== false && $err !== '') {
                    $stderr .= $err;
                }

                $status = proc_get_status($process);
                if (! $status['running']) {
                    $tail = stream_get_contents($pipes[1]);
                    if ($tail !== false && $tail !== '') {
                        $stdout .= $tail;
                        $lineBuffer .= $tail;
                    }
                    $stderr .= (string) stream_get_contents($pipes[2]);
                    break;
                }

                if ((microtime(true) - $started) > $timeoutSeconds) {
                    proc_terminate($process, 15);
                    usleep(300000);
                    $status = proc_get_status($process);
                    if ($status['running']) {
                        proc_terminate($process, 9);
                    }
                    throw new RuntimeException('DB-Backup auf janus-db überschritt das Zeitlimit von '.$timeoutSeconds.' Sekunden.');
                }

                usleep(250000);
            }
        } finally {
            fclose($pipes[1]);
            fclose($pipes[2]);
        }

        $lineBuffer = trim($lineBuffer);
        if ($lineBuffer !== '' && $onLine) {
            $onLine($lineBuffer);
        }

        $exitCode = proc_close($process);
        if ($exitCode === -1 && is_array($status) && ($status['exitcode'] ?? -1) >= 0) {
            $exitCode = $status['exitcode'];
        }

        if ($exitCode !== 0) {
            $message = trim($stderr ?: $stdout);
            throw new RuntimeException('Remote-DB-Backup fehlgeschlagen: '.($message ?: 'SSH Exit-Code '.$exitCode));
        }

        return [
            'exit_code' => $exitCode,
            'stdout' => trim($stdout),
            'stderr' => trim($stderr),
        ];
    }
}

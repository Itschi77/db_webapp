<?php

namespace App\Services;

use RuntimeException;

class JanusDbRefreshService
{
    private const HOST = '10.79.160.154';
    private const USER = 'janus-refresh';
    private const KEY = '/run/janus-ssh/janus_db_refresh';
    private const KNOWN_HOSTS = '/run/janus-ssh/known_hosts';

    public function status(): array
    {
        try {
            $result = $this->runRemote('status', 15);
            $parts = preg_split('/Neueste Logs:/', $result['stdout'], 2);
            $processSection = $parts[0] ?? '';

            return [
                'reachable' => $result['exit_code'] === 0,
                'running' => preg_match('/\b(refresh-(all|domains|accountings|topsnetdb_safe)|pgloader)\b/', $processSection) === 1,
                'output' => trim($result['stdout']),
                'error' => trim($result['stderr']),
            ];
        } catch (\Throwable $e) {
            return [
                'reachable' => false,
                'running' => false,
                'output' => '',
                'error' => $e->getMessage(),
            ];
        }
    }

    public function latestLog(): string
    {
        $result = $this->runRemote('log', 15);
        if ($result['exit_code'] !== 0) {
            throw new RuntimeException('Refresh-Log konnte nicht gelesen werden: '.trim($result['stderr'] ?: $result['stdout']));
        }

        return trim($result['stdout']);
    }

    public function refresh(string $scope): array
    {
        $actions = [
            'all' => 'refresh-all',
            'domains' => 'refresh-domains',
            'accountings' => 'refresh-accountings',
            'topsnetdb_safe' => 'refresh-tops',
        ];

        if (! isset($actions[$scope])) {
            throw new RuntimeException('Unbekannter Refresh-Bereich.');
        }

        return $this->runRemote($actions[$scope], 21600);
    }

    private function runRemote(string $action, int $timeoutSeconds): array
    {
        foreach ([self::KEY, self::KNOWN_HOSTS] as $file) {
            if (! is_readable($file)) {
                throw new RuntimeException('SSH-Datei nicht lesbar: '.$file);
            }
        }

        $command = [
            '/usr/bin/ssh',
            '-i', self::KEY,
            '-o', 'BatchMode=yes',
            '-o', 'StrictHostKeyChecking=yes',
            '-o', 'UserKnownHostsFile='.self::KNOWN_HOSTS,
            '-o', 'ConnectTimeout=8',
            self::USER.'@'.self::HOST,
            $action,
        ];

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('SSH-Prozess konnte nicht gestartet werden.');
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $started = microtime(true);

        try {
            while (true) {
                $stdout .= stream_get_contents($pipes[1]);
                $stderr .= stream_get_contents($pipes[2]);

                $status = proc_get_status($process);
                if (! $status['running']) {
                    $stdout .= stream_get_contents($pipes[1]);
                    $stderr .= stream_get_contents($pipes[2]);
                    break;
                }

                if ((microtime(true) - $started) > $timeoutSeconds) {
                    proc_terminate($process, 15);
                    usleep(300000);
                    $status = proc_get_status($process);
                    if ($status['running']) {
                        proc_terminate($process, 9);
                    }
                    throw new RuntimeException('SSH-Aktion überschritt das Zeitlimit von '.$timeoutSeconds.' Sekunden.');
                }

                usleep(250000);
            }
        } finally {
            fclose($pipes[1]);
            fclose($pipes[2]);
        }

        $exitCode = proc_close($process);
        if ($exitCode === -1 && isset($status['exitcode']) && $status['exitcode'] >= 0) {
            $exitCode = $status['exitcode'];
        }

        return [
            'exit_code' => $exitCode,
            'stdout' => $stdout,
            'stderr' => $stderr,
        ];
    }
}

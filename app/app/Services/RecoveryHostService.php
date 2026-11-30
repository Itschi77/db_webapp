<?php

namespace App\Services;

use RuntimeException;

class RecoveryHostService
{
    private string $socket;

    public function __construct()
    {
        $this->socket = (string) config('recovery.helper_socket', '/run/janus-recovery/helper.sock');
    }

    public function status(): array
    {
        return $this->request('GET', '/status');
    }

    public function syncKeytab(): array
    {
        return $this->request('POST', '/sync');
    }

    public function reloadNginx(): array
    {
        return $this->request('POST', '/nginx-reload');
    }

    public function testAuthz(string $username): array
    {
        return $this->request('GET', '/authz?user='.rawurlencode($username));
    }

    private function request(string $method, string $path): array
    {
        if (! file_exists($this->socket)) {
            throw new RuntimeException('Recovery-Helper ist nicht erreichbar.');
        }

        $ch = curl_init('http://localhost'.$path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_UNIX_SOCKET_PATH => $this->socket,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);

        $raw = curl_exec($ch);
        if ($raw === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Recovery-Helper konnte nicht angesprochen werden: '.$error);
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $body = substr($raw, $headerSize);
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Recovery-Helper lieferte keine gültige JSON-Antwort.');
        }

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException((string) ($decoded['message'] ?? 'Recovery-Aktion fehlgeschlagen.'));
        }

        return $decoded;
    }
}

<?php

namespace App\Services;

use RuntimeException;

class RecoveryCredentialsService
{
    public function credentials(): array
    {
        $path = (string) config('recovery.credentials_file', '/run/janus-recovery-admin.json');

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Lokale Recovery-Anmeldedaten sind nicht verfügbar.');
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data)
            || trim((string) ($data['username'] ?? '')) === ''
            || trim((string) ($data['password_hash'] ?? '')) === '') {
            throw new RuntimeException('Lokale Recovery-Anmeldedaten sind ungültig.');
        }

        if (str_starts_with((string) $data['password_hash'], '!DISABLED')) {
            throw new RuntimeException('Lokaler Recovery-Zugang wurde noch nicht aktiviert.');
        }

        return [
            'username' => (string) $data['username'],
            'password_hash' => (string) $data['password_hash'],
        ];
    }
}

<?php

namespace App\Services;

use App\Models\AdminConnectionProfile;
use RuntimeException;

class KerioSentCopyService
{
    public function append(AdminConnectionProfile $profile, string $mime): string
    {
        $socket = $this->connect($profile);

        try {
            $this->login($socket, $profile);
            $folder = $this->findSentFolder($socket, $profile);
            $tag = $this->tag();
            $size = strlen($mime);
            fwrite($socket, $tag.' APPEND '.$this->quote($folder).' (\\Seen) {'.$size."}\r\n");

            $continuation = fgets($socket);
            if ($continuation === false || ! str_starts_with($continuation, '+')) {
                throw new RuntimeException('Kerio hat das Speichern im Gesendet-Ordner nicht angenommen.');
            }

            fwrite($socket, $mime."\r\n");
            $response = $this->readTagged($socket, $tag);
            if (! preg_match('/^'.preg_quote($tag, '/').' OK\b/mi', $response)) {
                throw new RuntimeException('Kerio konnte die Nachricht nicht im Gesendet-Ordner speichern.');
            }

            return $folder;
        } finally {
            @fwrite($socket, $this->tag()." LOGOUT\r\n");
            @fclose($socket);
        }
    }

    public function probe(AdminConnectionProfile $profile): array
    {
        $socket = $this->connect($profile);
        try {
            $this->login($socket, $profile);
            return ['folder' => $this->findSentFolder($socket, $profile)];
        } finally {
            @fwrite($socket, $this->tag()." LOGOUT\r\n");
            @fclose($socket);
        }
    }

    private function connect(AdminConnectionProfile $profile)
    {
        $host = trim((string) ($profile->options['imap_host'] ?? $profile->host));
        $port = (int) ($profile->options['imap_port'] ?? 993);
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
                'peer_name' => $host,
            ],
        ]);

        $socket = @stream_socket_client(
            'ssl://'.$host.':'.$port,
            $errno,
            $error,
            8,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (! $socket) {
            throw new RuntimeException('IMAP-Verbindung zu Kerio fehlgeschlagen: '.$error.' ('.$errno.').');
        }

        stream_set_timeout($socket, 10);
        $greeting = fgets($socket);
        if ($greeting === false || ! str_starts_with($greeting, '* OK')) {
            fclose($socket);
            throw new RuntimeException('Kerio hat die IMAP-Verbindung nicht ordnungsgemäß bestätigt.');
        }

        return $socket;
    }

    private function login($socket, AdminConnectionProfile $profile): void
    {
        $tag = $this->tag();
        fwrite(
            $socket,
            $tag.' LOGIN '.$this->quote((string) $profile->username).' '.$this->quote((string) $profile->secret)."\r\n"
        );
        $response = $this->readTagged($socket, $tag);
        if (! preg_match('/^'.preg_quote($tag, '/').' OK\b/mi', $response)) {
            throw new RuntimeException('IMAP-Anmeldung am Kerio-Postfach fehlgeschlagen.');
        }
    }

    private function findSentFolder($socket, AdminConnectionProfile $profile): string
    {
        $configured = trim((string) ($profile->options['imap_sent_folder'] ?? ''));
        if ($configured !== '') {
            return $configured;
        }

        $tag = $this->tag();
        fwrite($socket, $tag." LIST \"\" \"*\"\r\n");
        $response = $this->readTagged($socket, $tag);
        if (! preg_match('/^'.preg_quote($tag, '/').' OK\b/mi', $response)) {
            throw new RuntimeException('Kerio-Ordnerliste konnte nicht gelesen werden.');
        }

        $folders = [];
        foreach (preg_split('/\r?\n/', $response) ?: [] as $line) {
            if (! preg_match('/^\* LIST \(([^)]*)\) \"[^\"]*\" (.+)$/i', trim($line), $match)) {
                continue;
            }

            $flags = $match[1];
            $mailbox = trim($match[2]);
            if (str_starts_with($mailbox, '"') && str_ends_with($mailbox, '"')) {
                $mailbox = stripcslashes(substr($mailbox, 1, -1));
            }
            $folders[] = ['name' => $mailbox, 'flags' => $flags];

            if (stripos($flags, '\\Sent') !== false) {
                return $mailbox;
            }
        }

        foreach (['Sent', 'Sent Items', 'Sent Messages', 'Gesendet', 'Gesendete Objekte'] as $candidate) {
            foreach ($folders as $folder) {
                if (strcasecmp($folder['name'], $candidate) === 0) {
                    return $folder['name'];
                }
            }
        }

        throw new RuntimeException('Kerio-Sent-Ordner konnte nicht automatisch ermittelt werden.');
    }

    private function readTagged($socket, string $tag): string
    {
        $response = '';
        while (($line = fgets($socket)) !== false) {
            $response .= $line;
            if (preg_match('/^'.preg_quote($tag, '/').' (OK|NO|BAD)\b/i', $line)) {
                return $response;
            }
        }

        throw new RuntimeException('IMAP-Antwort von Kerio ist unerwartet abgebrochen.');
    }

    private function quote(string $value): string
    {
        return '"'.addcslashes($value, "\\\"").'"';
    }

    private function tag(): string
    {
        static $counter = 0;
        return 'J'.(++$counter);
    }
}

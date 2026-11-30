<?php

namespace App\Services;

use App\Models\AdminConnectionProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class DunningMailService
{
    public function __construct(private DunningLetterService $letters) {}

    public function send(int $invoiceId, int $stage, ?string $actor = null): array
    {
        if (! in_array($stage, [1, 2, 3, 4], true)) {
            throw new RuntimeException('Ungültige Mahnstufe für den E-Mail-Versand.');
        }

        $row = DB::connection('sqlsrv_accountings')->table('tblRechnung as r')
            ->join('tblAuftrag as a', 'a.intAufNr', '=', 'r.intAufNr')
            ->leftJoin('tblRechnungsanschrift as ra', function ($join) {
                $join->on('ra.intID', '=', 'a.intAnschriftID')
                    ->on('ra.intKID', '=', 'a.intKID');
            })
            ->where('r.intID', $invoiceId)
            ->select([
                'r.intID', 'r.intRechNr', 'r.intAufNr', 'r.intMahnstufe', 'r.boolBezahlt',
                'r.bolRechnungStrittig', 'a.intKID', 'ra.strEmail',
            ])
            ->first();

        if (! $row) {
            throw new RuntimeException('Rechnung nicht gefunden.');
        }
        if ((int) ($row->boolBezahlt ?? 0) !== 0) {
            throw new RuntimeException('Bezahlte Rechnungen können nicht als Mahnung versendet werden.');
        }
        if ((bool) ($row->bolRechnungStrittig ?? false)) {
            throw new RuntimeException('Strittige Rechnungen können nicht als Mahnung versendet werden.');
        }

        $currentStage = (int) ($row->intMahnstufe ?? 0);
        if ($currentStage !== $stage) {
            throw new RuntimeException('Die Mahnung kann erst nach dem Buchen der ausgewählten Mahnstufe versendet werden.');
        }

        $intendedRecipient = trim((string) ($row->strEmail ?? ''));
        $recipientDecision = $this->resolveRecipient($intendedRecipient);
        $recipient = $recipientDecision['recipient'];
        $externalEnabled = $recipientDecision['externalDelivery'];
        $forcedRecipient = $recipientDecision['forcedRecipient'];

        $profile = AdminConnectionProfile::where('key', 'smtp.primary')
            ->where('type', 'smtp')
            ->where('active', true)
            ->where('last_test_status', 'ok')
            ->first();

        if (! $profile) {
            throw new RuntimeException('SMTP-Profil smtp.primary ist nicht aktiv oder nicht erfolgreich getestet.');
        }

        $pdf = $this->letters->render($invoiceId, $stage, 0, false);
        $filename = 'Mahnung-Rechnung-'.$row->intRechNr.'-Stufe-'.$stage.'.pdf';
        $subject = ($externalEnabled ? '' : '[TEST – NICHT EXTERN] ')
            .'Mahnung zur Rechnung '.$row->intRechNr;

        $body = "Mahnung zur Rechnung {$row->intRechNr}\n\n".
            ($externalEnabled
                ? "Im Anhang finden Sie das Mahnschreiben zu Ihrer Rechnung.\n"
                : "Interner Testversand. Diese Nachricht wurde absichtlich NICHT an den Kunden gesendet.\n".
                  "Eigentlich hinterlegte Empfängeradresse: ".($intendedRecipient !== '' ? $intendedRecipient : '(keine)')."\n").
            "\nMahnstufe: {$stage}\n".
            "Auftrag: {$row->intAufNr}\n".
            "Kunde: {$row->intKID}\n";

        Mail::mailer('smtp')->raw($body, function ($message) use (
            $recipient, $profile, $subject, $pdf, $filename
        ) {
            $message->to($recipient)
                ->from(
                    (string) ($profile->options['from_address'] ?? $profile->username),
                    (string) ($profile->options['from_name'] ?? 'DB-Webapp')
                )
                ->subject($subject)
                ->attachData($pdf, $filename, ['mime' => 'application/pdf']);
        });

        Log::notice('Dunning mail sent', [
            'invoice_id' => $invoiceId,
            'invoice_number' => (int) $row->intRechNr,
            'order_number' => (int) $row->intAufNr,
            'customer_id' => (int) $row->intKID,
            'stage' => $stage,
            'recipient' => $recipient,
            'intended_recipient' => $intendedRecipient,
            'external_delivery_enabled' => $externalEnabled,
            'forced_recipient' => $forcedRecipient,
            'attachment' => $filename,
            'actor' => $actor,
        ]);

        return [
            'invoiceId' => $invoiceId,
            'invoiceNumber' => (int) $row->intRechNr,
            'stage' => $stage,
            'recipient' => $recipient,
            'intendedRecipient' => $intendedRecipient,
            'externalDelivery' => $externalEnabled,
            'attachment' => $filename,
        ];
    }

    public function resolveRecipient(string $intendedRecipient): array
    {
        $intendedRecipient = trim($intendedRecipient);
        $externalEnabled = (bool) config('dunning.mail.external_delivery_enabled', false);
        $forcedRecipient = trim((string) config('dunning.mail.force_recipient', ''));

        if (! $externalEnabled) {
            if (! filter_var($forcedRecipient, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Externer Mahnungsversand ist gesperrt, aber kein gültiger interner Testempfänger ist konfiguriert.');
            }
            $recipient = $forcedRecipient;
        } else {
            if (! filter_var($intendedRecipient, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Die Rechnungsanschrift enthält keine gültige E-Mail-Adresse.');
            }
            $recipient = $intendedRecipient;
        }

        return [
            'recipient' => $recipient,
            'intendedRecipient' => $intendedRecipient,
            'externalDelivery' => $externalEnabled,
            'forcedRecipient' => $forcedRecipient,
        ];
    }
}

<?php

namespace App\Services;

use App\Models\AdminConnectionProfile;
use App\Models\AdminInvoiceMailLog;
use App\Support\LegacyDbDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class InvoiceMailService
{
    public function __construct(private KerioSentCopyService $sentCopy) {}

    public function send(int $invoiceNumber, ?string $actor = null): array
    {
        $invoice = DB::connection('sqlsrv_accountings')
            ->table('tblRechnung')
            ->where('intRechNr', $invoiceNumber)
            ->first();

        if (! $invoice) {
            throw new RuntimeException('Rechnung nicht gefunden.');
        }

        $order = DB::connection('sqlsrv_accountings')
            ->table('tblAuftrag')
            ->where('intAufNr', $invoice->intAufNr)
            ->first();

        $address = $order
            ? DB::connection('sqlsrv_accountings')
                ->table('tblRechnungsanschrift')
                ->where('intID', $order->intAnschriftID)
                ->first()
            : null;

        $payment = ($order && ! empty($order->intZahlungsbedingungID))
            ? DB::connection('sqlsrv_accountings')
                ->table('tblZahlungsbedingung')
                ->where('intID', $order->intZahlungsbedingungID)
                ->first(['boolIstBankeinzug'])
            : null;

        $customer = ($order && ! empty($order->intKID))
            ? DB::connection('sqlsrv_topsnetdb_safe')
                ->table('tblKunde')
                ->where('intID', $order->intKID)
                ->first(['intID', 'strName'])
            : null;

        $intendedRecipient = trim((string) ($address->strEmail ?? ''));
        $intendedRecipients = $this->emailRecipients($intendedRecipient);
        $externalEnabled = (bool) config('invoicing.mail.external_delivery_enabled', false);
        $forcedRecipient = trim((string) config('invoicing.mail.force_recipient', ''));

        if (! $externalEnabled) {
            if (! filter_var($forcedRecipient, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Externer Rechnungsversand ist gesperrt, aber kein gültiger interner Testempfänger ist konfiguriert.');
            }
            $recipientList = [$forcedRecipient];
        } else {
            if ($intendedRecipients === [] || collect($intendedRecipients)->contains(fn ($recipient) => ! filter_var($recipient, FILTER_VALIDATE_EMAIL))) {
                throw new RuntimeException('Die Rechnungsanschrift enthält keine gültige E-Mail-Adresse bzw. Empfängerliste.');
            }
            $recipientList = $intendedRecipients;
        }
        $recipient = implode('; ', $recipientList);

        $date = LegacyDbDate::parse($invoice->datRechnungsDatum);
        $relativePdf = $date->format('Y').'/'.$invoiceNumber.'.pdf';
        if (! Storage::disk('rechnungen')->exists($relativePdf)) {
            throw new RuntimeException('Rechnungs-PDF nicht gefunden: '.$relativePdf);
        }

        $pdf = Storage::disk('rechnungen')->get($relativePdf);
        $relativeXml = $date->format('Y').'/'.$invoiceNumber.'.xrechnung.xml';
        $xml = Storage::disk('rechnungen')->exists($relativeXml)
            ? Storage::disk('rechnungen')->get($relativeXml)
            : null;

        $profile = AdminConnectionProfile::where('key', 'smtp.primary')
            ->where('type', 'smtp')
            ->where('active', true)
            ->where('last_test_status', 'ok')
            ->first();

        if (! $profile) {
            throw new RuntimeException('SMTP-Profil smtp.primary ist nicht aktiv oder nicht erfolgreich getestet.');
        }

        $paymentLine = $this->paymentLine($invoice, $payment);
        $dueDate = ! empty($invoice->datFaelligkeitsDatum)
            ? LegacyDbDate::parse($invoice->datFaelligkeitsDatum)->format('d.m.Y')
            : '';
        $signatureTemplate = trim((string) ($profile->options['invoice_signature'] ?? ''));
        if ($signatureTemplate === '') {
            $signatureTemplate = "Mit freundlichen Grüßen\n\ntops.net GmbH & Co. KG\nRechnungswesen";
        }

        $placeholders = [
            '{RECHNUNGSNUMMER}' => (string) $invoiceNumber,
            '{RECHNUNGSDATUM}' => $date->format('d.m.Y'),
            '{AUFTRAGSNUMMER}' => (string) $invoice->intAufNr,
            '{KUNDENNUMMER}' => (string) ($order->intKID ?? ''),
            '{KUNDENNAME}' => trim((string) ($customer->strName ?? $address->strName ?? '')),
            '{BETRAG}' => number_format((float) ($invoice->fRechnungsbetrag ?? 0), 2, ',', '.').' €',
            '{FAELLIGKEIT}' => $dueDate,
            '{ZAHLUNGSWEISE}' => $paymentLine,
            '{SIGNATUR}' => $signatureTemplate,
        ];

        $subjectTemplate = trim((string) ($profile->options['invoice_subject'] ?? ''));
        if ($subjectTemplate === '') {
            $subjectTemplate = 'Ihre Rechnung {RECHNUNGSNUMMER} vom {RECHNUNGSDATUM} der tops.net GmbH & Co. KG';
        }
        $subject = strtr($subjectTemplate, $placeholders);
        if (! $externalEnabled) {
            $subject = '[TEST – NICHT EXTERN] '.$subject;
        }

        $bodyTemplate = trim((string) ($profile->options['invoice_body'] ?? ''));
        if ($bodyTemplate === '') {
            $bodyTemplate = "Sehr geehrte Damen und Herren,\n\nanbei erhalten Sie unsere Rechnung {RECHNUNGSNUMMER} vom {RECHNUNGSDATUM} über {BETRAG}.\n\n{ZAHLUNGSWEISE}\n\nBei Fragen zu dieser Rechnung wenden Sie sich bitte an buchhaltung@tops.net.\n\n{SIGNATUR}";
        }
        $bodyText = strtr($bodyTemplate, $placeholders);

        $sentMessage = null;
        Mail::mailer('smtp')->raw('', function ($message) use (
            $recipientList, $profile, $subject, $pdf, $invoiceNumber, $xml,
            $bodyText, $externalEnabled, $intendedRecipient, &$sentMessage
        ) {
            $inline = [];
            foreach ([
                '{LOGO}' => ['path' => 'invoice_logo_path', 'name' => 'invoice_logo_name'],
                '{SIGNATURBILD}' => ['path' => 'invoice_signature_image_path', 'name' => 'invoice_signature_image_name'],
            ] as $placeholder => $keys) {
                $relative = trim((string) ($profile->options[$keys['path']] ?? ''));
                if ($relative === '') {
                    $inline[$placeholder] = '';
                    continue;
                }
                $path = storage_path('app/'.$relative);
                if (! is_file($path)) {
                    $inline[$placeholder] = '';
                    continue;
                }
                $cid = $message->embed($path);
                $alt = htmlspecialchars((string) ($profile->options[$keys['name']] ?? 'Signaturbild'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $inline[$placeholder] = '<img src="'.$cid.'" alt="'.$alt.'" style="max-width:520px;height:auto;display:block;border:0">';
            }

            $body = $this->mailHtmlFromTemplate(
                $bodyText,
                $externalEnabled,
                $intendedRecipient,
                $inline,
            );

            $message->html($body)
                ->to($recipientList)
                ->from(
                    (string) ($profile->options['from_address'] ?? $profile->username),
                    (string) ($profile->options['from_name'] ?? 'DB-Webapp')
                )
                ->subject($subject)
                ->attachData($pdf, $invoiceNumber.'.pdf', ['mime' => 'application/pdf']);

            if ($xml !== null) {
                $message->attachData(
                    $xml,
                    $invoiceNumber.'.xrechnung.xml',
                    ['mime' => 'application/xml']
                );
            }

            $sentMessage = $message->getSymfonyMessage();
        });

        $sentCopyFolder = null;
        $sentCopyWarning = null;
        try {
            if ($sentMessage) {
                $sentCopyFolder = $this->sentCopy->append($profile, $sentMessage->toString());
            }
        } catch (\Throwable $e) {
            $sentCopyWarning = 'Die Rechnung wurde versendet, konnte aber nicht im Kerio-Ordner Gesendet gespeichert werden.';
            Log::warning('Invoice mail sent copy failed after successful send', [
                'invoice_number' => $invoiceNumber,
                'error' => $e->getMessage(),
            ]);
        }

        $fromAddress = (string) ($profile->options['from_address'] ?? $profile->username);
        $fromName = (string) ($profile->options['from_name'] ?? 'DB-Webapp');

        Log::notice('Invoice mail sent', [
            'invoice_number' => $invoiceNumber,
            'order_number' => (int) $invoice->intAufNr,
            'from_address' => $fromAddress,
            'from_name' => $fromName,
            'recipient' => $recipient,
            'intended_recipient' => $intendedRecipient,
            'external_delivery_enabled' => $externalEnabled,
            'forced_recipient' => $forcedRecipient,
            'pdf' => $relativePdf,
            'xml' => $xml !== null ? $relativeXml : null,
            'actor' => $actor,
        ]);

        try {
            AdminInvoiceMailLog::create([
                'invoice_number' => $invoiceNumber,
                'order_number' => (int) $invoice->intAufNr,
                'from_address' => $fromAddress,
                'from_name' => $fromName,
                'recipient' => $recipient,
                'intended_recipient' => $intendedRecipient,
                'external_delivery_enabled' => $externalEnabled,
                'actor' => $actor,
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Der Versand ist zu diesem Zeitpunkt bereits erfolgt. Ein Fehler im
            // Audit-Log darf deshalb keinen vermeintlichen Versandfehler auslösen,
            // der zu einem unbeabsichtigten Doppelversand führen könnte.
            Log::error('Invoice mail audit log failed after successful send', [
                'invoice_number' => $invoiceNumber,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'invoiceNumber' => $invoiceNumber,
            'recipient' => $recipient,
            'intendedRecipient' => $intendedRecipient,
            'externalDelivery' => $externalEnabled,
            'pdf' => $relativePdf,
            'xml' => $xml !== null ? $relativeXml : null,
            'sentCopyFolder' => $sentCopyFolder,
            'sentCopyWarning' => $sentCopyWarning,
        ];
    }

    private function emailRecipients(string $value): array
    {
        if (trim($value) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/[;,]+/', $value) ?: []),
            static fn (string $recipient): bool => $recipient !== '',
        ));
    }

    private function paymentLine(object $invoice, ?object $payment): string
    {
        $gross = (float) ($invoice->fRechnungsbetrag ?? 0);

        if (abs($gross) < 0.005) {
            return 'Nullrechnungen werden in der Regel nur zu Ihrer Information erstellt.';
        }

        if ((bool) ($payment->boolIstBankeinzug ?? false)) {
            return 'Der Rechnungsbetrag wird zur Fälligkeit von Ihrem Konto abgebucht.';
        }

        $due = ! empty($invoice->datFaelligkeitsDatum)
            ? LegacyDbDate::parse($invoice->datFaelligkeitsDatum)->format('d.m.Y')
            : null;

        return $due
            ? 'Gewählte Zahlweise: Überweisung (bis '.$due.')'
            : 'Gewählte Zahlweise: Überweisung';
    }

    private function mailHtmlFromTemplate(
        string $text,
        bool $externalEnabled,
        string $intendedRecipient,
        array $inlineImages = [],
    ): string {
        $esc = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $testNote = '';
        if (! $externalEnabled) {
            $target = $intendedRecipient !== '' ? $intendedRecipient : '(keine)';
            $testNote = '<p style="margin:0 0 12px;color:#b42318"><strong>Interner Testversand.</strong> '.
                'Diese Nachricht wurde absichtlich nicht an den Kunden gesendet.<br>'.
                'Eigentlich hinterlegte Empfängeradresse: '.$esc($target).'</p>';
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", trim($text));
        $paragraphs = preg_split('/\n{2,}/u', $normalized) ?: [];
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $lines = explode("\n", $paragraph);
            $renderedLines = [];
            foreach ($lines as $line) {
                $rendered = $esc($line);
                if ($inlineImages !== []) {
                    $rendered = strtr($rendered, $inlineImages);
                }
                $renderedLines[] = $rendered;
            }
            $html .= '<p style="margin:0 0 12px">'.implode('<br>', $renderedLines).'</p>';
        }

        return '<div style="font-family:Segoe UI,Arial,sans-serif;font-size:10pt;line-height:1.45">'.
            $testNote.$html.'</div>';
    }

}

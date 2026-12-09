<?php

namespace Tests\Unit;

use App\Services\InvoiceMailService;
use App\Services\KerioSentCopyService;
use App\Services\InvoiceWordTemplateService;
use Carbon\CarbonImmutable;
use Tests\TestCase;
use ReflectionMethod;

class InvoiceLegacyUpdateParityTest extends TestCase
{
    public function test_null_invoice_mail_text_matches_updated_legacy_tool(): void
    {
        $service = new InvoiceMailService(new KerioSentCopyService());
        $invoice = (object) [
            'fRechnungsbetrag' => 0,
            'datFaelligkeitsDatum' => '2026-12-15 00:00:00',
        ];

        $this->assertSame(
            'Nullrechnungen werden in der Regel nur zu Ihrer Information erstellt.',
            $this->invoke($service, 'paymentLine', [$invoice, (object) ['boolIstBankeinzug' => 0]])
        );
    }

    public function test_direct_debit_and_transfer_mail_texts_match_updated_legacy_tool(): void
    {
        $service = new InvoiceMailService(new KerioSentCopyService());
        $invoice = (object) [
            'fRechnungsbetrag' => 119.00,
            'datFaelligkeitsDatum' => '2026-12-15 00:00:00',
        ];

        $this->assertSame(
            'Der Rechnungsbetrag wird zur Fälligkeit von Ihrem Konto abgebucht.',
            $this->invoke($service, 'paymentLine', [$invoice, (object) ['boolIstBankeinzug' => 1]])
        );

        $this->assertSame(
            'Gewählte Zahlweise: Überweisung (bis 15.12.2026)',
            $this->invoke($service, 'paymentLine', [$invoice, (object) ['boolIstBankeinzug' => 0]])
        );
    }

    public function test_mail_html_uses_ten_point_segoe_ui_and_updated_wording(): void
    {
        $service = new InvoiceMailService(new KerioSentCopyService());
        $text = "Sehr geehrte Damen und Herren,\n\n".
            "diese E-Mail enthält die aktuelle tops.net Rechnung 2026009999 vom 23.11.2026.\n\n".
            "Nullrechnungen werden in der Regel nur zu Ihrer Information erstellt.";

        $html = $this->invoke($service, 'mailHtmlFromTemplate', [
            $text,
            true,
            'kunde@example.test',
            [],
        ]);

        $this->assertStringContainsString('font-size:10pt', $html);
        $this->assertStringContainsString('font-family:Segoe UI', $html);
        $this->assertStringContainsString('diese E-Mail enthält die aktuelle tops.net Rechnung 2026009999 vom 23.11.2026.', $html);
        $this->assertStringContainsString('Nullrechnungen werden in der Regel nur zu Ihrer Information erstellt.', $html);
    }

    public function test_invoice_recipient_name_normalizes_crlf_tabs_and_attention(): void
    {
        $service = new InvoiceWordTemplateService();
        $address = (object) [
            'strName' => "Firma GmbH\r\nAbteilung\tNord",
            'strZuHaenden' => "  Frau   Beispiel  ",
        ];

        $this->assertSame(
            "Firma GmbH\nAbteilungNord\nFrau Beispiel",
            $this->invoke($service, 'recipientName', [$address])
        );
    }

    private function invoke(object $service, string $method, array $arguments): mixed
    {
        $reflection = new ReflectionMethod($service, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($service, $arguments);
    }
}

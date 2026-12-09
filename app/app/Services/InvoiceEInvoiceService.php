<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\ZugferdDocumentPdfMerger;
use horstoeko\zugferd\ZugferdDocumentPdfReader;
use horstoeko\zugferd\ZugferdDocumentValidator;
use horstoeko\zugferd\ZugferdProfiles;
use horstoeko\zugferd\ZugferdXsdValidator;
use RuntimeException;

class InvoiceEInvoiceService
{
    public function __construct(
        private InvoiceXRechnungValidatorService $xrechnungValidator,
        private InvoicePdfAValidatorService $pdfAValidator,
    ) {}

    public const FORMAT_XRECHNUNG = 'xrechnung';
    public const FORMAT_ZUGFERD = 'zugferd';

    public function readiness(array $document, string $format): array
    {
        $run = $document['testRun'];
        $order = $document['order'];
        $address = $run['address'];
        $issues = collect();

        if (!in_array($format, [self::FORMAT_XRECHNUNG, self::FORMAT_ZUGFERD], true)) {
            $issues->push('Unbekanntes E-Rechnungsformat.');
        }
        if (($run['status'] ?? null) !== 'ready') {
            $issues->push('Der Auftrag ist im Rechnungstestlauf nicht freigegeben.');
        }
        $rows = $run['documentRows'] ?? collect();
        $payableRows = $rows->filter(fn ($row) => abs((float) $row->net) > 0.00001);
        $isCreditNote = (float) ($run['net'] ?? 0) < -0.00001;
        if ($payableRows->isEmpty()) {
            $issues->push('Eine E-Rechnung benötigt mindestens eine abrechenbare Position.');
        }
        if ($isCreditNote) {
            if ($payableRows->contains(fn ($row) => (float) $row->net > 0)) {
                $issues->push('Gemischte positive und negative Positionen bei negativem Gesamtnetto sind noch nicht als EN16931-Credit-Note modelliert.');
            }
            if ($payableRows->contains(fn ($row) => (string) ($row->kind ?? '') === 'Rabatt')) {
                $issues->push('Credit Note mit zusätzlicher Rabattzeile wird noch nicht automatisch modelliert.');
            }
        } elseif ($payableRows->filter(fn ($row) => (float) $row->net > 0)->isEmpty()) {
            $issues->push('Eine E-Rechnung mit Rabatt benötigt mindestens eine positive Rechnungsposition.');
        }
        foreach ($payableRows as $row) {
            if (!$isCreditNote && (float) $row->net < 0 && (string) ($row->kind ?? '') !== 'Rabatt') {
                $issues->push('Negative Dokumentzeile ist kein eindeutig modellierter Rabatt und bleibt für E-Rechnung blockiert: Position #'.$row->positionId.' ('.((string) ($row->kind ?? 'unbekannt')).').');
            }
            $taxRate = (float) $row->taxRate;
            if ($taxRate < 0) {
                $issues->push('Position #'.$row->positionId.' hat einen ungültigen negativen USt.-Satz.');
            } elseif (abs($taxRate) < 0.00001 && $this->taxTreatment($row) === null) {
                $issues->push('Position #'.$row->positionId.' hat 0 % USt., aber keinen eindeutig erkennbaren Steuerbefreiungs-/Reverse-Charge-Grund im Positionstext.');
            }
        }
        if (!$address) {
            $issues->push('Rechnungsanschrift fehlt.');
        } else {
            if (trim((string) ($address->strEmail ?? '')) === '') {
                $issues->push('Elektronische Empfängeradresse fehlt.');
            }
            if ($format === self::FORMAT_XRECHNUNG) {
                $leitwegId = trim((string) ($address->strLeitwegId ?? ''));
                $buyerReference = trim((string) ($address->strKundenreferenz ?? ''));
                if ($leitwegId === '' && $buyerReference === '') {
                    $issues->push('Käuferreferenz (BT-10) fehlt für XRechnung. Bitte Leitweg-ID oder Käuferreferenz in der Rechnungsanschrift hinterlegen.');
                }
            }
            if (($run['fulfillment']['bankDebit'] ?? false) && trim((string) ($address->strIBAN ?? '')) === '') {
                $issues->push('IBAN des Zahlers fehlt für den Lastschrifteinzug.');
            }
            if ($format === self::FORMAT_XRECHNUNG && ($run['fulfillment']['bankDebit'] ?? false)) {
                $mandateId = trim((string) ($order->intKID ?? ''));
                $creditorId = trim((string) config('invoicing.einvoice.creditor_id'));
                if ($mandateId === '') {
                    $issues->push('Mandatsreferenz fehlt für XRechnung mit Lastschrift.');
                }
                if ($creditorId === '') {
                    $issues->push('Gläubiger-ID fehlt für XRechnung mit Lastschrift.');
                }
            }
        }

        return [
            'ready' => $issues->isEmpty(),
            'issues' => $issues,
            'format' => $format,
            'version' => $format === self::FORMAT_XRECHNUNG
                ? config('invoicing.einvoice.xrechnung_version')
                : config('invoicing.einvoice.zugferd_version'),
        ];
    }

    public function buildXml(
        array $document,
        int $invoiceNumber,
        CarbonImmutable $from,
        CarbonImmutable $to,
        string $format,
        ?string $buyerReferenceSource = null,
    ): array {
        $readiness = $this->readiness($document, $format);
        if (!$readiness['ready']) {
            throw new RuntimeException($readiness['issues']->implode(' '));
        }

        $profile = $format === self::FORMAT_XRECHNUNG
            ? ZugferdProfiles::PROFILE_XRECHNUNG_3
            : ZugferdProfiles::PROFILE_EN16931;

        $builder = ZugferdDocumentBuilder::createNew($profile);
        $this->fillDocument($builder, $document, $invoiceNumber, $from, $to, $format, $buyerReferenceSource);
        $xml = $builder->getContent();
        $validation = $this->validateBuilder($builder);
        if ($format === self::FORMAT_XRECHNUNG) {
            $validation['kosit'] = $this->xrechnungValidator->validate($xml);
        }

        return [
            'xml' => $xml,
            'builder' => $builder,
            'format' => $format,
            'version' => $readiness['version'],
            'validation' => $validation,
        ];
    }

    public function mergeZugferdPdf(string $pdf, string $xml): string
    {
        $merger = new ZugferdDocumentPdfMerger($xml, $pdf);
        $merger->setPdfAConformanceLevelToUnicode();
        $merger->setAttachmentRelationshipTypeToAlternative();
        $merger->generateDocument();
        $merged = $merger->downloadString();
        $embeddedXml = ZugferdDocumentPdfReader::getXmlFromContent($merged);
        if (!hash_equals(hash('sha256', $xml), hash('sha256', $embeddedXml))) {
            throw new RuntimeException('Das eingebettete ZUGFeRD-XML stimmt nicht mit den validierten Rechnungsdaten überein.');
        }
        return $merged;
    }

    private function resolveXRechnungBuyerReference(object $address, ?string $source): string
    {
        $leitwegId = trim((string) ($address->strLeitwegId ?? ''));
        $buyerReference = trim((string) ($address->strKundenreferenz ?? ''));

        if ($source === 'leitweg') {
            if ($leitwegId === '') {
                throw new RuntimeException('Als Käuferreferenz wurde Leitweg-ID gewählt, aber keine Leitweg-ID ist hinterlegt.');
            }
            return $leitwegId;
        }

        if ($source === 'bt10') {
            if ($buyerReference === '') {
                throw new RuntimeException('Als Käuferreferenz wurde BT-10 gewählt, aber keine Käuferreferenz ist hinterlegt.');
            }
            return $buyerReference;
        }

        if ($source !== null && $source !== '') {
            throw new RuntimeException('Unbekannte Auswahl für die XRechnungs-Käuferreferenz.');
        }

        // Für Vorschau/Validierung ist bei nur einem vorhandenen Wert keine Auswahl nötig.
        // Sind beide vorhanden, erzwingt der produktive Schreibpfad vorab eine Benutzerwahl.
        return $leitwegId !== '' ? $leitwegId : $buyerReference;
    }

    public function validateZugferdPdf(string $pdf): array
    {
        return $this->pdfAValidator->validate($pdf);
    }

    private function fillDocument(
        ZugferdDocumentBuilder $builder,
        array $document,
        int $invoiceNumber,
        CarbonImmutable $from,
        CarbonImmutable $to,
        string $format,
        ?string $buyerReferenceSource = null,
    ): void {
        $run = $document['testRun'];
        $order = $document['order'];
        $address = $run['address'];
        $seller = config('invoicing.einvoice');

        $isCreditNote = (float) ($run['net'] ?? 0) < -0.00001;
        $builder->setDocumentInformation(
            (string) $invoiceNumber,
            $isCreditNote ? '381' : '380',
            $run['invoiceDate'],
            'EUR',
            $isCreditNote ? 'Storno/Teilstorno' : 'Rechnung'
        );
        $builder->setDocumentBillingPeriod($from, $to, 'Leistungszeitraum');

        if (trim((string) ($run['invoiceNote'] ?? '')) !== '') {
            $builder->addDocumentNote((string) $run['invoiceNote']);
        }
        if (trim((string) ($run['order']?->strAbrechnungshinweis ?? '')) !== '') {
            $builder->addDocumentNote((string) $run['order']->strAbrechnungshinweis);
        }

        $sellerId = trim((string) ($address->strLieferantenId ?? ''));
        $builder->setDocumentSeller($seller['seller_name'], $sellerId !== '' ? $sellerId : null);
        $builder->setDocumentSellerAddress(
            $seller['seller_street'],
            null,
            null,
            $seller['seller_postcode'],
            $seller['seller_city'],
            $seller['seller_country']
        );
        $builder->addDocumentSellerVATRegistrationNumber($seller['seller_vat_id']);
        $builder->addDocumentSellerTaxNumber($seller['seller_tax_number']);
        $builder->setDocumentSellerContact(
            $seller['seller_contact'],
            null,
            $seller['seller_phone'],
            null,
            $seller['seller_email']
        );
        $builder->setDocumentSellerCommunication('EM', $seller['seller_email']);

        $buyerId = '00-'.str_pad((string) $order->intKID, 6, '0', STR_PAD_LEFT);
        $builder->setDocumentBuyer((string) $address->strName, $buyerId);
        $builder->setDocumentBuyerAddress(
            (string) $address->strStrasse,
            null,
            null,
            (string) $address->strPLZ,
            (string) $address->strOrt,
            'DE'
        );
        if (trim((string) ($address->strUStIdNr ?? '')) !== '') {
            $builder->addDocumentBuyerVATRegistrationNumber((string) $address->strUStIdNr);
        }
        if (trim((string) ($address->strZuHaenden ?? '')) !== '') {
            $builder->setDocumentBuyerContact((string) $address->strZuHaenden, null, null, null, (string) $address->strEmail);
        }
        $builder->setDocumentBuyerCommunication('EM', (string) $address->strEmail);

        $buyerReference = $format === self::FORMAT_XRECHNUNG
            ? $this->resolveXRechnungBuyerReference($address, $buyerReferenceSource)
            : trim((string) ($address->strKundenreferenz ?? ''));
        if ($buyerReference !== '') {
            $builder->setDocumentBuyerReference($buyerReference);
        }
        $builder->setDocumentBuyerOrderReferencedDocument((string) $order->intAufNr);
        if ($isCreditNote && ($creditReference = $this->creditReference($run['documentRows'] ?? collect()))) {
            $builder->setDocumentInvoiceReferencedDocument($creditReference, '380');
        }

        $rows = $run['documentRows']
            ->filter(fn ($row) => abs((float) $row->net) > 0.00001)
            ->map(function ($row) use ($isCreditNote) {
                if (! $isCreditNote) {
                    return $row;
                }
                $copy = clone $row;
                $copy->net = abs((float) $row->net);
                $copy->tax = abs((float) ($row->tax ?? 0));
                return $copy;
            })
            ->values();
        $allowanceRows = $rows
            ->filter(fn ($row) => ! $isCreditNote && (float) $row->net < 0 && (string) ($row->kind ?? '') === 'Rabatt')
            ->values();
        $lineRows = $rows
            ->filter(fn ($row) => (float) $row->net > 0)
            ->values();

        foreach ($lineRows as $index => $row) {
            $net = round((float) $row->net, 2);
            $taxRate = round((float) $row->taxRate, 2);
            $builder->addNewPosition((string) ($index + 1));
            $builder->setDocumentPositionProductDetails(
                mb_substr(trim((string) $row->description), 0, 100),
                (string) $row->description
            );
            $builder->setDocumentPositionNetPrice($net, 1, 'C62');
            $builder->setDocumentPositionQuantity(1, 'C62');
            $treatment = $this->taxTreatment($row);
            if ($treatment) {
                $builder->addDocumentPositionTax(
                    $treatment['category'],
                    'VAT',
                    0.0,
                    0.0,
                    $treatment['reason']
                );
            } else {
                $builder->addDocumentPositionTax('S', 'VAT', $taxRate);
            }
            $builder->setDocumentPositionLineSummation($net);
        }

        foreach ($allowanceRows as $row) {
            $treatment = $this->taxTreatment($row);
            $category = $treatment['category'] ?? 'S';
            $rate = $treatment ? 0.0 : (float) $row->taxRate;
            $builder->addDocumentAllowanceCharge(
                abs(round((float) $row->net, 2)),
                false,
                $category,
                'VAT',
                $rate,
                null,
                null,
                null,
                null,
                null,
                '95',
                trim((string) $row->description) !== '' ? (string) $row->description : 'Rabatt'
            );
        }

        $taxGroups = $rows->groupBy(function ($row) {
            $treatment = $this->taxTreatment($row);
            if ($treatment) {
                return $treatment['category'].'|0.00|'.$treatment['reason'];
            }
            return 'S|'.number_format((float) $row->taxRate, 2, '.', '').'|';
        });

        foreach ($taxGroups as $group) {
            $first = $group->first();
            $basis = round($group->sum(fn ($row) => (float) $row->net), 2);
            $treatment = $this->taxTreatment($first);
            if ($treatment) {
                $builder->addDocumentTax(
                    $treatment['category'],
                    'VAT',
                    $basis,
                    0.0,
                    0.0,
                    $treatment['reason']
                );
            } else {
                $rateFloat = (float) $first->taxRate;
                $taxAmount = round($basis * $rateFloat / 100, 2);
                $builder->addDocumentTaxSimple('S', 'VAT', $basis, $taxAmount, $rateFloat);
            }
        }

        $net = round(abs((float) $run['net']), 2);
        $tax = round(abs((float) $run['tax']), 2);
        $gross = round(abs((float) $run['gross']), 2);
        $lineTotal = round($lineRows->sum(fn ($row) => (float) $row->net), 2);
        $allowanceTotal = round($allowanceRows->sum(fn ($row) => abs((float) $row->net)), 2);
        $builder->setDocumentSummation($gross, $gross, $lineTotal, 0, $allowanceTotal, $net, $tax, 0, 0);

        $mandateId = null;
        if ($run['fulfillment']['bankDebit'] ?? false) {
            // Das Alttool verwendete die Kundennummer als Mandats-ID.
            $mandateId = (string) $order->intKID;
            $builder->addDocumentPaymentMeanToDirectDebit(
                (string) $address->strIBAN,
                (string) config('invoicing.einvoice.creditor_id')
            );
        } else {
            $builder->addDocumentPaymentMeanToCreditTransfer(
                $seller['seller_iban'],
                $seller['seller_name'],
                null,
                $seller['seller_bic'],
                (string) $invoiceNumber
            );
        }

        $paymentText = trim((string) ($run['paymentText'] ?? ''));
        if ($format === self::FORMAT_XRECHNUNG) {
            $builder->addDocumentPaymentTermXRechnung(
                $paymentText !== '' ? $paymentText : 'Zahlung gemäß Vereinbarung',
                $run['skonto']->pluck('days')->all(),
                $run['skonto']->pluck('percent')->all(),
                $run['skonto']->map(fn ($s) => round((float) $s['gross'], 2))->all(),
                $run['dueDate'],
                $mandateId
            );
        } else {
            $builder->addDocumentPaymentTerm(
                $paymentText !== '' ? $paymentText : null,
                $run['dueDate']
            );
        }
    }

    private function creditReference($rows): ?string
    {
        foreach (collect($rows) as $row) {
            $text = (string) ($row->description ?? '');
            if (preg_match('/\b(20\d{8})\b/', $text, $match)) {
                return $match[1];
            }
        }
        return null;
    }

    /**
     * Liefert nur dann eine 0-%-Steuerbehandlung, wenn der bestehende Positionstext
     * selbst einen eindeutigen fachlichen Hinweis enthält. Es werden keine Gründe
     * aus Kundennummer, DATEV-Konto oder Land geraten.
     */
    private function taxTreatment(object $row): ?array
    {
        if (abs((float) ($row->taxRate ?? 0)) >= 0.00001) {
            return null;
        }

        $text = mb_strtolower(trim((string) ($row->description ?? '')));
        if ($text === '') {
            return null;
        }

        if (str_contains($text, 'reverse charge')
            || str_contains($text, 'reverse-charge')
            || str_contains($text, 'steuerschuldnerschaft des leistungsempfängers')
            || str_contains($text, 'steuerschuldnerschaft des leistungsempfaengers')
            || str_contains($text, 'autoliquidation')
            || str_contains($text, 'btw verlegd')) {
            return [
                'category' => 'AE',
                'reason' => 'Steuerschuldnerschaft des Leistungsempfängers (Reverse Charge)',
            ];
        }

        if (str_contains($text, 'innergemeinschaftliche lieferung')) {
            return [
                'category' => 'K',
                'reason' => 'Steuerfreie innergemeinschaftliche Lieferung',
            ];
        }

        if (str_contains($text, 'nicht im inland steuerbare leistung')
            || str_contains($text, 'nicht im inland steuerbar')) {
            return [
                'category' => 'O',
                'reason' => 'Nicht im Inland steuerbare Leistung',
            ];
        }

        if (str_contains($text, 'ausfuhrlieferung') || str_contains($text, 'export außerhalb der eu') || str_contains($text, 'export ausserhalb der eu')) {
            return [
                'category' => 'G',
                'reason' => 'Steuerfreie Ausfuhrlieferung',
            ];
        }

        return null;
    }

    private function validateBuilder(ZugferdDocumentBuilder $builder): array
    {
        $xsd = new ZugferdXsdValidator($builder);
        $xsd->validate();

        $semanticErrors = [];
        try {
            $semantic = new ZugferdDocumentValidator($builder);
            $violations = $semantic->validateDocument();
            foreach ($violations as $violation) {
                $semanticErrors[] = $violation->getPropertyPath().': '.$violation->getMessage();
            }
        } catch (\Throwable $e) {
            $semanticErrors[] = 'Interne EN16931-Prüfung konnte nicht ausgeführt werden: '.$e->getMessage();
        }

        return [
            'xsd_valid' => $xsd->hasNoValidationErrors(),
            'xsd_errors' => $xsd->validationErrors(),
            'semantic_valid' => $semanticErrors === [],
            'semantic_errors' => $semanticErrors,
        ];
    }
}

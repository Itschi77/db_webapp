<?php

namespace App\Services;

use App\Support\LegacyDbDate;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

class DunningLetterService
{
    private const INTEREST_RATE = 13.5;

    public function __construct(
        private DunningService $dunning,
        private InvoiceOfficePdfService $office,
    ) {}

    public function render(int $invoiceId, int $stage, float $additionalFee = 0, bool $preview = true): string
    {
        if (! in_array($stage, [1, 2, 3, 4], true)) {
            throw new RuntimeException('Ungültige Mahnstufe.');
        }

        $db = DB::connection('sqlsrv_accountings');
        $clicked = $db->table('tblRechnung as r')
            ->join('tblAuftrag as a', 'a.intAufNr', '=', 'r.intAufNr')
            ->leftJoin('tblRechnungsanschrift as ra', function ($join) {
                $join->on('ra.intID', '=', 'a.intAnschriftID')->on('ra.intKID', '=', 'a.intKID');
            })
            ->where('r.intID', $invoiceId)
            ->select('r.*', 'a.intKID', 'ra.strName as addressName', 'ra.strZuHaenden', 'ra.strStrasse', 'ra.strPLZ', 'ra.strOrt')
            ->first();

        if (! $clicked) {
            throw new RuntimeException('Rechnung nicht gefunden.');
        }

        $clicked = $this->dunning->decorate($clicked);
        if ((int) ($clicked->nextStage ?? 0) !== $stage) {
            throw new RuntimeException('Die Mahnstufe hat sich seit dem Öffnen der Übersicht geändert. Bitte die Seite neu laden.');
        }

        $rows = $db->table('tblRechnung as r')
            ->join('tblAuftrag as a', 'a.intAufNr', '=', 'r.intAufNr')
            ->where('a.intKID', (int) $clicked->intKID)
            ->whereRaw('COALESCE(r.boolBezahlt,0)=0')
            ->select('r.*', 'a.intKID')
            ->orderBy('r.datFaelligkeitsDatum')
            ->orderBy('r.intRechNr')
            ->get()
            ->map(fn ($row) => $this->dunning->decorate($row))
            ->filter(fn ($row) => (int) ($row->nextStage ?? 0) > 0)
            ->values();

        if ($rows->isEmpty()) {
            throw new RuntimeException('Für diesen Kunden ist aktuell keine Mahnung fällig.');
        }

        $highestStage = (int) $rows->max('nextStage');
        $sixMonthsAgo = CarbonImmutable::now('Europe/Berlin')->startOfDay()->subMonths(6);
        $highestSixMonthStage = (int) ($db->table('tblRechnung as r')
            ->join('tblAuftrag as a', 'a.intAufNr', '=', 'r.intAufNr')
            ->where('a.intKID', (int) $clicked->intKID)
            ->where('r.datFaelligkeitsDatum', '>=', $sixMonthsAgo->format('Ymd'))
            ->max('r.intMahnstufe') ?? 0);

        $repeatOffender = $highestStage === 1 && $highestSixMonthStage > 1;
        $version = $this->templateVersion($highestStage, $repeatOffender);
        $fee = $this->legacyFee($highestStage, $repeatOffender);
        $today = CarbonImmutable::now('Europe/Berlin')->startOfDay();

        $tableRows = [];
        $grandTotal = $fee;
        foreach ($rows as $row) {
            $principal = (float) $row->openPrincipal;
            $interest = (int) $row->nextStage >= 2
                ? $this->interest($row->datFaelligkeitsDatum, $principal, $today)
                : 0.0;
            $rowTotal = round($principal + $interest, 2);
            $grandTotal += $rowTotal;
            $tableRows[] = [
                (string) $row->intRechNr,
                $this->money($principal),
                $row->datFaelligkeitsDatum ? LegacyDbDate::parse($row->datFaelligkeitsDatum)->format('d.m.Y') : '-',
                $this->money($interest),
                (string) $row->nextStage,
                $this->money($rowTotal),
            ];
        }

        $lastPayment = $db->table('tblRechnung')->max('datBezahlDatum');
        $fields = [
            'intKID' => '00-'.str_pad((string) $clicked->intKID, 6, '0', STR_PAD_LEFT),
            'txtRechnungsdatum' => $today->format('d.m.Y'),
            'txtEmpfName' => $this->recipientName($clicked),
            'txtEmpfStrasse' => (string) ($clicked->strStrasse ?? ''),
            'txtEmpfOrt' => trim((string) ($clicked->strPLZ ?? '').' '.(string) ($clicked->strOrt ?? '')),
            'txtMahnung' => $this->title($highestStage, $repeatOffender).($preview ? ' - TESTLAUF - NICHT VERSENDEN!!!' : ''),
            'txtBeruecksichtigt' => $lastPayment ? LegacyDbDate::parse($lastPayment)->format('d.m.Y') : '-',
            'txtFristtermin' => $this->deadline($today)->format('d.m.Y'),
            'txtZinssatz' => number_format(self::INTEREST_RATE, 2, ',', '.').'%',
        ];

        $docx = $this->buildDocx($version, $fields, $tableRows, $fee, round($grandTotal, 2));
        $pdf = $this->office->convert($docx);
        $contents = file_get_contents($pdf);
        @unlink($docx);
        @unlink($pdf);

        if ($contents === false) {
            throw new RuntimeException('Das erzeugte Mahnschreiben konnte nicht gelesen werden.');
        }
        return $contents;
    }

    private function templateVersion(int $stage, bool $repeatOffender): int
    {
        return match (true) {
            $stage === 1 && ! $repeatOffender => 3,
            $stage === 1 && $repeatOffender => 31,
            $stage === 2 => 32,
            $stage === 3 => 33,
            $stage >= 4 => 34,
        };
    }

    private function legacyFee(int $stage, bool $repeatOffender): float
    {
        if ($stage === 1) {
            return $repeatOffender ? 5.0 : 0.0;
        }
        if ($stage === 2) {
            return 10.0;
        }
        return 15.0;
    }

    private function title(int $stage, bool $repeatOffender): string
    {
        if ($stage === 1 && ! $repeatOffender) {
            return 'Zahlungserinnerung';
        }
        if ($stage >= 4) {
            return 'LEISTUNGSVERWEIGERUNG';
        }
        return $stage.'. Mahnung';
    }

    private function deadline(CarbonImmutable $today): CarbonImmutable
    {
        $deadline = $today->addDays(4);
        if ($deadline->isSunday()) {
            return $deadline->addDay();
        }
        if ($deadline->isSaturday()) {
            return $deadline->addDays(2);
        }
        return $deadline;
    }

    private function interest($dueDate, float $principal, CarbonImmutable $today): float
    {
        if (! $dueDate || $principal <= 0) {
            return 0.0;
        }
        $due = LegacyDbDate::parse($dueDate)->startOfDay();
        if ($due->gte($today)) {
            return 0.0;
        }
        $days = $due->diffInDays($today);
        return round(($days / 365) * (self::INTEREST_RATE / 100) * $principal, 2);
    }

    private function buildDocx(int $version, array $fields, array $rows, float $fee, float $grandTotal): string
    {
        $template = resource_path('templates/mahnwesen/Mahnung-'.$version.'.docx');
        if (! is_file($template)) {
            throw new RuntimeException('Mahnvorlage Mahnung-'.$version.'.docx fehlt.');
        }
        $directory = storage_path('app/dunning-docx');
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('Temporäres Mahn-DOCX-Verzeichnis konnte nicht angelegt werden.');
        }
        $path = $directory.'/dunning-'.uniqid('', true).'.docx';
        if (! copy($template, $path)) {
            throw new RuntimeException('Mahnvorlage konnte nicht kopiert werden.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Mahnvorlage konnte nicht geöffnet werden.');
        }
        try {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml === false) {
                throw new RuntimeException('Mahnvorlage enthält kein Hauptdokument.');
            }
            foreach ($fields as $name => $value) {
                $xml = $this->replaceLegacyField($xml, $name, $value, true);
            }
            $xml = $this->replaceTable($xml, $rows, $fee, $grandTotal);
            $zip->addFromString('word/document.xml', $xml);
        } finally {
            $zip->close();
        }
        return $path;
    }

    private function replaceLegacyField(string $xml, string $name, string $value, bool $optional = false): string
    {
        $namePos = strpos($xml, 'w:name w:val="'.$name.'"');
        if ($namePos === false) {
            if ($optional) {
                return $xml;
            }
            throw new RuntimeException('Word-Feld '.$name.' fehlt in der Mahnvorlage.');
        }
        $separator = strpos($xml, 'w:fldCharType="separate"', $namePos);
        $resultStart = $separator === false ? false : strpos($xml, '</w:r>', $separator);
        $fieldEnd = $resultStart === false ? false : strpos($xml, 'w:fldCharType="end"', $resultStart);
        if ($separator === false || $resultStart === false || $fieldEnd === false) {
            throw new RuntimeException('Word-Feld '.$name.' ist unvollständig.');
        }
        $resultStart += strlen('</w:r>');
        $between = substr($xml, $resultStart, $fieldEnd - $resultStart);
        if (! preg_match_all('~<w:r(?:\\s[^>]*)?>~', $between, $runs, PREG_OFFSET_CAPTURE) || empty($runs[0])) {
            throw new RuntimeException('Word-Feld '.$name.' konnte nicht ersetzt werden.');
        }
        $lastRun = end($runs[0]);
        $resultEnd = $resultStart + $lastRun[1];
        $resultXml = substr($xml, $resultStart, $resultEnd - $resultStart);
        $runProperties = '';
        if (preg_match('~<w:rPr>.*?</w:rPr>~s', $resultXml, $match)) {
            $runProperties = $match[0];
        }
        $replacement = '<w:r>'.$runProperties.$this->textRuns($value).'</w:r>';
        return substr($xml, 0, $resultStart).$replacement.substr($xml, $resultEnd);
    }

    private function replaceTable(string $xml, array $rows, float $fee, float $grandTotal): string
    {
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        if (! $dom->loadXML($xml)) {
            throw new RuntimeException('Mahnvorlage enthält ungültiges Word-XML.');
        }
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $table = $xpath->query('//w:tbl')->item(0);
        $header = $xpath->query('./w:tr', $table)->item(0);
        if (! $table instanceof DOMElement || ! $header instanceof DOMElement) {
            throw new RuntimeException('Mahnvorlage enthält keine erwartete Rechnungstabelle.');
        }

        foreach ($rows as $values) {
            $table->appendChild($this->tableRow($dom, $xpath, $header, $values));
        }
        $table->appendChild($this->tableRow($dom, $xpath, $header, ['', '', '', '', 'Mahngebühr:', $this->money($fee)]));
        $table->appendChild($this->tableRow($dom, $xpath, $header, ['', '', '', '', 'Zu zahlen:', $this->money($grandTotal)]));

        return $dom->saveXML();
    }

    private function tableRow(DOMDocument $dom, DOMXPath $xpath, DOMElement $prototype, array $values): DOMElement
    {
        /** @var DOMElement $row */
        $row = $prototype->cloneNode(true);
        foreach ($xpath->query('.//w:tblHeader', $row) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $cells = $xpath->query('./w:tc', $row);
        foreach ($cells as $index => $cell) {
            $texts = $xpath->query('.//w:t', $cell);
            foreach ($texts as $textIndex => $textNode) {
                $textNode->nodeValue = $textIndex === 0 ? (string) ($values[$index] ?? '') : '';
            }
        }
        return $row;
    }

    private function textRuns(string $value): string
    {
        $parts = preg_split('/\R/u', $value) ?: [''];
        $xml = '';
        foreach ($parts as $index => $part) {
            if ($index > 0) {
                $xml .= '<w:br/>';
            }
            $xml .= '<w:t xml:space="preserve">'.$this->xmlText($part).'</w:t>';
        }
        return $xml;
    }

    private function xmlText(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function recipientName(object $row): string
    {
        $name = trim((string) ($row->addressName ?: $row->strKundenNameAufRechnung));
        $attention = trim((string) ($row->strZuHaenden ?? ''));
        return $attention !== '' ? $name."\n".$attention : $name;
    }

    private function money(float $value): string
    {
        return number_format($value, 2, ',', '.').' €';
    }
}

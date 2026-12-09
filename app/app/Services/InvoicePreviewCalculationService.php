<?php

namespace App\Services;

use App\Support\LegacyDbDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoicePreviewCalculationService
{
    public function calculate(object $order, Collection $positions, CarbonImmutable $from, CarbonImmutable $to, bool $includeAccountings = false, bool $historicalReplay = false): array
    {
        $db = DB::connection('sqlsrv_accountings');
        $billingIds = $positions->pluck('intAbrechnungsArt')->filter(fn ($id) => $id !== null)->unique()->values();

        $billingTypes = $billingIds->isEmpty()
            ? collect()
            : $db->table('BETAtblAbrechnungsArt')->whereIn('intID', $billingIds)->get(['intID', 'intEinheiten', 'strDimension'])->keyBy('intID');

        $positionIds = $positions->pluck('intID')->values();
        $history = $positionIds->isEmpty()
            ? collect()
            : $db->table('tblAuftragPosBerechnet')
                ->whereIn('intAufPosID', $positionIds)
                ->get(['intAufPosID', 'BerechnetZum', 'fBetrag'])
                ->groupBy('intAufPosID');

        $rows = collect();
        $net = 0.0;
        $taxByRate = [];
        $hasConflict = false;
        $frozen = !$historicalReplay && (bool) ($order->boolEingefroren ?? false);

        foreach ($positions as $position) {
            $staffelTyp = (int) ($position->intStaffelTyp ?? 0);
            if ($staffelTyp > 0 && !$includeAccountings) {
                $rows->push($this->unsupportedRow($position, 'Accountingposition wird nicht berücksichtigt.', 'accounting_skipped'));
                continue;
            }
            if (!in_array($staffelTyp, [0, 1, 2, 3, 4, 5, 6, 7], true)) {
                $rows->push($this->unsupportedRow($position, 'Diese Staffel-/Accountingart folgt in einem späteren Paritätsschritt.'));
                continue;
            }

            $billingType = $billingTypes->get($position->intAbrechnungsArt);
            if (!$billingType) {
                $rows->push($this->unsupportedRow($position, 'Abrechnungsart konnte nicht aufgelöst werden.'));
                continue;
            }

            if ($frozen) {
                $rows->push($this->unsupportedRow($position, 'Auftrag ist eingefroren und würde vom Alttool nicht fakturiert.', 'frozen'));
                continue;
            }

            $dates = $this->calculationDates($position, $order, $from, $to, (string) $billingType->strDimension, (int) $billingType->intEinheiten);
            if ($dates->isEmpty()) {
                $rows->push($this->unsupportedRow($position, 'Im gewählten Zeitraum ist kein Berechnungstermin fällig.', 'not_due', (string) $billingType->strDimension, (int) $billingType->intEinheiten));
                continue;
            }

            foreach ($dates as $date) {
                $valuation = $this->valuate($db, $position, $date, $staffelTyp);
                if (!$valuation['ok']) {
                    $rows->push($this->unsupportedRow($position, $valuation['message'], 'accounting_error', (string) $billingType->strDimension, (int) $billingType->intEinheiten));
                    continue;
                }
                if (($valuation['billable'] ?? true) === false) {
                    $rows->push($this->unsupportedRow(
                        $position,
                        $valuation['message'] ?? 'Im gewählten Zeitraum ist für diese Position nichts abzurechnen.',
                        'not_due',
                        (string) $billingType->strDimension,
                        (int) $billingType->intEinheiten
                    ));
                    continue;
                }
                $quantity = $valuation['quantity'];
                $quantityLabel = $valuation['quantityLabel'];
                $unitPrice = $valuation['unitPrice'];
                $base = $valuation['base'];
                $precalculation = $this->precalculation($db, $position, $order, $date, $staffelTyp, $valuation);
                if (!$precalculation['ok']) {
                    $rows->push($this->unsupportedRow($position, $precalculation['message'], 'accounting_error', (string) $billingType->strDimension, (int) $billingType->intEinheiten));
                    continue;
                }
                $adjustment = $precalculation['adjustment'];
                $displayDate = $precalculation['displayDate'];
                $precalculationActive = $precalculation['active'];
                $precalculationEnded = $precalculation['ended'];
                $discountPercent = (float) ($position->fRabattInProzent ?? 0);
                $discountBase = $base + $adjustment;
                $discount = $discountPercent > 0 ? -($discountBase * ($discountPercent / 100)) : 0.0;
                // Beim Ende der Vorberechnung schreibt das Alttool die neue Vorauszahlung nicht mehr,
                // eine ggf. vorher ermittelte Staffelkorrektur und der anschließende Rabatt bleiben aber wirksam.
                $lineNet = $precalculationEnded ? $adjustment + $discount : $discountBase + $discount;
                $taxRate = (float) ($position->intMwstsatz ?? 0);
                $lineTax = ($precalculationEnded ? 0.0 : round($base * ($taxRate / 100), 8))
                    + round($adjustment * ($taxRate / 100), 8)
                    + round($discount * ($taxRate / 100), 8);

                $existing = ($history->get($position->intID) ?? collect())->first(function ($item) use ($date) {
                    return LegacyDbDate::parse($item->BerechnetZum)->toDateString() === $date->toDateString();
                });

                $status = $precalculationEnded ? 'precalculation_end' : 'billable';
                $message = $precalculationEnded ? 'Vorberechnung endet; keine weitere Vorausberechnung' : ($precalculationActive ? 'Abrechenbar mit Vorberechnung' : 'Abrechenbar');
                if ($existing && !$historicalReplay) {
                    if (round((float) $existing->fBetrag, 2) === round($base, 2)) {
                        $status = 'already_calculated';
                        $message = 'Bereits mit gleichem Preis berechnet';
                    } else {
                        $status = 'conflict';
                        $message = 'Preisabweichung zu bereits berechnetem Betrag';
                        $hasConflict = true;
                    }
                }

                if (in_array($status, ['billable', 'precalculation_end'], true)) {
                    $net += $lineNet;
                    $taxKey = number_format($taxRate, 4, '.', '');
                    $taxByRate[$taxKey] = ($taxByRate[$taxKey] ?? 0.0) + $lineTax;
                }

                $rows->push((object) [
                    'position' => $position,
                    'status' => $status,
                    'statusLabel' => $message,
                    'calculationDate' => $date,
                    'displayDate' => $displayDate,
                    'precalculationActive' => $precalculationActive,
                    'precalculationEnded' => $precalculationEnded,
                    'precalculationAdjustment' => $adjustment,
                    'precalculationDetails' => $precalculation['details'],
                    'dimension' => strtoupper(trim((string) $billingType->strDimension)),
                    'interval' => max(1, (int) $billingType->intEinheiten),
                    'quantity' => $quantity,
                    'quantityLabel' => $quantityLabel,
                    'unitPrice' => $unitPrice,
                    'baseNet' => $base,
                    'discountPercent' => $discountPercent,
                    'discount' => $discount,
                    'net' => $lineNet,
                    'taxRate' => $taxRate,
                    'tax' => $lineTax,
                    'existingAmount' => $existing ? (float) $existing->fBetrag : null,
                ]);
            }
        }

        $tax = round(array_sum($taxByRate), 2);
        $netRounded = round($net, 2);

        return [
            'rows' => $rows,
            'net' => $netRounded,
            'tax' => $tax,
            'gross' => round($netRounded + $tax, 2),
            'taxByRate' => collect($taxByRate)->map(fn ($amount) => round($amount, 2)),
            'hasConflict' => $hasConflict,
            'frozen' => $frozen,
        ];
    }

    private function valuate($db, object $position, CarbonImmutable $date, int $staffelTyp): array
    {
        if ($staffelTyp === 0) {
            $quantity = (float) ($position->intMenge ?? 0);
            $unitPrice = round((float) ($position->fEndpreis ?? 0), 2);
            return ['ok' => true, 'quantity' => $quantity, 'quantityLabel' => (string) $quantity, 'unitPrice' => $unitPrice, 'base' => round($quantity * $unitPrice, 2)];
        }

        if ($staffelTyp === 1) {
            $grammar = $db->getQueryGrammar();
            $gesamt = $grammar->wrap('aw.decGesamt');
            $menge = $grammar->wrap('sp.intMenge');
            $row = $db->table('tblAnbindungen as an')
                ->rightJoin('tblAuftragPos as p', 'an.intAuftragsPos', '=', 'p.intID')
                ->leftJoin('tblAnbindungAuswertung as aw', 'an.intID', '=', 'aw.intAnbindungID')
                ->join('tblStaffelgruppe as sg', 'p.intStaffelgruppe', '=', 'sg.intID')
                ->leftJoin('tblStaffelpreise as sp', 'sg.intID', '=', 'sp.intStaffelgruppeID')
                ->where('aw.intJahr', $date->year)
                ->where('aw.intMonat', $date->month)
                ->where('an.boolAbrechenbar', true)
                ->where('p.intID', $position->intID)
                ->groupBy('sp.intMenge', 'sp.intvkpreis', 'p.intID', 'p.intStaffelgruppe', 'sg.strAbrechnungseinheit')
                ->havingRaw("{$menge} >= SUM({$gesamt})")
                ->selectRaw("SUM({$gesamt}) AS gesamt")
                ->addSelect('sp.intMenge', 'sp.intvkpreis', 'sg.strAbrechnungseinheit')
                ->orderBy('sp.intMenge')
                ->first();
            if (!$row) {
                return ['ok' => false, 'message' => 'Staffel-Accounting fehlt oder es existiert keine passende Preisstufe.'];
            }
            $unit = trim((string) ($row->strAbrechnungseinheit ?? ''));
            $quantity = (float) $row->gesamt;
            $base = round((float) $row->intvkpreis, 2);
            return ['ok' => true, 'quantity' => $quantity, 'quantityLabel' => trim($quantity.' '.$unit), 'unitPrice' => null, 'base' => $base, 'tierLimit' => (int) $row->intMenge];
        }

        if ($staffelTyp === 2) {
            $gesamt = $db->getQueryGrammar()->wrap('aw.decGesamt');
            $row = $db->table('tblAnbindungen as an')
                ->rightJoin('tblAuftragPos as p', 'an.intAuftragsPos', '=', 'p.intID')
                ->leftJoin('tblAnbindungAuswertung as aw', 'an.intID', '=', 'aw.intAnbindungID')
                ->join('tblLinearStaffel as ls', 'p.intStaffelgruppe', '=', 'ls.intID')
                ->where('aw.intMonat', $date->month)
                ->where('aw.intJahr', $date->year)
                ->where('an.boolAbrechenbar', true)
                ->where('p.intID', $position->intID)
                ->groupBy('ls.intMengeFrei', 'ls.floatPreisEinheit', 'p.intID', 'p.intStaffelgruppe', 'ls.strAbrechnungseinheit', 'ls.floatBasisPreis')
                ->selectRaw("SUM({$gesamt}) AS gesamt")
                ->addSelect('ls.intMengeFrei', 'ls.floatPreisEinheit', 'ls.floatBasisPreis', 'ls.strAbrechnungseinheit')
                ->first();
            if (!$row) {
                return ['ok' => false, 'message' => 'Linearstaffel-Accounting fehlt.'];
            }
            $quantity = (float) $row->gesamt;
            $used = (int) round($quantity, 0, PHP_ROUND_HALF_EVEN);
            $free = (int) $row->intMengeFrei;
            $basePrice = (int) round((float) $row->floatBasisPreis, 0, PHP_ROUND_HALF_EVEN);
            $over = $used - $free;
            $base = $over <= 0 ? round($basePrice, 2) : round($over * (float) $row->floatPreisEinheit, 2) + $basePrice;
            $unit = trim((string) ($row->strAbrechnungseinheit ?? ''));
            return ['ok' => true, 'quantity' => $quantity, 'quantityLabel' => trim($used.' '.$unit), 'unitPrice' => $over > 0 ? (float) $row->floatPreisEinheit : null, 'base' => $base];
        }

        if ($staffelTyp === 3) {
            return $this->valuateTimeTariff($db, $position, $date);
        }
        if (in_array($staffelTyp, [4, 7], true)) {
            return $this->valuateBandwidth($db, $position, $date, $staffelTyp);
        }
        if ($staffelTyp === 5) {
            return $this->valuateDomain($db, $position, $date);
        }
        if ($staffelTyp === 6) {
            return $this->valuateRangeTier($db, $position, $date);
        }

        return ['ok' => false, 'message' => 'Unbekannte Bewertungsart.'];
    }

    private function valuateRangeTier($db, object $position, CarbonImmutable $date): array
    {
        $grammar = $db->getQueryGrammar();
        $gesamt = $grammar->wrap('aw.decGesamt');
        $mengeAb = $grammar->wrap('bsp.intMengeAb');
        $mengeBis = $grammar->wrap('bsp.intMengeBis');

        $row = $db->table('tblAnbindungen as an')
            ->rightJoin('tblAuftragPos as p', 'an.intAuftragsPos', '=', 'p.intID')
            ->leftJoin('tblAnbindungAuswertung as aw', 'an.intID', '=', 'aw.intAnbindungID')
            ->join('tblBereichsStaffel as bs', 'p.intStaffelgruppe', '=', 'bs.intID')
            ->leftJoin('tblBereichsStaffelPreise as bsp', 'bs.intID', '=', 'bsp.intStaffelGruppenID')
            ->where('aw.intJahr', $date->year)
            ->where('aw.intMonat', $date->month)
            ->where('an.boolAbrechenbar', true)
            ->where('p.intID', $position->intID)
            ->groupBy(
                'bsp.intMengeAb', 'bsp.intMengeBis', 'bsp.fGrundgebuehr', 'bsp.fBereichsGrundgebuehr',
                'bsp.fStueckPreis', 'p.intID', 'p.intStaffelgruppe', 'bs.strAbrechnungseinheit'
            )
            ->havingRaw("{$mengeAb} <= SUM({$gesamt}) AND {$mengeBis} >= SUM({$gesamt})")
            ->selectRaw("SUM({$gesamt}) AS gesamt")
            ->addSelect(
                'bsp.intMengeAb', 'bsp.intMengeBis', 'bsp.fGrundgebuehr', 'bsp.fBereichsGrundgebuehr',
                'bsp.fStueckPreis', 'bs.strAbrechnungseinheit'
            )
            ->orderBy('bsp.intMengeAb')
            ->first();

        if (!$row) {
            return ['ok' => false, 'message' => 'Bereichsstaffel-Accounting fehlt oder kein passender Bereich vorhanden.'];
        }

        $traffic = (int) round((float) $row->gesamt, 0, PHP_ROUND_HALF_EVEN);
        $included = (int) $row->intMengeAb;
        $singleCount = $traffic - $included;
        $baseFee = (float) $row->fGrundgebuehr;
        $rangeFee = (float) $row->fBereichsGrundgebuehr;
        $piecePrice = (float) $row->fStueckPreis;
        $unit = trim((string) ($row->strAbrechnungseinheit ?? ''));
        $base = $baseFee + $rangeFee + ($piecePrice * $singleCount);
        $label = trim($traffic.' '.$unit).': ';
        if ($baseFee != 0.0) {
            $label .= 'Grundgebühr '.number_format($baseFee, 2, ',', '.').' €, ';
        }
        if ($rangeFee != 0.0) {
            $label .= $included.' '.$unit.' '.number_format($rangeFee, 2, ',', '.').' €, ';
        }
        $label .= $singleCount.' '.$unit.' × '.number_format($piecePrice, 5, ',', '.').' €';

        return [
            'ok' => true,
            'quantity' => $traffic,
            'quantityLabel' => $label,
            'unitPrice' => $piecePrice,
            'base' => $base,
        ];
    }

    private function valuateDomain($db, object $position, CarbonImmutable $date): array
    {
        $domainsDb = DB::connection('sqlsrv_domains');
        $condition = $domainsDb->table('tblDomainKonditionen')
            ->where('intID', $position->intStaffelgruppe)
            ->first([
                'intID', 'strKonditionsName', 'intR_AbrechnungEinheit', 'intR_AbrechnungIntervall',
                'fR_IntervallPreis', 'intEnthaltenAnzahl', 'intEnthaltenEinheit',
                'fEinrichtungsPreis', 'strEinrichtungRechnungsInfo',
            ]);
        if (!$condition) {
            return ['ok' => false, 'message' => 'Domain-Abrechnungskonditionen fehlen.'];
        }

        $discount = $domainsDb->table('tblDomainKonditionenRabatte')
            ->where('intAuftragsPosID', $position->intID)
            ->first(['fRabattEinrichtung', 'fRabattRegulaer']);
        $setupDiscount = (float) ($discount->fRabattEinrichtung ?? 0);
        $regularDiscount = (float) ($discount->fRabattRegulaer ?? 0);

        $monthStart = $date->startOfMonth();
        $monthEnd = $date->endOfMonth();
        $bindings = $db->table('tblAnbindungen')
            ->where('intAuftragsPos', $position->intID)
            ->where('intTyp', 6)
            ->where('boolAbrechenbar', '<>', 0)
            ->whereDate('dateAbrechenbarStart', '<', $monthStart->addMonth()->toDateString())
            ->whereDate('dateAbrechenbarEnde', '>=', $monthStart->toDateString())
            ->get(['intID', 'intAnbindungReferenz']);
        if ($bindings->isEmpty()) {
            return [
                'ok' => true,
                'billable' => false,
                'message' => 'Keine Domain in diesem Monat abzurechnen.',
                'quantity' => 0,
                'quantityLabel' => '',
                'unitPrice' => null,
                'base' => 0.0,
            ];
        }

        $domainMap = $domainsDb->table('tblDomains')
            ->whereIn('intID', $bindings->pluck('intAnbindungReferenz'))
            ->get(['intID', 'strDomainKlartextname', 'datRegistriertAm'])
            ->keyBy('intID');
        if ($domainMap->count() !== $bindings->count()) {
            $missing = $bindings
                ->filter(fn ($binding) => !$domainMap->has($binding->intAnbindungReferenz))
                ->map(fn ($binding) => 'Anbindung #'.$binding->intID.' → Domain-ID '.$binding->intAnbindungReferenz)
                ->join(', ');

            return [
                'ok' => false,
                'message' => 'Aktive Domain-Anbindung ohne Domain-Datensatz: '.$missing.'.',
            ];
        }
        $domainRows = $bindings->map(fn ($binding) => $domainMap->get($binding->intAnbindungReferenz))
            ->sortBy(fn ($domain) => trim((string) $domain->strDomainKlartextname))
            ->values();

        $setup = [];
        $special = [];
        $regular = [];
        foreach ($domainRows as $domain) {
            if (!$domain->datRegistriertAm) {
                continue;
            }
            $registered = LegacyDbDate::parse($domain->datRegistriertAm);
            $name = trim((string) $domain->strDomainKlartextname);
            $specialCount = max(0, (int) ($condition->intEnthaltenAnzahl ?? 0));
            $specialUnit = (int) ($condition->intEnthaltenEinheit ?? 0);

            $specialPeriod = null;
            if ($specialCount > 0) {
                $specialPeriod = $this->domainPeriod($registered, $specialUnit, $specialCount);
                if (!$specialPeriod) {
                    return ['ok' => false, 'message' => 'Besonderes Domain-Abrechnungsintervall wird noch nicht unterstützt.'];
                }
            }
            $regularStart = $specialPeriod ? $specialPeriod['end']->addSecond() : $registered;

            $regularInterval = (int) $condition->intR_AbrechnungIntervall;
            $regularCount = max(1, (int) $condition->intR_AbrechnungEinheit);
            $period = $this->findDomainPeriodForMonth($regularStart, $regularInterval, $regularCount, $monthStart);
            if ($period === false) {
                return ['ok' => false, 'message' => 'Reguläres Domain-Abrechnungsintervall wird noch nicht unterstützt.'];
            }

            $first = $specialPeriod ?: $this->domainPeriod($regularStart, $regularInterval, $regularCount);
            if ($first && $first['start']->startOfMonth()->equalTo($monthStart)) {
                $setup[] = ['name' => $name, 'start' => $first['start'], 'end' => $first['end']];
            }

            if ($specialPeriod && $specialPeriod['start']->startOfMonth()->equalTo($monthStart)) {
                $special[] = ['name' => $name, 'start' => $specialPeriod['start'], 'end' => $specialPeriod['end']];
            } elseif ($period && $period['start']->startOfMonth()->equalTo($monthStart)) {
                $regular[] = ['name' => $name, 'start' => $period['start'], 'end' => $period['end']];
            }
        }

        if (!$setup && !$special && !$regular) {
            return [
                'ok' => true,
                'billable' => false,
                'message' => 'In diesem Monat ist keine Domainposition fällig.',
                'quantity' => 0,
                'quantityLabel' => '',
                'unitPrice' => null,
                'base' => 0.0,
            ];
        }

        $setupPrice = 0.0;
        if ($setup && (float) ($condition->fEinrichtungsPreis ?? 0) > 0) {
            foreach ($setup as $_) {
                $setupPrice += round((float) $condition->fEinrichtungsPreis * (1 - ($setupDiscount / 100)), 2, PHP_ROUND_HALF_EVEN);
            }
        }
        $regularPrice = 0.0;
        foreach ($regular as $_) {
            $regularPrice += round((float) $condition->fR_IntervallPreis * (1 - ($regularDiscount / 100)), 2, PHP_ROUND_HALF_EVEN);
        }
        // Das Alttool bepreist die besondere Anfangsphase über die Einrichtungsgebühr.
        // clDomainsAusnahme verhindert in diesem Monat lediglich die reguläre Berechnung.
        $base = $setupPrice + $regularPrice;
        $parts = [];
        if ($setup) {
            $parts[] = count($setup).' Einrichtung';
        }
        if ($special) {
            $parts[] = count($special).' Anfangsphase';
        }
        if ($regular) {
            $parts[] = count($regular).' regulär';
        }
        $periodRows = collect(array_merge($setup, $regular, $special))
            ->filter(fn ($row) => !empty($row['name']) && !empty($row['start']) && !empty($row['end']))
            ->unique(fn ($row) => $row['name'].'|'.$row['start']->toDateString().'|'.$row['end']->toDateString())
            ->values();
        $label = implode(', ', $parts);
        if ($periodRows->isNotEmpty()) {
            if ($label !== '') {
                $label .= ".\n";
            }
            $label .= $periodRows->map(
                fn ($row) => $row['name'].' ('.$row['start']->format('d.m.Y').'-'.$row['end']->format('d.m.Y').')'
            )->join(",\n");
        }

        return [
            'ok' => true,
            'quantity' => count($setup) + count($regular),
            'quantityLabel' => $label,
            'unitPrice' => null,
            'base' => $base,
        ];
    }

    private function findDomainPeriodForMonth(CarbonImmutable $start, int $interval, int $count, CarbonImmutable $monthStart): array|false|null
    {
        $current = $start;
        for ($guard = 0; $guard < 10000; $guard++) {
            $period = $this->domainPeriod($current, $interval, $count);
            if (!$period) {
                return false;
            }
            if ($period['start']->startOfMonth()->equalTo($monthStart)) {
                return $period;
            }
            if ($period['start']->startOfMonth()->gt($monthStart)) {
                return null;
            }
            $current = $period['end']->addSecond();
        }
        return null;
    }

    private function domainPeriod(CarbonImmutable $start, int $interval, int $count): ?array
    {
        $count = max(1, $count);
        $end = match ($interval) {
            4 => $start->addDays($count - 1)->endOfDay(),
            5 => $start->addWeeks($count)->subDay()->endOfDay(),
            6 => $start->addMonthsNoOverflow($count - 1)->endOfMonth()->endOfDay(),
            7 => $start->addYearsNoOverflow($count)->subMonthNoOverflow()->endOfMonth()->endOfDay(),
            default => null,
        };
        return $end ? ['start' => $start, 'end' => $end] : null;
    }

    private function valuateBandwidth($db, object $position, CarbonImmutable $date, int $staffelTyp): array
    {
        $grammar = $db->getQueryGrammar();
        $mbInColumn = $grammar->wrap('aw.decMBin');
        $mbOutColumn = $grammar->wrap('aw.decMBout');
        $traffic = $db->table('tblAnbindungAuswertung as aw')
            ->join('tblAnbindungen as an', 'aw.intAnbindungID', '=', 'an.intID')
            ->where('an.intAuftragsPos', $position->intID)
            ->where('aw.intMonat', $date->month)
            ->where('aw.intJahr', $date->year)
            ->selectRaw("SUM({$mbInColumn}) AS mbin, SUM({$mbOutColumn}) AS mbout")
            ->first();

        if (!$traffic || ($traffic->mbin === null && $traffic->mbout === null)) {
            return ['ok' => false, 'message' => 'Bandbreiten-Accounting fehlt.'];
        }

        $mbIn = (int) round((float) ($traffic->mbin ?? 0), 0, PHP_ROUND_HALF_EVEN);
        $mbOut = (int) round((float) ($traffic->mbout ?? 0), 0, PHP_ROUND_HALF_EVEN);
        $ratedMb = $staffelTyp === 4 ? max($mbIn, $mbOut) : $mbIn + $mbOut;
        $days = $date->daysInMonth;
        $kbit = round((((($ratedMb * 1024) * 8) / $days) / 24) / 60 / 60, 2, PHP_ROUND_HALF_EVEN);

        $tier = $db->table('tblBandbreiteStaffelPreise')
            ->where('intStaffelGruppenID', $position->intStaffelgruppe)
            ->where('intMenge', '>=', (int) ceil($kbit))
            ->orderBy('intMenge')
            ->first(['intMenge', 'fVkPreis']);
        if (!$tier) {
            return ['ok' => false, 'message' => 'Für die ermittelte Bandbreite existiert keine passende Preisstufe.'];
        }

        $mode = $staffelTyp === 4 ? 'MAX(In/Out)' : 'SUM(In+Out)';
        return [
            'ok' => true,
            'quantity' => $kbit,
            'quantityLabel' => $kbit.' kBit/Sek von '.(int) $tier->intMenge.' kBit/Sek · '.$mode,
            'unitPrice' => null,
            'base' => round((float) $tier->fVkPreis, 2),
        ];
    }

    private function valuateTimeTariff($db, object $position, CarbonImmutable $date): array
    {
        $binding = $db->table('tblAnbindungen')
            ->where('intAuftragsPos', $position->intID)
            ->where('boolAbrechenbar', '<>', 0)
            ->first(['intID', 'intTyp', 'intAnbindungReferenz']);
        if (!$binding) {
            return ['ok' => false, 'message' => 'Dialin-Anbindung zur Auftragsposition fehlt.'];
        }

        $dialin = $db->table('tblAnbindungDialin')->where('intID', $binding->intAnbindungReferenz)->first(['intID']);
        if (!$dialin || !in_array((int) $binding->intTyp, [3, 5], true)) {
            return ['ok' => false, 'message' => 'Dialin-Referenz der Anbindung ist nicht konsistent.'];
        }

        $isTimeTariff = (int) $binding->intTyp === 5;
        $freeSeconds = 0;
        $minimumSeconds = 0;
        $tickSeconds = 60;
        $zones = collect();
        if ($isTimeTariff) {
            $tariff = $db->table('tblZeittarife')->where('intID', $position->intStaffelgruppe)
                ->first(['intID', 'intFreiSekunden', 'intMindestAbnahmeSekunden', 'intTaktSekunden']);
            if (!$tariff) {
                return ['ok' => false, 'message' => 'Zeittarif der Auftragsposition fehlt.'];
            }
            $freeSeconds = (int) $tariff->intFreiSekunden;
            $minimumSeconds = (int) $tariff->intMindestAbnahmeSekunden;
            $tickSeconds = max(1, (int) $tariff->intTaktSekunden);
            $zones = $db->table('tblZeittarifeZonen')->where('intTarifID', $tariff->intID)
                ->orderBy('datBeginn')->get(['datBeginn', 'datEnde', 'fMinutenpreis']);
            if ($zones->isEmpty()) {
                return ['ok' => false, 'message' => 'Zeitzonen des Zeittarifs fehlen.'];
            }
        }

        $start = $date->startOfMonth();
        $end = $start->addMonth();
        $connections = $db->table('tblAnbindungenDialinWerte')
            ->where('IntDialinID', $dialin->intID)
            ->where('datEnd', '>=', $start->toDateString())
            ->where('datEnd', '<=', $end->toDateString())
            ->orderBy('datBegin')
            ->get(['datBegin', 'datEnd', 'fNettoPreis', 'strCalledStationNummer', 'intVerbindungsdauerInSec']);

        $sum = 0.0;
        $seconds = 0;
        foreach ($connections as $connection) {
            $duration = (int) ($connection->intVerbindungsdauerInSec ?? 0);
            $seconds += $duration;
            if ((float) ($connection->fNettoPreis ?? 0) > 0) {
                $sum += (float) $connection->fNettoPreis;
                $freeSeconds -= $duration;
                continue;
            }
            if (!$isTimeTariff || trim((string) $connection->strCalledStationNummer) !== '9598100') {
                $freeSeconds -= $duration;
                continue;
            }
            $connStart = LegacyDbDate::parse($connection->datBegin);
            $connEnd = LegacyDbDate::parse($connection->datEnd);
            if ($connStart->diffInSeconds($connEnd) < $minimumSeconds) {
                $connEnd = $connStart->addSeconds($minimumSeconds);
            }
            $price = $this->calculateConnectionPrice($connStart, $connEnd, $zones, $tickSeconds, $freeSeconds);
            if ($price === null) {
                return ['ok' => false, 'message' => 'Eine Dialin-Verbindung konnte keiner Zeitzone zugeordnet werden.'];
            }
            $sum += round($price, 3, PHP_ROUND_HALF_EVEN);
        }

        $sum = round(round($sum, 4, PHP_ROUND_HALF_EVEN), 2, PHP_ROUND_HALF_EVEN);
        return [
            'ok' => true,
            'quantity' => $seconds,
            'quantityLabel' => 'EVN unter https://kunden.tops.net',
            'unitPrice' => null,
            'base' => $sum,
        ];
    }

    private function calculateConnectionPrice(CarbonImmutable $start, CarbonImmutable $end, Collection $zones, int $tickSeconds, int &$freeSeconds): ?float
    {
        $price = 0.0;
        $cursor = $start;
        $guard = 0;
        while ($cursor->lt($end) && $guard++ < 10000) {
            $secondsOfDay = ($cursor->hour * 3600) + ($cursor->minute * 60) + $cursor->second;
            $zone = $zones->first(function ($z) use ($secondsOfDay) {
                $zs = LegacyDbDate::parse($z->datBeginn);
                $ze = LegacyDbDate::parse($z->datEnde);
                $startSec = ($zs->hour * 3600) + ($zs->minute * 60) + $zs->second;
                $endSec = ($ze->hour * 3600) + ($ze->minute * 60) + $ze->second;
                return $secondsOfDay >= $startSec && $secondsOfDay <= $endSec;
            });
            if (!$zone) {
                return null;
            }
            $zoneEndTime = LegacyDbDate::parse($zone->datEnde);
            $zoneEnd = $cursor->setTime($zoneEndTime->hour, $zoneEndTime->minute, $zoneEndTime->second)->addSecond();
            if ($zoneEnd->lte($cursor)) {
                $zoneEnd = $zoneEnd->addDay();
            }
            $segmentEnd = $end->lt($zoneEnd) ? $end : $zoneEnd->subSecond();
            // Das VB-Alttool behandelt das Enddatum inklusiv und addiert vor DateDiff eine Sekunde.
            $actualSeconds = max(0, (int) $cursor->diffInSeconds($segmentEnd, false) + 1);
            $roundedSeconds = (int) ceil($actualSeconds / $tickSeconds) * $tickSeconds;

            if ($freeSeconds <= 0) {
                $billableSeconds = $roundedSeconds;
            } elseif ($freeSeconds >= $roundedSeconds) {
                $freeSeconds -= $roundedSeconds;
                $billableSeconds = 0;
            } else {
                $billableSeconds = $roundedSeconds - $freeSeconds;
                $billableSeconds = (int) ceil($billableSeconds / $tickSeconds) * $tickSeconds;
                $freeSeconds = 0;
            }
            $price += $billableSeconds * ((float) $zone->fMinutenpreis / 60);
            // Auch dies entspricht dem Altcode: Weiter geht es am auf Takt gerundeten Ende.
            $cursor = $cursor->addSeconds($roundedSeconds);
        }
        return $price;
    }

    private function precalculation($db, object $position, object $order, CarbonImmutable $date, int $staffelTyp, array $valuation): array
    {
        if (!$position->datVorberechnenBis || LegacyDbDate::parse($position->datVorberechnenBis)->startOfDay()->lt($date->startOfDay())) {
            return ['ok' => true, 'active' => false, 'ended' => false, 'displayDate' => $date, 'adjustment' => 0.0, 'details' => null];
        }

        $displayDate = $date->addMonthNoOverflow();
        $lastPrecalculationDate = LegacyDbDate::parse($position->datVorberechnenBis)->startOfDay();
        foreach ([$position->datFakturierBis ?? null, $order->datStorniereAb ?? null] as $limit) {
            if ($limit) {
                $limitDate = LegacyDbDate::parse($limit)->startOfDay();
                if ($limitDate->lt($lastPrecalculationDate)) {
                    $lastPrecalculationDate = $limitDate;
                }
            }
        }
        $ended = $displayDate->gt($lastPrecalculationDate);
        $details = [
            'sourceDate' => $date,
            'displayDate' => $displayDate,
            'lastDate' => $lastPrecalculationDate,
            'previousTraffic' => null,
            'previousTierLimit' => null,
            'previousPrice' => null,
            'currentTraffic' => null,
            'currentTierLimit' => null,
            'currentPrice' => null,
            'tierChanged' => false,
            'nextAccountTraffic' => null,
        ];

        if ($staffelTyp !== 1) {
            return ['ok' => true, 'active' => true, 'ended' => $ended, 'displayDate' => $displayDate, 'adjustment' => 0.0, 'details' => $details];
        }

        try {
            $account = $db->table('tblAccountingKonto')
                ->where('intAufPosID', $position->intID)
                ->where('intRechnungsMonat', $date->month)
                ->where('intRechnungsJahr', $date->year)
                ->first(['intMB']);
        } catch (\Illuminate\Database\QueryException $e) {
            return ['ok' => false, 'message' => 'Für die Staffel-Vorberechnung fehlt SELECT auf tblAccountingKonto.'];
        }

        $previousTraffic = (int) ($account->intMB ?? 0);
        $previousTier = $db->table('tblStaffelpreise')
            ->where('intStaffelgruppeID', $position->intStaffelgruppe)
            ->where('intMenge', '>=', $previousTraffic)
            ->orderBy('intMenge')
            ->first(['intMenge', 'intvkpreis']);
        if (!$previousTier) {
            return ['ok' => false, 'message' => 'Für die bisher vorausbezahlte Staffel wurde kein Staffelpreis gefunden.'];
        }

        $currentTraffic = (int) round((float) ($valuation['quantity'] ?? 0), 0, PHP_ROUND_HALF_EVEN);
        $currentTierLimit = (int) ($valuation['tierLimit'] ?? 0);
        $currentPrice = round((float) ($valuation['base'] ?? 0), 2);
        $previousTierLimit = (int) $previousTier->intMenge;
        $previousPrice = round((float) $previousTier->intvkpreis, 2);
        $tierChanged = $previousTierLimit !== $currentTierLimit;
        $adjustment = $tierChanged ? -$previousPrice + $currentPrice : 0.0;

        $details = [
            'sourceDate' => $date,
            'displayDate' => $displayDate,
            'lastDate' => $lastPrecalculationDate,
            'previousTraffic' => $previousTraffic,
            'previousTierLimit' => $previousTierLimit,
            'previousPrice' => $previousPrice,
            'currentTraffic' => $currentTraffic,
            'currentTierLimit' => $currentTierLimit,
            'currentPrice' => $currentPrice,
            'tierChanged' => $tierChanged,
            // Das Alttool würde diesen Wert per DELETE/INSERT für den Folgemonat speichern.
            // Der Web-Testlauf zeigt ihn nur an und schreibt bewusst nichts.
            'nextAccountTraffic' => $currentTraffic,
        ];

        return ['ok' => true, 'active' => true, 'ended' => $ended, 'displayDate' => $displayDate, 'adjustment' => $adjustment, 'details' => $details];
    }

    private function calculationDates(object $position, object $order, CarbonImmutable $from, CarbonImmutable $to, string $dimension, int $interval): Collection
    {
        if (!$position->datFakturierAb) {
            return collect();
        }

        $dimension = strtoupper(trim($dimension));
        $interval = max(1, $interval);
        $original = LegacyDbDate::parse($position->datFakturierAb)->startOfDay();
        $current = $original;
        $end = $to->startOfDay();

        foreach ([$position->datFakturierBis ?? null, $order->datStorniereAb ?? null] as $limit) {
            if ($limit) {
                $limitDate = LegacyDbDate::parse($limit)->startOfDay();
                if ($limitDate->lt($end)) {
                    $end = $limitDate;
                }
            }
        }

        $dates = collect();
        $guard = 0;
        while ($current->lte($end) && $guard++ < 100000) {
            if ($current->gte($from->startOfDay())) {
                $dates->push($current);
            }
            if ($dimension === 'EINMALIG') {
                break;
            }
            $next = $this->advance($original, $current, $dimension, $interval);
            if (!$next || $next->lte($current)) {
                break;
            }
            $current = $next;
        }

        return $dates;
    }

    private function advance(CarbonImmutable $original, CarbonImmutable $current, string $dimension, int $interval): ?CarbonImmutable
    {
        return match ($dimension) {
            'TAG' => $current->addDays($interval),
            'MONAT' => $this->addMonthsAnchored($original, $current, $interval),
            'JAHR' => $this->addYearsCorrected($current, $interval),
            default => null,
        };
    }

    private function addMonthsAnchored(CarbonImmutable $original, CarbonImmutable $current, int $months): CarbonImmutable
    {
        $result = $current;
        for ($i = 0; $i < $months; $i++) {
            $monthStart = $result->startOfMonth()->addMonth();
            $day = min($original->day, $monthStart->daysInMonth);
            $result = $monthStart->day($day);
        }
        return $result;
    }

    private function addYearsCorrected(CarbonImmutable $current, int $years): CarbonImmutable
    {
        $result = $current;
        for ($i = 0; $i < $years; $i++) {
            $targetYear = $result->year + 1;
            $day = min($result->day, CarbonImmutable::create($targetYear, $result->month, 1)->daysInMonth);
            $result = CarbonImmutable::create($targetYear, $result->month, $day);
        }
        return $result;
    }

    private function unsupportedRow(object $position, string $message, string $status = 'unsupported', ?string $dimension = null, ?int $interval = null): object
    {
        return (object) [
            'position' => $position,
            'status' => $status,
            'statusLabel' => $message,
            'calculationDate' => null,
            'displayDate' => null,
            'precalculationActive' => false,
            'precalculationEnded' => false,
            'precalculationAdjustment' => 0.0,
            'precalculationDetails' => null,
            'dimension' => $dimension,
            'interval' => $interval,
            'quantity' => (float) ($position->intMenge ?? 0),
            'quantityLabel' => (string) ($position->intMenge ?? ''),
            'unitPrice' => round((float) ($position->fEndpreis ?? 0), 2),
            'baseNet' => null,
            'discountPercent' => (float) ($position->fRabattInProzent ?? 0),
            'discount' => null,
            'net' => null,
            'taxRate' => (float) ($position->intMwstsatz ?? 0),
            'tax' => null,
            'existingAmount' => null,
        ];
    }
}

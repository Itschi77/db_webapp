<?php

namespace App\Services;

use App\Support\LegacyDbDate;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DunningService
{
    public function overview(array $filters = []): array
    {
        $now = CarbonImmutable::now('Europe/Berlin')->startOfDay();
        $db = DB::connection('sqlsrv_accountings');
        $grammar = $db->getQueryGrammar();

        $base = $db->table('tblRechnung as r')
            ->join('tblAuftrag as a', 'a.intAufNr', '=', 'r.intAufNr')
            ->leftJoin('tblRechnungsanschrift as ra', function ($join) {
                $join->on('ra.intID', '=', 'a.intAnschriftID')
                    ->on('ra.intKID', '=', 'a.intKID');
            })
            ->where(function ($query) {
                $query->whereNull('r.boolBezahlt')->orWhere('r.boolBezahlt', 0);
            })
            ->select([
                'r.intID', 'r.intRechNr', 'r.intAufNr', 'a.intKID',
                'r.datRechnungsDatum', 'r.datFaelligkeitsDatum',
                'r.fRechnungsbetrag', 'r.fBezahlterBetrag', 'r.fGutschrift',
                'r.fVerzugszinsenAufgelaufen', 'r.fMahngebührenAufgelaufen',
                'r.intMahnstufe', 'r.datMahnung1Am', 'r.datMahnung2Am', 'r.datMahnung3Am',
                'r.datKundeGesperrtAm', 'r.datKundensperrungAufgehobenAm',
                'r.bolRechnungStrittig', 'r.strRechnungStrittigGrund',
                'r.datRechnungStrittigWiedervorlage', 'r.bolRatenzahlung',
                'r.fVerlustabschreibungsBetrag', 'r.datForderungsausfallAbgeschriebenAm',
                'r.strKundenNameAufRechnung',
                'ra.strName as addressName', 'ra.strZuHaenden', 'ra.strStrasse',
                'ra.strPLZ', 'ra.strOrt', 'ra.strEmail',
            ]);

        $status = $filters['status'] ?? 'overdue';
        if ($status === 'overdue') {
            $base->whereNotNull('r.datFaelligkeitsDatum')->whereDate('r.datFaelligkeitsDatum', '<', $now->toDateString());
        } elseif ($status === 'due') {
            $base->whereNotNull('r.datFaelligkeitsDatum')->whereDate('r.datFaelligkeitsDatum', '<=', $now->toDateString());
        } elseif ($status === 'disputed') {
            $base->where('r.bolRechnungStrittig', true);
        } elseif ($status === 'followup') {
            $base->where('r.bolRechnungStrittig', true)
                ->whereNotNull('r.datRechnungStrittigWiedervorlage')
                ->whereDate('r.datRechnungStrittigWiedervorlage', '<=', $now->toDateString());
        }

        if (array_key_exists('stage', $filters) && $filters['stage'] !== null && $filters['stage'] !== '' && ctype_digit((string) $filters['stage'])) {
            $stage = (int) $filters['stage'];
            if ($stage === 0) {
                $base->where(function ($query) {
                    $query->whereNull('r.intMahnstufe')->orWhere('r.intMahnstufe', 0);
                });
            } else {
                $base->where('r.intMahnstufe', $stage);
            }
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $base->where(function ($query) use ($q) {
                \App\Support\CaseInsensitiveSearch::whereLike($query, 'r.strKundenNameAufRechnung', "%{$q}%");
                \App\Support\CaseInsensitiveSearch::whereLike($query, 'ra.strName', "%{$q}%", 'or');
                if (ctype_digit($q)) {
                    $query->orWhere('r.intRechNr', (int) $q)
                        ->orWhere('r.intAufNr', (int) $q)
                        ->orWhere('a.intKID', (int) $q);
                }
            });
        }

        /** @var LengthAwarePaginator $invoices */
        $invoices = $base->orderBy('r.datFaelligkeitsDatum')->orderBy('r.intRechNr')
            ->paginate(100)->withQueryString();

        $customerIds = $invoices->getCollection()->pluck('intKID')->filter()->unique()->values();
        $customerLocks = collect();
        if ($customerIds->isNotEmpty()) {
            $locked = $grammar->wrap('lr.datKundeGesperrtAm');
            $unlocked = $grammar->wrap('lr.datKundensperrungAufgehobenAm');
            $lockedAlias = $grammar->wrap('lockedAt');
            $unlockedAlias = $grammar->wrap('unlockedAt');
            $customerLocks = $db->table('tblRechnung as lr')
                ->join('tblAuftrag as la', 'la.intAufNr', '=', 'lr.intAufNr')
                ->whereIn('la.intKID', $customerIds)
                ->groupBy('la.intKID')
                ->select('la.intKID')
                ->selectRaw("MAX({$locked}) AS {$lockedAlias}, MAX({$unlocked}) AS {$unlockedAlias}")
                ->get()->keyBy('intKID');
        }

        $invoices->setCollection($invoices->getCollection()->map(function ($row) use ($now, $customerLocks) {
            $row = $this->decorate($row, $now);
            if ($lock = $customerLocks->get($row->intKID)) {
                $row->isLocked = $lock->lockedAt
                    && (!$lock->unlockedAt || LegacyDbDate::parse($lock->lockedAt)->gt(LegacyDbDate::parse($lock->unlockedAt)));
            }
            return $row;
        }));

        $due = $grammar->wrap('r.datFaelligkeitsDatum');
        $disputed = $grammar->wrap('r.bolRechnungStrittig');
        $followup = $grammar->wrap('r.datRechnungStrittigWiedervorlage');
        $gross = $grammar->wrap('r.fRechnungsbetrag');
        $paid = $grammar->wrap('r.fBezahlterBetrag');
        $credit = $grammar->wrap('r.fGutschrift');
        $writtenOff = $grammar->wrap('r.fVerlustabschreibungsBetrag');

        $summary = $db->table('tblRechnung as r')
            ->join('tblAuftrag as a', 'a.intAufNr', '=', 'r.intAufNr')
            ->where(function ($query) {
                $query->whereNull('r.boolBezahlt')->orWhere('r.boolBezahlt', 0);
            })
            ->selectRaw(
                "COUNT(*) AS open_count,
                 SUM(CASE WHEN {$due} < CAST(CURRENT_TIMESTAMP AS date) THEN 1 ELSE 0 END) AS overdue_count,
                 SUM(CASE WHEN COALESCE(CAST({$disputed} AS INTEGER),0)=1 THEN 1 ELSE 0 END) AS disputed_count,
                 SUM(CASE WHEN COALESCE(CAST({$disputed} AS INTEGER),0)=1 AND {$followup} <= CAST(CURRENT_TIMESTAMP AS date) THEN 1 ELSE 0 END) AS followup_count,
                 SUM(CASE WHEN {$due} < CAST(CURRENT_TIMESTAMP AS date) THEN CASE WHEN COALESCE({$gross},0)-COALESCE({$paid},0)-COALESCE({$credit},0)-COALESCE({$writtenOff},0)>0 THEN COALESCE({$gross},0)-COALESCE({$paid},0)-COALESCE({$credit},0)-COALESCE({$writtenOff},0) ELSE 0 END ELSE 0 END) AS overdue_amount"
            )->first();

        return [
            'invoices' => $invoices,
            'summary' => $summary,
            'status' => $status,
            'writesEnabled' => (bool) config('dunning.writes_enabled'),
            'mailExternalEnabled' => (bool) config('dunning.mail.external_delivery_enabled', false),
            'mailForcedRecipient' => trim((string) config('dunning.mail.force_recipient', '')),
            'now' => $now,
        ];
    }

    public function decorate(object $row, ?CarbonImmutable $now = null): object
    {
        $now ??= CarbonImmutable::now('Europe/Berlin')->startOfDay();
        $gross = (float) ($row->fRechnungsbetrag ?? 0);
        $paid = (float) ($row->fBezahlterBetrag ?? 0);
        $credit = (float) ($row->fGutschrift ?? 0);
        $writtenOff = (float) ($row->fVerlustabschreibungsBetrag ?? 0);
        $principal = max(0, round($gross - $paid - $credit - $writtenOff, 2));

        $row->openPrincipal = $principal;
        $row->totalOpen = round(
            $principal
            + (float) ($row->fMahngebührenAufgelaufen ?? 0)
            + (float) ($row->fVerzugszinsenAufgelaufen ?? 0),
            2
        );

        $due = $row->datFaelligkeitsDatum
            ? LegacyDbDate::parse($row->datFaelligkeitsDatum, 'Europe/Berlin')->startOfDay()
            : null;
        $row->daysOverdue = ($due && $due->lt($now)) ? (int) $due->diffInDays($now) : 0;
        $row->isOverdue = $due?->lt($now) ?? false;
        $row->isLocked = $this->lockedFromRow($row);

        [$stage, $date, $reason] = $this->nextStage($row, $now);
        $row->nextStage = $stage;
        $row->nextStageDate = $date;
        $row->nextStageReason = $reason;
        $row->suggestedFee = $stage ? (float) config("dunning.fees.{$stage}", 0) : 0.0;

        return $row;
    }

    private function nextStage(object $row, CarbonImmutable $now): array
    {
        if ((float) ($row->openPrincipal ?? 0) <= 0) {
            return [null, null, 'Kein offener Hauptbetrag.'];
        }
        if ((bool) ($row->bolRatenzahlung ?? false)) {
            return [null, null, 'Ratenzahlung ist hinterlegt; keine automatische Eskalation.'];
        }
        if ((bool) ($row->bolRechnungStrittig ?? false)) {
            $followup = $row->datRechnungStrittigWiedervorlage
                ? LegacyDbDate::parse($row->datRechnungStrittigWiedervorlage)->startOfDay()
                : null;
            return [null, $followup, 'Rechnung ist als strittig markiert.'];
        }
        if (!$row->datFaelligkeitsDatum) {
            return [null, null, 'Kein Fälligkeitsdatum.'];
        }

        $current = (int) ($row->intMahnstufe ?? 0);
        $due = LegacyDbDate::parse($row->datFaelligkeitsDatum)->startOfDay();

        if ($current <= 0) {
            $date = $due->addDays((int) config('dunning.first_reminder_after_due_days', 3));
            return $now->gte($date)
                ? [1, $date, 'Erste Mahnstufe ist fällig.']
                : [null, $date, 'Wartefrist bis zur ersten Mahnstufe läuft.'];
        }
        if ($current === 1 && $row->datMahnung1Am) {
            $date = LegacyDbDate::parse($row->datMahnung1Am)->startOfDay()
                ->addDays((int) config('dunning.second_reminder_after_days', 7));
            return $now->gte($date)
                ? [2, $date, 'Zweite Mahnstufe ist fällig.']
                : [null, $date, 'Wartefrist nach Mahnung 1 läuft.'];
        }
        if ($current === 2 && $row->datMahnung2Am) {
            $date = LegacyDbDate::parse($row->datMahnung2Am)->startOfDay()
                ->addDays((int) config('dunning.third_reminder_after_days', 7));
            return $now->gte($date)
                ? [3, $date, 'Dritte Mahnstufe ist fällig.']
                : [null, $date, 'Wartefrist nach Mahnung 2 läuft.'];
        }
        if ($current === 3 && $row->datMahnung3Am) {
            $date = LegacyDbDate::parse($row->datMahnung3Am)->startOfDay()
                ->addDays((int) config('dunning.fourth_reminder_after_days', 7));
            return $now->gte($date)
                ? [4, $date, 'Leistungsverweigerung ist fällig.']
                : [null, $date, 'Wartefrist nach Mahnung 3 läuft.'];
        }

        return [null, null, $current >= 4 ? 'Höchste Mahnstufe erreicht.' : 'Mahnhistorie ist unvollständig.'];
    }

    private function lockedFromRow(object $row): bool
    {
        if (!$row->datKundeGesperrtAm) {
            return false;
        }
        if (!$row->datKundensperrungAufgehobenAm) {
            return true;
        }
        return LegacyDbDate::parse($row->datKundeGesperrtAm)
            ->gt(LegacyDbDate::parse($row->datKundensperrungAufgehobenAm));
    }
}

<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>DATEV Rechnungen</title>
<style>
*{box-sizing:border-box}body{margin:0;font:14px Segoe UI,Arial;background:#f4f6f8;color:#1f2937}
.window{max-width:1400px;margin:auto;background:#fff;padding:24px}
.button{display:inline-block;padding:7px 12px;border:1px solid #777;background:#eee;color:#111;text-decoration:none}
.money{text-align:right;white-space:nowrap}
.warn{font-weight:bold;color:#a00}
.report{margin-top:12px;background:#fff;padding:0 6px 10px}
.report-title{background:#c6c6c6;padding:10px 12px;font-size:20px;font-weight:700;line-height:1.2}
.report-table{width:100%;border-collapse:collapse;margin-top:4px;background:#fff}
.report-table th,.report-table td{border:0;padding:3px 6px;vertical-align:top}
.report-table thead th{font-weight:700;border-bottom:2px solid #bdbdbd;text-align:left}
.report-table thead th.money{text-align:right}
.invoice-head td{padding-top:8px;font-size:15px;font-weight:700}
.account-row td:first-child,.desc-row td:first-child{padding-left:38px}
.desc-row td{padding-top:0}
.invoice-sum td{font-weight:700;border-bottom:6px solid #111;padding-top:4px;padding-bottom:4px}
.invoice-sum .label{text-align:left}
.grand-total td{font-size:15px;font-weight:700;border-top:2px solid #777;padding-top:8px}
.count{white-space:nowrap}
.standard-table{width:100%;border-collapse:collapse;background:#fff;margin-top:12px}
.standard-table th,.standard-table td{border:1px solid #aaa;padding:5px;vertical-align:top}
.standard-table th{background:#ddd}
</style>
</head>
<body>
<x-page-help title="DATEV und Bilanzen">Hier liegen DATEV-Prüfungen, Kundenkonten, Produktzuordnungen und Rechnungsdaten für Buchhaltungsexporte. Listen und Exporte sind lesend; Pflegefunktionen verändern Zuordnungen und sollten nur nach fachlicher Prüfung gespeichert werden.</x-page-help>
<div class="window"><div style="text-align:right"><a href="{{ route('frontend.switch','classic') }}">← Zur klassischen Ansicht</a></div>
<form method="get"><input type="hidden" name="variante" value="{{ $variant }}">Von <input type="date" name="von" value="{{ $von }}"> bis <input type="date" name="bis" value="{{ $bis }}"> <button type="submit">Anzeigen</button></form>
@if($errors->any())<p class="warn">{{ $errors->first() }}</p>@endif
<p><a class="button" href="{{ route('datev.index') }}">Zurück</a> @if($variant === 'kurz')<a class="button" href="{{ route('datev.rechnungen.pdf', ['von'=>$von,'bis'=>$bis]) }}" download data-db-inline="1">Als PDF exportieren</a>@endif</p>

@if($variant === 'kurz')
<div class="report">
    <div class="report-title">DATEV Informationen zu Rechnungen von {{ \Carbon\Carbon::parse($von)->format('d.m.Y') }} bis<br>{{ \Carbon\Carbon::parse($bis)->format('d.m.Y') }}</div>
    <table class="report-table">
        <colgroup>
            <col style="width:42%">
            <col style="width:12%">
            <col style="width:12%">
            <col style="width:10%">
            <col style="width:24%">
        </colgroup>
        <thead>
            <tr><th>DATEV Produkt-Konto</th><th class="money">Netto</th><th class="money">Steuer</th><th class="money">Steuer-%</th><th class="money">Brutto</th></tr>
        </thead>
        <tbody>
        @forelse($rechnungen as $rechnung)
            <tr class="invoice-head">
                <td colspan="5">Rechnung {{ $rechnung->intRechNr }} vom {{ \App\Support\LegacyDbDate::parse($rechnung->datRechnungsDatum)->format('d.m.Y') }} (Kundenkonto {{ $rechnung->datevKunde }})</td>
            </tr>
            @foreach($rechnung->positionen as $position)
                <tr class="account-row">
                    <td class="{{ $position->datevProdukt==='NICHT VORHANDEN'?'warn':'' }}">{{ $position->datevProdukt }}</td>
                    <td class="money">{{ number_format($position->netto,2,',','.') }} €</td>
                    <td class="money">{{ number_format($position->steuer,2,',','.') }} €</td>
                    <td class="money">{{ $position->steuerProzent === null ? '' : $position->steuerProzent }}</td>
                    <td></td>
                </tr>
                <tr class="desc-row">
                    <td class="{{ $position->datevProdukt==='NICHT VORHANDEN'?'warn':'' }}">{{ $position->datevProdukt }}-{{ $position->datevProduktBezeichnung }} <span class="count">({{ $position->anzahl }} Posten)</span></td>
                    <td></td><td></td><td></td>
                    <td class="money">{{ number_format($position->brutto,2,',','.') }} €</td>
                </tr>
            @endforeach
            <tr class="invoice-sum">
                <td class="label" colspan="4">Summe</td>
                <td class="money">{{ number_format($rechnung->brutto,2,',','.') }} €</td>
            </tr>
        @empty
            <tr><td colspan="5">Keine Daten im gewählten Zeitraum.</td></tr>
        @endforelse
        @if($rechnungen->isNotEmpty())
            <tr class="grand-total">
                <td colspan="4">Gesamtsumme</td>
                <td class="money">{{ number_format($gesamtsumme->brutto,2,',','.') }} €</td>
            </tr>
        @endif
        </tbody>
    </table>
</div>
@else
<h2>DATEV Informationen zu Rechnungen · ausführlich</h2>
<table class="standard-table">
<thead><tr><th>Rechnung</th><th>Datum</th><th>Kundenkonto</th><th>Produktkonto</th><th>Position</th><th>Beschreibung</th><th>Netto</th><th>Steuer</th><th>Brutto</th></tr></thead>
<tbody>
@forelse($rows as $r)
<tr>
<td>{{ $r->intRechNr }}</td>
<td>{{ \App\Support\LegacyDbDate::parse($r->datRechnungsDatum)->format('d.m.Y') }}</td>
<td class="{{ str_starts_with($r->datevKunde,'SOFORT')?'warn':'' }}">{{ $r->datevKunde }}</td>
<td class="{{ $r->datevProdukt==='NICHT VORHANDEN'?'warn':'' }}">{{ $r->datevProdukt }}<br>{{ $r->datevProduktBezeichnung }}</td>
<td>{{ $r->intAufPosID }}</td>
<td>{!! nl2br(e($r->strKopieBeschreibung)) !!}</td>
<td class="money">{{ number_format($r->betragR,2,',','.') }} €</td>
<td class="money">{{ number_format($r->steuernR,2,',','.') }} €</td>
<td class="money">{{ number_format($r->bruttoR,2,',','.') }} €</td>
</tr>
@empty
<tr><td colspan="9">Keine Daten im gewählten Zeitraum.</td></tr>
@endforelse
</tbody>
</table>
@endif
</div>
<script src="{{ asset('js/db-window-manager.js') }}"></script>
</body>
</html>
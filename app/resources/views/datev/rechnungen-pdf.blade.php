<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>DATEV Kontierungsübersicht</title>
<style>
@page{margin:14mm 14mm 14mm 14mm}
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#111}
.header{background:#c6c6c6;padding:9px 10px;font-size:15px;font-weight:bold;line-height:1.25;margin-bottom:5px}
.report-head,.invoice-table,.total-table{width:100%;border-collapse:collapse;table-layout:fixed}
.report-head{margin-bottom:2px}
.report-head th,.invoice-table td,.total-table td{padding:2px 4px;vertical-align:top}
.report-head th{font-weight:bold;border-bottom:1.5px solid #aaa;text-align:left}
.money{text-align:right;white-space:nowrap}
.invoice-block{page-break-inside:avoid;break-inside:avoid;margin:0;padding:0}
.invoice-table{page-break-inside:avoid;break-inside:avoid;margin:0 0 2px 0}
.invoice-head td{padding-top:7px;font-size:10px;font-weight:bold}
.account-row td:first-child,.desc-row td:first-child{padding-left:25px}
.desc-row td{padding-top:0}
.invoice-sum td{font-weight:bold;border-bottom:4px solid #111;padding-top:3px;padding-bottom:3px}
.grand-total td{font-size:10px;font-weight:bold;border-top:1.5px solid #777;padding-top:6px}
.footer{margin-top:12px;background:#c6c6c6;padding:6px 7px;font-size:8px}
</style>
</head>
<body>
<div class="header">DATEV Informationen zu Rechnungen von {{ \Carbon\Carbon::parse($von)->format('d.m.Y') }} bis<br>{{ \Carbon\Carbon::parse($bis)->format('d.m.Y') }}</div>

<table class="report-head">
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
</table>

@forelse($rechnungen as $rechnung)
<div class="invoice-block">
<table class="invoice-table">
<colgroup>
<col style="width:42%">
<col style="width:12%">
<col style="width:12%">
<col style="width:10%">
<col style="width:24%">
</colgroup>
<tbody>
<tr class="invoice-head"><td colspan="5">Rechnung {{ $rechnung->intRechNr }} vom {{ \App\Support\LegacyDbDate::parse($rechnung->datRechnungsDatum)->format('d.m.Y') }} (Kundenkonto {{ $rechnung->datevKunde }})</td></tr>
@foreach($rechnung->positionen as $position)
<tr class="account-row">
<td>{{ $position->datevProdukt }}</td>
<td class="money">{{ number_format($position->netto,2,',','.') }} €</td>
<td class="money">{{ number_format($position->steuer,2,',','.') }} €</td>
<td class="money">{{ $position->steuerProzent === null ? '' : $position->steuerProzent }}</td>
<td></td>
</tr>
<tr class="desc-row">
<td>{{ $position->datevProdukt }}-{{ $position->datevProduktBezeichnung }} ({{ $position->anzahl }} Posten)</td>
<td></td><td></td><td></td>
<td class="money">{{ number_format($position->brutto,2,',','.') }} €</td>
</tr>
@endforeach
<tr class="invoice-sum"><td colspan="4">Summe</td><td class="money">{{ number_format($rechnung->brutto,2,',','.') }} €</td></tr>
</tbody>
</table>
</div>
@empty
<table class="invoice-table"><tr><td>Keine Daten im gewählten Zeitraum.</td></tr></table>
@endforelse

@if($rechnungen->isNotEmpty())
<table class="total-table">
<colgroup>
<col style="width:42%">
<col style="width:12%">
<col style="width:12%">
<col style="width:10%">
<col style="width:24%">
</colgroup>
<tr class="grand-total"><td colspan="4">Gesamtsumme</td><td class="money">{{ number_format($gesamtsumme->brutto,2,',','.') }} €</td></tr>
</table>
@endif

<div class="footer">Erstellt am {{ $generatedAt->format('d.m.Y H:i') }}</div>
</body>
</html>
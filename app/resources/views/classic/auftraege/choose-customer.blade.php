<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Neuer Auftrag – Kunde auswählen</title>
<style>
body{font:13px Arial;background:#d9d9d9;padding:12px}.window{max-width:1100px;margin:auto;background:#efefef;border:1px solid #888;padding:14px}
.toolbar{display:flex;gap:8px;margin:12px 0}.toolbar input{padding:6px;width:360px}.button{display:inline-block;padding:7px 12px;border:1px solid #777;background:#eee;color:#111;text-decoration:none}
table{width:100%;border-collapse:collapse;background:#fff}th,td{border:1px solid #aaa;padding:6px;text-align:left}th{background:#ddd}.muted{color:#666}
</style>
</head>
<body>
<x-page-help title="Neuer Auftrag">Wähle zuerst den Kunden. Danach öffnet sich eine leere Auftragsmaske für den gewählten Kunden.</x-page-help>
<div class="window">
<div style="text-align:right;margin-bottom:10px"><a href="{{ route('frontend.switch', 'modern') }}">Zum neuen Frontend wechseln →</a></div>
<h2>Neuer Auftrag</h2>
<p><a class="button" href="{{ route('auftraege.index') }}">Abbrechen</a></p>
<p>Bitte zuerst einen Kunden auswählen.</p>
<form class="toolbar" method="get">
<input name="q" value="{{ request('q') }}" placeholder="Kundennummer, Name, PLZ oder Ort" autofocus>
<button class="button" type="submit">Suchen</button>
<a class="button" href="{{ route('auftraege.create') }}">Zurücksetzen</a>
</form>
<table>
<thead><tr><th>Kundennr.</th><th>Name</th><th>PLZ</th><th>Ort</th><th></th></tr></thead>
<tbody>
@forelse($kunden as $kunde)
<tr>
<td>{{ $kunde->intID }}</td>
<td>{{ $kunde->strName }}</td>
<td>{{ $kunde->strPLZ }}</td>
<td>{{ $kunde->strOrt }}</td>
<td><a class="button" href="{{ route('kunden.auftraege.create',$kunde->intID) }}">Auswählen</a></td>
</tr>
@empty
<tr><td colspan="5">Keine Kunden gefunden.</td></tr>
@endforelse
</tbody>
</table>
<div style="margin-top:12px">{{ $kunden->links() }}</div>
</div>
<script src="{{ asset('js/db-window-manager.js') }}"></script>
</body>
</html>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Neuer Auftrag – Kunde auswählen</title>
<style>
*{box-sizing:border-box}body{margin:0;font:14px Segoe UI,Arial;background:#f4f6f8;color:#1f2937}.page{max-width:1150px;margin:auto;padding:32px}
.card{background:#fff;border-radius:12px;box-shadow:0 2px 8px #0001;padding:24px}.toolbar{display:flex;gap:8px;margin:16px 0}.toolbar input{flex:1;max-width:460px;padding:10px;border:1px solid #cbd5e1;border-radius:7px}
.button{display:inline-block;padding:9px 13px;border-radius:7px;background:#0369a1;color:#fff;text-decoration:none;border:0}table{width:100%;border-collapse:collapse}th,td{padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:left}
th{font-size:12px;text-transform:uppercase;color:#64748b}a{color:#0369a1;text-decoration:none}
</style>
</head>
<body>
<x-page-help title="Neuer Auftrag">Wähle zuerst den Kunden. Danach öffnet sich eine leere Auftragsmaske für den gewählten Kunden.</x-page-help>
<div class="page">
<div style="text-align:right;margin-bottom:10px"><a href="{{ route('frontend.switch', 'classic') }}">← Zur klassischen Ansicht</a></div>
<a class="button" href="{{ route('auftraege.index') }}">← Auftragsverwaltung</a>
<h1>Neuer Auftrag</h1>
<div class="card">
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
<div style="margin-top:16px">{{ $kunden->links() }}</div>
</div>
</div>
<script src="{{ asset('js/db-window-manager.js') }}"></script>
</body>
</html>
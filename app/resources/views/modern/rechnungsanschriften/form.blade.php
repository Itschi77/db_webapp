<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rechnungsanschrift · {{ $kunde->strName }}</title>
<style>
*{box-sizing:border-box}body{margin:0;font:14px Segoe UI,Arial;background:#f4f6f8;color:#1f2937}
.page{max-width:980px;margin:auto;padding:32px}a{color:#0369a1;text-decoration:none}
h1{margin:12px 0 18px}.card{background:#fff;border-radius:12px;box-shadow:0 2px 8px #0001;padding:24px;margin-bottom:18px}
.card h2{margin:0 0 18px;font-size:18px;border-bottom:1px solid #e5e7eb;padding-bottom:10px}
.form-grid{display:grid;grid-template-columns:180px 1fr;gap:10px 14px;align-items:center}
label{color:#64748b}.form-grid input{width:100%;padding:9px 10px;border:1px solid #ccd2d8;border-radius:6px;background:#fff}
.checks{display:flex;gap:24px;flex-wrap:wrap;margin-top:18px}.checks label{color:#1f2937}.checks input{margin-right:6px}
.hint{font-size:12px;color:#64748b;margin-top:4px}.actions{display:flex;gap:10px;margin-top:20px}.button,button{padding:10px 16px;border:0;border-radius:8px;background:#0069c2;color:#fff;text-decoration:none;cursor:pointer}.secondary{background:#e5e7eb;color:#111827}.err{padding:10px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;margin-bottom:14px}
@media(max-width:700px){.page{padding:18px}.form-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="page">
<a href="{{ route('kunden.rechnungsanschriften.index',$kunde->intID) }}">← Rechnungsanschriften</a>
<h1>{{ $anschrift->exists ? 'Rechnungsanschrift bearbeiten' : 'Neue Rechnungsanschrift' }}</h1>
@if($errors->any())<div class="err">{{ implode(' · ',$errors->all()) }}</div>@endif
<form method="POST" action="{{ $anschrift->exists ? route('kunden.rechnungsanschriften.update',[$kunde->intID,$anschrift->intID]) : route('kunden.rechnungsanschriften.store',$kunde->intID) }}">
@csrf @if($anschrift->exists) @method('PUT') @endif

<div class="card">
<h2>Rechnungsanschrift</h2>
<div class="form-grid">
<label>Name</label><input name="strName" value="{{ old('strName',$anschrift->strName) }}" required>
<label>Zu Händen</label><input name="strZuHaenden" value="{{ old('strZuHaenden',$anschrift->strZuHaenden) }}">
<label>Straße</label><input name="strStrasse" value="{{ old('strStrasse',$anschrift->strStrasse) }}">
<label>Ort</label><input name="strOrt" value="{{ old('strOrt',$anschrift->strOrt) }}">
<label>PLZ</label><input name="strPLZ" value="{{ old('strPLZ',$anschrift->strPLZ) }}">
<label>USt-IdNr.</label><input name="strUStIdNr" value="{{ old('strUStIdNr',$anschrift->strUStIdNr) }}">
<label>Rechnungsmail</label><input type="email" name="strEmail" value="{{ old('strEmail',$anschrift->strEmail) }}">
</div>
</div>

<div class="card">
<h2>Bankverbindung <span class="hint">(optional)</span></h2>
<div class="form-grid">
<label>Kontoinhaber</label><input name="strInhaber" value="{{ old('strInhaber',$anschrift->strInhaber) }}">
<label>Kontonummer</label><div><input name="strKontoNr" value="{{ old('strKontoNr',$anschrift->strKontoNr) }}"><div class="hint">Nur Zahlen, sofern historisch als Kontonummer geführt.</div></div>
<label>BLZ</label><input name="strBLZ" value="{{ old('strBLZ',$anschrift->strBLZ) }}">
<label>Institut</label><input name="strInstitut" value="{{ old('strInstitut',$anschrift->strInstitut) }}">
<label>BIC</label><div><input name="strBIC" value="{{ old('strBIC',$anschrift->strBIC) }}"><div class="hint">Keine Leerzeichen.</div></div>
<label>IBAN</label><div><input name="strIBAN" value="{{ old('strIBAN',$anschrift->strIBAN) }}"><div class="hint">Keine Leerzeichen.</div></div>
<label>Käuferreferenz (BT-10)</label><input name="strKundenreferenz" value="{{ old('strKundenreferenz',$anschrift->strKundenreferenz) }}">
</div>
<div class="checks">
<label><input type="checkbox" name="boolErstlastschrift" value="1" @checked(old('boolErstlastschrift',$anschrift->boolErstlastschrift))> Erstlastschrift</label>
<label><input type="checkbox" name="boolSEPA" value="1" @checked(old('boolSEPA',$anschrift->boolSEPA))> SEPA-Lastschrift</label>
</div>
</div>

<div class="card">
<h2>XRechnung</h2>
<div class="checks" style="margin:0 0 18px"><label><input type="checkbox" name="boolXRechnung" value="1" @checked(old('boolXRechnung',$anschrift->boolXRechnung))> XRechnung</label></div>
<div class="form-grid">
<label>Leitweg-ID</label><input name="strLeitwegId" value="{{ old('strLeitwegId',$anschrift->strLeitwegId) }}">
<label>Lieferanten-ID</label><div><input name="strLieferantenId" value="{{ old('strLieferantenId',$anschrift->strLieferantenId) }}"><div class="hint">Lieferanten-ID, unter der tops.net bei diesem Kunden geführt wird.</div></div>
</div>
</div>

<div class="actions"><button type="submit">Speichern</button><a class="button secondary" href="{{ route('kunden.rechnungsanschriften.index',$kunde->intID) }}">Abbrechen</a></div>
</form>
</div>
<script src="{{ asset('js/db-window-manager.js') }}"></script>
</body>
</html>
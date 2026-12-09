<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rechnungsanschrift - {{ $kunde->strName }}</title>
<style>
*{box-sizing:border-box}body{font:13px Arial;background:#d9d9d9;padding:12px;color:#111}
.window{max-width:760px;margin:auto;background:#efefef;border:1px solid #888;padding:14px}
h2{margin:0 0 12px}.section{margin-top:16px}.section-title{color:#0000cc;font-weight:bold;border-bottom:2px solid #0000cc;padding-bottom:3px;margin-bottom:9px}
.field{display:grid;grid-template-columns:155px 1fr;gap:8px;align-items:center;margin-bottom:7px}
input{width:100%;padding:5px;border:1px solid #999;background:#fff}
.checks{display:grid;gap:7px;margin:8px 0 0 163px}.checks input{width:auto}
.actions{display:flex;gap:8px;margin-top:18px}.button,button{padding:7px 12px;border:1px solid #777;background:#eee;color:#111;text-decoration:none}
.hint{font-size:11px;color:#555;margin-top:2px}
.err{background:#fee;border:1px solid #b91c1c;padding:8px;margin-bottom:10px}
</style>
</head>
<body>
<div class="window">
<h2>Rechnungsanschrift</h2>
@if($errors->any())<div class="err">{{ implode(' · ',$errors->all()) }}</div>@endif
<form method="POST" action="{{ $anschrift->exists ? route('kunden.rechnungsanschriften.update',[$kunde->intID,$anschrift->intID]) : route('kunden.rechnungsanschriften.store',$kunde->intID) }}">
@csrf @if($anschrift->exists) @method('PUT') @endif

<div class="section">
<div class="section-title">Rechnungsanschrift</div>
<div class="field"><label>Name</label><input name="strName" value="{{ old('strName',$anschrift->strName) }}" required></div>
<div class="field"><label>Zu Händen</label><input name="strZuHaenden" value="{{ old('strZuHaenden',$anschrift->strZuHaenden) }}"></div>
<div class="field"><label>Straße</label><input name="strStrasse" value="{{ old('strStrasse',$anschrift->strStrasse) }}"></div>
<div class="field"><label>Ort</label><input name="strOrt" value="{{ old('strOrt',$anschrift->strOrt) }}"></div>
<div class="field"><label>PLZ</label><input name="strPLZ" value="{{ old('strPLZ',$anschrift->strPLZ) }}"></div>
<div class="field"><label>USt-IdNr.</label><input name="strUStIdNr" value="{{ old('strUStIdNr',$anschrift->strUStIdNr) }}"></div>
<div class="field"><label>Rechnungsmail</label><input type="email" name="strEmail" value="{{ old('strEmail',$anschrift->strEmail) }}"></div>
</div>

<div class="section">
<div class="section-title">Bankverbindung (optional)</div>
<div class="field"><label>Kontoinhaber</label><input name="strInhaber" value="{{ old('strInhaber',$anschrift->strInhaber) }}"></div>
<div class="field"><label>Kontonummer</label><div><input name="strKontoNr" value="{{ old('strKontoNr',$anschrift->strKontoNr) }}"><div class="hint">Nur Zahlen, sofern historisch als Kontonummer geführt.</div></div></div>
<div class="field"><label>BLZ</label><input name="strBLZ" value="{{ old('strBLZ',$anschrift->strBLZ) }}"></div>
<div class="field"><label>Institut</label><input name="strInstitut" value="{{ old('strInstitut',$anschrift->strInstitut) }}"></div>
<div class="field"><label>BIC</label><div><input name="strBIC" value="{{ old('strBIC',$anschrift->strBIC) }}"><div class="hint">Keine Leerzeichen.</div></div></div>
<div class="field"><label>IBAN</label><div><input name="strIBAN" value="{{ old('strIBAN',$anschrift->strIBAN) }}"><div class="hint">Keine Leerzeichen.</div></div></div>
<div class="field"><label>Käuferreferenz (BT-10)</label><input name="strKundenreferenz" value="{{ old('strKundenreferenz',$anschrift->strKundenreferenz) }}"></div>
<div class="checks">
<label><input type="checkbox" name="boolErstlastschrift" value="1" @checked(old('boolErstlastschrift',$anschrift->boolErstlastschrift))> Erstlastschrift</label>
<label><input type="checkbox" name="boolSEPA" value="1" @checked(old('boolSEPA',$anschrift->boolSEPA))> SEPA-Lastschrift</label>
</div>
</div>

<div class="section">
<div class="section-title">XRechnung</div>
<div class="checks" style="margin-left:0"><label><input type="checkbox" name="boolXRechnung" value="1" @checked(old('boolXRechnung',$anschrift->boolXRechnung))> XRechnung</label></div>
<div class="field"><label>Leitweg-ID</label><input name="strLeitwegId" value="{{ old('strLeitwegId',$anschrift->strLeitwegId) }}"></div>
<div class="field"><label>Lieferanten-ID</label><div><input name="strLieferantenId" value="{{ old('strLieferantenId',$anschrift->strLieferantenId) }}"><div class="hint">Lieferanten-ID, unter der tops.net bei diesem Kunden geführt wird.</div></div></div>
</div>

<div class="actions"><button type="submit">Speichern</button><a class="button" href="{{ route('kunden.rechnungsanschriften.index',$kunde->intID) }}">Abbrechen</a></div>
</form>
</div>
<script src="{{ asset('js/db-window-manager.js') }}"></script>
</body>
</html>
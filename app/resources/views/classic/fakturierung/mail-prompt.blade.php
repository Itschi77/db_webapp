<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rechnung versenden</title>
<style>
body{font-family:Tahoma,Arial,sans-serif;background:#d9d9d9;margin:0;padding:18px;color:#111}.window{max-width:760px;margin:auto;background:#efefef;border:1px solid #777}.titlebar{padding:10px 12px;font-weight:700;font-size:18px;background:#f5f5f5;border-bottom:1px solid #aaa}.body{padding:18px;background:#fff}.row{margin:10px 0}.btn{font:inherit;padding:8px 16px;border:1px solid #888;background:#eee;color:#111;text-decoration:none;cursor:pointer}.primary{font-weight:700}.warning{background:#fff4c7;border:1px solid #c99;padding:9px;margin:10px 0}.ok{background:#eaf7ee;border:1px solid #7aa987;padding:9px;margin:10px 0}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
</style></head><body>
<div class="window">
<div class="titlebar">Rechnung {{ $invoice->intRechNr }} · E-Mail-Versand</div>
<div class="body">
@if(session('status'))<div class="ok">{{ session('status') }}</div>@endif
@error('mail')<div class="warning">{{ $message }}</div>@enderror
<div class="row"><strong>Auftrag:</strong> {{ $invoice->intAufNr }}</div>
<div class="row"><strong>Kunde / Rechnungsanschrift:</strong> {{ $address->strName ?? '–' }}</div>
<div class="row"><strong>E-Mailadresse:</strong> {{ $address->strEmail ?? '–' }}</div>
<div class="row"><strong>PDF:</strong> Die erzeugte Rechnung liegt bereits in der Rechnungsablage.</div>
@if(!$externalDelivery)
<div class="warning"><strong>Produktivversand ist derzeit gesperrt.</strong> Beim Senden wird die Rechnung nur an den konfigurierten Testempfänger {{ $forcedRecipient ?: '–' }} geschickt.</div>
@endif
<p>Soll die Rechnung jetzt per E-Mail verschickt werden?</p>
<div class="actions">
<form method="post" action="{{ route('fakturierung.mail-send',$invoice->intID) }}">@csrf<button class="btn primary" type="submit">Ja, E-Mail mit Rechnung versenden</button></form>
<a class="btn" href="{{ $returnUrl }}">Nein, ohne E-Mail zum Rechnungslauf zurück</a>
</div>
</div></div>
<script src="{{ asset('js/db-window-manager.js') }}"></script>
</body></html>
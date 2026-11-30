<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>JANUS SSO-Recovery</title>
<style>
*{box-sizing:border-box}body{font-family:system-ui,Segoe UI,Arial;background:#f3f6fa;color:#172033;margin:0}.page{max-width:1180px;margin:auto;padding:28px}
.top,.section-head,.actions{display:flex;align-items:center;gap:10px}.top,.section-head{justify-content:space-between}.top h1,.section-head h2{margin:0}.subtitle,.muted{color:#667085}.subtitle{margin-top:4px}.muted{font-size:12px}
.section{background:#fff;border:1px solid #dfe5ee;border-radius:13px;box-shadow:0 3px 14px #1f29370c;padding:18px;margin-top:16px}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}.card{border:1px solid #e1e7ef;border-radius:10px;padding:14px;background:#f9fbfd}.card strong{display:block;margin-bottom:4px}.ok{color:#176b3a}.bad{color:#b42318}.warn{color:#9a6700}
.flash{padding:11px 13px;border-radius:8px;margin-top:12px;background:#e8f7ee}.flash.error{background:#fff0ee;color:#b42318}.note{padding:11px 13px;border-radius:8px;background:#fff8e7;border:1px solid #f1d89b;font-size:13px;margin-top:12px}
.btn{border:0;border-radius:7px;background:#1f4f8a;color:#fff;padding:9px 12px;font-weight:750;cursor:pointer;font-size:12px}.btn.red{background:#b42318}.btn.gray{background:#526071}
.actions{flex-wrap:wrap;margin-top:12px}.mono{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:12px}.statusline{display:grid;grid-template-columns:160px 1fr;gap:7px 12px;margin-top:12px;font-size:13px}.statusline span:nth-child(odd){color:#667085}
input{padding:8px;border:1px solid #ccd3df;border-radius:7px;font:inherit}
@media(max-width:800px){.grid{grid-template-columns:1fr}.top{align-items:flex-start;flex-direction:column}}
</style></head>
<body><main class="page">
<div class="top">
<div><h1>JANUS SSO-Recovery</h1><div class="subtitle">Break-Glass-Zugang · angemeldet als {{ $recoveryUser }}</div></div>
<form method="post" action="{{ route('recovery.logout') }}">@csrf<button class="btn gray" type="submit">Abmelden</button></form>
</div>

<div class="note"><strong>Bewusst eingeschränkt:</strong> Hier lassen sich ausschließlich Kerberos/SPNEGO, der HTTP-Keytab und nginx prüfen bzw. reparieren. Fachliche JANUS-Daten sind über diesen Zugang nicht erreichbar.</div>

@if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
@if(session('error'))<div class="flash error">{{ session('error') }}</div>@endif
@if(session('authz_result'))<div class="flash">{{ session('authz_result') }}</div>@endif
@if($hostError)<div class="flash error">{{ $hostError }}</div>@endif

@if($status)
@php
$kvnoMatch = ($status['source_kvno'] ?? null) !== null && ($status['source_kvno'] ?? null) === ($status['nginx_kvno'] ?? null);
@endphp
<section class="section">
<div class="section-head"><div><h2>Kerberos / SPN</h2><div class="muted">Aktueller Zustand der beiden Keytabs</div></div><strong class="{{ $kvnoMatch ? 'ok' : 'bad' }}">{{ $kvnoMatch ? 'KVNO synchron' : 'KVNO abweichend' }}</strong></div>
<div class="grid">
<div class="card"><strong>Service Principal</strong><span class="mono">{{ $status['principal'] ?? '–' }}</span></div>
<div class="card"><strong>Maschinen-Keytab</strong><span>KVNO {{ $status['source_kvno'] ?? '–' }}</span><div class="muted">{{ $status['source_mtime'] ?? '–' }}</div></div>
<div class="card"><strong>nginx-Keytab</strong><span>KVNO {{ $status['nginx_kvno'] ?? '–' }}</span><div class="muted">{{ $status['nginx_mtime'] ?? '–' }}</div></div>
</div>
<div class="actions">
<form method="post" action="{{ route('recovery.sync') }}" onsubmit="return confirm('HTTP-Keytab aus dem aktuellen Maschinen-Keytab synchronisieren?')">@csrf<button class="btn" type="submit">SSO reparieren / Keytab synchronisieren</button></form>
<form method="post" action="{{ route('recovery.nginx.reload') }}" onsubmit="return confirm('nginx-Konfiguration prüfen und nginx neu laden?')">@csrf<button class="btn gray" type="submit">nginx prüfen & neu laden</button></form>
</div>
</section>

<section class="section">
<div class="section-head"><div><h2>Dienste</h2><div class="muted">Hostseitige Komponenten des SSO-Pfads</div></div></div>
<div class="grid">
@foreach([
['nginx','nginx'],
['sssd','SSSD'],
['authz_helper','AD-Gruppen-Helper'],
['sync_timer','Keytab-Sync-Timer'],
['nginx_config','nginx-Konfiguration'],
] as [$key,$label])
@php $value=$status[$key] ?? 'unbekannt'; $good=in_array($value,['active','enabled','ok','running'],true); @endphp
<div class="card"><strong>{{ $label }}</strong><span class="{{ $good ? 'ok' : 'bad' }}">{{ $value }}</span></div>
@endforeach
<div class="card"><strong>Host</strong><span>{{ $status['hostname'] ?? '–' }}</span><div class="muted">{{ $status['time'] ?? '–' }}</div></div>
</div>
</section>

<section class="section">
<div class="section-head"><div><h2>AD-Auflösung testen</h2><div class="muted">Prüft lokal über SSSD, ob ein Benutzer aufgelöst wird und welche JANUS-Gruppen erkannt werden.</div></div></div>
<form method="post" action="{{ route('recovery.authz') }}" class="actions">@csrf
<input name="username" required pattern="[A-Za-z0-9._-]{1,64}" placeholder="z. B. saschaw">
<button class="btn" type="submit">Benutzer prüfen</button>
</form>
</section>

<section class="section">
<h2 style="margin-top:0">Letzte Helper-Ausgabe</h2>
<div class="statusline">
<span>Timer nächster Lauf</span><span>{{ $status['timer_next'] ?? '–' }}</span>
<span>Recovery-Helper</span><span class="ok">erreichbar</span>
</div>
</section>
@endif
</main></body></html>

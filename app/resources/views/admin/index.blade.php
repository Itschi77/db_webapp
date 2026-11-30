<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Administration</title>
<style>
*{box-sizing:border-box}body{font-family:system-ui,Segoe UI,Arial;background:#f3f6fa;color:#172033;margin:0}
.page{max-width:1450px;margin:auto;padding:28px}.top,.section-head,.profile-head,.actions{display:flex;align-items:center;gap:12px}
.top,.section-head,.profile-head{justify-content:space-between}.top h1,.section-head h2,.profile-head h3{margin:0}
.subtitle,.muted{color:#667085}.subtitle{margin-top:4px}.muted{font-size:12px}
.summary{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:18px}.summary-card,.section{background:#fff;border:1px solid #dfe5ee;border-radius:13px;box-shadow:0 3px 14px #1f29370c}
.summary-card{padding:15px}.summary-card strong{display:block;font-size:24px}.section{margin-top:0;padding:18px}
.admin-layout{display:grid;grid-template-columns:245px minmax(0,1fr);gap:18px;margin-top:18px;align-items:start}.admin-sidebar{position:sticky;top:18px;background:#fff;border:1px solid #dfe5ee;border-radius:13px;box-shadow:0 3px 14px #1f29370c;padding:12px}.admin-sidebar-title{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#667085;padding:7px 9px 10px}.admin-nav{display:flex;flex-direction:column;gap:4px}.admin-nav button{width:100%;border:0;background:transparent;color:#344054;text-align:left;padding:10px 11px;border-radius:8px;font:inherit;font-size:13px;font-weight:650;cursor:pointer}.admin-nav button:hover{background:#f0f4f8}.admin-nav button.is-active{background:#1f4f8a;color:#fff}.admin-nav-separator{height:1px;background:#e7ebf1;margin:6px 4px}.admin-content{min-width:0}.admin-panel{display:none}.admin-panel.is-active{display:block}
.profiles{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px;margin-top:14px}
.profile{border:1px solid #e1e7ef;border-radius:11px;padding:15px;background:#f9fbfd;min-width:0}
.profile-title{display:flex;align-items:center;gap:8px}.status-dot{width:10px;height:10px;border-radius:50%;background:#98a2b3;flex:0 0 auto}
.status-dot.ok{background:#16a34a}.status-dot.error{background:#dc2626}.profile-key{font-family:ui-monospace,monospace;font-size:12px;color:#667085;margin-top:3px}
.meta{display:grid;grid-template-columns:100px 1fr;gap:6px 10px;margin:14px 0;font-size:13px}.meta span:nth-child(odd){color:#667085}.target{overflow-wrap:anywhere}
.test-result{min-height:35px;padding:9px;border-radius:7px;background:#eef2f6;font-size:12px;margin-bottom:12px}.test-result.ok{background:#e8f7ee;color:#176b3a}.test-result.error{background:#fff0ee;color:#b42318}
.btn{display:inline-block;border:0;border-radius:7px;background:#1f4f8a;color:#fff;padding:8px 11px;text-decoration:none;font-weight:700;cursor:pointer;font-size:12px}.btn.gray{background:#526071}
.actions{justify-content:flex-start;flex-wrap:wrap}.testmail{display:flex;gap:6px;flex-wrap:wrap}.testmail input{padding:7px;border:1px solid #ccd3df;border-radius:7px;width:180px}
.empty{padding:18px;color:#667085;border:1px dashed #ccd3df;border-radius:9px}.flash{padding:11px 13px;border-radius:8px;margin-top:12px;background:#e8f7ee}.flash.error{background:#fff0ee;color:#b42318}
details{margin-top:12px}summary{cursor:pointer;font-weight:700}.logs{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-top:12px}.log{display:flex;justify-content:space-between;align-items:center;border:1px solid #e1e7ef;border-radius:8px;padding:10px}
.backup-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}.backup-card{border:1px solid #e1e7ef;border-radius:11px;padding:14px;background:#f9fbfd}.backup-card h3{margin:0 0 10px}.backup-meta{display:grid;grid-template-columns:120px 1fr;gap:6px 10px;font-size:13px}.backup-meta span:nth-child(odd){color:#667085}.backup-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.btn[disabled]{opacity:.45;cursor:not-allowed}.backup-table{width:100%;border-collapse:collapse;margin-top:12px;font-size:13px}.backup-table th,.backup-table td{text-align:left;padding:8px;border-bottom:1px solid #e7ebf1}.sql-note{margin-top:12px;padding:10px;border-radius:8px;background:#fff8e7;border:1px solid #f1d89b;font-size:12px}.sql-note code{font-family:ui-monospace,monospace}
.help-tip{position:relative;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#eef4fb;color:#1f4f8a;font-weight:800;font-size:13px;cursor:help;outline:none;flex:0 0 auto}.help-tip:hover,.help-tip:focus{background:#dbe9f8}.help-tip-icon{line-height:1}.help-tip-popup{display:none;position:absolute;right:0;top:30px;z-index:50;width:min(360px,80vw);padding:11px 12px;border:1px solid #cfd9e6;border-radius:9px;background:#fff;color:#253247;box-shadow:0 8px 24px #0002;font-size:12px;font-weight:400;line-height:1.45;text-align:left}.help-tip-popup strong{display:block;margin-bottom:5px;color:#172033;font-size:13px}.help-tip-popup span{display:block}.help-tip:hover .help-tip-popup,.help-tip:focus .help-tip-popup,.help-tip:focus-within .help-tip-popup{display:block}.help-head-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
@media(max-width:900px){.summary{grid-template-columns:repeat(2,1fr)}.profiles,.logs,.backup-grid{grid-template-columns:1fr}.admin-layout{grid-template-columns:1fr}.admin-sidebar{position:static;overflow-x:auto}.admin-nav{flex-direction:row;min-width:max-content}.admin-nav button{width:auto;white-space:nowrap}.admin-nav-separator{width:1px;height:28px;margin:2px 4px}}@media(max-width:560px){.summary{grid-template-columns:1fr}.page{padding:16px}.top{align-items:flex-start}}
</style></head>
<body><main class="page">
<div class="top"><div><h1>Administration</h1><div class="subtitle">Verbindungen, Systemstatus und Protokolle</div></div><a href="{{ route('dashboard') }}">← Hauptmenü</a></div>
@if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
@if(session('error'))<div class="flash error">{{ session('error') }}</div>@endif
@php
$dbProfiles=$profiles->whereIn('type',['sqlserver','postgres']);
$mailProfiles=$profiles->where('type','smtp');
$filesystemProfiles=$profiles->where('type','filesystem');
$httpProfiles=$profiles->where('type','http');
$otherProfiles=$profiles->whereNotIn('type',['sqlserver','postgres','smtp','filesystem','http']);
$okCount=$profiles->where('last_test_status','ok')->count();
$errorCount=$profiles->where('last_test_status','error')->count();
@endphp
<div class="summary">
<div class="summary-card"><span class="muted">Verbindungen</span><strong>{{ $profiles->count() }}</strong></div>
<div class="summary-card"><span class="muted">Aktiv</span><strong>{{ $profiles->where('active',true)->count() }}</strong></div>
<div class="summary-card"><span class="muted">Test erfolgreich</span><strong style="color:#176b3a">{{ $okCount }}</strong></div>
<div class="summary-card"><span class="muted">Fehler / offen</span><strong style="color:{{ $errorCount ? '#b42318' : '#667085' }}">{{ $profiles->count()-$okCount }}</strong></div>
</div>

<div class="admin-layout">
<aside class="admin-sidebar" aria-label="Administration Navigation">
<div class="admin-sidebar-title">Administration</div>
<nav class="admin-nav">
<button type="button" data-panel-target="cutover">Cutover-Schreibsperre</button>
<button type="button" data-panel-target="backend">Datenbank-Backend</button>
<button type="button" data-panel-target="refresh">Datenübernahme</button>
<div class="admin-nav-separator"></div>
<button type="button" data-panel-target="connections-datenbanken">Datenbanken &amp; Backups</button>
<button type="button" data-panel-target="connections-e-mail-versand">E-Mail-Versand</button>
<button type="button" data-panel-target="connections-dateien-netzwerkpfade">Dateien &amp; Netzwerkpfade</button>
<button type="button" data-panel-target="connections-dienste-system">Dienste &amp; System</button>
@if($otherProfiles->isNotEmpty())
<button type="button" data-panel-target="connections-weitere-verbindungen">Weitere Verbindungen</button>
@endif
<div class="admin-nav-separator"></div>
<button type="button" data-panel-target="visitenkarten">Visitenkarten</button>
<button type="button" data-panel-target="systemtest">Systemtests</button>
<button type="button" data-panel-target="logs">Anwendungslogs</button>
</nav>
</aside>
<div class="admin-content">

<section class="section admin-panel" data-admin-panel="cutover">
<div class="section-head">
<div>
<h2>Cutover-Schreibsperre</h2>
<div class="muted">Blockiert fachliche Änderungen während des finalen Datenabgleichs und der PostgreSQL-Umschaltung. Lesen und der Adminbereich bleiben verfügbar.</div>
</div>
<div class="help-head-actions">
<x-help-tip title="Cutover-Schreibsperre">Bei aktiver Sperre werden außerhalb des Adminbereichs alle POST-, PUT-, PATCH- und DELETE-Anfragen blockiert. GET-/HEAD-Lesezugriffe bleiben möglich. Der Adminbereich ist absichtlich ausgenommen, damit Refresh, Backend-Umschaltung und das spätere Aufheben der Sperre weiterhin funktionieren.</x-help-tip>
<strong style="color:{{ $cutoverWriteLock['enabled'] ? '#b42318' : '#176b3a' }}">
{{ $cutoverWriteLock['enabled'] ? 'SCHREIBSPERRE AKTIV' : 'SCHREIBEN FREIGEGEBEN' }}
</strong>
</div>
</div>

<div class="{{ $cutoverWriteLock['enabled'] ? 'sql-note' : 'flash' }}" style="margin-top:14px">
@if($cutoverWriteLock['enabled'])
<strong>Fachliche Änderungen sind derzeit gesperrt.</strong>
Lesezugriffe funktionieren weiter. Aktiviert
@if($cutoverWriteLock['enabled_at']) am {{ $cutoverWriteLock['enabled_at']->format('d.m.Y H:i:s') }} @endif
@if($cutoverWriteLock['updated_by']) von {{ $cutoverWriteLock['updated_by'] }} @endif.
@if($cutoverWriteLock['reason'])<br>Grund: {{ $cutoverWriteLock['reason'] }}@endif
@else
<strong>Keine globale Schreibsperre aktiv.</strong>
Für den finalen Cutover muss sie vor dem letzten Datenabgleich aktiviert werden.
@endif
</div>

@if(!$cutoverWriteLock['enabled'])
<form method="post" action="{{ route('admin.cutover-write-lock') }}" class="backup-actions" style="align-items:end;margin-top:12px" onsubmit="return confirm('Globale Cutover-Schreibsperre wirklich aktivieren? Fachliche Änderungen werden danach blockiert.')">
@csrf
<input type="hidden" name="enabled" value="1">
<label class="muted">Grund<br><input type="text" name="reason" value="Finaler PostgreSQL-Cutover" maxlength="500" style="padding:7px;border:1px solid #ccd3df;border-radius:7px;min-width:260px"></label>
<label class="muted">Zur Bestätigung <strong>SCHREIBSPERRE</strong> eingeben<br><input type="text" name="confirmation" autocomplete="off" required style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<button class="btn" type="submit" style="background:#b42318">Schreibsperre aktivieren</button>
</form>
@else
<form method="post" action="{{ route('admin.cutover-write-lock') }}" class="backup-actions" style="align-items:end;margin-top:12px" onsubmit="return confirm('Cutover-Schreibsperre wirklich aufheben? Fachliche Änderungen sind danach sofort wieder möglich.')">
@csrf
<input type="hidden" name="enabled" value="0">
<input type="hidden" name="reason" value="Cutover-Schreibsperre aufgehoben">
<label class="muted">Zur Bestätigung <strong>FREIGEBEN</strong> eingeben<br><input type="text" name="confirmation" autocomplete="off" required style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<button class="btn" type="submit">Schreibsperre aufheben</button>
</form>
@endif
</section>

<section class="section admin-panel" data-admin-panel="backend">
<div class="section-head">
<div>
<h2>Datenbank-Backend</h2>
<div class="muted">Gemeinsamer Umschalter für accountings, domains und topsnetdb_safe. Teilumschaltungen sind absichtlich nicht möglich.</div>
</div>
<div class="help-head-actions">
<x-help-tip title="Datenbank-Backend">PostgreSQL wird nur freigegeben, wenn beide produktiven Schreibschalter deaktiviert sind, alle benötigten SQL-/PostgreSQL-Profile erfolgreich getestet wurden, beide Zielsysteme live erreichbar sind, die Compatibility-Views vollständig vorhanden sind und die kritischen Rowcounts zwischen MSSQL und PostgreSQL übereinstimmen. Der Rückfall auf SQL Server prüft nur den sicheren SQL-Server-Zielpfad und bleibt deshalb auch bei einem PostgreSQL-Ausfall verfügbar.</x-help-tip>
<strong style="color:{{ $backendSwitch['active_backend']==='postgres' ? '#176b3a' : ($backendSwitch['active_backend']==='sqlserver' ? '#1f4f8a' : '#b42318') }}">
{{ $backendSwitch['active_backend']==='postgres' ? 'POSTGRESQL AKTIV' : ($backendSwitch['active_backend']==='sqlserver' ? 'SQL SERVER AKTIV' : 'GEMISCHTER ZUSTAND') }}
</strong>
</div>
</div>

<div class="backup-grid">
@foreach($backendSwitch['current'] as $dbName => $backend)
<article class="backup-card">
<h3>{{ $dbName }}</h3>
<div class="test-result {{ $backend==='postgres' ? 'ok' : '' }}">
<strong>{{ $backend==='postgres' ? 'PostgreSQL' : 'SQL Server' }}</strong><br>
Aktuell verwendetes logisches Backend
</div>
</article>
@endforeach
</div>

<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<h3 style="margin:0 0 10px">Schutzprüfungen PostgreSQL</h3>
<table class="backup-table">
<thead><tr><th>Status</th><th>Prüfung</th><th>Ergebnis</th></tr></thead>
<tbody>
@foreach($backendSwitch['postgres']['checks'] as $check)
<tr>
<td><strong style="color:{{ $check['ok'] ? '#176b3a' : '#b42318' }}">{{ $check['ok'] ? 'OK' : 'BLOCKIERT' }}</strong></td>
<td>{{ $check['label'] }}</td>
<td>{{ $check['message'] }}</td>
</tr>
@endforeach
</tbody>
</table>

<div class="{{ $backendSwitch['postgres']['ready'] ? 'flash' : 'sql-note' }}" style="margin-top:12px">
<strong>{{ $backendSwitch['postgres']['ready'] ? 'PostgreSQL-Umschaltung ist technisch freigegeben.' : 'PostgreSQL-Umschaltung ist gesperrt.' }}</strong>
@if(!$backendSwitch['postgres']['ready']) Mindestens eine Schutzprüfung ist noch nicht erfüllt. @endif
</div>

<form method="post" action="{{ route('admin.database-backend.switch') }}" class="backup-actions" style="align-items:end" onsubmit="return confirm('Alle drei JANUS-Datenbanken wirklich auf PostgreSQL umschalten?')">
@csrf
<input type="hidden" name="backend" value="postgres">
<label class="muted">Zur Bestätigung <strong>POSTGRESQL</strong> eingeben<br><input type="text" name="confirmation" autocomplete="off" required style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<button class="btn" type="submit" @disabled(!$backendSwitch['postgres']['ready'] || $backendSwitch['active_backend']==='postgres')>Auf PostgreSQL umschalten</button>
</form>
</div>

<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<h3 style="margin:0 0 10px">Direkter Rückfall auf SQL Server</h3>
<div class="{{ $backendSwitch['sqlserver']['ready'] ? 'flash' : 'sql-note' }}">
<strong>{{ $backendSwitch['sqlserver']['ready'] ? 'SQL-Server-Rückfallweg bereit.' : 'SQL-Server-Rückfallweg nicht bereit.' }}</strong>
Der Rückfall benötigt bewusst keine funktionierende PostgreSQL-Verbindung.
</div>
<table class="backup-table">
<thead><tr><th>Status</th><th>Prüfung</th><th>Ergebnis</th></tr></thead>
<tbody>
@foreach($backendSwitch['sqlserver']['checks'] as $check)
<tr>
<td><strong style="color:{{ $check['ok'] ? '#176b3a' : '#b42318' }}">{{ $check['ok'] ? 'OK' : 'FEHLER' }}</strong></td>
<td>{{ $check['label'] }}</td>
<td>{{ $check['message'] }}</td>
</tr>
@endforeach
</tbody>
</table>
<form method="post" action="{{ route('admin.database-backend.switch') }}" class="backup-actions" style="align-items:end" onsubmit="return confirm('Alle drei JANUS-Datenbanken wirklich sofort auf SQL Server zurückschalten?')">
@csrf
<input type="hidden" name="backend" value="sqlserver">
<label class="muted">Zur Bestätigung <strong>SQLSERVER</strong> eingeben<br><input type="text" name="confirmation" autocomplete="off" required style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<button class="btn" type="submit" style="background:#b42318" @disabled(!$backendSwitch['sqlserver']['ready'] || $backendSwitch['active_backend']==='sqlserver')>Sofort auf SQL Server zurück</button>
</form>
</div>
</section>

<section class="section admin-panel" data-admin-panel="refresh">
@php
$refreshBackendSafe = collect($backendSwitch['current'])->every(fn($backend) => $backend === 'sqlserver');
$refreshBusy = $refreshStatus['running'] || $queuedRefreshes > 0 || $refreshRuns->contains(fn($run) => in_array($run->status, ['queued','running'], true));
$refreshReady = $refreshBackendSafe && $refreshStatus['reachable'] && !$refreshBusy;
$scopeLabels = [
    'all' => 'Alle drei Datenbanken',
    'domains' => 'domains',
    'accountings' => 'accountings',
    'topsnetdb_safe' => 'topsnetdb_safe',
];
@endphp
<div class="section-head">
<div>
<h2>Datenübernahme CARDEA → janus-db</h2>
<div class="muted">Startet den bereits validierten Refresh auf janus-db über den eingeschränkten SSH-Zugang. Die Übernahme läuft im Hintergrund.</div>
</div>
<div class="help-head-actions">
<x-help-tip title="Datenübernahme CARDEA → janus-db">Der Import darf nur laufen, solange JANUS vollständig SQL Server verwendet. Während PostgreSQL aktiv ist, wäre ein Refresh gefährlich, weil Zieltabellen geleert und neu befüllt werden. Nach einem erfolgreichen Lauf baut JANUS automatisch die Compatibility-Views neu und führt die Paritätsprüfung aus.</x-help-tip>
<strong style="color:{{ $refreshReady ? '#176b3a' : '#b42318' }}">{{ $refreshReady ? 'BEREIT' : ($refreshBusy ? 'LÄUFT / WARTET' : 'GESPERRT') }}</strong>
</div>
</div>

<div class="backup-grid">
<article class="backup-card">
<h3>SSH zu janus-db</h3>
<div class="test-result {{ $refreshStatus['reachable'] ? 'ok' : 'error' }}">
<strong>{{ $refreshStatus['reachable'] ? 'ERREICHBAR' : 'NICHT ERREICHBAR' }}</strong><br>
Eingeschränkter Benutzer janus-refresh
</div>
</article>
<article class="backup-card">
<h3>Aktives Backend</h3>
<div class="test-result {{ $refreshBackendSafe ? 'ok' : 'error' }}">
<strong>{{ $refreshBackendSafe ? 'SQL SERVER' : 'POSTGRESQL / GEMISCHT' }}</strong><br>
{{ $refreshBackendSafe ? 'Refresh ist aus Backend-Sicht zulässig.' : 'Zuerst vollständig auf SQL Server zurückschalten.' }}
</div>
</article>
<article class="backup-card">
<h3>Refresh-Prozess</h3>
<div class="test-result {{ $refreshBusy ? 'error' : 'ok' }}">
<strong>{{ $refreshBusy ? 'AKTIV / EINGEPLANT' : 'FREI' }}</strong><br>
Remote aktiv: {{ $refreshStatus['running'] ? 'Ja' : 'Nein' }} · Queue: {{ $queuedRefreshes }}
</div>
</article>
</div>

<div id="refresh-progress-panel" style="margin-top:16px;padding:14px;border:1px solid #d9e0ea;border-radius:10px;background:#f8fafc">
<div style="display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:10px">
<div><strong>Fortschritt der Datenübernahme</strong><div class="muted">Automatische Aktualisierung alle 5 Sekunden. Prozentwert basiert auf bereits sichtbaren PostgreSQL-Zeilen gegenüber der aktuellen CARDEA-Zeilenzahl.</div></div>
<div class="muted" id="refresh-progress-updated">–</div>
</div>
@foreach(['domains','accountings','topsnetdb_safe'] as $dbName)
<div class="refresh-progress-row" data-db="{{ $dbName }}" style="margin:12px 0">
<div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:5px">
<strong>{{ $dbName }}</strong>
<span><span class="refresh-progress-state">–</span> · <span class="refresh-progress-percent">0,0 %</span></span>
</div>
<div style="height:18px;background:#e5e7eb;border-radius:999px;overflow:hidden;border:1px solid #d1d5db">
<div class="refresh-progress-bar" style="height:100%;width:0%;background:#2563eb;transition:width .45s ease"></div>
</div>
<div class="muted" style="margin-top:4px"><span class="refresh-progress-counts">–</span></div>
</div>
@endforeach
</div>

@if(!$refreshStatus['reachable'] && $refreshStatus['error'])
<div class="sql-note"><strong>SSH-Fehler:</strong> {{ $refreshStatus['error'] }}</div>
@endif

<form method="post" action="{{ route('admin.database-refresh.start') }}" class="backup-actions" style="align-items:end;margin-top:14px" onsubmit="return confirm('Datenübernahme von CARDEA nach janus-db wirklich starten? Je nach Auswahl kann der Lauf mehrere Stunden dauern.')">
@csrf
<label class="muted">Umfang<br>
<select name="scope" style="padding:7px;border:1px solid #ccd3df;border-radius:7px">
<option value="all">Alle drei Datenbanken</option>
<option value="domains">Nur domains</option>
<option value="accountings">Nur accountings</option>
<option value="topsnetdb_safe">Nur topsnetdb_safe</option>
</select>
</label>
<label class="muted">Zur Bestätigung <strong>REFRESH</strong> eingeben<br>
<input type="text" name="confirmation" autocomplete="off" required style="padding:7px;border:1px solid #ccd3df;border-radius:7px">
</label>
<button class="btn" type="submit" @disabled(!$refreshReady)>Datenübernahme starten</button>
</form>

@if($refreshRuns->isNotEmpty())
<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<h3 style="margin:0 0 8px">Letzte Datenübernahmen</h3>
<table class="backup-table">
<thead><tr><th>Lauf</th><th>Umfang</th><th>Status</th><th>Gestartet</th><th>Beendet</th><th>Benutzer</th><th>Ergebnis</th></tr></thead>
<tbody>
@foreach($refreshRuns as $run)
<tr>
<td>#{{ $run->id }}</td>
<td>{{ $scopeLabels[$run->scope] ?? $run->scope }}</td>
<td><strong style="color:{{ $run->status==='succeeded' ? '#176b3a' : ($run->status==='failed' ? '#b42318' : '#1f4f8a') }}">{{ strtoupper($run->status) }}</strong></td>
<td>{{ $run->started_at?->format('d.m.Y H:i:s') ?? '–' }}</td>
<td>{{ $run->finished_at?->format('d.m.Y H:i:s') ?? '–' }}</td>
<td>{{ $run->actor ?: '–' }}</td>
<td>{{ $run->message ?: '–' }}</td>
</tr>
@if($run->output)
<tr><td colspan="7"><details><summary>Protokoll Lauf #{{ $run->id }}</summary><pre style="white-space:pre-wrap;max-height:360px;overflow:auto;background:#111827;color:#e5e7eb;padding:12px;border-radius:8px">{{ $run->output }}</pre></details></td></tr>
@endif
@endforeach
</tbody>
</table>
</div>
@endif

<details style="margin-top:14px">
<summary>Remote-Status von janus-db anzeigen</summary>
<pre style="white-space:pre-wrap;max-height:360px;overflow:auto;background:#111827;color:#e5e7eb;padding:12px;border-radius:8px">{{ $refreshStatus['output'] ?: 'Kein Status verfügbar.' }}</pre>
</details>
</section>

@php
$groupHelp=[
 'Datenbanken'=>'Hier werden die SQL-Server- und PostgreSQL-Verbindungen verwaltet. Bearbeiten ändert die gespeicherte Verbindung; Erreichbarkeit testen liest nur den Verbindungsstatus. Die Backup-Funktionen darunter schreiben ausschließlich Sicherungsdateien auf CARDEA.',
 'E-Mail-Versand'=>'Hier wird das SMTP-Postfach für Test- und späteren Rechnungsversand gepflegt. Erreichbarkeit testen baut nur eine Verbindung auf. Testmail senden verschickt tatsächlich eine E-Mail an die eingetragene Adresse.',
 'Dateien & Netzwerkpfade'=>'Hier werden Rechnungsablage und historische Dateipfade verwaltet. storage.rechnungen ist das schreibbare Ziel auf Janus; MIDAS bleibt nur lesbar. Änderungen an Pfaden wirken auf spätere Dateioperationen.',
 'Dienste & System'=>'Hier stehen technische HTTP-/HTTPS-Endpunkte und Dienste. Ein Verbindungstest prüft nur die Erreichbarkeit und verändert den entfernten Dienst nicht.',
 'Weitere Verbindungen'=>'Weitere technische Verbindungen, die keinem Standardbereich zugeordnet sind. Vor Änderungen zuerst Zweck und Zielsystem prüfen.',
];
$groups=[
 ['title'=>'Datenbanken','note'=>'SQL Server und PostgreSQL','items'=>$dbProfiles],
 ['title'=>'E-Mail-Versand','note'=>'SMTP-Postfach für Test- und Rechnungs-E-Mails','items'=>$mailProfiles],
 ['title'=>'Dateien & Netzwerkpfade','note'=>'Ablagepfade und Dateisystem-Verbindungen','items'=>$filesystemProfiles],
 ['title'=>'Dienste & System','note'=>'HTTP-/HTTPS-Dienste und technische Endpunkte','items'=>$httpProfiles],
];
if ($otherProfiles->isNotEmpty()) {
 $groups[]=['title'=>'Weitere Verbindungen','note'=>'Noch keinem Standardbereich zugeordnete Verbindungen','items'=>$otherProfiles];
}
@endphp
@foreach($groups as $group)
@php
$groupPanel = match($group['title']) {
    'Datenbanken' => 'connections-datenbanken',
    'E-Mail-Versand' => 'connections-e-mail-versand',
    'Dateien & Netzwerkpfade' => 'connections-dateien-netzwerkpfade',
    'Dienste & System' => 'connections-dienste-system',
    default => 'connections-weitere-verbindungen',
};
@endphp
<section class="section admin-panel" data-admin-panel="{{ $groupPanel }}">
<div class="section-head"><div><h2>{{ $group['title'] }}</h2><div class="muted">{{ $group['note'] }}</div></div><div class="help-head-actions"><x-help-tip :title="$group['title']">{{ $groupHelp[$group['title']] ?? 'Dieser Bereich verwaltet technische Verbindungen der Anwendung.' }}</x-help-tip>@if($loop->first)<a class="btn" href="{{ route('admin.connections.create') }}">Neue Verbindung</a>@endif</div></div>
<div class="profiles">
@forelse($group['items'] as $profile)
<article class="profile">
<div class="profile-head"><div><div class="profile-title"><span class="status-dot {{ $profile->last_test_status }}"></span><h3>{{ $profile->name }}</h3></div><div class="profile-key">{{ $profile->key }}</div></div><strong>{{ strtoupper($profile->type) }}</strong></div>
<div class="meta">
<span>Ziel</span><span class="target">{{ $profile->host ?: 'noch nicht eingetragen' }}@if($profile->port):{{ $profile->port }}@endif</span>
@if($profile->database)<span>Datenbank</span><span>{{ $profile->database }}</span>@endif
<span>Aktiv</span><span>{{ $profile->active ? 'Ja' : 'Nein' }}</span>
<span>Geändert von</span><span>{{ $profile->updated_by ?: '–' }}</span>
</div>
<div class="test-result {{ $profile->last_test_status }}"><strong>{{ $profile->last_test_at?->format('d.m.Y H:i') ?: 'Noch nicht getestet' }}</strong><br>{{ $profile->last_test_message ?: 'Kein Testergebnis vorhanden.' }}</div>
<div class="actions">
<a class="btn gray" href="{{ route('admin.connections.edit',$profile) }}">Bearbeiten</a>
<form method="post" action="{{ route('admin.connections.test',$profile) }}">@csrf<button class="btn">Erreichbarkeit testen</button></form>
@if($profile->type==='smtp')
<form class="testmail" method="post" action="{{ route('admin.connections.test-mail',$profile) }}" onsubmit="return confirm('Testmail wirklich an '+this.recipient.value+' senden?')">
@csrf<input type="email" name="recipient" value="sw@tops.net" required><button class="btn">Testmail senden</button>
</form>
@endif
</div>
</article>
@empty
<div class="empty">In diesem Bereich ist noch keine Verbindung angelegt.</div>
@endforelse
</div>
@if($group['title']==='E-Mail-Versand')
@php
$smtpPrimary=$group['items']->firstWhere('key','smtp.primary');
$invoiceSubject=data_get($smtpPrimary?->options,'invoice_subject','Ihre Rechnung {RECHNUNGSNUMMER} vom {RECHNUNGSDATUM} der tops.net GmbH & Co. KG');
$invoiceBody=data_get($smtpPrimary?->options,'invoice_body',"Sehr geehrte Damen und Herren,\n\nanbei erhalten Sie unsere Rechnung {RECHNUNGSNUMMER} vom {RECHNUNGSDATUM} über {BETRAG}.\n\n{ZAHLUNGSWEISE}\n\nBei Fragen zu dieser Rechnung wenden Sie sich bitte an buchhaltung@tops.net.\n\n{SIGNATUR}");
$invoiceSignature=data_get($smtpPrimary?->options,'invoice_signature',"Mit freundlichen Grüßen\n\ntops.net GmbH & Co. KG\nRechnungswesen");
@endphp
<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<div class="section-head">
<div><h3 style="margin:0">Rechnungs-E-Mail</h3><div class="muted">Globale Vorlage für Betreff, Nachricht und Signatur ausgehender Rechnungs-E-Mails.</div></div>
<div class="help-head-actions"><x-help-tip title="Rechnungs-E-Mail">Diese Vorlage wird beim Rechnungsversand über smtp.primary verwendet. Änderungen hier verändern keine SMTP-Verbindungsdaten.</x-help-tip></div>
</div>
@if($smtpPrimary)
<form method="post" enctype="multipart/form-data" action="{{ route('admin.invoice-mail-template.update') }}" style="margin-top:14px">
@csrf
<label style="display:block;font-size:13px;font-weight:700">Betreffvorlage
<input name="invoice_subject" value="{{ old('invoice_subject',$invoiceSubject) }}" style="display:block;width:100%;margin-top:5px;padding:9px 10px;border:1px solid #ccd3df;border-radius:7px;font:inherit">
</label>
<label style="display:block;margin-top:12px;font-size:13px;font-weight:700">Nachrichtentext
<textarea name="invoice_body" rows="9" style="display:block;width:100%;margin-top:5px;padding:9px 10px;border:1px solid #ccd3df;border-radius:7px;font:inherit;resize:vertical">{{ old('invoice_body',$invoiceBody) }}</textarea>
</label>
<label style="display:block;margin-top:12px;font-size:13px;font-weight:700">Signatur
<textarea name="invoice_signature" rows="6" style="display:block;width:100%;margin-top:5px;padding:9px 10px;border:1px solid #ccd3df;border-radius:7px;font:inherit;resize:vertical">{{ old('invoice_signature',$invoiceSignature) }}</textarea>
</label>
<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:12px">
<div style="border:1px solid #e1e7ef;border-radius:9px;padding:12px;background:#f9fbfd">
<strong style="font-size:13px">Logo für {LOGO}</strong>
@if(data_get($smtpPrimary?->options,'invoice_logo_name'))
<div class="muted" style="margin:6px 0">Aktuell: {{ data_get($smtpPrimary?->options,'invoice_logo_name') }}</div>
<label class="muted"><input type="checkbox" name="remove_invoice_logo" value="1"> vorhandenes Logo entfernen</label>
@endif
<input type="file" name="invoice_logo" accept="image/png,image/jpeg,image/gif,image/webp" style="display:block;margin-top:8px;width:100%">
<div class="muted" style="margin-top:5px">PNG, JPG, GIF oder WebP · max. 5 MB</div>
</div>
<div style="border:1px solid #e1e7ef;border-radius:9px;padding:12px;background:#f9fbfd">
<strong style="font-size:13px">Signaturbild für {SIGNATURBILD}</strong>
@if(data_get($smtpPrimary?->options,'invoice_signature_image_name'))
<div class="muted" style="margin:6px 0">Aktuell: {{ data_get($smtpPrimary?->options,'invoice_signature_image_name') }}</div>
<label class="muted"><input type="checkbox" name="remove_invoice_signature_image" value="1"> vorhandenes Signaturbild entfernen</label>
@endif
<input type="file" name="invoice_signature_image" accept="image/png,image/jpeg,image/gif,image/webp" style="display:block;margin-top:8px;width:100%">
<div class="muted" style="margin-top:5px">PNG, JPG, GIF oder WebP · max. 5 MB</div>
</div>
</div>
<div class="muted" style="margin-top:10px;line-height:1.6"><strong>Platzhalter:</strong>
<code>{RECHNUNGSNUMMER}</code>,
<code>{RECHNUNGSDATUM}</code>,
<code>{AUFTRAGSNUMMER}</code>,
<code>{KUNDENNUMMER}</code>,
<code>{KUNDENNAME}</code>,
<code>{BETRAG}</code>,
<code>{FAELLIGKEIT}</code>,
<code>{ZAHLUNGSWEISE}</code>,
<code>{SIGNATUR}</code>,
<code>{LOGO}</code>,
<code>{SIGNATURBILD}</code>
</div>
<div style="margin-top:12px"><button class="btn" type="submit">Rechnungs-E-Mail speichern</button></div>
</form>
@else
<div class="empty" style="margin-top:14px">smtp.primary ist nicht vorhanden. Die Rechnungs-Mailvorlage kann erst gespeichert werden, wenn das SMTP-Profil existiert.</div>
@endif
</div>
@endif
@if($group['title']==='Datenbanken')
<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
@php $jb=$janusBackup['settings']; @endphp
<div class="section-head">
<div><h3 style="margin:0">JANUS PostgreSQL-/Webapp-Backups</h3><div class="muted">Produktive Sicherungen auf dem zentralen SMB-Backupziel. Ziel, Zeitplan und Aufbewahrung sind hier konfigurierbar.</div></div>
<div class="help-head-actions"><x-help-tip title="JANUS-Backups">Die Datenbank-Sicherung läuft direkt auf janus-db: PostgreSQL erzeugt dort die Custom-Dumps und schreibt sie unmittelbar auf das SMB-Ziel. Die Webapp-Sicherung läuft separat auf janus. Zugangsdaten bleiben jeweils in root-geschützten Credentials-Dateien.</x-help-tip></div>
</div>

<form method="post" action="{{ route('admin.janus-backups.settings') }}" style="margin-top:14px">
@csrf
<div class="backup-grid">
<article class="backup-card">
<h3>Ziel</h3>
<label>SMB-Freigabe<input name="smb_share" value="{{ old('smb_share',$jb->smb_share) }}" style="width:100%;box-sizing:border-box;margin-top:4px"></label>
<label style="display:block;margin-top:10px">DB-Unterordner<input name="db_directory" value="{{ old('db_directory',$jb->db_directory) }}" style="width:100%;box-sizing:border-box;margin-top:4px"></label>
<label style="display:block;margin-top:10px">Webapp-Unterordner<input name="webapp_directory" value="{{ old('webapp_directory',$jb->webapp_directory) }}" style="width:100%;box-sizing:border-box;margin-top:4px"></label>
<div class="muted" style="margin-top:8px">Webapp-Credentials auf janus: <code>{{ $jb->credentials_path }}</code><br>DB-Credentials auf janus-db: <code>/etc/janus-backup.credentials</code></div>
</article>

@foreach(['db'=>'Datenbanken','webapp'=>'Webapp'] as $bt=>$label)
@php $days=$bt==='db'?($jb->db_weekdays??[]):($jb->webapp_weekdays??[]); @endphp
<article class="backup-card">
<h3>{{ $label }}</h3>
@if($bt==='db')<div class="muted" style="margin:-6px 0 10px">Direkt: <strong>janus-db → SMB-Ziel</strong></div>@else<div class="muted" style="margin:-6px 0 10px">Direkt: <strong>janus → SMB-Ziel</strong></div>@endif
<label><input type="checkbox" name="{{ $bt }}_enabled" value="1" @checked($bt==='db'?$jb->db_enabled:$jb->webapp_enabled)> Automatisch sichern</label>
<label style="display:block;margin-top:10px">Uhrzeit<input type="time" name="{{ $bt }}_time" value="{{ $bt==='db'?$jb->db_time:$jb->webapp_time }}" style="margin-left:8px"></label>
<label style="display:block;margin-top:10px">Aufbewahrung
<input type="number" min="1" max="3650" name="{{ $bt }}_retention_days" value="{{ $bt==='db'?$jb->db_retention_days:$jb->webapp_retention_days }}" style="width:90px;margin-left:8px"> Tage
</label>
<div style="margin-top:10px;font-size:12px">
@foreach([1=>'Mo',2=>'Di',3=>'Mi',4=>'Do',5=>'Fr',6=>'Sa',7=>'So'] as $n=>$dn)
<label style="margin-right:7px"><input type="checkbox" name="{{ $bt }}_weekdays[]" value="{{ $n }}" @checked(in_array($n,$days))>{{ $dn }}</label>
@endforeach
</div>
<div class="muted" style="margin-top:10px">Nächster Lauf:
@php $next=$bt==='db'?$janusBackup['next_db']:$janusBackup['next_webapp']; @endphp
<strong>{{ $next ? $next->format('d.m.Y H:i') : 'deaktiviert' }}</strong></div>
</article>
@endforeach
</div>
<input type="hidden" name="compression" value="1">
<div class="backup-actions">
<button class="btn" type="submit">Backup-Einstellungen speichern</button>
</div>
</form>

<div class="backup-actions" style="margin-top:12px">
<form method="post" action="{{ route('admin.janus-backups.test-target') }}">@csrf<button class="btn gray">Backupziel testen</button></form>
@foreach(['db'=>'DB jetzt sichern','webapp'=>'Webapp jetzt sichern','all'=>'Beides jetzt sichern'] as $bt=>$label)
<form method="post" action="{{ route('admin.janus-backups.start') }}" onsubmit="return confirm('{{ $label }}?')">@csrf<input type="hidden" name="type" value="{{ $bt }}"><button class="btn">{{ $label }}</button></form>
@endforeach
</div>

<div id="janus-backup-progress" class="backup-card" style="margin-top:14px">
@php $cur=$janusBackup['current'] ?: $janusBackupRuns->first(); @endphp
<div style="display:flex;justify-content:space-between;gap:12px"><strong id="janus-backup-title">{{ $cur ? 'Lauf #'.$cur->id.' · '.strtoupper($cur->type) : 'Kein Backup-Lauf' }}</strong><span id="janus-backup-pct">{{ $cur ? (($cur->status==='running' && $cur->type==='db' ? 'Schätzung ' : '').$cur->progress.' %') : '0 %' }}</span></div>
<div style="height:14px;background:#e5e7eb;border-radius:8px;overflow:hidden;margin-top:8px"><div id="janus-backup-bar" style="height:100%;width:{{ $cur ? $cur->progress : 0 }}%;background:#2563eb"></div></div>
<div class="muted" id="janus-backup-phase" style="margin-top:7px">{{ $cur ? ($cur->phase.' · '.$cur->message) : 'Bereit' }}</div>
<div class="muted" id="janus-backup-detail" style="margin-top:4px">
@if($cur && $cur->bytes_written)
{{ number_format($cur->bytes_written/1073741824,2,',','.') }} GB geschrieben
@if($cur->type==='db' && $cur->status==='running')
· Prozentwert ist bei komprimiertem pg_dump nur eine grobe Schätzung
@endif
@endif
</div>
</div>

@if($janusBackupRuns->isNotEmpty())
<details style="margin-top:12px"><summary>Letzte JANUS-Backup-Läufe</summary>
<table class="backup-table"><thead><tr><th>Lauf</th><th>Typ</th><th>Status</th><th>Fortschritt</th><th>Start</th><th>Ende</th><th>Meldung</th></tr></thead><tbody>
@foreach($janusBackupRuns as $run)
<tr><td>#{{ $run->id }}</td><td>{{ strtoupper($run->type) }}</td><td>{{ strtoupper($run->status) }}</td><td>{{ $run->progress }} %</td><td>{{ $run->started_at?->format('d.m.Y H:i:s') ?? '–' }}</td><td>{{ $run->finished_at?->format('d.m.Y H:i:s') ?? '–' }}</td><td>{{ $run->message }}</td></tr>
@endforeach
</tbody></table></details>
@endif
</div>

<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<div class="section-head">
<div><h3 style="margin:0">Legacy SQL-Server-Backups</h3><div class="muted">Manuelle Vollsicherungen direkt auf <strong>CARDEA</strong> als zusätzliche Rückfall-Sicherung.</div></div>
<div class="help-head-actions"><div class="muted">Queue: {{ $queuedBackups }} Auftrag/Aufträge</div><x-help-tip title="Datenbank-Backups">Erstellt manuelle COPY_ONLY-Vollsicherungen direkt im SQL-Server-Backupordner auf CARDEA. Einzelne Datenbanken oder alle drei können eingeplant werden. Die Webapp kopiert keine .bak-Dateien nach Janus.</x-help-tip></div>
</div>
<div class="backup-grid">
@foreach($backupStatus['databases'] as $db)
@php
$dbReady=$db['ready'] ?? false;
@endphp
<article class="backup-card">
<h3>{{ $db['database'] }}</h3>
<div class="backup-meta">
<span>Datenbankgröße</span><span>{{ $db['size_mb'] >= 1024 ? number_format($db['size_mb']/1024,1,',','.') .' GB' : number_format($db['size_mb'],1,',','.') .' MB' }}</span>
<span>Letztes Full-Backup</span><span>{{ !empty($db['last_backup_at']) ? date('d.m.Y H:i', strtotime($db['last_backup_at'])) : 'unbekannt' }}</span>
<span>Letzte Backupgröße</span><span>{{ !empty($db['last_backup_bytes']) ? number_format($db['last_backup_bytes']/1073741824,2,',','.') .' GB' : 'unbekannt' }}</span>
<span>Backuprecht</span><span>{{ $db['can_backup'] ? 'Ja' : 'Nein' }}</span>
<span>CARDEA-Ziel</span><span class="target">{{ $db['backup_path'] ?: 'nicht ermittelbar' }}</span>
<span>Status</span><span>{{ $dbReady ? 'Bereit' : ((!$db['connection_ok']) ? 'SQL-Verbindung fehlerhaft' : ((!$db['can_backup']) ? 'Backuprecht fehlt' : 'Zielpfad fehlt')) }}</span>
</div>
<form class="backup-actions" method="post" action="{{ route('admin.backups.create') }}" onsubmit="return confirm('Backup von {{ $db['database'] }} direkt auf CARDEA starten?')">
@csrf
<input type="hidden" name="database" value="{{ $db['database'] }}">
<button class="btn" @disabled(!$dbReady)>{{ $db['database'] }} sichern</button>
</form>
</article>
@endforeach
</div>
<div class="backup-actions">
<form method="post" action="{{ route('admin.backups.create') }}" onsubmit="return confirm('Alle drei Datenbanken nacheinander direkt auf CARDEA sichern? Der accountings-Lauf kann längere Zeit dauern.')">
@csrf<input type="hidden" name="database" value="all">
<button class="btn" @disabled(!$backupStatus['ready'])>Alle drei sichern</button>
</form>
</div>
@if(count($recentBackups))
<details open><summary>Letzte SQL-Server-Sicherungen</summary>
<table class="backup-table">
<thead><tr><th>Fertig</th><th>Datenbank</th><th>CARDEA-Pfad</th><th>Größe</th><th>Typ</th></tr></thead>
<tbody>
@foreach($recentBackups as $backup)
<tr>
<td>{{ $backup['completed_at'] ? date('d.m.Y H:i:s', strtotime($backup['completed_at'])) : '–' }}</td>
<td>{{ $backup['database'] }}</td>
<td><code>{{ $backup['path'] ?: '–' }}</code></td>
<td>{{ number_format(($backup['bytes'] ?? 0)/1073741824,2,',','.') }} GB</td>
<td>{{ $backup['copy_only'] ? 'COPY_ONLY' : 'Vollbackup' }}</td>
</tr>
@endforeach
</tbody></table>
</details>
@else
<div class="empty" style="margin-top:12px">In der SQL-Server-Backup-Historie wurden noch keine Vollsicherungen gefunden.</div>
@endif
</div>
@endif
</section>
@endforeach
<section class="section admin-panel" data-admin-panel="visitenkarten">
<div class="section-head">
<div><h2>Visitenkarten</h2><div class="muted">Zentrale Verwaltung der unter <strong>\\janus-smb\Visitenkarten</strong> erzeugten vCard-Dateien.</div></div>
<div class="help-head-actions">
<x-help-tip title="Visitenkarten">Die Freigabe bleibt für Benutzer nur lesbar. Löschen erfolgt ausschließlich hier im geschützten Adminbereich. Beim erneuten Export eines Kunden entfernt JANUS außerdem ältere vCards desselben Kunden automatisch.</x-help-tip>
@if($vcardFiles->isNotEmpty())
<form method="post" action="{{ route('admin.vcards.delete-all') }}" onsubmit="return confirm('Wirklich ALLE {{ $vcardFiles->count() }} Visitenkarten löschen?')">
@csrf @method('DELETE')
<button class="btn" type="submit" style="background:#b42318">Alle löschen</button>
</form>
@endif
</div>
</div>

@if($vcardFiles->isEmpty())
<div class="empty" style="margin-top:12px">Aktuell sind keine Visitenkarten gespeichert.</div>
@else
<table class="backup-table">
<thead><tr><th>Kunde</th><th>Datei</th><th>Geändert</th><th>Größe</th><th>Aktion</th></tr></thead>
<tbody>
@foreach($vcardFiles as $file)
<tr>
<td>
@if($file['customer_id'])
<strong>#{{ $file['customer_id'] }}</strong>
@if($file['customer_name'])<br>{{ $file['customer_name'] }}@endif
@else
–
@endif
</td>
<td><code>{{ $file['name'] }}</code><br><span class="muted">{{ $file['unc'] }}</span></td>
<td>{{ $file['modified'] ? date('d.m.Y H:i:s',$file['modified']) : '–' }}</td>
<td>{{ number_format($file['size']/1024,1,',','.') }} KB</td>
<td>
<form method="post" action="{{ route('admin.vcards.delete',$file['name']) }}" onsubmit="return confirm('Visitenkarte {{ $file['name'] }} wirklich löschen?')">
@csrf @method('DELETE')
<button class="btn" type="submit" style="background:#b42318">Löschen</button>
</form>
</td>
</tr>
@endforeach
</tbody>
</table>
@endif
</section>

<section class="section admin-panel" data-admin-panel="systemtest">
<div class="section-head">
<div><h2>Rechnungstool-Systemtest</h2><div class="muted">Zentrale read-only Prüfungen für Fakturierung, Dokumente, E-Rechnung und Ablagepfade.</div></div>
<div class="help-head-actions"><x-help-tip title="Rechnungstool-Systemtest">Diese Prüfungen sind für Administratoren gedacht und schreiben keine Rechnungen. Sie testen reale Bestandsfälle, Dokumenterzeugung, E-Rechnung, Mahnwesen und Sicherheitsmechanismen vor der Produktivfreigabe.</x-help-tip>@if($invoiceEndTest)<strong style="color:{{ $invoiceEndTest['complete'] ? '#176b3a' : '#b42318' }}">{{ $invoiceEndTest['complete'] ? 'Bestanden' : 'Offene Punkte' }}</strong>@endif</div>
</div>
<div style="margin-top:8px;display:flex;justify-content:space-between;align-items:center"><h3 style="margin:0 0 8px">Allgemeiner Endtest</h3><x-help-tip title="Allgemeiner Endtest">Zeitraum und Rechnungsdatum wählen und Endtest starten. Der Lauf sucht automatisch reale Fälle für Festpreis, Voraus, Accounting, Domain, mehrere Positionen und Rabatt. Er rendert nur temporäre Vorschauen und schreibt keine Rechnungen.</x-help-tip></div>
<form method="get" action="{{ route('admin.index') }}" class="backup-actions" style="align-items:end">
<label class="muted">Von<br><input type="date" name="endtest_von" value="{{ $endtestVon }}" style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<label class="muted">Bis<br><input type="date" name="endtest_bis" value="{{ $endtestBis }}" style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<label class="muted">Rechnungsdatum<br><input type="date" name="endtest_rechnungsdatum" value="{{ $endtestRechnungsdatum }}" style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<button class="btn" type="submit" name="invoice_endtest" value="1">Endtest starten</button>
</form>
@if($invoiceEndTest)
<div class="{{ $invoiceEndTest['complete'] ? 'flash' : 'sql-note' }}" style="margin-top:12px">
<strong>{{ $invoiceEndTest['passedCases'] }}/{{ $invoiceEndTest['cases']->count() }} Falltests bestanden</strong> · {{ $invoiceEndTest['failedCases'] }} fehlgeschlagen · {{ $invoiceEndTest['missingCases'] }} ohne passenden Fall · {{ $invoiceEndTest['failedSystemChecks'] }} Systemfehler · Laufzeit {{ number_format($invoiceEndTest['durationMs']/1000,1,',','.') }} s
</div>
<table class="backup-table">
<thead><tr><th>Fall</th><th>Status</th><th>Auftrag</th><th>Ergebnis</th></tr></thead>
<tbody>
@foreach($invoiceEndTest['cases'] as $case)
<tr>
<td><strong>{{ $case['label'] }}</strong></td>
<td>{{ $case['status']==='passed' ? 'OK' : ($case['status']==='missing' ? 'Kein Fall' : 'Fehler') }}</td>
<td>@if($case['orderNumber'])<a href="{{ route('fakturierung.index',['ansicht'=>'modern','auftrag'=>$case['orderNumber'],'anzeige'=>'alle']) }}">#{{ $case['orderNumber'] }}</a>@else – @endif</td>
<td>{{ $case['message'] }}</td>
</tr>
@endforeach
</tbody></table>
<div class="backup-grid">
@foreach($invoiceEndTest['systemChecks'] as $check)
<article class="backup-card"><h3>{{ $check['label'] }}</h3><div class="test-result {{ $check['status']==='passed' ? 'ok' : 'error' }}"><strong>{{ $check['status']==='passed' ? 'OK' : 'Fehler' }}</strong><br>{{ $check['message'] }}</div></article>
@endforeach
</div>
@endif
<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<div class="section-head">
<div><h3 style="margin:0">E-Rechnungs-Test</h3><div class="muted">Teil des Rechnungstool-Systemtests: realer read-only Lauf für ZUGFeRD und XRechnung inklusive externer Validatoren.</div></div>
<div class="help-head-actions"><x-help-tip title="E-Rechnungs-Test">Prüft reale fakturierbare Fälle. ZUGFeRD wird als PDF/A-3 mit eingebettetem EN16931-XML getestet; XRechnung zusätzlich mit KoSIT. Dateien werden nur temporär erzeugt. Rote Hinweise sind echte fachliche oder technische Blocker.</x-help-tip>
@if($einvoiceTest)<strong style="color:{{ $einvoiceTest['complete'] ? '#176b3a' : '#b42318' }}">{{ $einvoiceTest['complete'] ? 'Bestanden' : 'Offene Punkte' }}</strong>@endif</div>
</div>
<form method="get" action="{{ route('admin.index') }}" class="backup-actions" style="align-items:end">
<label class="muted">Von<br><input type="date" name="einvoice_von" value="{{ $einvoiceVon }}" style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<label class="muted">Bis<br><input type="date" name="einvoice_bis" value="{{ $einvoiceBis }}" style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<label class="muted">Rechnungsdatum<br><input type="date" name="einvoice_rechnungsdatum" value="{{ $einvoiceRechnungsdatum }}" style="padding:7px;border:1px solid #ccd3df;border-radius:7px"></label>
<button class="btn" type="submit" name="einvoice_test" value="1">E-Rechnung testen</button>
</form>
@if($einvoiceTest)
<div class="{{ $einvoiceTest['complete'] ? 'flash' : 'sql-note' }}" style="margin-top:12px">
<strong>{{ $einvoiceTest['complete'] ? 'E-Rechnungs-Test vollständig bestanden.' : 'E-Rechnungs-Test mit offenen Punkten.' }}</strong>
Zeitraum {{ $einvoiceTest['from']->format('d.m.Y') }}–{{ $einvoiceTest['to']->format('d.m.Y') }} · Laufzeit {{ number_format($einvoiceTest['durationMs']/1000,1,',','.') }} s
</div>
<div class="backup-grid">
<article class="backup-card">
<h3>ZUGFeRD 2.5.2 / EN16931</h3>
<div class="test-result {{ $einvoiceTest['zugferd']['status']==='passed' ? 'ok' : 'error' }}">
<strong>{{ $einvoiceTest['zugferd']['status']==='passed' ? 'OK' : 'Fehler' }}</strong>
@if($einvoiceTest['zugferd']['orderNumber'])<br>Auftrag <a href="{{ route('fakturierung.index',['ansicht'=>'modern','auftrag'=>$einvoiceTest['zugferd']['orderNumber'],'anzeige'=>'alle']) }}">#{{ $einvoiceTest['zugferd']['orderNumber'] }}</a> · {{ number_format($einvoiceTest['zugferd']['gross'],2,',','.') }} € brutto @endif
</div>
<div class="backup-meta">
<span>XML/XSD</span><span>{{ $einvoiceTest['zugferd']['xsdValid'] ? 'OK' : 'Fehler' }}</span>
<span>EN16931</span><span>{{ $einvoiceTest['zugferd']['semanticValid'] ? 'OK' : 'Fehler' }}</span>
<span>PDF/A-3u</span><span>{{ $einvoiceTest['zugferd']['pdfaValid'] ? 'OK' : 'Fehler' }}</span>
<span>veraPDF</span><span>{{ $einvoiceTest['zugferd']['pdfaVersion'] ?: '–' }}</span>
<span>PDF-Größe</span><span>{{ $einvoiceTest['zugferd']['pdfBytes'] ? number_format($einvoiceTest['zugferd']['pdfBytes']/1024,1,',','.') .' KB' : '–' }}</span>
</div>
@foreach($einvoiceTest['zugferd']['errors'] as $error)<div class="sql-note">{{ $error }}</div>@endforeach
</article>
<article class="backup-card">
<h3>XRechnung 3.0.2</h3>
<div class="test-result {{ $einvoiceTest['xrechnung']['status']==='passed' ? 'ok' : 'error' }}">
<strong>{{ $einvoiceTest['xrechnung']['status']==='passed' ? 'OK' : ($einvoiceTest['xrechnung']['status']==='missing' ? 'Kein Fall' : 'Fehler') }}</strong>
@if($einvoiceTest['xrechnung']['orderNumber'])<br>Auftrag <a href="{{ route('fakturierung.index',['ansicht'=>'modern','auftrag'=>$einvoiceTest['xrechnung']['orderNumber'],'anzeige'=>'alle']) }}">#{{ $einvoiceTest['xrechnung']['orderNumber'] }}</a> · Leitweg-ID {{ $einvoiceTest['xrechnung']['leitwegId'] ?: '–' }}@endif
</div>
<div class="backup-meta">
<span>Empfänger</span><span>{{ $einvoiceTest['xrechnung']['buyer'] ?: '–' }}</span>
<span>Zahlungsart</span><span>{{ $einvoiceTest['xrechnung']['bankDebit'] ? 'Lastschrift' : 'Überweisung/sonstige' }}</span>
<span>XML/XSD</span><span>{{ $einvoiceTest['xrechnung']['xsdValid'] ? 'OK' : 'Fehler' }}</span>
<span>EN16931</span><span>{{ $einvoiceTest['xrechnung']['semanticValid'] ? 'OK' : 'Fehler' }}</span>
<span>KoSIT</span><span>{{ $einvoiceTest['xrechnung']['kositExecuted'] ? ($einvoiceTest['xrechnung']['kositValid'] ? 'OK' : 'Fehler') : 'nicht ausgeführt' }}</span>
</div>
@foreach($einvoiceTest['xrechnung']['errors'] as $error)<div class="sql-note">{{ $error }}</div>@endforeach
</article>
</div>
<div class="backup-grid">
@foreach($einvoiceTest['systemChecks'] as $check)
<article class="backup-card"><h3>{{ $check['label'] }}</h3><div class="test-result {{ $check['status']==='passed' ? 'ok' : 'error' }}"><strong>{{ $check['status']==='passed' ? 'OK' : 'Fehler' }}</strong><br>{{ $check['message'] }}</div></article>
@endforeach
</div>
@endif
</div>
<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<div class="section-head">
<div><h3 style="margin:0">Mahnwesen-Endtest</h3><div class="muted">Teil des Rechnungstool-Systemtests: reale read-only Prüfung von Mahnstufen, Sonderfällen, Mahn-PDF und Schreibschutz.</div></div>
<div class="help-head-actions"><x-help-tip title="Mahnwesen-Endtest">Prüft reale fällige Mahnstufen 1 bis 3, strittige Rechnungen, Wiedervorlage, Ratenzahlung, Kundensperre und ein Mahn-PDF. Zusätzlich wird absichtlich geprüft, dass produktive Writes bei deaktiviertem Schalter blockiert werden.</x-help-tip>
@if($dunningTest)<strong style="color:{{ $dunningTest['complete'] ? '#176b3a' : '#b42318' }}">{{ $dunningTest['complete'] ? 'Bestanden' : 'Offene Punkte' }}</strong>@endif</div>
</div>
<form method="get" action="{{ route('admin.index') }}" class="backup-actions">
<button class="btn" type="submit" name="dunning_test" value="1">Mahnwesen testen</button>
</form>
@if($dunningTest)
<div class="{{ $dunningTest['complete'] ? 'flash' : 'sql-note' }}" style="margin-top:12px">
<strong>{{ $dunningTest['passedCases'] }}/{{ $dunningTest['cases']->count() }} Prüfungen bestanden</strong>
· {{ $dunningTest['failedCases'] }} fehlgeschlagen
· {{ $dunningTest['missingCases'] }} ohne realen Fall
· Laufzeit {{ number_format($dunningTest['durationMs']/1000,1,',','.') }} s
</div>
<div class="backup-grid">
<article class="backup-card"><h3>Offene Rechnungen</h3><div class="test-result ok"><strong>{{ number_format($dunningTest['summary']['open'],0,',','.') }}</strong><br>davon {{ number_format($dunningTest['summary']['overdue'],0,',','.') }} überfällig</div></article>
<article class="backup-card"><h3>Überfälliger Hauptbetrag</h3><div class="test-result ok"><strong>{{ number_format($dunningTest['summary']['overdueAmount'],2,',','.') }} €</strong></div></article>
<article class="backup-card"><h3>Strittig / Wiedervorlage</h3><div class="test-result ok"><strong>{{ $dunningTest['summary']['disputed'] }} / {{ $dunningTest['summary']['followup'] }}</strong></div></article>
<article class="backup-card"><h3>Produktive Writes</h3><div class="test-result {{ $dunningTest['writesEnabled'] ? 'error' : 'ok' }}"><strong>{{ $dunningTest['writesEnabled'] ? 'AKTIV' : 'DEAKTIVIERT' }}</strong><br>DUNNING_WRITES_ENABLED</div></article>
</div>
<table class="backup-table">
<thead><tr><th>Prüfung</th><th>Status</th><th>Rechnung / Kunde</th><th>Ergebnis</th></tr></thead>
<tbody>
@foreach($dunningTest['cases'] as $case)
<tr>
<td><strong>{{ $case['label'] }}</strong></td>
<td>{{ $case['status']==='passed' ? 'OK' : ($case['status']==='missing' ? 'Kein Fall' : 'Fehler') }}</td>
<td>
@if($case['invoiceNumber'])
<a href="{{ route('mahnwesen.index',['q'=>$case['invoiceNumber']]) }}">#{{ $case['invoiceNumber'] }}</a>
@elseif($case['invoiceId'])
ID {{ $case['invoiceId'] }}
@else
–
@endif
@if($case['customerNumber'])<div class="muted">Kunde {{ $case['customerNumber'] }}</div>@endif
</td>
<td>{{ $case['message'] }}</td>
</tr>
@endforeach
</tbody></table>
@endif
</div>
<div style="margin-top:18px;padding-top:16px;border-top:1px solid #e1e7ef">
<div class="section-head">
<div><h3 style="margin:0">Rollback &amp; Notfall</h3><div class="muted">Verbindlicher Ablauf für Störungen im Produktivbetrieb. Aktueller Status: Rechnungsschreiben {{ config('invoicing.writes_enabled') ? 'aktiv' : 'deaktiviert' }}, Mahnwesen {{ config('dunning.writes_enabled') ? 'aktiv' : 'deaktiviert' }}.</div></div>
<x-help-tip title="Rollback & Notfall">Zeigt den aktuellen Zustand der Produktiv-Schalter und das verbindliche Vorgehen bei Störungen. Hier wird nichts aktiviert oder deaktiviert. Die Schritte beschreiben den Not-Aus, die Prüfung von SQL und Dateien, Sicherung, Restore und kontrollierte Wiederfreigabe.</x-help-tip>
</div>

<div class="backup-grid">
<article class="backup-card">
<h3>Rechnungsschreiben</h3>
<div class="test-result {{ config('invoicing.writes_enabled') ? 'error' : 'ok' }}">
<strong>{{ config('invoicing.writes_enabled') ? 'PRODUKTIV AKTIV' : 'DEAKTIVIERT' }}</strong><br>
INVOICE_WRITES_ENABLED
</div>
</article>
<article class="backup-card">
<h3>Mahnwesen</h3>
<div class="test-result {{ config('dunning.writes_enabled') ? 'error' : 'ok' }}">
<strong>{{ config('dunning.writes_enabled') ? 'PRODUKTIV AKTIV' : 'DEAKTIVIERT' }}</strong><br>
DUNNING_WRITES_ENABLED
</div>
</article>
<article class="backup-card">
<h3>SQL-Rollback Rechnung</h3>
<div class="test-result ok"><strong>IMPLEMENTIERT</strong><br>Rechnungsnummer, Rechnung, Positionsberechnungen und Accounting-Konto laufen in einer SQL-Transaktion.</div>
</article>
<article class="backup-card">
<h3>Datei-Cleanup</h3>
<div class="test-result ok"><strong>IMPLEMENTIERT</strong><br>Bei fehlgeschlagener Rechnung werden bereits erzeugte PDF-/XRechnung-Dateien entfernt; Cleanup-Fehler werden geloggt.</div>
</article>
</div>

<div class="sql-note" style="margin-top:12px">
<strong>Wichtig:</strong> „Schreibschalter deaktivieren“ ist eine Notfallmaßnahme im Produktivbetrieb. Der jeweilige aktuelle Zustand steht in den beiden Statuskarten oben. Rechnungsschreiben und Mahnwesen werden bewusst getrennt freigegeben.
</div>

<table class="backup-table">
<thead><tr><th>Schritt</th><th>Notfallverfahren</th></tr></thead>
<tbody>
<tr><td><strong>1</strong></td><td><strong>Weitere Writes stoppen.</strong> Bei einem schweren Produktionsfehler zuerst <code>INVOICE_WRITES_ENABLED=false</code> und <code>DUNNING_WRITES_ENABLED=false</code> in <code>/srv/dbapp/app/.env</code> setzen. Danach unter <code>/srv/dbapp</code> <code>docker compose exec -T app php artisan config:clear</code> und anschließend <code>docker compose restart app</code> ausführen. Keine weiteren Rechnungen oder Mahnungen erzeugen.</td></tr>
<tr><td><strong>2</strong></td><td><strong>Beweise erhalten.</strong> Rechnungs-/Auftragsnummer, Uhrzeit, Benutzer und Fehlermeldung notieren. Dateien oder SQL-Datensätze nicht manuell löschen, bevor klar ist, ob die automatische Transaktion bereits zurückgerollt hat.</td></tr>
<tr><td><strong>3</strong></td><td><strong>Automatischen Rollback prüfen.</strong> Bei Rechnungsfehlern kontrollieren, ob <code>tblRechnung</code>, <code>tblAuftragPosBerechnet</code>, <code>tblAccountingKonto</code> sowie PDF/XML konsistent zurückgerollt bzw. entfernt wurden. Cleanup-Fehler stehen im Laravel-Log als <code>Invoice rollback could not remove generated document</code>.</td></tr>
<tr><td><strong>4</strong></td><td><strong>Mahnwesen prüfen.</strong> Mahnstufenbuchungen laufen transaktional. Strittig-/Sperr-Aktionen bestehen jeweils aus einem einzelnen SQL-Update. Bei einem Fehler zuerst den betroffenen Rechnungs-/Kundenstatus prüfen, nicht blind erneut ausführen.</td></tr>
<tr><td><strong>5</strong></td><td><strong>Vor manueller Korrektur sichern.</strong> Ist tatsächlich ein inkonsistenter Commit vorhanden, zuerst eine frische CARDEA-Sicherung über den Datenbankbereich anstoßen. Danach gezielt korrigieren. Ein vollständiger Datenbank-Restore ist nur für einen größeren Datenbankschaden vorgesehen, nicht für eine einzelne fehlerhafte Rechnung.</td></tr>
<tr><td><strong>6</strong></td><td><strong>Restore nur im Wartungsfenster.</strong> Für einen CARDEA-Restore alle schreibenden Anwendungen stoppen, den gewünschten SQL-Backupstand eindeutig bestimmen, Restore durchführen und anschließend Zähler, Referenzdatensätze und Rechnungsablage prüfen, bevor Writes wieder freigegeben werden.</td></tr>
<tr><td><strong>7</strong></td><td><strong>Wiederfreigabe bewusst.</strong> Erst nach erfolgreicher Prüfung die betroffene Schreibfunktion wieder aktivieren. Rechnung und Mahnwesen werden getrennt freigegeben; ein Problem im Mahnwesen muss nicht automatisch das Rechnungsschreiben wieder einschalten oder umgekehrt.</td></tr>
</tbody>
</table>
</div>
</section>
<section class="section admin-panel" data-admin-panel="logs">
<div class="section-head"><div><h2>Anwendungslogs</h2><div class="muted">Nur bei Bedarf öffnen; angezeigt werden jeweils die letzten 500 Zeilen.</div></div><x-help-tip title="Anwendungslogs">Öffnet die letzten 500 Zeilen der jeweiligen Laravel-Logdatei. Das ist rein lesend und hilft bei Fehleranalyse, Testläufen und Rollback-Prüfungen. Passwörter sollen nicht im Log stehen.</x-help-tip></div>
<details><summary>{{ $logFiles->count() }} Logdatei(en) anzeigen</summary>
<div class="logs">
@forelse($logFiles as $log)
<div class="log"><div><strong>{{ $log['name'] }}</strong><div class="muted">{{ number_format($log['size']/1024,1,',','.') }} KB · {{ date('d.m.Y H:i',$log['modified']) }}</div></div><a class="btn gray" href="{{ route('admin.logs.show',$log['name']) }}">Öffnen</a></div>
@empty<div class="empty">Keine Logs vorhanden.</div>@endforelse
</div></details>
</section>
</div>
</div>
</main>
<script>
(() => {
    const panels=[...document.querySelectorAll('[data-admin-panel]')];
    const buttons=[...document.querySelectorAll('[data-panel-target]')];
    if(!panels.length || !buttons.length) return;

    const available=new Set(panels.map(p=>p.dataset.adminPanel));
    const params=new URLSearchParams(window.location.search);
    let initial=window.location.hash.replace(/^#admin-/,'');

    if(params.has('invoice_endtest') || params.has('einvoice_test') || params.has('dunning_test')) initial='systemtest';
    if(!available.has(initial)) initial=localStorage.getItem('janus-admin-panel') || 'connections-datenbanken';
    if(!available.has(initial)) initial=panels[0].dataset.adminPanel;

    function openPanel(name, updateUrl=true){
        if(!available.has(name)) return;
        panels.forEach(p=>p.classList.toggle('is-active',p.dataset.adminPanel===name));
        buttons.forEach(b=>{
            const active=b.dataset.panelTarget===name;
            b.classList.toggle('is-active',active);
            b.setAttribute('aria-current',active?'page':'false');
        });
        localStorage.setItem('janus-admin-panel',name);
        if(updateUrl) history.replaceState(null,'',window.location.pathname+window.location.search+'#admin-'+name);
        window.scrollTo({top:0,behavior:'auto'});
    }

    buttons.forEach(b=>b.addEventListener('click',()=>openPanel(b.dataset.panelTarget)));
    openPanel(initial,false);
})();
</script>
<script src="{{ asset('js/db-window-manager.js') }}?v=20260918-3"></script>
<script>
(() => {
    const panel = document.getElementById('refresh-progress-panel');
    if (!panel) return;

    const endpoint = @json(route('admin.database-refresh.progress'));
    const labels = {
        pending: 'WARTET',
        running: 'LÄUFT',
        done: 'FERTIG',
        failed: 'FEHLER',
        idle: 'BEREIT',
        error: 'FEHLER'
    };
    const colors = {
        pending: '#9ca3af',
        running: '#2563eb',
        done: '#16a34a',
        failed: '#dc2626',
        idle: '#9ca3af',
        error: '#dc2626'
    };
    const fmt = new Intl.NumberFormat('de-DE');

    async function refreshProgress() {
        try {
            const response = await fetch(endpoint, {
                headers: {'Accept': 'application/json'},
                cache: 'no-store'
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);

            const data = await response.json();
            Object.entries(data.databases || {}).forEach(([name, db]) => {
                const row = panel.querySelector('[data-db="' + name + '"]');
                if (!row) return;

                const pct = Number(db.percent || 0);
                row.querySelector('.refresh-progress-bar').style.width = Math.max(0, Math.min(100, pct)) + '%';
                row.querySelector('.refresh-progress-bar').style.background = colors[db.state] || '#2563eb';
                row.querySelector('.refresh-progress-state').textContent = labels[db.state] || String(db.state || '–').toUpperCase();
                row.querySelector('.refresh-progress-percent').textContent = pct.toLocaleString('de-DE', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' %';

                if (db.error) {
                    row.querySelector('.refresh-progress-counts').textContent = db.error;
                } else if (data.run?.status === 'succeeded' && db.state === 'done') {
                    row.querySelector('.refresh-progress-counts').textContent =
                        'Abschlussprüfung erfolgreich.';
                } else {
                    row.querySelector('.refresh-progress-counts').textContent =
                        fmt.format(db.target_rows || 0) + ' von ' + fmt.format(db.source_rows || 0) + ' Zeilen auf janus-db sichtbar';
                }
            });

            const updated = document.getElementById('refresh-progress-updated');
            if (updated) {
                const now = data.updated_at ? new Date(data.updated_at) : new Date();
                const run = data.run ? ('Lauf #' + data.run.id + ' · ' + String(data.run.status || '').toUpperCase() + ' · ') : '';
                updated.textContent = run + 'Stand ' + now.toLocaleTimeString('de-DE');
            }
        } catch (e) {
            const updated = document.getElementById('refresh-progress-updated');
            if (updated) updated.textContent = 'Fortschritt derzeit nicht abrufbar';
        }
    }

    refreshProgress();
    window.setInterval(refreshProgress, 5000);
})();
</script>
<script>
(() => {
    const panel=document.getElementById('janus-backup-progress');
    if(!panel) return;
    const endpoint=@json(route('admin.janus-backups.progress'));
    const bar=document.getElementById('janus-backup-bar');
    const pct=document.getElementById('janus-backup-pct');
    const title=document.getElementById('janus-backup-title');
    const phase=document.getElementById('janus-backup-phase');
    const detail=document.getElementById('janus-backup-detail');
    async function poll(){
        try{
            const response=await fetch(endpoint,{headers:{'Accept':'application/json'},cache:'no-store'});
            if(!response.ok) throw new Error('HTTP '+response.status);
            const data=await response.json(), run=data.run;
            if(!run){ title.textContent='Kein Backup-Lauf'; pct.textContent='0 %'; bar.style.width='0%'; phase.textContent='Bereit'; if(detail) detail.textContent=''; return; }
            const p=Math.max(0,Math.min(100,Number(run.progress||0)));
            title.textContent='Lauf #'+run.id+' · '+String(run.type||'').toUpperCase()+' · '+String(run.status||'').toUpperCase();
            const isRunningDb=run.status==='running' && run.type==='db';
            pct.textContent=(isRunningDb?'Schätzung ':'')+p+' %';
            bar.style.width=p+'%';
            bar.style.background=run.status==='failed'?'#dc2626':(run.status==='completed'?'#16a34a':'#2563eb');
            phase.textContent=(run.phase||'')+(run.message?' · '+run.message:'');
            if(detail){
                const gb=Number(run.bytes_written||0)/1073741824;
                const updated=run.updated_at?new Date(run.updated_at):null;
                const age=updated?Math.max(0,Math.round((Date.now()-updated.getTime())/1000)):null;
                let parts=[];
                if(gb>0) parts.push(gb.toLocaleString('de-DE',{minimumFractionDigits:2,maximumFractionDigits:2})+' GB geschrieben');
                if(isRunningDb) parts.push('Prozentwert bei komprimiertem pg_dump nur grobe Schätzung');
                if(age!==null && run.status==='running') parts.push('letzte Aktivität vor '+age+' s');
                detail.textContent=parts.join(' · ');
            }
        }catch(e){ phase.textContent='Backup-Fortschritt derzeit nicht abrufbar'; }
    }
    poll();
    window.setInterval(poll,3000);
})();
</script>
</body></html>

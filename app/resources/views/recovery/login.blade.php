<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>JANUS Notfallzugang</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:system-ui,Segoe UI,Arial;background:#111827;color:#e5e7eb;min-height:100vh;display:grid;place-items:center;padding:20px}
.card{width:min(440px,100%);background:#1f2937;border:1px solid #374151;border-radius:14px;padding:26px;box-shadow:0 20px 60px #0007}
h1{margin:0 0 6px;font-size:25px}.muted{color:#9ca3af;font-size:13px;line-height:1.45}.warning{margin:18px 0;padding:11px 12px;background:#3b2418;border:1px solid #92400e;border-radius:8px;color:#fde68a;font-size:13px}
label{display:block;margin-top:14px;font-size:13px;font-weight:700}input{width:100%;margin-top:6px;padding:10px 11px;border:1px solid #4b5563;border-radius:8px;background:#111827;color:#fff;font:inherit}
button{width:100%;margin-top:18px;padding:10px;border:0;border-radius:8px;background:#2563eb;color:#fff;font-weight:800;cursor:pointer}.flash{margin-top:14px;padding:10px 12px;border-radius:8px;background:#153d2a;color:#bbf7d0}.error{background:#491f24;color:#fecaca}
small{display:block;margin-top:16px;color:#6b7280;line-height:1.45}
</style></head>
<body>
<main class="card">
<h1>JANUS Notfallzugang</h1>
<div class="muted">Lokaler Break-Glass-Zugang für Kerberos/SPNEGO- und nginx-Störungen.</div>
<div class="warning"><strong>Nicht für den Normalbetrieb.</strong><br>Dieser Zugang umgeht ausschließlich die Windows-SSO-Schicht. Er bietet keine Kunden-, Rechnungs- oder Datenbankverwaltung.</div>
@if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
@if(session('error'))<div class="flash error">{{ session('error') }}</div>@endif
@if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('recovery.login.submit') }}">
@csrf
<label>Lokaler Benutzer
<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></label>
<label>Passwort
<input type="password" name="password" autocomplete="current-password" required></label>
<button type="submit">Notfallzugang öffnen</button>
</form>
<small>Die Anmeldung ist unabhängig von Active Directory. Fehlversuche werden protokolliert und begrenzt.</small>
</main>
</body></html>

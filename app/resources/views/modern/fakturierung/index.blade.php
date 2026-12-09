<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rechnungstool</title>
<style>
body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f3f6fa;margin:0;color:#172033}.page{max-width:1700px;margin:auto;padding:26px}.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}.top h1{margin:0;font-size:26px}.subtitle{color:#667085;margin-top:4px}.toolbar{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:12px;background:#fff;border:1px solid #e1e6ef;border-radius:14px;padding:16px;box-shadow:0 4px 16px #1f29370b}.field{display:flex;flex-direction:column;gap:5px;font-size:12px;color:#667085}.field input,.field select,.edit-field textarea{font:inherit;padding:9px 10px;border:1px solid #ccd3df;border-radius:8px;background:#fff;color:#172033}.edit-field{display:flex;flex-direction:column;gap:5px;margin:9px 0;font-size:12px;color:#667085}.edit-field textarea{width:100%;min-height:58px;resize:vertical}.edit-row{display:grid;grid-template-columns:70px 1fr 110px 100px;gap:10px;align-items:start;padding:10px 0;border-bottom:1px solid #edf0f5}.edit-readonly{padding:9px 8px;background:#f8fafc;border-radius:7px;font-size:12px}.draft-badge{display:inline-block;padding:4px 8px;border-radius:999px;background:#e8f7ee;color:#176b3a;font-size:11px;font-weight:700}.toolbar-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;padding-top:4px;border-top:1px solid #edf0f5}.primary{display:inline-flex;align-items:center;justify-content:center;width:auto;min-height:40px;padding:10px 18px;border:0;border-radius:8px;background:#1f4f8a;color:#fff;font-weight:650;cursor:pointer;text-decoration:none;white-space:nowrap}.primary.secondary{background:#526b89}.primary:hover{background:#173f70}.preview-pill{display:inline-block;margin-top:6px;padding:4px 9px;border-radius:7px;background:#1f4f8a;color:#fff;font-size:11px;font-weight:700}.list-switch{display:flex;align-items:center;gap:8px;margin-top:16px;padding:6px;background:#e7edf5;border-radius:10px;width:max-content}.list-switch a{padding:8px 14px;border-radius:7px;color:#3b4c63;text-decoration:none;font-size:13px;font-weight:700}.list-switch a.active{background:#fff;color:#173f70;box-shadow:0 1px 5px #1f293726}.pdf-action{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.notice{margin:14px 0;padding:10px 12px;border-radius:9px;background:#eef5ff;color:#27415f;border:1px solid #d5e6ff}.workspace{display:grid;grid-template-columns:minmax(650px,1.25fr) minmax(450px,.75fr);gap:16px;margin-top:16px;align-items:start}.card{background:#fff;border:1px solid #e1e6ef;border-radius:14px;box-shadow:0 4px 16px #1f293708;overflow:hidden}.card-head{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid #edf0f5}.card-head h2{margin:0;font-size:17px}.badge{background:#eef2f7;border-radius:999px;padding:4px 9px;font-size:12px;color:#526071}.list{max-height:68vh;overflow:auto}.order{display:grid;grid-template-columns:90px 1fr 110px;gap:10px;padding:12px 14px;border-bottom:1px solid #edf0f5;text-decoration:none;color:inherit}.order:hover{background:#f7faff}.order.selected{background:#eef5ff}.orderno{font-weight:700}.name{font-weight:650}.desc{font-size:13px;color:#667085;margin-top:3px}.date{text-align:right;font-size:12px;color:#667085}.detail{padding:16px}.detail h2{margin:0 0 6px}.detail .muted{color:#667085}.position{padding:12px 0;border-top:1px solid #edf0f5}.position:first-of-type{border-top:0}.pos-title{font-weight:650}.metrics{display:flex;gap:14px;flex-wrap:wrap;margin-top:6px;font-size:12px;color:#667085}.warning{background:#fff5db;border:1px solid #efd48b;border-radius:8px;padding:9px;margin:10px 0}.calc-row{padding:12px 0;border-top:1px solid #edf0f5}.calc-row:first-child{border-top:0}.status{display:inline-block;border-radius:999px;padding:3px 8px;font-size:11px;font-weight:700}.status.billable{background:#e8f7ee;color:#176b3a}.status.already_calculated{background:#eef2f7;color:#526071}.status.conflict{background:#fff0ee;color:#b42318}.status.not_due,.status.unsupported,.status.frozen,.status.accounting_skipped,.status.accounting_error,.status.precalculation_end{background:#fff5db;color:#8a6116}.calc-grid{display:grid;grid-template-columns:repeat(4,minmax(90px,1fr));gap:8px;margin-top:9px;font-size:12px}.calc-grid div{background:#f8fafc;border-radius:7px;padding:7px}.calc-grid strong{display:block;font-size:11px;color:#667085;margin-bottom:2px}.totals{margin-top:16px;border-top:1px solid #e1e6ef;padding-top:12px;display:grid;gap:5px}.total-line{display:flex;justify-content:space-between}.total-line.grand{font-size:18px;font-weight:800}.empty{padding:40px 20px;text-align:center;color:#667085}.back{color:#475467;text-decoration:none}.help-tip{position:relative;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#eef4fb;color:#1f4f8a;font-weight:800;font-size:13px;cursor:help;outline:none;flex:0 0 auto}.help-tip:hover,.help-tip:focus{background:#dbe9f8}.help-tip-icon{line-height:1}.help-tip-popup{display:none;position:absolute;right:0;top:30px;z-index:50;width:min(360px,80vw);padding:11px 12px;border:1px solid #cfd9e6;border-radius:9px;background:#fff;color:#253247;box-shadow:0 8px 24px #0002;font-size:12px;font-weight:400;line-height:1.45;text-align:left}.help-tip-popup strong{display:block;margin-bottom:5px;color:#172033;font-size:13px}.help-tip-popup span{display:block}.help-tip:hover .help-tip-popup,.help-tip:focus .help-tip-popup,.help-tip:focus-within .help-tip-popup{display:block}.help-head-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
@media(max-width:1100px){.toolbar{grid-template-columns:repeat(2,1fr)}.workspace{grid-template-columns:1fr}.list{max-height:none}}@media(max-width:650px){.toolbar{grid-template-columns:1fr}.toolbar-actions{flex-direction:column}.toolbar-actions .primary{width:100%}.edit-row{grid-template-columns:1fr}.edit-readonly{display:inline-block}}
</style></head><body>
<x-page-help title="Rechnungstool">Hier werden Aufträge für die Fakturierung geprüft, Dokumente vorbereitet und E-Rechnungen validiert. Vorschauen sind lesend. Produktive Rechnungserzeugung ist zusätzlich durch Berechtigung, Serverfreigabe und Bestätigungsphrase geschützt.</x-page-help>
<div class="page"><div class="top"><div><h1>Rechnungstool</h1><div class="subtitle">Vorschau und Testlauf · angemeldet als {{ $adUsername ?: 'unbekannt' }}</div></div><div style="display:flex;align-items:center;gap:10px"><a class="back" href="{{ route('frontend.switch','classic') }}">← Zur klassischen Ansicht</a><a class="primary secondary" href="{{ route('mahnwesen.index') }}">Mahnwesen</a><a class="back" href="{{ route('dashboard') }}">← Hauptmenü</a></div></div>
<div class="notice"><strong>Sicherer Vorbereitungsmodus:</strong> Abrechnungs- und Rechnungsdaten bleiben unverändert. Bestätigte PDF-Bearbeitungsstände werden nur in der Benutzersitzung gehalten und im Anwendungslog protokolliert.</div>
<form method="get" class="toolbar"><input type="hidden" name="anzeige" value="{{ $anzeige }}"><div style="grid-column:1/-1;display:flex;justify-content:space-between;align-items:center"><strong>Filter &amp; Testläufe</strong><x-help-tip title="Filter & Testläufe">Zeitraum, Rechnungsdatum und Abrechnungsart bestimmen, welche Aufträge geprüft werden. Auftrag/Kundennummer/Suche schränken ein. „Accounting berücksichtigen“ bezieht nutzungsabhängige Positionen ein. Kunde testen und Gesamtlauf testen sind rein lesend.</x-help-tip></div><label class="field">Von<input type="date" name="von" value="{{ $von }}"></label><label class="field">Bis<input type="date" name="bis" value="{{ $bis }}"></label><label class="field">Rechnungsdatum<input type="date" name="rechnungsdatum" value="{{ $rechnungsdatum }}"></label><div class="field"><span>Datumsvoreinstellung</span><div style="display:flex;gap:6px;flex-wrap:wrap"><button class="primary secondary" style="min-height:auto;padding:7px 10px" type="button" data-date-preset="last">Letzter Monat</button><button class="primary secondary" style="min-height:auto;padding:7px 10px" type="button" data-date-preset="current">Aktueller Monat</button><button class="primary secondary" style="min-height:auto;padding:7px 10px" type="button" data-date-preset="today">Heute</button></div></div><label class="field">Abrechnungsart<select name="art"><option value="nachtraeglich" @selected($art==='nachtraeglich')>Nachträglich</option><option value="voraus" @selected($art==='voraus')>Im Voraus</option><option value="domain" @selected($art==='domain')>Domains</option><option value="sonderfaelle" @selected($art==='sonderfaelle')>Sonderfälle</option></select></label><label class="field">Auftrag<input type="number" min="0" name="auftragsnr" value="{{ $auftragsnr?:'' }}" placeholder="alle"></label><label class="field">Kundennummer<input type="number" min="0" name="kundennr" value="{{ $kundennr?:'' }}" placeholder="alle"></label><label class="field">Suche<input type="text" name="q" value="{{ $q }}" placeholder="Name / Beschreibung"></label><label class="field"><span style="display:flex;align-items:center;gap:8px;padding:22px 0 9px"><input type="checkbox" name="accountings" value="1" @checked($accountings)> Accounting berücksichtigen</span></label><div class="toolbar-actions"><button class="primary secondary" type="submit">Liste aktualisieren</button><button class="primary" type="submit" name="lauf" value="kunde" title="Alle passenden Aufträge der angegebenen Kundennummer lesend testen">Kunde testen</button><button class="primary" type="submit" name="lauf" value="gesamt" title="Alle passenden Aufträge des gewählten Zeitraums und Abrechnungstyps lesend testen">Gesamtlauf testen</button></div></form>
@if($orderFilterHint)<div class="warning"><strong>Filterhinweis:</strong> {{ $orderFilterHint }}</div>@endif
@if($batchRunError)<div class="warning"><strong>Testlauf nicht gestartet:</strong> {{ $batchRunError }}</div>@endif
@if($batchTestRun)
<section class="card" style="margin-top:16px"><div class="card-head"><div><h2>{{ $batchTestRun['scopeLabel'] }}</h2><div class="subtitle">Rechnungsdatum {{ $batchTestRun['invoiceDate']->format('d.m.Y') }} · {{ $batchTestRun['customerCount'] }} Kunden · {{ $batchTestRun['orderCount'] }} Aufträge</div></div><span class="badge">rein lesend</span></div><div class="detail">
<div class="calc-grid"><div><strong>Fakturierbar</strong>{{ $batchTestRun['readyCount'] }}</div><div><strong>Nichts neu</strong>{{ $batchTestRun['nothingCount'] }}</div><div><strong>Blockiert</strong>{{ $batchTestRun['blockedCount'] }}</div><div><strong>Hinweise</strong>{{ $batchTestRun['warningCount'] }}</div><div><strong>Dokumentzeilen</strong>{{ $batchTestRun['documentRowCount'] }}</div><div><strong>Netto fakturierbar</strong>{{ number_format($batchTestRun['net'],2,',','.') }} €</div><div><strong>Steuer fakturierbar</strong>{{ number_format($batchTestRun['tax'],2,',','.') }} €</div><div><strong>Brutto fakturierbar</strong>{{ number_format($batchTestRun['gross'],2,',','.') }} €</div></div>
@php($firstReady = collect($batchTestRun['rows'])->first(fn($row) => $row->status === 'ready'))
<div class="notice"><strong>Wie geht es weiter?</strong> Der Gesamtlauf ist nur eine Prüfung und erzeugt keine Rechnungen. @if($firstReady)Mit „Ersten fakturierbaren Auftrag öffnen“ beginnt die Einzelprüfung; danach kann die Rechnung verbindlich abgeschlossen werden.<div style="margin-top:9px"><a class="primary" href="{{ route('fakturierung.index',array_filter(['von'=>$von,'bis'=>$bis,'art'=>$art,'q'=>$q,'accountings'=>$accountings?'1':null,'rechnungsdatum'=>$rechnungsdatum,'anzeige'=>'abrechenbar','auftrag'=>$firstReady->order->intAufNr])) }}#auftrag-detail">Ersten fakturierbaren Auftrag öffnen</a></div>@else Im geprüften Lauf gibt es aktuell keinen fakturierbaren Auftrag.@endif</div>
<div class="table-wrap" style="overflow:auto;margin-top:14px"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Auftrag</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Kunde</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Status</th><th style="text-align:right;padding:7px;border-bottom:1px solid #dfe4ec">Netto</th><th style="text-align:right;padding:7px;border-bottom:1px solid #dfe4ec">Brutto</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Hinweise / Fehler</th></tr></thead><tbody>
@foreach($batchTestRun['rows'] as $batchRow)<tr><td style="padding:7px;border-bottom:1px solid #edf0f5"><a href="{{ route('fakturierung.index',array_filter(['von'=>$von,'bis'=>$bis,'art'=>$art,'accountings'=>$accountings?'1':null,'rechnungsdatum'=>$rechnungsdatum,'auftrag'=>$batchRow->order->intAufNr])) }}#auftrag-detail">#{{ $batchRow->order->intAufNr }}</a><div class="subtitle">{{ $batchRow->order->strBeschreibung }}</div></td><td style="padding:7px;border-bottom:1px solid #edf0f5">{{ $batchRow->customerName }}</td><td style="padding:7px;border-bottom:1px solid #edf0f5"><span class="status {{ $batchRow->status === 'ready' ? 'billable' : ($batchRow->status === 'nothing_to_invoice' ? 'already_calculated' : 'conflict') }}">{{ $batchRow->statusLabel }}</span></td><td style="text-align:right;padding:7px;border-bottom:1px solid #edf0f5">{{ $batchRow->status === 'ready' ? number_format($batchRow->net,2,',','.').' €' : '–' }}</td><td style="text-align:right;padding:7px;border-bottom:1px solid #edf0f5">{{ $batchRow->status === 'ready' ? number_format($batchRow->gross,2,',','.').' €' : '–' }}</td><td style="padding:7px;border-bottom:1px solid #edf0f5">@foreach($batchRow->issues as $issue)<div>{{ $issue }}</div>@endforeach @foreach($batchRow->warnings as $warning)<div class="subtitle">{{ $warning }}</div>@endforeach</td></tr>@endforeach
</tbody></table></div></div></section>
@endif
<section class="card" style="margin-top:16px;border-color:#9cb7d7"><div class="card-head"><div><h2>Rechnungsnummern-Simulation</h2><div class="subtitle">Nur Vorschau für das gewählte Rechnungsdatum · keine Reservierung</div></div><div class="help-head-actions"><x-help-tip title="Rechnungsnummern-Simulation">Zeigt, welche Rechnungsnummer nach aktuellem Datenstand als Nächstes erwartet wird. Es wird keine Nummer reserviert. Ein paralleler produktiver Lauf kann die angezeigte Nummer vorher verwenden.</x-help-tip><span class="badge">rein lesend</span></div></div><div class="detail">
<div class="calc-grid"><div><strong>Nummernkreis</strong>{{ $invoiceNumberSimulation['year'] }}</div><div><strong>Letzte vorhandene Nummer</strong>{{ $invoiceNumberSimulation['current'] ? number_format($invoiceNumberSimulation['current'],0,'','') : 'keine' }}</div><div><strong>Simulierte nächste Nummer</strong>{{ number_format($invoiceNumberSimulation['next'],0,'','') }}</div><div><strong>Vorhandene Rechnungen</strong>{{ $invoiceNumberSimulation['invoiceCount'] }}</div></div>
<div class="notice"><strong>Nicht vergeben und nicht reserviert.</strong> Ein paralleler Lauf des Alttools kann diese Nummer jederzeit zuerst verwenden.</div>
@foreach($invoiceNumberSimulation['warnings'] as $warning)<div class="warning">{{ $warning }}</div>@endforeach
</div></section>
<section class="card" style="margin-top:16px"><div class="card-head"><div><h2>Historischer Paritätsvergleich</h2><div class="subtitle">Gespeicherte Altrechnungen gegen heutige Web-Berechnung · rein lesend</div></div><div class="help-head-actions"><x-help-tip title="Historischer Paritätsvergleich">Vergleicht historische gespeicherte Rechnungswerte mit der heutigen Web-Berechnung. Die Stichprobe prüft mehrere Fallarten; der Einzelvergleich untersucht eine bestimmte Rechnungsnummer oder interne ID. Es werden keine Daten verändert.</x-help-tip><form method="get"><input type="hidden" name="ansicht" value="modern"><button class="primary" type="submit" name="paritaetslauf" value="1">Systematische Stichprobe starten</button></form></div></div><div class="detail">
@if($parityBatch)
<div class="{{ $parityBatch['complete'] ? 'notice' : 'warning' }}"><strong>Systematischer Paritätslauf vom {{ $parityBatch['generatedAt']->format('d.m.Y H:i') }} Uhr:</strong> {{ $parityBatch['matchCount'] }} Übereinstimmungen · {{ $parityBatch['differenceCount'] }} Abweichungen · {{ $parityBatch['errorCount'] }} nicht vergleichbar/fehlend.</div>
<div class="table-wrap" style="overflow:auto;margin:12px 0 18px"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Kategorie</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Altrechnung</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Status</th><th style="text-align:right;padding:7px;border-bottom:1px solid #dfe4ec">Netto-Differenz</th><th style="text-align:right;padding:7px;border-bottom:1px solid #dfe4ec">Steuer-Differenz</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Details</th></tr></thead><tbody>
@foreach($parityBatch['rows'] as $sample)
<tr style="{{ $sample->status === 'matches' ? '' : 'background:#fff8e8' }}"><td style="padding:7px;border-bottom:1px solid #edf0f5"><strong>{{ $sample->category }}</strong></td><td style="padding:7px;border-bottom:1px solid #edf0f5">@if($sample->invoice)<a href="{{ route('fakturierung.index',['ansicht'=>'modern','vergleich'=>$sample->invoice->intRechNr]) }}">{{ $sample->invoice->intRechNr }}</a><div class="subtitle">Auftrag #{{ $sample->invoice->intAufNr }} · {{ \Carbon\Carbon::parse($sample->invoice->datRechnungsDatum)->format('d.m.Y') }}</div>@else – @endif</td><td style="padding:7px;border-bottom:1px solid #edf0f5"><span class="status {{ $sample->status === 'matches' ? 'billable' : 'conflict' }}">{{ $sample->statusLabel }}</span></td><td style="text-align:right;padding:7px;border-bottom:1px solid #edf0f5">{{ $sample->comparison ? number_format($sample->comparison['netDifference'],2,',','.').' €' : '–' }}</td><td style="text-align:right;padding:7px;border-bottom:1px solid #edf0f5">{{ $sample->comparison ? number_format($sample->comparison['taxDifference'],2,',','.').' €' : '–' }}</td><td style="padding:7px;border-bottom:1px solid #edf0f5">@if($sample->error){{ $sample->error }}@elseif($sample->comparison && !$sample->comparison['matches']){{ $sample->comparison['rows']->where('matches',false)->count() }} abweichende/fehlende Zeile(n) · {{ $sample->comparison['unexpectedRows']->count() }} zusätzliche Web-Zeile(n)@else – @endif</td></tr>
@endforeach
</tbody></table></div>
@endif
<div class="subtitle" style="margin-bottom:8px"><strong>Einzelvergleich:</strong> Eine bestimmte Rechnung gezielt untersuchen.</div>
<form method="get" style="display:flex;gap:8px;align-items:end"><input type="hidden" name="ansicht" value="modern"><label class="field" style="min-width:300px">Rechnungsnummer oder interne Rechnungs-ID<input type="number" min="1" name="vergleich" value="{{ $parityIdentifier ?: '' }}" required></label><button class="primary" style="width:auto">Rechnung vergleichen</button></form>
@if($parityComparison)
@if(isset($parityComparison['error']))<div class="warning">{{ $parityComparison['error'] }}</div>
@else
<div class="{{ $parityComparison['matches'] ? 'notice' : 'warning' }}"><strong>Rechnung {{ $parityComparison['invoice']->intRechNr }} · {{ $parityComparison['matches'] ? 'Übereinstimmung' : 'Abweichung' }}</strong> · Auftrag #{{ $parityComparison['invoice']->intAufNr }} · Termine {{ $parityComparison['from']->format('d.m.Y') }}–{{ $parityComparison['to']->format('d.m.Y') }}</div>
<div class="calc-grid">@foreach(['Netto'=>'Net','Steuer'=>'Tax','Brutto'=>'Gross'] as $label=>$key)<div><strong>{{ $label }} historisch / Web / Differenz</strong>{{ number_format($parityComparison['stored'.$key],2,',','.') }} € / {{ number_format($parityComparison['replayed'.$key],2,',','.') }} € / {{ number_format($parityComparison[strtolower($key).'Difference'],2,',','.') }} €</div>@endforeach</div>
<div class="table-wrap" style="overflow:auto;margin-top:14px"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th>Termin / Position</th><th>Rabatt</th><th>Netto historisch</th><th>Netto Web</th><th>Steuer historisch</th><th>Steuer Web</th><th>Status</th></tr></thead><tbody>
@foreach($parityComparison['rows'] as $row)<tr style="{{ $row->matches ? '' : 'background:#fff0ee' }}"><td>{{ \Carbon\Carbon::parse($row->stored->BerechnetZum)->format('d.m.Y') }} · #{{ $row->stored->intAufPosID }}<div class="subtitle">{{ $row->stored->strKopieBeschreibung ?: $row->stored->strBeschreibung }}</div></td><td>{{ number_format($row->discountPercent,2,',','.') }} %<br>{{ number_format($row->storedDiscount,2,',','.') }} €</td><td>{{ number_format($row->storedNet,2,',','.') }} €</td><td>{{ $row->replayed ? number_format($row->replayed->net,2,',','.').' €' : 'fehlt' }}</td><td>{{ number_format($row->storedTax,2,',','.') }} €</td><td>{{ $row->replayed ? number_format($row->replayed->tax,2,',','.').' €' : 'fehlt' }}</td><td><span class="status {{ $row->matches ? 'billable' : 'conflict' }}">{{ $row->matches ? 'OK' : 'Abweichung' }}</span></td></tr>@endforeach
</tbody></table></div>
@if($parityComparison['unexpectedRows']->isNotEmpty())<div class="warning"><strong>Zusätzliche Web-Zeilen:</strong> {{ $parityComparison['unexpectedRows']->count() }} neu berechnete Position(en) gehören nicht zu den gespeicherten Zeilen dieser Rechnung.</div>@endif
@endif
@endif
</div></section>
<nav class="list-switch" aria-label="Auftragsanzeige">
<a class="{{ $anzeige === 'abrechenbar' ? 'active' : '' }}" href="{{ route('fakturierung.index',array_filter(['von'=>$von,'bis'=>$bis,'art'=>$art,'q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null,'rechnungsdatum'=>$rechnungsdatum,'anzeige'=>'abrechenbar'])) }}">Abrechenbar ({{ $abrechenbareAuftraegeCount }})</a>
<a class="{{ $anzeige === 'alle' ? 'active' : '' }}" href="{{ route('fakturierung.index',array_filter(['von'=>$von,'bis'=>$bis,'art'=>$art,'q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null,'rechnungsdatum'=>$rechnungsdatum,'anzeige'=>'alle'])) }}">Alle Kandidaten ({{ $alleAuftraegeCount }})</a>
</nav>
<div class="workspace"><section class="card"><div class="card-head"><div><h2>{{ $anzeige === 'abrechenbar' ? 'Abrechenbare Aufträge' : 'Alle Kandidaten' }}</h2><div class="subtitle">{{ $anzeige === 'abrechenbar' ? 'mindestens eine neue, fehlerfrei fakturierbare Dokumentzeile' : 'einschließlich bereits berechneter und blockierter Aufträge' }}</div></div><div class="help-head-actions"><x-help-tip title="Auftragsliste">„Abrechenbar“ zeigt nur Aufträge mit mindestens einer neuen fakturierbaren Dokumentzeile. „Alle Kandidaten“ zeigt zusätzlich bereits berechnete oder blockierte Aufträge. Einen Auftrag anklicken, um rechts die Detailprüfung zu öffnen.</x-help-tip><span class="badge">{{ $auftraege->count() }} Treffer</span></div></div><div class="list">@forelse($auftraege as $a)<a class="order {{ $selected&&(int)$selected->intAufNr===(int)$a->intAufNr?'selected':'' }}" href="{{ route('fakturierung.index',array_filter(['von'=>$von,'bis'=>$bis,'art'=>$art,'q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null,'rechnungsdatum'=>$rechnungsdatum,'anzeige'=>$anzeige,'auftrag'=>$a->intAufNr])) }}#auftrag-detail"><div class="orderno">#{{ $a->intAufNr }}</div><div><div class="name">{{ $kunden->get($a->intKID)?->strName??('Kunde '.$a->intKID) }}</div><div class="desc">{{ $a->strBeschreibung }}</div></div><div class="date">{{ $a->letztesRechnungsdatum?'zuletzt '.\Carbon\Carbon::parse($a->letztesRechnungsdatum)->format('d.m.Y'):'noch keine Rechnung' }}<br><span class="preview-pill">Vorschau</span></div></a>@empty<div class="empty">Keine Aufträge gefunden.</div>@endforelse</div></section>
<section class="card" id="auftrag-detail">@if($selected)
<div class="card-head"><div><h2>Auftrag #{{ $selected->intAufNr }}</h2><div class="subtitle">{{ $kunden->get($selected->intKID)?->strName??('Kunde '.$selected->intKID) }}</div></div><x-help-tip title="Auftragsdetails">Zeigt Stammdaten, Berechnung, Blocker und erzeugbare Dokumentzeilen des ausgewählten Auftrags. Warnungen oberhalb zuerst klären. Solange die produktive Schreiblogik deaktiviert ist, bleiben diese Prüfungen rein lesend.</x-help-tip></div>
<div class="detail"><p><strong>{{ $selected->strBeschreibung }}</strong></p>
@if($selected->strAbrechnungshinweis)<p><strong>Abrechnungshinweis:</strong> {{ $selected->strAbrechnungshinweis }}</p>@endif
@if($selected->boolEingefroren)<div class="warning"><strong>Achtung:</strong> Auftrag ist eingefroren und würde vom Alttool nicht fakturiert.</div>@endif
@if($calculationError)<div class="warning"><strong>Berechnung noch nicht verfügbar:</strong> {{ $calculationError }}</div>@endif
@if($calculationPreview)
@if($orderTestRun)
<div class="notice" style="background:{{ $orderTestRun['status']==='ready' ? '#e8f7ee' : ($orderTestRun['status']==='nothing_to_invoice' ? '#eef2f7' : '#fff0ee') }};border-color:{{ $orderTestRun['status']==='ready' ? '#b7e2c6' : ($orderTestRun['status']==='nothing_to_invoice' ? '#d6dce5' : '#f3c1bb') }};color:{{ $orderTestRun['status']==='ready' ? '#176b3a' : ($orderTestRun['status']==='nothing_to_invoice' ? '#526071' : '#9f2d20') }}"><strong>{{ $orderTestRun['statusLabel'] }}</strong> · Auftrag #{{ $selected->intAufNr }} · Rechnungsdatum {{ $orderTestRun['invoiceDate']->format('d.m.Y') }}@if($orderTestRun['dueDate']) · fällig {{ $orderTestRun['dueDate']->format('d.m.Y') }}@endif</div>
@if($orderTestRun['issues']->isNotEmpty())<div class="warning"><strong>Konsistenzprüfung:</strong><ul style="margin:6px 0 0 18px">@foreach($orderTestRun['issues'] as $issue)<li>{{ $issue }}</li>@endforeach</ul></div>@endif
@if($orderTestRun['warnings']->isNotEmpty())<div class="notice"><strong>Hinweise:</strong><ul style="margin:6px 0 0 18px">@foreach($orderTestRun['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul></div>@endif
<div class="card" style="box-shadow:none;margin:10px 0 16px"><div class="card-head"><div><h2>Kompletter Auftragstestlauf</h2><div class="subtitle">{{ $orderTestRun['documentRows']->count() }} Dokumentzeilen</div></div><div class="help-head-actions"><x-help-tip title="Kompletter Auftragstestlauf">Prüft Empfänger, Zahlungsbedingung, Versand, DATEV, Rechnungszeilen, Beträge, Steuer und Fälligkeit. Die PDF-Vorschau verwendet dieselben berechneten Daten, schreibt aber keine Rechnung.</x-help-tip>@if($orderTestRun['status']==='ready' && $orderTestRun['documentRows']->isNotEmpty())<a class="primary" target="_blank" rel="noopener" href="{{ route('fakturierung.document-preview',['auftrag'=>$selected->intAufNr,'von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'accountings'=>$accountings?'1':'0']) }}">PDF-Vorschau öffnen</a>@endif</div></div><div class="detail">
<div class="calc-grid"><div><strong>Rechnungsempfänger</strong>@if($orderTestRun['address']){{ $orderTestRun['address']->strName }}@if($orderTestRun['address']->strZuHaenden)<br>{{ $orderTestRun['address']->strZuHaenden }}@endif<br>{{ $orderTestRun['address']->strStrasse }}<br>{{ $orderTestRun['address']->strPLZ }} {{ $orderTestRun['address']->strOrt }}@else – @endif</div><div><strong>Zahlungsbedingung</strong>{{ $orderTestRun['payment']->strBezeichnung ?? '–' }}@if($orderTestRun['paymentText'])<div class="subtitle">{{ $orderTestRun['paymentText'] }}</div>@endif</div><div><strong>Versand</strong>Papier {{ $orderTestRun['fulfillment']['paper'] ? 'ja' : 'nein' }} · E-Mail {{ $orderTestRun['fulfillment']['email'] ? 'ja' : 'nein' }}@if($orderTestRun['fulfillment']['email'])<div class="subtitle">{{ $orderTestRun['fulfillment']['emailAddress'] ?: 'Adresse fehlt' }}</div>@endif</div><div><strong>Dokumentart</strong>{{ $orderTestRun['fulfillment']['documentType'] }}</div><div><strong>Zahlungsabwicklung</strong>{{ $orderTestRun['fulfillment']['bankDebit'] ? 'SEPA-Lastschrift' : 'Überweisung/sonstige' }}@if($orderTestRun['fulfillment']['sepa'])<div class="subtitle">SEPA {{ $orderTestRun['fulfillment']['sepaSequence'] }} · {{ number_format($orderTestRun['fulfillment']['debitAmount'],2,',','.') }} € · fällig {{ $orderTestRun['fulfillment']['dueDate']?->format('d.m.Y') ?? '–' }}</div>@endif</div><div><strong>DATEV-Kundenkonto</strong>{{ $orderTestRun['customer']->strDatevKundenKonto ?? '–' }}</div></div>
<div class="notice"><strong>Versand-/Zahlungsplan:</strong> Der vorgesehene Ablauf wurde ermittelt; eventuelle Blocker stehen oberhalb. E-Mail-Versand, Druckübergabe und SEPA-Dateierzeugung sind noch nicht ausgeführt und setzen kein Versanddatum.</div>
@if($einvoiceReadiness)
<div class="card" style="box-shadow:none;margin:12px 0;border-color:#c9d7e8">
<div class="card-head"><div><h2>E-Rechnung</h2><div class="subtitle">XRechnung 3.0.2 und ZUGFeRD 2.5.2 / EN16931 · Vorschauen bleiben rein lesend.</div></div><x-help-tip title="E-Rechnung">Zeigt, ob der Auftrag die Pflichtangaben für XRechnung bzw. ZUGFeRD erfüllt. Die XML- und PDF/A-3-Schaltflächen erzeugen nur Vorschauen und führen die vorgesehenen Validierungen aus.</x-help-tip></div>
<div class="detail">
@php($eparams=['auftrag'=>$selected->intAufNr,'von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'accountings'=>$accountings?'1':'0'])
<div class="calc-grid">
<div><strong>XRechnung 3.0.2</strong>{{ $einvoiceReadiness['xrechnung']['ready'] ? 'bereit' : 'nicht bereit' }}</div>
<div><strong>ZUGFeRD 2.5.2</strong>{{ $einvoiceReadiness['zugferd']['ready'] ? 'bereit' : 'nicht bereit' }}</div>
<div><strong>Leitweg-ID</strong>{{ trim((string)($orderTestRun['address']->strLeitwegId ?? '')) !== '' ? $orderTestRun['address']->strLeitwegId : '–' }}</div>
<div><strong>Käuferreferenz (BT-10)</strong>{{ trim((string)($orderTestRun['address']->strKundenreferenz ?? '')) !== '' ? $orderTestRun['address']->strKundenreferenz : '–' }}</div>
<div><strong>Elektronische Adresse</strong>{{ $orderTestRun['address']->strEmail ?? '–' }}</div>
</div>
@if(!$einvoiceReadiness['xrechnung']['ready'])
<div class="warning"><strong>XRechnung:</strong><ul style="margin:6px 0 0 18px">@foreach($einvoiceReadiness['xrechnung']['issues'] as $issue)<li>{{ $issue }}</li>@endforeach</ul></div>
@endif
@if(!$einvoiceReadiness['zugferd']['ready'])
<div class="warning"><strong>ZUGFeRD:</strong><ul style="margin:6px 0 0 18px">@foreach($einvoiceReadiness['zugferd']['issues'] as $issue)<li>{{ $issue }}</li>@endforeach</ul></div>
@endif
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
@if($einvoiceReadiness['xrechnung']['ready'])
<a class="primary" target="_blank" rel="noopener" href="{{ route('fakturierung.einvoice.xml',[...$eparams,'format'=>'xrechnung']) }}">XRechnung XML prüfen</a>
@endif
@if($einvoiceReadiness['zugferd']['ready'])
<a class="primary secondary" target="_blank" rel="noopener" href="{{ route('fakturierung.einvoice.xml',[...$eparams,'format'=>'zugferd']) }}">ZUGFeRD XML prüfen</a>
<a class="primary" target="_blank" rel="noopener" href="{{ route('fakturierung.einvoice.zugferd',$eparams) }}">ZUGFeRD PDF/A-3 öffnen</a>
@endif
</div>
</div></div>
@endif
<div class="card" style="box-shadow:none;margin:12px 0;border-color:#c9d7e8">
<div class="card-head"><div><h2>Bearbeitung vor PDF-Erzeugung</h2><div class="subtitle">Beschreibungstexte und Rechnungszusatz können angepasst werden. Beträge und Steuern bleiben gesperrt und werden aus der aktuellen Berechnung erneut validiert.</div></div><x-help-tip title="Bearbeitung vor PDF-Erzeugung">Hier dürfen nur Beschreibungstexte und ein zusätzlicher Rechnungshinweis angepasst werden. Beträge und Steuern bleiben unveränderbar. „Bearbeitungsstand bestätigen“ bindet die Texte an den aktuellen Berechnungsstand; ändert sich die Berechnung, wird der Stand automatisch ungültig.</x-help-tip>
@if($orderTestRun['documentEdit'] ?? null)<span class="draft-badge">bestätigt {{ \Carbon\Carbon::parse($orderTestRun['documentEdit']['confirmed_at'])->timezone('Europe/Berlin')->format('d.m.Y H:i') }}</span>@else<span class="badge">noch nicht bestätigt</span>@endif
</div>
<div class="detail">
@error('document_edit')<div class="warning">{{ $message }}</div>@enderror
<form method="post" action="{{ route('fakturierung.document-edit.save') }}">@csrf
<input type="hidden" name="auftrag" value="{{ $selected->intAufNr }}">
<input type="hidden" name="von" value="{{ $von }}"><input type="hidden" name="bis" value="{{ $bis }}">
<input type="hidden" name="rechnungsdatum" value="{{ $rechnungsdatum }}"><input type="hidden" name="accountings" value="{{ $accountings ? '1' : '0' }}">
@if($orderTestRun['documentRows']->isNotEmpty())
@foreach($orderTestRun['documentRows'] as $i=>$line)
<div class="edit-row">
<div class="edit-readonly"><strong>Zeile {{ $i+1 }}</strong><br>Pos. #{{ $line->positionId }}</div>
<label class="edit-field" style="margin:0">Beschreibung<textarea name="descriptions[{{ $i }}]" maxlength="1000">{{ $line->description }}</textarea></label>
<div class="edit-readonly"><strong>Netto</strong><br>{{ number_format($line->net,2,',','.') }} €</div>
<div class="edit-readonly"><strong>USt.</strong><br>{{ number_format($line->taxRate,2,',','.') }} %<br>{{ number_format($line->tax,2,',','.') }} €</div>
</div>
@endforeach
@endif
<label class="edit-field">Zusätzlicher Rechnungshinweis<textarea name="invoice_note" maxlength="2000" placeholder="Optionaler Text oberhalb des Leistungszeitraums">{{ $orderTestRun['invoiceNote'] ?? '' }}</textarea></label>
<div class="notice" style="margin:10px 0"><strong>Validierung:</strong> Beim Bestätigen werden Zeilen, Netto, Umsatzsteuer und Brutto mit dem aktuellen Testlauf verknüpft. Ändert sich danach die Berechnung, wird dieser Bearbeitungsstand automatisch als veraltet verworfen.</div>
<div style="display:flex;gap:8px;flex-wrap:wrap"><button class="primary" type="submit">Bearbeitungsstand bestätigen</button></div>
</form>
@if($orderTestRun['documentEdit'] ?? null)
<form method="post" action="{{ route('fakturierung.document-edit.clear') }}" style="margin-top:8px">@csrf @method('DELETE')<input type="hidden" name="auftrag" value="{{ $selected->intAufNr }}"><button class="primary secondary" type="submit">Bearbeitungsstand verwerfen</button></form>
@endif
</div></div>
@if($orderTestRun['documentRows']->isNotEmpty())<table style="width:100%;border-collapse:collapse;margin-top:14px;font-size:13px"><thead><tr><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Pos.</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Art / Beschreibung</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">DATEV</th><th style="text-align:right;padding:7px;border-bottom:1px solid #dfe4ec">Netto</th><th style="text-align:right;padding:7px;border-bottom:1px solid #dfe4ec">USt.</th></tr></thead><tbody>@foreach($orderTestRun['documentRows'] as $i=>$line)<tr><td style="padding:7px;border-bottom:1px solid #edf0f5">{{ $i+1 }}</td><td style="padding:7px;border-bottom:1px solid #edf0f5"><strong>{{ $line->kind }}</strong> · {{ $line->description }}@if($line->quantityLabel)<div class="subtitle">{{ $line->quantityLabel }}</div>@endif</td><td style="padding:7px;border-bottom:1px solid #edf0f5">{{ $line->datev ?: '–' }}</td><td style="text-align:right;padding:7px;border-bottom:1px solid #edf0f5">{{ number_format($line->net,2,',','.') }} €</td><td style="text-align:right;padding:7px;border-bottom:1px solid #edf0f5">{{ number_format($line->tax,2,',','.') }} €</td></tr>@endforeach</tbody></table>@endif
<div class="totals"><div class="total-line"><span>Summe netto</span><strong>{{ number_format($orderTestRun['net'],2,',','.') }} €</strong></div>@foreach($orderTestRun['taxByRate'] as $rate=>$amount)<div class="total-line"><span>zzgl. {{ number_format((float)$rate,2,',','.') }} % MwSt.</span><strong>{{ number_format($amount,2,',','.') }} €</strong></div>@endforeach<div class="total-line grand"><span>Rechnungsbetrag</span><span>{{ number_format($orderTestRun['gross'],2,',','.') }} €</span></div></div>
<div class="pdf-action" style="margin:14px 0"><span class="subtitle">@if($orderTestRun['documentRows']->isEmpty())Für diesen Zeitraum ist nichts abzurechnen. Es wird keine leere Rechnungsvorschau erzeugt.@else Die PDF ist rein lesend und deutlich als Vorschau markiert.@endif</span></div>
@if($orderTestRun['status']==='ready')
<div class="card" style="box-shadow:none;margin:14px 0;border-color:#9cb7d7">
<div class="card-head"><div><h2>Rechnung abschließen</h2><div class="subtitle">Nach erfolgreicher Prüfung wird die Rechnung jetzt verbindlich erzeugt.</div></div><span class="badge">{{ $invoiceWriteReadiness['enabled'] ? 'freigeschaltet' : 'deaktiviert' }}</span></div>
<div class="detail">
@if(session('status'))<div class="notice">{{ session('status') }}</div>@endif
@if($errors->has('rechnung'))<div class="warning">{{ $errors->first('rechnung') }}</div>@endif
@if($invoiceWriteReadiness['enabled'] && $invoiceWriteReadiness['permissionsComplete'] && $invoiceWriteReadiness['storageReady'] && $invoiceWriteReadiness['documentRendererReady'])
<form method="post" action="{{ route('fakturierung.commit') }}">@csrf
<input type="hidden" name="auftrag" value="{{ $selected->intAufNr }}"><input type="hidden" name="von" value="{{ $von }}"><input type="hidden" name="bis" value="{{ $bis }}"><input type="hidden" name="rechnungsdatum" value="{{ $rechnungsdatum }}"><input type="hidden" name="accountings" value="{{ $accountings ? '1' : '0' }}"><input type="hidden" name="guided_ui" value="1">
@php
    $xAddress = $orderTestRun['address'] ?? null;
    $xIsInvoice = (bool) ($xAddress->boolXRechnung ?? false);
    $xLeitwegId = trim((string) ($xAddress->strLeitwegId ?? ''));
    $xBt10 = trim((string) ($xAddress->strKundenreferenz ?? ''));
    $xReferenceMissing = $xIsInvoice && $xLeitwegId === '' && $xBt10 === '';
@endphp
@if($xIsInvoice && $xLeitwegId !== '' && $xBt10 !== '')
<div class="notice" style="margin:0 0 12px">
<strong>XRechnung: Käuferreferenz auswählen</strong>
<div class="subtitle" style="margin:4px 0 8px">Beide Werte sind hinterlegt. Bitte festlegen, welcher Wert für BT-10 dieser Rechnung verwendet werden soll.</div>
<label style="display:block;margin:5px 0"><input type="radio" name="buyer_reference_source" value="leitweg" required @checked(old('buyer_reference_source')==='leitweg')> Leitweg-ID: <strong>{{ $xLeitwegId }}</strong></label>
<label style="display:block;margin:5px 0"><input type="radio" name="buyer_reference_source" value="bt10" required @checked(old('buyer_reference_source')==='bt10')> Käuferreferenz (BT-10): <strong>{{ $xBt10 }}</strong></label>
</div>
@elseif($xReferenceMissing)
<div class="warning" style="margin:0 0 12px"><strong>XRechnung kann nicht abgeschlossen werden:</strong> In der Rechnungsanschrift fehlt sowohl die Leitweg-ID als auch die Käuferreferenz (BT-10).</div>
@endif
@if(!$xReferenceMissing)
<button class="primary" type="submit">Rechnung erzeugen und abschließen</button>
@endif
</form>
@else
<div class="warning">Die Rechnung ist fakturierbar, aber die produktive Erzeugung ist serverseitig noch nicht vollständig freigeschaltet.</div>
@endif
</div></div>
@endif
@if($orderTestRun['skonto']->isNotEmpty())<div class="notice" style="margin-bottom:0"><strong>Skonto:</strong> @foreach($orderTestRun['skonto'] as $s)Stufe {{ $s['level'] }}: {{ number_format($s['percent'],2,',','.') }} % bis {{ $s['date']->format('d.m.Y') }}, Zahlbetrag {{ number_format($s['gross'],2,',','.') }} €@if(!$loop->last) · @endif @endforeach</div>@endif
</div></div>
@endif
@if($calculationPreview['hasConflict'])<div class="warning"><strong>Preisabweichung gefunden.</strong> Das Alttool würde den Auftrag bei einem bereits berechneten Termin mit geändertem Preis abbrechen.</div>@endif
<div class="subtitle" style="margin-bottom:8px">Berechnungsvorschau · Festpreis, Staffeltypen 1–7 sowie Vor-/Nachberechnung · rein lesend</div>
@forelse($calculationPreview['rows'] as $row)
<div class="calc-row"><div class="pos-title">#{{ $row->position->intID }} · {{ $row->position->strBeschreibung }}</div>
<div style="margin-top:6px"><span class="status {{ $row->status }}">{{ $row->statusLabel }}</span>@if($row->calculationDate)<span class="subtitle" style="margin-left:8px">Berechnungstermin {{ $row->calculationDate->format('d.m.Y') }}@if($row->precalculationActive && $row->displayDate) · Rechnungszeitraum vorgezogen auf {{ $row->displayDate->format('d.m.Y') }}@endif · {{ $row->dimension }} / {{ $row->interval }}</span>@endif</div>
@if($row->precalculationDetails)<div class="notice" style="margin:8px 0"><strong>Vorberechnung:</strong> nächster Accounting-Stand würde rein lesend mit {{ $row->precalculationDetails['nextAccountTraffic'] ?? '–' }} übernommen.@if($row->precalculationDetails['tierChanged']) Staffelwechsel {{ $row->precalculationDetails['previousTierLimit'] }} → {{ $row->precalculationDetails['currentTierLimit'] }}; Korrektur {{ number_format($row->precalculationAdjustment,2,',','.') }} € (Erstattung {{ number_format($row->precalculationDetails['previousPrice'],2,',','.') }} €, aktuelle Staffel {{ number_format($row->precalculationDetails['currentPrice'],2,',','.') }} €).@else @if($row->precalculationDetails['previousTierLimit'] !== null)Staffel bleibt bei {{ $row->precalculationDetails['currentTierLimit'] }}; keine Nachberechnung.@endif @endif</div>@endif
@if($row->net !== null)<div class="calc-grid"><div><strong>Menge / Nutzung</strong>{{ $row->quantityLabel ?? number_format($row->quantity,2,',','.') }}</div><div><strong>Einzel-/Staffelpreis</strong>{{ $row->unitPrice !== null ? number_format($row->unitPrice,2,',','.').' €' : '–' }}</div><div><strong>Basis netto</strong>{{ number_format($row->baseNet,2,',','.') }} €</div>@if($row->precalculationAdjustment != 0)<div><strong>Vor-/Nachberechnung</strong>{{ number_format($row->precalculationAdjustment,2,',','.') }} €</div>@endif<div><strong>Rabatt</strong>{{ number_format($row->discountPercent,2,',','.') }} % / {{ number_format($row->discount,2,',','.') }} €</div><div><strong>Netto nach Rabatt</strong>{{ number_format($row->net,2,',','.') }} €</div><div><strong>USt.</strong>{{ number_format($row->taxRate,2,',','.') }} % / {{ number_format($row->tax,2,',','.') }} €</div>@if($row->existingAmount !== null)<div><strong>Bereits gespeichert</strong>{{ number_format($row->existingAmount,2,',','.') }} €</div>@endif</div>@endif
</div>
@empty<div class="empty">Keine Positionen vorhanden.</div>@endforelse
<div class="totals"><div class="total-line"><span>Netto, neu abzurechnen</span><strong>{{ number_format($calculationPreview['net'],2,',','.') }} €</strong></div>@foreach($calculationPreview['taxByRate'] as $rate=>$amount)<div class="total-line"><span>USt. {{ number_format((float)$rate,2,',','.') }} %</span><strong>{{ number_format($amount,2,',','.') }} €</strong></div>@endforeach<div class="total-line"><span>Steuer gesamt</span><strong>{{ number_format($calculationPreview['tax'],2,',','.') }} €</strong></div><div class="total-line grand"><span>Brutto</span><span>{{ number_format($calculationPreview['gross'],2,',','.') }} €</span></div></div>
@else
<div class="subtitle">Die Rohdaten sind geladen. Für die Intervallberechnung fehlt noch die Abrechnungsarten-Referenz.</div>
@endif
</div>
@else<div class="empty"><strong>Auftrag auswählen</strong><br><br>Die Berechnungsvorschau erscheint hier direkt neben der Liste.</div>@endif</section></div>
<section class="card" style="margin-top:16px;border-color:#efd48b">
<div class="card-head"><div><h2>Tägliche Konsistenzprüfung</h2>
<div class="subtitle">Automatische rein lesende Prüfung täglich um 08:00 Uhr
@if($manualReviewReport['generated_at'])
· zuletzt {{ \Carbon\Carbon::parse($manualReviewReport['generated_at'])->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr
@endif
</div></div><div class="help-head-actions"><x-help-tip title="Tägliche Konsistenzprüfung">Die Prüfung läuft automatisch täglich und verändert keine Daten. Sie listet bekannte Auffälligkeiten in Aufträgen und Stammdaten, die vor einer produktiven Fakturierung manuell geprüft werden sollten.</x-help-tip><span class="badge">{{ $manualReviewIssues->count() }} Punkte</span></div></div>
<div class="detail"><div class="warning" style="margin-top:0">
@if($manualReviewReport['generated_at'])
Geprüfter Abrechnungszeitraum: {{ \Carbon\Carbon::parse($manualReviewReport['period_from'])->format('d.m.Y') }}–{{ \Carbon\Carbon::parse($manualReviewReport['period_to'])->format('d.m.Y') }}.
@else
Noch kein Prüfbericht vorhanden.
@endif
Die Prüfung verändert keine Daten.</div>
@if($manualReviewIssues->isEmpty())
<div class="notice"><strong>Keine aktuellen Auffälligkeiten gefunden.</strong></div>
@else
<div class="table-wrap" style="overflow:auto"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Auftrag</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Kunde</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Kategorie</th><th style="text-align:left;padding:7px;border-bottom:1px solid #dfe4ec">Prüfhinweis</th></tr></thead><tbody>
@foreach($manualReviewIssues as $problem)
<tr><td style="padding:7px;border-bottom:1px solid #edf0f5">@if($problem['order'] > 0)<a href="{{ route('fakturierung.index',array_filter(['von'=>$von,'bis'=>$bis,'art'=>$art,'accountings'=>$accountings?'1':null,'rechnungsdatum'=>$rechnungsdatum,'auftrag'=>$problem['order']])) }}#auftrag-detail">#{{ $problem['order'] }}</a>@else System @endif</td><td style="padding:7px;border-bottom:1px solid #edf0f5">{{ $problem['customer'] }}</td><td style="padding:7px;border-bottom:1px solid #edf0f5"><span class="status conflict">{{ $problem['category'] }}</span></td><td style="padding:7px;border-bottom:1px solid #edf0f5">{{ $problem['issue'] }}</td></tr>
@endforeach
</tbody></table></div>
@endif
</div></section>
</div>
<script>
(() => {
    const form = document.querySelector('form.toolbar');
    if (!form) return;
    const field = name => form.querySelector('[name="'+name+'"]');
    const iso = date => {
        const y = date.getFullYear();
        const m = String(date.getMonth()+1).padStart(2,'0');
        const d = String(date.getDate()).padStart(2,'0');
        return y+'-'+m+'-'+d;
    };
    document.querySelectorAll('[data-date-preset]').forEach(button => {
        button.addEventListener('click', () => {
            const now = new Date();
            let from, to, invoiceDate;
            if (button.dataset.datePreset === 'last') {
                from = new Date(now.getFullYear(), now.getMonth()-1, 1);
                to = new Date(now.getFullYear(), now.getMonth(), 0);
                invoiceDate = to;
            } else if (button.dataset.datePreset === 'current') {
                from = new Date(now.getFullYear(), now.getMonth(), 1);
                to = new Date(now.getFullYear(), now.getMonth()+1, 0);
                invoiceDate = now;
            } else {
                from = new Date(now.getFullYear(), now.getMonth(), 1);
                to = now;
                invoiceDate = now;
            }
            field('von').value = iso(from);
            field('bis').value = iso(to);
            field('rechnungsdatum').value = iso(invoiceDate);
        });
    });
})();
</script>
</body></html>

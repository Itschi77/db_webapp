<section class="results" id="auftragsliste">
<h2>Auftragsliste · {{ $auftraege->count() }} Treffer · {{ $classicCheckedIds->count() }} zum Abrechnen markiert</h2>
<div class="preview-body">
<form method="post" action="{{ route('fakturierung.classic-next') }}">
@csrf
<div class="row" style="justify-content:center;gap:10px;margin-bottom:12px">
<a class="btn {{ $art==='nachtraeglich' ? 'primary' : '' }}" href="{{ route('fakturierung.index', array_filter(['ansicht'=>'classic','liste'=>'1','von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'art'=>'nachtraeglich','q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null])) }}#auftragsliste">Nachträglich abrechnen</a>
<a class="btn {{ $art==='voraus' ? 'primary' : '' }}" href="{{ route('fakturierung.index', array_filter(['ansicht'=>'classic','liste'=>'1','von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'art'=>'voraus','q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null])) }}#auftragsliste">Im Voraus abrechnen</a>
<a class="btn {{ $art==='domain' ? 'primary' : '' }}" href="{{ route('fakturierung.index', array_filter(['ansicht'=>'classic','liste'=>'1','von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'art'=>'domain','q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null])) }}#auftragsliste">Domainaufträge</a>
<a class="btn {{ $art==='sonderfaelle' ? 'primary' : '' }}" href="{{ route('fakturierung.index', array_filter(['ansicht'=>'classic','liste'=>'1','von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'art'=>'sonderfaelle','q'=>$q,'auftragsnr'=>$auftragsnr?:null,'kundennr'=>$kundennr?:null,'accountings'=>$accountings?'1':null])) }}#auftragsliste">Sonderfälle</a>
<button class="btn" type="submit" formaction="{{ route('fakturierung.classic-selection') }}">Auswahl speichern</button>
<button class="btn primary" type="submit">Nächsten abrechnen</button>
</div>
<input type="hidden" name="list_key" value="{{ $classicListKey }}">
<input type="hidden" name="von" value="{{ $von }}">
<input type="hidden" name="bis" value="{{ $bis }}">
<input type="hidden" name="rechnungsdatum" value="{{ $rechnungsdatum }}">
<input type="hidden" name="art" value="{{ $art }}">
<input type="hidden" name="q" value="{{ $q }}">
<input type="hidden" name="auftragsnr" value="{{ $auftragsnr }}">
<input type="hidden" name="kundennr" value="{{ $kundennr }}">
<input type="hidden" name="accountings" value="{{ $accountings ? '1' : '0' }}">
@foreach($auftraege as $a)<input type="hidden" name="candidate_order[]" value="{{ $a->intAufNr }}">@endforeach
<div class="table-wrap">
<table>
<thead><tr><th style="width:34px">✓</th><th style="text-align:center"><label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer"><input type="checkbox" id="classic-select-all"> Abrechnen</label></th><th>Zuletzt</th><th>Auftrag</th><th>Kunde</th><th>Beschreibung</th><th>E-Mail</th><th>E-Mailadresse</th><th>Abrechnungshinweis</th></tr></thead>
<tbody>
@forelse($auftraege as $a)
<tr @class(['selected-row'=>$selected&&(int)$selected->intAufNr===(int)$a->intAufNr])>
<td style="text-align:center">@if($selected&&(int)$selected->intAufNr===(int)$a->intAufNr)▶@endif</td>
<td style="text-align:center"><input class="classic-order-check" type="checkbox" name="checked[]" value="{{ $a->intAufNr }}" @checked($classicCheckedIds->contains((int)$a->intAufNr))></td>
<td>{{ $a->letztesRechnungsdatum ? \App\Support\LegacyDbDate::parse($a->letztesRechnungsdatum)->format('d.m.Y') : '' }}</td>
<td>{{ $a->intAufNr }}</td>
<td>{{ $kunden->get($a->intKID)?->strName ?? ('Kunde '.$a->intKID) }}</td>
<td>{{ $a->strBeschreibung }}</td>
<td style="text-align:center">{{ $a->boolEmailRechnung ? '✓' : '' }}</td>
<td>{{ $a->rechnungEmail }}</td>
<td>{{ $a->strAbrechnungshinweis }}</td>
</tr>
@empty
<tr><td colspan="9">Keine Aufträge für diese Auswahl gefunden.</td></tr>
@endforelse
</tbody>
</table>
</div>
<div class="muted" style="margin-top:10px">Haken entfernen = Auftrag in diesem Lauf überspringen. Die Auswahl wird nur für diesen Rechnungslauf in der Sitzung gespeichert.</div>
</form>
</div>
</section>
<script>
(() => {
    const selectAll = document.getElementById('classic-select-all');
    const checks = [...document.querySelectorAll('.classic-order-check')];
    if (!selectAll || !checks.length) return;

    const syncSelectAll = () => {
        const checked = checks.filter(check => check.checked).length;
        selectAll.checked = checked === checks.length;
        selectAll.indeterminate = checked > 0 && checked < checks.length;
    };

    selectAll.addEventListener('change', () => {
        checks.forEach(check => { check.checked = selectAll.checked; });
        syncSelectAll();
    });

    checks.forEach(check => check.addEventListener('change', syncSelectAll));
    syncSelectAll();
})();
</script>

@if($selected && $orderTestRun)
<section class="preview" id="auftrag-preview">
<h2>Auftrag {{ $selected->intAufNr }} · {{ $kunden->get($selected->intKID)?->strName ?? ('Kunde '.$selected->intKID) }}</h2>
<div class="preview-body">
<div class="row"><strong>Status:</strong> {{ $orderTestRun['statusLabel'] }} · <strong>Rechnungsdatum:</strong> {{ $orderTestRun['invoiceDate']->format('d.m.Y') }} · <strong>Brutto:</strong> {{ number_format($orderTestRun['gross'],2,',','.') }} €</div>
@if($orderTestRun['issues']->isNotEmpty())<div class="warning">@foreach($orderTestRun['issues'] as $issue)<div>{{ $issue }}</div>@endforeach</div>@endif
@if($orderTestRun['warnings']->isNotEmpty())<div class="notice">@foreach($orderTestRun['warnings'] as $warning)<div>{{ $warning }}</div>@endforeach</div>@endif

<h3>Rechnungsvorschau prüfen</h3>
@if($orderTestRun['status']==='ready' && $orderTestRun['documentRows']->isNotEmpty())
<div class="row">
<span class="muted">Bitte die fertige Rechnung auf Seitenaufteilung, Boxen, Abstände, Umbrüche und überlaufende Inhalte prüfen.</span>
</div>
<div class="row">
<a class="btn primary" target="_blank" rel="noopener" href="{{ route('fakturierung.document-preview',['auftrag'=>$selected->intAufNr,'von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'accountings'=>$accountings?'1':'0']) }}">PDF-Vorschau öffnen</a>
<a class="btn" href="{{ route('fakturierung.word-preview',['auftrag'=>$selected->intAufNr,'von'=>$von,'bis'=>$bis,'rechnungsdatum'=>$rechnungsdatum,'accountings'=>$accountings?'1':'0']) }}" data-db-inline="1">Word-Datei zur Korrektur</a>
</div>
<div style="margin-top:12px;padding:10px;border:1px solid #bbb;background:#f8f8f8">
<strong>Wenn das Layout nicht passt:</strong>
<div class="small muted" style="margin:5px 0 9px">Word-Datei öffnen, Layout korrigieren und in Word als PDF speichern. Die PDF anschließend hier auswählen; einen Rechnungsordner musst du nicht selbst wählen. JANUS ordnet die Datei diesem Auftrag zu und legt sie beim endgültigen Abschluss automatisch unter der richtigen Rechnungsnummer in der zentralen Rechnungsablage ab. Die heruntergeladene Word-Arbeitsdatei kann danach ohne weiteres Speichern geschlossen werden.</div>
@php
    $manualPdf = session('invoice_manual_pdf.'.(int) $selected->intAufNr);
@endphp
@if($manualPdf)
<div class="notice"><strong>Korrigierte PDF aktiv:</strong> {{ $manualPdf['original_name'] ?? 'manuell hochgeladen' }} · vorgesehen für Rechnungsnummer {{ $manualPdf['expected_invoice_number'] ?? '–' }}</div>
<form method="post" action="{{ route('fakturierung.corrected-pdf.clear') }}" class="row">@csrf @method('DELETE')
<input type="hidden" name="auftrag" value="{{ $selected->intAufNr }}">
<button class="btn" type="submit">Korrigierte PDF verwerfen</button>
</form>
@else
<form method="post" enctype="multipart/form-data" action="{{ route('fakturierung.corrected-pdf.upload') }}" class="row">@csrf
<input type="hidden" name="auftrag" value="{{ $selected->intAufNr }}">
<input type="hidden" name="rechnungsdatum" value="{{ $rechnungsdatum }}">
<label>Korrigierte PDF: <input type="file" name="pdf" accept="application/pdf" required></label>
<button class="btn" type="submit">Korrigierte PDF verwenden</button>
</form>
@error('corrected_pdf')<div class="warning">{{ $message }}</div>@enderror
@endif
</div>
@else
<div class="notice"><strong>Nichts abzurechnen.</strong> Für diesen Zeitraum gibt es keine neuen Rechnungspositionen. Deshalb wird keine leere PDF- oder Word-Rechnung erzeugt.</div>
@endif

@if(session('status'))<div class="row">{{ session('status') }}</div>@endif
@if($errors->has('rechnung'))<div class="warning">{{ $errors->first('rechnung') }}</div>@endif

@if($orderTestRun['status']==='ready')
<div style="margin-top:14px;padding-top:12px;border-top:1px solid #bbb">
@if($invoiceWriteReadiness['enabled'] && $invoiceWriteReadiness['permissionsComplete'] && $invoiceWriteReadiness['storageReady'])
<form method="post" action="{{ route('fakturierung.commit') }}" class="row">
@csrf
<input type="hidden" name="auftrag" value="{{ $selected->intAufNr }}">
<input type="hidden" name="von" value="{{ $von }}">
<input type="hidden" name="bis" value="{{ $bis }}">
<input type="hidden" name="rechnungsdatum" value="{{ $rechnungsdatum }}">
<input type="hidden" name="accountings" value="{{ $accountings ? '1' : '0' }}">
@if($classicList)
<input type="hidden" name="classic_list_key" value="{{ $classicListKey }}">
<input type="hidden" name="art" value="{{ $art }}">
<input type="hidden" name="q" value="{{ $q }}">
<input type="hidden" name="auftragsnr" value="{{ $auftragsnr }}">
<input type="hidden" name="kundennr" value="{{ $kundennr }}">
@endif
@php
    $xAddress = $orderTestRun['address'] ?? null;
    $xIsInvoice = (bool) ($xAddress->boolXRechnung ?? false);
    $xLeitwegId = trim((string) ($xAddress->strLeitwegId ?? ''));
    $xBt10 = trim((string) ($xAddress->strKundenreferenz ?? ''));
    $xReferenceMissing = $xIsInvoice && $xLeitwegId === '' && $xBt10 === '';
@endphp
@if($xIsInvoice && $xLeitwegId !== '' && $xBt10 !== '')
<div class="notice" style="width:100%">
    <strong>XRechnung: Käuferreferenz auswählen</strong><br>
    Leitweg-ID und Käuferreferenz (BT-10) sind beide hinterlegt. Bitte festlegen, welcher Wert für BT-10 dieser Rechnung verwendet werden soll.
    <div style="margin-top:7px;display:grid;gap:5px">
        <label><input type="radio" name="buyer_reference_source" value="leitweg" required @checked(old('buyer_reference_source')==='leitweg')> Leitweg-ID: <strong>{{ $xLeitwegId }}</strong></label>
        <label><input type="radio" name="buyer_reference_source" value="bt10" required @checked(old('buyer_reference_source')==='bt10')> Käuferreferenz (BT-10): <strong>{{ $xBt10 }}</strong></label>
    </div>
</div>
@elseif($xReferenceMissing)
<div class="warning" style="width:100%"><strong>XRechnung kann nicht abgeschlossen werden:</strong> In der Rechnungsanschrift fehlt sowohl die Leitweg-ID als auch die Käuferreferenz (BT-10).</div>
@endif
@if(!$xReferenceMissing)
<button class="btn primary" type="submit">Rechnung erzeugen und abschließen</button>
@endif
</form>
@else
<div class="warning">Die Rechnung ist fakturierbar, aber die produktive Erzeugung ist serverseitig noch nicht vollständig freigeschaltet.</div>
@endif
</div>
@endif

</div>
</section>
@endif

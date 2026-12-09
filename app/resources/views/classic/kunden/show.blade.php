<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kundenverwaltung - {{ $kunde->strName }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 12px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            background: #d9d9d9;
            color: #111;
        }

        .window {
            max-width: 1280px;
            margin: auto;
            background: #efefef;
            border: 1px solid #888;
            padding: 14px;
        }

        .topbar {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 12px;
        }

        .topbar strong {
            font-size: 14px;
        }

        .customer-number {
            width: 100px;
            padding: 5px;
            background: #ddd;
            border: 1px solid #888;
            text-align: right;
        }

        .section-title {
            color: #0000cc;
            font-weight: bold;
            border-bottom: 2px solid #0000cc;
            margin: 14px 0 8px;
            padding-bottom: 3px;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 32px;
        }

        .field {
            display: grid;
            grid-template-columns: 155px 1fr;
            align-items: center;
            gap: 8px;
        }

        .value {
            min-height: 27px;
            padding: 5px 7px;
            background: white;
            border: 1px solid #999;
        }

        .checkbox {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .check {
            display: inline-flex;
            width: 16px;
            height: 16px;
            border: 1px solid #777;
            background: white;
            justify-content: center;
            align-items: center;
            font-weight: bold;
        }

        .wide {
            grid-column: 1 / -1;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .textarea {
            min-height: 90px;
            padding: 7px;
            background: white;
            border: 1px solid #999;
            white-space: pre-wrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th,
        td {
            border: 1px solid #aaa;
            padding: 6px 8px;
            text-align: left;
        }

        th {
            background: #ddd;
        }

        .buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 14px;
        }

        .button {
            display: inline-block;
            padding: 7px 12px;
            border: 1px solid #777;
            background: #eee;
            color: #111;
            text-decoration: none;
        }

        .button.disabled {
            color: #888;
            cursor: not-allowed;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px solid #999;
        }

        @media (max-width: 900px) {
            .grid,
            .info-grid {
                grid-template-columns: 1fr;
            }

            .field {
                grid-template-columns: 130px 1fr;
            }
        }
    </style>
</head>

<body>
<x-page-help title="Kundenverwaltung">Hier suchst und pflegst du Kundenstammdaten. Suchen und Anzeigen ist lesend. Neu anlegen, Bearbeiten sowie Änderungen an Ansprechpartnern oder Branchen schreiben Kundendaten. Vor dem Speichern Kundennummer, Anschrift und Zuordnungen prüfen.</x-page-help>


<div class="window">

    @if(session('success'))
        <div style="padding:8px; background:#e7f7e7; border:1px solid #6a9; margin-bottom:10px;">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div style="padding:8px; background:#fff4cc; border:1px solid #b99a2e; margin-bottom:10px;">{{ session('warning') }}</div>
    @endif
    @if(session('vcard_path'))
        <div style="padding:8px;background:#e7f7e7;border:1px solid #6a9;margin-bottom:10px;display:flex;gap:8px;align-items:center">
            <span>Gespeichert unter <strong id="vcard-export-path">{{ session('vcard_path') }}</strong></span>
            <button type="button" class="button" onclick="copyVcardPath()">Pfad kopieren</button>
        </div>
    @endif

    <div class="topbar">

        <strong>Kundennummer:</strong>

        <div class="customer-number">
            {{ $kunde->intID }}
        </div>

        <strong style="margin-left:auto;">
            Kundenverwaltung
        </strong>

    </div>

    <div class="buttons">

        <a class="button" href="{{ route('kunden.index') }}">
            Kundenübersicht
        </a>

        <a class="button" href="{{ route('kunden.create') }}">
            Neuer Kunde
        </a>

        <span class="button disabled">
            Kunde speichern
        </span>

        <a class="button" href="{{ route('kunden.rechnungsanschriften.index',$kunde->intID) }}">Rechnungsanschriften</a>

        <a class="button" href="{{ route('kunden.offene-rechnungen.index',$kunde->intID) }}">Offene Rechnungen</a> <a class="button" href="{{ route('rechnungen.index',['q'=>$kunde->intID,'status'=>'all']) }}">Alle Rechnungen</a>

        <a class="button" href="{{ route('kunden.auftraege.index',$kunde->intID) }}">Auftragsverwaltung</a>
        <a class="button" href="{{ route('auftraege.create') }}">Neuer Auftrag</a>
        <a class="button" href="{{ route('kunden.auftraege.create',$kunde->intID) }}">Neuer Auftrag für diesen Kunden</a>

        <a class="button" href="{{ route('kunden.branchen.edit',$kunde->intID) }}">Branchen</a>
        <a class="button" href="{{ route('kunden.edit', $kunde->intID) }}">
            Kunde bearbeiten
        </a>
        <form method="post" action="{{ route('kunden.vcard.export',$kunde->intID) }}" style="display:inline">
            @csrf
            <button class="button" type="submit">Als Visitenkarte exportieren</button>
        </form>
    </div>

    <div class="section-title">
        Informationen über den Kunden (Auftraggeber)
    </div>

    <div class="grid">

        <div class="field">
            <div>Firma?</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->boolIstFirma ? '✓' : '' }}
                </span>
                Ja
            </div>
        </div>

        <div class="field">
            <div>Kunde aktiv?</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->boolAktiverKunde ? '✓' : '' }}
                </span>
                Ja
            </div>
        </div>

        <div class="field">
            <div>Anrede:</div>
            <div class="value">{{ $kunde->strAnrede }}</div>
        </div>

        <div class="field">
            <div>Ort:</div>
            <div class="value">{{ $kunde->strOrt }}</div>
        </div>

        <div class="field">
            <div>Name:</div>
            <div class="value">{{ $kunde->strName }}</div>
        </div>

        <div class="field">
            <div>PLZ:</div>
            <div class="value">{{ $kunde->strPLZ }}</div>
        </div>

        <div class="field">
            <div>Straße:</div>
            <div class="value">{{ $kunde->strStrasse }}</div>
        </div>

        <div class="field">
            <div>Telefon:</div>
            <div class="value">{{ $kunde->strTelefon }}</div>
        </div>

        <div class="field">
            <div>FAX:</div>
            <div class="value">{{ $kunde->strTelefax }}</div>
        </div>

        <div class="field">
            <div>Zu Händen:</div>
            <div class="value">{{ $kunde->strZuHaenden }}</div>
        </div>

        <div class="field">
            <div>E-Mail:</div>
            <div class="value">{{ $kunde->strEmail }}</div>
        </div>

        <div class="field">
            <div>Angenommen von:</div>
            <div class="value">{{ $kunde->strAngenommenVon }}</div>
        </div>

<div class="field">
    <div>Geburtsdatum:</div>
    <div class="value">
        {{ $kunde->datGeburtsDatum
            ? \Carbon\Carbon::parse($kunde->datGeburtsDatum)->format('d.m.Y')
            : '' }}
    </div>
</div>

<div class="field">
    <div>Kunde seit:</div>
    <div class="value">
        {{ $kunde->datKundeSeit
            ? \Carbon\Carbon::parse($kunde->datKundeSeit)->format('d.m.Y')
            : '' }}
    </div>
</div>

    </div>

    <div class="section-title">
        Informationen zur Zahlungsart
    </div>

    <div class="grid">

        <div class="field">
            <div>Lastschriftkunde?</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->boolLastschrift ? '✓' : '' }}
                </span>
                Ja
            </div>
        </div>

	<div class="field">
    	   <div>Standard-Zahlungsbedingung:</div>
    	   <div class="value">{{ $kunde->zahlungsbedingung?->strBezeichnung ?? 'Nicht hinterlegt' }}
        </div>
	</div>

        <div class="field wide">
            <div>Zahlungsunfähigkeit?</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->boolInsolventOderBeimRechtsanwalt ? '✓' : '' }}
                </span>

                Kunde ist insolvent oder beim Rechtsanwalt
            </div>
        </div>

        <div class="field wide">
            <div>Kommentar:</div>
            <div class="value">
                {{ $kunde->strGrundInsolventOderRA }}
            </div>
        </div>

    </div>

    <div class="section-title">
        Weiterführende Informationen
    </div>

    <div class="grid">

        <div class="field wide">
            <div>Kundenordner im Intranet:</div>
            <form id="customer-folder-form" method="post" action="{{ route('kunden.folder.update',$kunde->intID) }}" style="display:flex;gap:6px;align-items:center;min-width:0">
                @csrf @method('PUT')
                <input id="customer-folder-path" name="strIntranetFolderPath" value="{{ $kunde->strIntranetFolderPath }}" placeholder="\\server\freigabe\kundenordner" style="flex:1;min-width:0;padding:5px 7px;border:1px solid #999;background:white">
                <button type="submit" class="button">Speichern</button>
                <button type="button" class="button" onclick="chooseCustomerFolder()">Auswählen</button>
                <button type="button" class="button" onclick="copyCustomerFolderPath()">Pfad kopieren</button>
            </form>
        </div>

        <div class="field">
            <div>DATEV-Kundenkonto:</div>
            <div class="value">{{ $kunde->strDatevKundenKonto }}</div>
        </div>

        <div class="field">
            <div>Offene Mahngebühren:</div>
            <div class="value">
                {{ number_format((float) $kunde->{'fOffeneMahngebühren'}, 2, ',', '.') }} €
            </div>
        </div>

        <div class="field">
            <div>Rahmenvertrag:</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->rahmenvertragda ? '✓' : '' }}
                </span>
            </div>
        </div>

        <div class="field">
            <div>WebDNS erlaubt:</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->bWEBDNSistErlaubt ? '✓' : '' }}
                </span>
            </div>
        </div>

        <div class="field">
            <div>Webfreischaltung:</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->bolwebfreischaltung ? '✓' : '' }}
                </span>
            </div>
        </div>

        <div class="field">
            <div>Vertriebsaktivität erforderlich:</div>
            <div class="checkbox">
                <span class="check">
                    {{ $kunde->boolVertriebsnachfrage ? '✓' : '' }}
                </span>
            </div>
        </div>

    </div>

    <div class="info-grid" style="margin-top:12px;">

        <div>
            <strong>Freies Info Feld</strong>

            <div class="textarea">
                {{ $kunde->txtInfo }}
            </div>
        </div>

        <div>
            <strong>Serviceinfo</strong>

            <div class="textarea">
                {{ $kunde->txtServiceinfo }}
            </div>
        </div>

    </div>

    <div class="section-title">
        Branchen
    </div>

    <div style="margin-bottom:8px;">
        @forelse($branchen as $branche)
            <span style="display:inline-block; padding:3px 6px; margin:2px; border:1px solid #aaa; background:white;">{{ $branche->strCode }} · {{ $branche->strBezeichnung }}</span>
        @empty
            <span>Keine Branchen zugeordnet.</span>
        @endforelse
        <a class="button" style="margin-left:8px;" href="{{ route('kunden.branchen.edit',$kunde->intID) }}">Auswahl</a>
    </div>

    <div class="section-title">
        Ansprechpartner
    </div>
    <div style="margin-bottom:8px;"><a class="button" href="{{ route('kunden.ansprechpartner.create',$kunde->intID) }}">Neuer Ansprechpartner</a></div>

    @if ($kunde->ansprechpartner->isEmpty())

        <p>Keine Ansprechpartner vorhanden.</p>

    @else

        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Funktion</th>
                <th>Telefon</th>
                <th>Mobil</th>
                <th>E-Mail</th>
                <th>Aktion</th>
            </tr>
            </thead>

            <tbody>

            @foreach ($kunde->ansprechpartner as $ansprechpartner)

                <tr>
                    <td>
                        {{ $ansprechpartner->strVorname }}
                        {{ $ansprechpartner->strName }}
                    </td>

                    <td>{{ $ansprechpartner->strFunktion }}</td>
                    <td>{{ $ansprechpartner->strtel1 }}</td>
                    <td>{{ $ansprechpartner->strtelmobil1 }}</td>
                    <td>{{ $ansprechpartner->stremail1 }}</td>
                    <td><a href="{{ route('kunden.ansprechpartner.edit',[$kunde->intID,$ansprechpartner->intID]) }}">Bearbeiten</a></td>
                </tr>

            @endforeach

            </tbody>
        </table>

    @endif

    <div class="section-title">
        Projekte
    </div>

    @if ($kunde->projekte->isEmpty())

        <p>Keine Projekte vorhanden.</p>

    @else

        <table>

            <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Code</th>
                <th>Beschreibung</th>
                <th>Start</th>
            </tr>
            </thead>

            <tbody>

            @foreach ($kunde->projekte as $projekt)

                <tr>
                    <td>{{ $projekt->intID }}</td>
                    <td>{{ $projekt->strName }}</td>
                    <td>{{ $projekt->strCode }}</td>
                    <td>{{ $projekt->strBeschreibung }}</td>
                    <td>{{ $projekt->datStart }}</td>
                </tr>

            @endforeach

            </tbody>

        </table>

    @endif

    <div class="footer">

        <a href="{{ route('dashboard') }}">
            ← Hauptmenü
        </a>

        <a href="{{ route('frontend.switch', 'modern') }}">
            Zum neuen Frontend wechseln →
        </a>

    </div>

</div>

<script>
function chooseCustomerFolder(){
    window.open(@js(route('kunden.folder-picker',$kunde->intID)),'janus-folder-picker','width=900,height=680,resizable=yes,scrollbars=yes');
}
function janusFolderSelected(path){
    const input=document.getElementById('customer-folder-path') || document.querySelector('[name="strIntranetFolderPath"]');
    if(!input) return;
    input.value=path;
    input.dispatchEvent(new Event('change',{bubbles:true}));
    const form=document.getElementById('customer-folder-form');
    if(form) form.submit();
}
async function copyVcardPath(){
    const path=(document.getElementById('vcard-export-path')?.textContent||'').trim();
    if(!path){alert('Kein Visitenkarten-Pfad vorhanden.');return;}
    try{
        await navigator.clipboard.writeText(path);
        alert('Visitenkarten-Pfad wurde kopiert.');
    }catch(e){
        const area=document.createElement('textarea');
        area.value=path;document.body.appendChild(area);area.select();document.execCommand('copy');area.remove();
        alert('Visitenkarten-Pfad wurde kopiert.');
    }
}

async function copyCustomerFolderPath(){
    const input=document.getElementById('customer-folder-path') || document.querySelector('[name="strIntranetFolderPath"]');
    const path=(input?.value||'').trim();
    if(!path){alert('Kein Kundenordner hinterlegt.');return;}
    try{
        await navigator.clipboard.writeText(path);
        alert('Kundenordner-Pfad wurde kopiert.');
    }catch(e){
        input?.select?.();
        document.execCommand('copy');
        alert('Kundenordner-Pfad wurde kopiert.');
    }
}
</script>
<script src="{{ asset('js/db-window-manager.js') }}"></script></body>
</html>

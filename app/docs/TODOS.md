# Offene Punkte / TODOs

Stand: 30.11.2026

Dieses Dokument hält die aktuell offenen, bewusst zurückgestellten und zuletzt abgeschlossenen Punkte der DB-Webapp-Migration fest. Es ergänzt Testprotokoll, Benutzerhandbuch und technische Dokumentation um eine kompakte Arbeitsliste.

## 1. Offen – hohe Priorität

### SEPA-Dateierzeugung / Lastschriftlauf

Status: **offen**

Die Zahlungslogik, SEPA-Freigabe, Mandatsreferenz, Gläubiger-ID, IBAN/BIC und Sequenztypen `FRST`, `RCUR`, `FNAL` und `OOFF` sind bereits ermittelt bzw. im Rechnungstestlauf vorhanden.

Noch umzusetzen:

- Erzeugung einer SEPA-`pain.008`-Datei
- Validierung gegen das verwendete SEPA-Schema
- kontrollierter Test mit echten Bestandsdaten ohne Bankübertragung
- Protokollierung von Lauf, Anzahl Lastschriften und Gesamtsumme
- klare Trennung zwischen Dateierzeugung und tatsächlicher Übergabe an die Bank

Wichtig: Im Testbetrieb darf keine Datei automatisch an eine Bank oder ein externes System übertragen werden.

### Rechnungsversand in die Oberfläche integrieren

Status: **Basisworkflow umgesetzt**

Der technische Versandservice ist umgesetzt und real getestet. Der Classic-Rechnungslauf besitzt nach Rechnungserzeugung einen Versanddialog mit vorgesehenem Kundenempfänger, tatsächlichem Testempfänger, konfiguriertem Absender und klarer Kennzeichnung des internen Testmodus. Im Testbetrieb gehen alle Rechnungs-E-Mails ausschließlich an `sw@tops.net`; externer Versand ist deaktiviert.

Noch offen:
- detaillierte Vorschau aller PDF-/XML-Anhänge vor dem Versand,
- spätere produktive Freigabe des externen Versands nach fachlicher Abnahme.

### Versandprotokoll in der Oberfläche

Status: **Basisprotokoll umgesetzt**

Ab 30.11.2026 werden erfolgreiche JANUS-Rechnungsversände zusätzlich zum Laravel-Log persistent in `admin_invoice_mail_logs` gespeichert und in der Rechnungsdetailansicht angezeigt. Sichtbar sind Versandzeitpunkt, Absender, tatsächlicher Empfänger, ursprünglich vorgesehener Empfänger und Benutzer/Akteur.

Noch offen:
- persistente Detailanzeige der konkret angehängten PDF-/XML-Dateien,
- persistente Fehlerhistorie für fehlgeschlagene SMTP-Versuche.

## 2. Offen – mittlere Priorität

### Rechnungs-PDF / Layout-Feinschliff

Status: **technisch funktionsfähig, optische Abnahme offen**

Bestätigte Ursache für die Rückmeldungen zu Schrift/Footer vom 30.11.2026:
- die Word-Vorlage verwendet Segoe UI; diese proprietäre Schrift ist im Linux-/LibreOffice-Container nicht installiert und wird dort ersetzt,
- der Firmen-/Bankfooter inklusive Aufbewahrungshinweis liegt als schwebendes Word-Textfeld/Shape vor und wird von LibreOffice nicht vollständig Word-identisch gerendert.

Offen ist die Entscheidung zwischen einer LibreOffice-tauglichen Neuformatierung des Footers mit verfügbarer Schrift und einem Windows-/Word-basierten Renderer.

Weiter zu prüfen:
- lange Positionsbeschreibungen
- Seitenumbrüche
- Abstände
- Rabattdarstellung
- Storno-/Credit-Note-Darstellung
- mehrseitige Rechnungen
- Anlagenhinweise

### Druckübergabe

Status: **Basisworkflow umgesetzt, automatische Druckwarteschlange offen**

Papierrechnungen werden im Versandplan erkannt. Nach Rechnungserzeugung zeigt JANUS bei Papieraufträgen nun den Versandweg „Papier“ und den Button **PDF zum Drucken öffnen**; ein E-Mail-Sendebutton wird bei reinen Papierrechnungen nicht mehr angeboten. Eine automatische Übergabe an eine zentrale Druckwarteschlange ist weiterhin nicht umgesetzt.

## 3. Bewusst zurückgestellt / Sonderfälle

### Gemischte Credit Notes

Status: **bewusst blockiert**

Credit Notes mit negativem Gesamtnetto und gleichzeitig positiven und negativen Rechnungspositionen werden aktuell nicht automatisch erzeugt.

Die Bestandsprüfung fand solche Fälle nur im historischen Altbestand, zuletzt 2016. Neuere reine Storno-/Teilstorno-Fälle werden bereits als EN16931-Credit-Note Typ 381 unterstützt.

### Unklare 0-%-USt.-Fälle

Status: **bewusst blockiert**

0-%-Positionen ohne eindeutigen Steuerhinweis im vorhandenen Positionstext bleiben blockiert. Es wird kein Steuerbefreiungsgrund geraten.

## 4. Technische Nacharbeiten

### Git-Stand sichern

Status: **erledigt / laufend fortführen**

Der laufende JANUS-Stand wurde am 30.11.2026 nach `Itschi77/db_webapp`, Branch `main`, synchronisiert. Der erste Vollabgleich erfolgte mit Commit `af940b9` („Sync current JANUS production source“). Sensible Laufzeitdateien wie `.env`, `.env.pre-*`, `ssh/`, `run/`, Backups und Secrets sind ausgeschlossen. Weitere abgeschlossene Änderungspakete sollen zeitnah committed und gepusht werden.

### Weitere Regressionstests unter Compatibility Level 150

Status: **laufend**

`accountings`, `domains` und `topsnetdb_safe` laufen auf SQL-Server-Compatibility-Level 150. Die bisherigen Tests sind erfolgreich; weitere fachliche Regressionstests erfolgen im normalen Abnahmeverlauf.

## 5. Zuletzt abgeschlossen

- Mahnwesen vollständig über Webrouten getestet, einschließlich Mahnstufen 1 bis 3, Strittig und Kundensperre
- XRechnung mit Lastschrift inklusive Mandatsreferenz und Gläubiger-ID, realer KoSIT-Test erfolgreich
- 0-%-USt.-E-Rechnungen mit expliziten Steuerhinweisen
- EN16931-Rabatte als Dokument-Allowance mit Reason Code 95
- reine negative Storno-/Teilstorno-Rechnungen als Credit Note Typ 381
- Korrektur der vertauschten PLZ-/Ort-Fälle bei Auftrag 5602 und 5926
- Rechnungs-E-Mail-Service umgesetzt und real getestet
- Testversand ausschließlich an `sw@tops.net`; externer Versand serverseitig gesperrt
- Compatibility Level aller drei produktiven SQL-Datenbanken auf 150 angehoben
- Globaler Einstieg `Neuer Auftrag` mit freier Kundenauswahl; direkter Schnellweg `Neuer Auftrag für diesen Kunden` bleibt erhalten
- Datumsfelder bei Auftrags-/Positionsschreibvorgängen für SQL Server auf sprachunabhängiges `YYYYMMDD` normalisiert
- Kontrollierter Auftrag-Schreibtest mit Anlegen, Ändern und Löschen erfolgreich; kein Testdatensatz verblieben
- Samba-Freigabe für Rechnungen als AD-Member `JANUS-SMB` eingerichtet
- `DB-Webapp-Users` erhält auf der Rechnungsfreigabe Leserechte, `DB-Webapp-Rechnungstool` zusätzlich Schreibrechte
- Aktions- und Navigationsleisten in langen Classic- und Modern-Ansichten nach oben verlegt; Formularabschluss-Aktionen bleiben bewusst am Formularende
- Fachabnahme Excel-Zeile 23: Kundensperre im Mahnwesen erst nach Mahnstufe 4 zulässig; UI und Backend entsprechend abgesichert
- Fachabnahme Excel-Zeile 22: Ablauf nach der Mahnschreiben-Vorschau in Classic und Modern als sichtbarer 4-Schritt-Workflow erklärt
- Fachabnahme Excel-Zeile 24: Mahnungen können nach gebuchter Mahnstufe per E-Mail mit PDF-Anhang versendet werden; eigener Test-/Freigabeschalter verhindert unbeabsichtigten externen Versand
- Fachabnahme Excel-Zeile 15: Abrechnungsart an Auftragspositionen in Classic und Modern auswählbar; unterstützt Einmalig, Monatlich, 3 Monate, 6 Monate, Jährlich und 2-jährig
- Fachabnahme Excel-Zeile 16: Produktgruppe, Tarif und DATEV-Kontierung an Auftragspositionen in Classic und Modern auswählbar und in der Auftragsdetailansicht sichtbar
- Fachabnahme Excel-Zeile 20: MwSt-Satz an Auftragspositionen auswählbar; 0 %, 7 %, historische 16 % und 19 % werden unterstützt, 0 % mit Hinweis auf erforderlichen Steuergrund
- Fachabnahme Excel-Zeile 13: Access-Abrechnungsinformationen für neue/bestehende Aufträge ergänzt; boolRechnungstool als Turnusabrechnung (Monat/Quartal/Jahr) beschriftet und Quartalsangaben 1-4 über datErstesQuartal bis datViertesQuartal pflegbar
- Fachabnahme Excel-Zeile 14: `datStorniereAb` in Auftrag/Neuer Auftrag fachlich als „Letztes Fakturierungsdatum“ bezeichnet; DB-Feld bleibt aus Kompatibilitätsgründen unverändert
- Fachabnahme Excel-Zeile 17: Einzelpreis netto in der Auftragsansicht mit 2 Nachkommastellen, deutschem Komma und €; bei Rabatt wird der wirksame Preis angezeigt
- Fachabnahme Excel-Zeile 18: Rabatt in der Positionsbearbeitung mit 2 Nachkommastellen und deutschem Komma darstellbar/eingebbar
- Fachabnahme Excel-Zeile 19: Grundpreis, Rabatt und wirksamer Einzelpreis fachlich zusammen gruppiert statt Rabatt zwischen Fakturierungsfeldern zu platzieren
- Fachabnahme Excel-Zeile 21: Bruttopreis je Auftragsposition ergänzt; Berechnung aus wirksamem Nettopreis nach Rabatt plus positionsbezogenem MwSt-Satz, Anzeige in Classic/Modern und live in der Positionsbearbeitung
- Fachabnahme Excel-Zeile 11: „Angenommen von“ bei Neuer Kunde automatisch aus dem aktuellen AD-Benutzer vorbelegt, bleibt editierbar
- Fachabnahme Excel-Zeile 12: „Angenommen von“ bei Neuer Auftrag automatisch aus dem aktuellen AD-Benutzer gesetzt, read-only angezeigt und serverseitig gegen Manipulation abgesichert
- Fachabnahme Excel-Zeile 7: Rechnungsanschrift in Classic und Modern fachlich wie Access in drei Bereiche gegliedert: Rechnungsanschrift, Bankverbindung (optional) und XRechnung; Kundenreferenz dem Lastschrift-/Bankbereich zugeordnet
- Fachabnahme Excel-Zeile 8: Kundenordner-Auswahl ergänzt; JANUS liest `\\kamino\Safe\Kunden+Interessenten` read-only über `/mnt/kamino-safe`, zeigt einen Ordnerdialog und speichert die Auswahl weiterhin im historischen `S:\Kunden+Interessenten\...`-Format
- Fachabnahme Excel-Zeile 9: Statt eines browserabhängigen Explorer-Starts steht direkt neben dem Kundenordner ein robuster Button „Pfad kopieren“ zur Verfügung; der gespeicherte `S:\...`-Pfad wird in die Zwischenablage übernommen

- Fachabnahme Excel-Zeile 10: Kundendaten können als vCard 3.0 exportiert werden; JANUS speichert die `.vcf` zentral unter `\\janus-smb\Visitenkarten`, zeigt den UNC-Dateipfad mit Kopierfunktion an und verwaltet Löschvorgänge ausschließlich im geschützten Adminbereich; erneuter Export bereinigt ältere vCards desselben Kunden automatisch
- Fachabnahme Excel-Zeile 3: Rechnungs-Einzelansicht kann offene Rechnungen mit frei wählbarem Bezahldatum sowie den Schnellwerten Gestern/Heute/bei Fälligkeit als bezahlt markieren; `boolBezahlt`, `datBezahlDatum` und `fBezahlterBetrag` werden atomar gesetzt, der bezahlte Betrag entspricht automatisch dem Rechnungsbetrag
- Fachabnahme Excel-Zeile 4: „Export Rechnungslauf“ zeigt vor dem XLSX-Export eine frei überschreibbare Eingabe für Start- und Enddatum; Standardzeitraum automatisch vom 01.01. des Jahres `aktuelles Jahr - 4` bis heute
- Fachabnahme Excel-Zeile 5: Rechnungsdatum, Fälligkeit, LS-Einzug am und Bezahlt am werden im XLSX als echte Excel-Datumszellen mit Format `dd.mm.yyyy` ausgegeben
- Fachabnahme Excel-Zeile 1: Alttool-Datumslogik bestätigt und umgesetzt: `datVersendeDatum` = Erzeugungstag; Fälligkeit und Skontofristen basieren auf dem Erzeugungstag statt auf einem ggf. abweichenden Rechnungsdatum
- Fachabnahme Excel-Zeile 26: historische Mahnvorlagen `Mahnung-3/31/32/33/34.docx` eingebunden; alle aktuell fälligen Rechnungen eines Kunden werden wie im Alttool in einem gemeinsamen Schreiben zusammengefasst, die Vorlage richtet sich nach der höchsten fälligen Stufe; Wiederholungstäter-Regel über die höchste Mahnstufe der letzten sechs Monate sowie historische Gebühren-, Zins- und 3/7/7/7-Tage-Logik übernommen
- Fachabnahme Excel-Zeile 6: Lastschriften-Sammelbuchung gegen Access-Logik und echte CARDEA-Daten geprüft; zwei offene Lastschriften mit 746,06 € wurden in einer SQL-Transaktion vollständig simuliert und anschließend rückgerollt. Dabei gefundene SQL-Server-Datumsinkompatibilität beim Bezahldatum auf SQL-sicheres `YYYYMMDD` korrigiert.

## 6. Aktueller Teststand

Letzter bestätigter Stand:

- **35 Tests**
- **124 Assertions**
- **alle erfolgreich**

Dieses TODO-Dokument wird nach jedem abgeschlossenen oder neu aufgenommenen Arbeitspunkt aktualisiert.

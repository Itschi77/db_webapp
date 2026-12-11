# Testprotokoll und Fehleranalyse

Stand: 20.09.2026

Dieses Dokument ist das fortlaufende Abnahme- und Fehlerprotokoll der Migration der alten Buchhaltungs-/Rechnungsfunktionen in die Laravel-Webapp. Es dokumentiert nicht nur erfolgreiche Tests, sondern ausdrücklich auch gefundene Fehler, deren Ursache und die daraus abgeleiteten Schutzmaßnahmen.

## 1. Grundsatz

Für produktionsnahe Tests gelten folgende Regeln:

- Schreibende Funktionen bleiben bis zur gezielten Freigabe gesperrt.
- Vor dem ersten produktiven Rechnungsschreiben wurde ein gemeinsamer CARDEA-Backupstand aller drei produktiven Datenbanken erstellt.
- Tests verwenden soweit sinnvoll reale Daten und reale Dokumentvorlagen.
- Fehler werden nicht durch geratenen Ersatzwert „behoben“, sondern blockiert oder anhand der echten Datenquelle korrigiert.
- Nach jedem produktionsnahen Fehlerfall werden SQL-Zustand, erzeugte Dateien und Schutzmechanismen separat kontrolliert.

## 2. Datenbank- und Verbindungsprüfungen

### SQL Server 2019 / CARDEA

**Ziel:** Sicherstellen, dass die Webapp die drei produktiven Datenbanken erreicht.

**Geprüft:**

- `accountings`
- `domains`
- `topsnetdb_safe`
- Verbindung über `janus_connect`
- Tabellenzugriffe und Schreibrechte für die freigegebenen Rechnungstabellen

**Ergebnis:** Verbindungen funktionieren. Der Webapp-Benutzer besitzt nur die für die produktiven Abläufe vorgesehenen Rechte.

**Refresh-Nachtest 07.10.2026:** Nach Einspielen neuer Live-Abzüge auf CARDEA wurden `accountings`, `domains` und `topsnetdb_safe` erneut geprüft. Alle drei Datenbanken waren ONLINE und wurden auf Compatibility Level 150 gesetzt. `janus_connect` ist in allen drei Datenbanken wieder dem gleichnamigen Server-Login zugeordnet. Der Zugriff aus der realen JANUS-Verbindung bestätigte je Datenbank `db_datareader=1`, `db_datawriter=1`, `EXECUTE=1` und `BACKUP DATABASE=1`. Sämtliche im SQL-Wiki dokumentierten und für Rechnung, Zahlung/Mahnwesen, Accounting, Pflegefunktionen, Domains sowie Kundenstammdaten geprüften Objektoperationen lieferten effektiv Berechtigung `1`; kein geprüftes Objekt fehlte.

Post-Restore-Zählwerte: `tblKunde=1437`, `tblAnsprechpartner=357`, `tblProjekt=117`, `tblAuftrag=3309`, `tblAuftragPos=19710`, `tblRechnung=73994`, `tblAnbindungen=7645`, `domains.dbo.tblDomains=1066`. Die Laravel-Testsuite lief anschließend mit **23 Tests / 95 Assertions** vollständig erfolgreich durch. `DBCC CHECKDB` ist für diesen Refresh noch separat administrativ zu bestätigen, sofern kein entsprechender SSMS-/Wartungsjob-Nachweis vorliegt.

**Compatibility-Level, Stand 19.09.2026:**

- `domains`: von 100 auf **150** angehoben
- `topsnetdb_safe`: von 100 auf **150** angehoben
- `accountings`: von 100 auf **150** angehoben

Die Stufen wurden anschließend direkt über `sys.databases` kontrolliert. Für alle drei Datenbanken wurden produktive Read-only-Lesezugriffe aus der Laravel-Anwendung geprüft.

### Nachtest nach Umstellung auf Level 150

**Durchgeführt am 19.09.2026:**

- direkte Kontrolle über `sys.databases`: `domains=150`, `topsnetdb_safe=150`, `accountings=150`
- Laravel-Lesezugriff auf `topsnetdb_safe.dbo.tblKunde`
- Laravel-Lesezugriff auf `topsnetdb_safe.dbo.tblAnsprechpartner`
- Laravel-Lesezugriff auf `domains.dbo.tblDomains`
- Kontrollzugriff auf `accountings.dbo.tblAuftrag` und `accountings.dbo.tblRechnung`
- vollständige automatisierte Laravel-Testsuite

**Ergebnis:** Alle produktiven Leseprüfungen erfolgreich. Die Testsuite lief mit **17 Tests / 71 Assertions** vollständig ohne Fehler durch. Nach Umstellung auch von `accountings` auf Level 150 wurden Aufträge, Rechnungen, berechnete Auftragspositionen sowie ein DATEV-naher Join über `tblAuftragPosBerechnet`, `tblRechnung`, `tblAuftragPos` und `tblDatevBezeichnungen` erfolgreich geprüft. Für keine der drei Datenbanken wurde dabei eine Regression festgestellt.

**Fehleranalyse:** Beim ersten manuellen Domain-Lesetest wurde irrtümlich `tblDomain` statt der realen Tabelle `tblDomains` angesprochen. SQL Server meldete erwartungsgemäß einen ungültigen Objektnamen. Der anschließende Test gegen `tblDomains` war erfolgreich; es handelt sich nicht um einen Fehler der Datenbank oder der Compatibility-Level-Umstellung.

## 3. Backup-Systemtest

**Ziel:** Vor produktiven Schreibtests einen reproduzierbaren Sicherungsstand erzeugen.

**Durchgeführt:**

- COPY_ONLY
- CHECKSUM
- COMPRESSION
- Ablage direkt auf CARDEA
- Verifikation über `msdb`

**Bestätigter Pre-Release-Lauf:**

| Datenbank | Ergebnis |
| --- | --- |
| accountings | erfolgreich, ca. 82,35 GB logisch / 24,31 GB komprimiert |
| domains | erfolgreich |
| topsnetdb_safe | erfolgreich |

**Fehleranalyse während des Tests:** Ein synchron gestarteter großer Backup-Aufruf wirkte zunächst festhängend. Die SQL-Prüfung zeigte keinen aktiven BACKUP-Request mehr, während der Clientprozess noch wartete.

**Behebung:** Der produktive, dafür vorgesehene Queue-/Backup-Worker wurde als verbindlicher Ausführungsweg verwendet. Die drei Sicherungen wurden anschließend über den Worker erfolgreich abgearbeitet und in `msdb` bestätigt.

## 4. Rechnungstool: allgemeiner End-to-End-Test

**Ziel:** Repräsentative Rechnungsarten vollständig bis zur PDF-Vorschau prüfen, ohne produktiv zu schreiben.

### Bestätigte Fälle

| Fall | Auftrag | Zweck | Ergebnis |
| --- | ---: | --- | --- |
| Festpreis | 5946 | normaler Festpreis | bestanden |
| Vorausberechnung | 5054 | Vorausberechnung | bestanden |
| Staffel/Accounting | 5946 | Staffel-/Accountingpfad | bestanden |
| Domain | 5900 | Domainabrechnung | bestanden |
| mehrere Positionen | 5946 | Mehrpositionsfall | bestanden |
| Rabatt | 5418 | Rabattlogik | bestanden |

Zusätzlich wurden Rechnungsablage, MIDAS-read-only-Mount, Write-Guard und PDF-Renderer geprüft.

**Ergebnis:** 6/6 fachliche Fälle und 4/4 Systemprüfungen bestanden.

## 5. Historischer Paritätsvergleich

**Ziel:** Prüfen, ob die neue Weblogik historische Rechnungen cent- und zeilengleich reproduziert.

**Bestätigte Stichprobe:** Rechnungen `2026001462`, `2026001437`, `2026001456`, `2026001425`, `2026001461`, `2026001460`.

**Ergebnis:** Keine Netto-, Steuer-, Brutto- oder Zeilendifferenzen.

**Hinweis:** Bei historischen Vergleichen können heutige Stammdaten oder später geänderte Preise eine Abweichung verursachen, obwohl die damalige Rechnung korrekt war. Solche Fälle werden deshalb nicht automatisch als Programmfehler bewertet.

## 6. PDF-/Word-Vorlagentest

**Ziel:** Die originale Rechnungsvorlage möglichst originalgetreu übernehmen.

**Geprüft:**

- originale Word-Vorlage
- dynamische Rechnungspositionen
- mehrseitige Rechnung mit 24 Positionen
- wiederholte Tabellenköpfe
- Seitenumbrüche
- Fußzeile
- mehrzeilige Beschreibungen und Hinweise

**Gefundener Fehler:** Fußzeile und Umbrüche waren in frühen Fassungen nicht stabil.

**Behebung:** Word-XML und PDF-Erzeugung wurden angepasst; Tabellenzeilen erhielten kontrollierte Umbruchregeln und die Fußzeile wurde gegen unerwünschtes Wrapping gehärtet.

## 7. ZUGFeRD-Test

**Ziel:** Reale ZUGFeRD-Rechnung nach EN16931 erzeugen und technisch validieren.

**Bestätigter Fall:** Auftrag `5946`.

**Prüfungen:**

- XML-Schema
- EN16931-Semantik
- Einbettung in PDF
- PDF/A-3u
- veraPDF 1.30.2

**Ergebnis:** vollständig bestanden.

## 8. XRechnung-Test

**Ziel:** Reale XRechnung anhand eines Kunden mit Leitweg-ID erzeugen.

**Bestätigter Datensatz:** Auftrag `5652`, Kunde `4841`, Leitweg-ID `992-01497-46`.

**Gefundener Fehler:** Der reale Fall ist Lastschrift. KoSIT meldete fehlende Pflichtdaten:

- Mandatsreferenz
- Gläubiger-ID
- Konto-/Debited-Account-Angabe

**Ursache beim ersten Testlauf:** Mandatsreferenz und Gläubiger-ID waren in der Webapp zunächst noch keiner belastbaren Quelle zugeordnet.

**Behebung:** Die Analyse des VB.NET-Alttools bestätigte die historische Semantik: Kundennummer als Mandatsreferenz, zentrale tops.net-Gläubiger-ID `DE47ZZZ00000549307`. Nach Umsetzung bestand der reale XRechnungsfall XSD-, EN16931- und KoSIT-Prüfung vollständig.

## 9. E-Rechnungs-Sonderfälle

### Negative Positionen / Rabatte

**Problem:** Negative Rechnungszeilen dürfen nicht pauschal als normale EN16931-Rechnungspositionen ausgegeben werden, weil ein echter Rabatt fachlich etwas anderes ist als eine Korrektur, Erstattung oder ein Storno.

**Umsetzung am 20.09.2026:** Dokumentzeilen mit `kind = Rabatt` werden nicht mehr als negative Rechnungszeile ausgegeben, sondern als EN16931-Dokument-Allowance. Verwendet werden VAT-Kategorie und Steuersatz der rabattierten Position sowie UNTDID-Reason-Code `95` (Discount). Die Geldsummen weisen positive Rechnungszeilensumme, Allowance-Gesamtsumme, Steuerbasis, Steuer und Brutto getrennt aus.

**Schutzmaßnahme:** Negative Zeilen anderer Art, insbesondere `Korrektur`, bleiben weiterhin blockiert. Sie werden nicht automatisch zu Rabatten umgedeutet. Reine negative Rechnungen/Stornos werden separat behandelt.

**Realer Rabatttest:** Auftrag `5418` war im September 2026 vollständig fakturierbar und enthielt eine Leistung über 9,90 €, einen Rabatt über -4,95 € sowie eine weitere Leistung über 1,00 €. Ergebnis nach Rabatt: 5,95 € netto, 1,13 € USt., 7,08 € brutto. Das erzeugte EN16931-XML enthielt eine `SpecifiedTradeAllowanceCharge` mit Reason Code `95`; XSD und semantische EN16931-Prüfung waren gültig, Fehler 0.

**Storno-/Credit-Note-Umsetzung:** Ist das Gesamtnetto negativ und enthält der Lauf ausschließlich negative Korrektur-/Stornozeilen, erzeugt die E-Rechnungslogik Dokumenttyp `381` (Credit Note). Die Einzel- und Summenbeträge werden im XML als positive Beträge ausgegeben; die Gutschriftwirkung ergibt sich aus dem Dokumenttyp. Enthält der Stornotext eine eindeutige Rechnungsnummer im Format `20xxxxxxxx`, wird sie zusätzlich als strukturierte Referenz auf die Ursprungsrechnung ausgegeben. Gemischte positive und negative Positionen bei negativem Gesamtnetto bleiben vorerst blockiert. Eine Bestandsprüfung zeigte solche Mischfälle nur in älteren historischen Rechnungen, zuletzt 2016; die geprüften neueren Storno-/Teilstorno-Fälle sind reine negative Credit-Note-Fälle und werden von der neuen Logik abgedeckt.

**Realer Stornotest:** Historische Rechnung `2026001295`, Auftrag `4344`, -20,00 € netto / -3,80 € USt. / -23,80 € brutto, mit Referenz auf Rechnung `2026001165`. Das erzeugte EN16931-Dokument war Typ `381`, enthielt die strukturierte Ursprungsreferenz und bestand XSD sowie semantische EN16931-Prüfung ohne Fehler.

### 0 % Umsatzsteuer

**Problem:** 0-%-Steuer benötigt je nach Fall einen fachlich korrekten Steuerbefreiungsgrund.

**Umsetzung:** Es werden ausschließlich explizite Hinweise aus dem bestehenden Positionstext übernommen. Reverse Charge, innergemeinschaftliche Lieferung, nicht im Inland steuerbare Leistung und Ausfuhrlieferung werden auf die passenden EN16931-Kategorien abgebildet. Fehlt ein eindeutiger Hinweis, bleibt der Fall blockiert.

**Realer Test:** Position `36964` aus Auftrag `5820` / Kunde `6296` wurde als Reverse Charge erkannt; XSD und EN16931 waren gültig, Fehler 0.

## 10. Mahnwesen-Endtest

**Ziel:** Mahnlogik realitätsnah mit echten offenen Rechnungen prüfen, ohne produktiv zu schreiben.

**Bestätigte Prüfungen:**

1. Mahnstufe 1
2. Mahnstufe 2
3. Mahnstufe 3
4. strittige Rechnung
5. Wiedervorlage
6. Ratenzahlung
7. Kundensperre
8. Mahnschreiben-PDF
9. produktiver Write-Guard

**Ergebnis:** 9/9 Prüfungen bestanden.

**Besonderheit:** Historische Daten enthalten auch Mahnstufe 4. Die neue automatische Logik endet bewusst bei Stufe 3.

### Kontrollierte Schreibfreigabe auf dem Testserver

Am 19.09.2026 wurde `DUNNING_WRITES_ENABLED=true` gesetzt und der Laravel-Konfigurationscache geleert. Die Anwendung erkennt die Schreibfreigabe anschließend korrekt.

Für den ersten realen Schreibtest wurde eine fällige, unbezahlte Rechnung mit Mahnstufe 0 ausgewählt. Der Test lief innerhalb einer äußeren SQL-Transaktion, damit jede erfolgreiche Änderung anschließend zurückgerollt werden kann.

**Gefundener Blocker:** SQL Server verweigerte das UPDATE auf `tblRechnung.intMahnstufe`, weil `janus_connect` dafür noch keine Spaltenberechtigung besitzt. Es wurde keine Mahnstufe dauerhaft geändert.

**Maßnahme:** Statt eines pauschalen UPDATE-Rechts auf `tblRechnung` wurden nur die zehn vom Mahnwesen tatsächlich geschriebenen Spalten freigegeben. Die erforderlichen GRANTs sind im SQL-Statement-Wiki dokumentiert.

**Zweiter Befund nach Rechtevergabe:** Die UPDATEs erreichten SQL Server, scheiterten aber zunächst an der Konvertierung der von Laravel gebundenen Datumswerte im Format `YYYY-MM-DD HH:MM:SS` gegen die alten `datetime`-Spalten. Die Schreiblogik wurde deshalb auf das für SQL Server sprachunabhängig eindeutige Format `YYYYMMDD` umgestellt.

**Nachtest:** Erfolgreich innerhalb äußerer Testtransaktionen geprüft wurden:

- Mahnstufe 1 buchen (`intMahnstufe`, `datMahnung1Am`, Mahngebühr)
- Rechnung als strittig markieren inklusive Grund und Wiedervorlage
- Kundensperre über offene Rechnungen setzen

In allen drei Fällen waren die Änderungen innerhalb der Transaktion sichtbar und nach `ROLLBACK` vollständig wieder entfernt. Es blieb kein Testzustand in `accountings` zurück.

### Kundensperre erst nach Mahnstufe 4 – Fachabnahme Excel-Zeile 23

Am 26.09.2026 wurde die Kundensperre gegen eine verfrühte Ausführung abgesichert. In Classic und Modern wird der Sperrbutton unterhalb Mahnstufe 4 nicht mehr angeboten. Zusätzlich prüft `DunningWriteService::lockCustomer()` serverseitig die höchste Mahnstufe der offenen Rechnungen des Kunden und verweigert die Sperre bei einem Wert kleiner 4.

**Kontrolltest:** Gegen einen realen offenen Kunden mit höchster Mahnstufe 0 wurde die Sperrfunktion direkt aufgerufen. Erwartetes Ergebnis und tatsächliches Ergebnis: `Kundensperre ist erst nach Mahnstufe 4 zulässig.` Es erfolgte keine Datenänderung.

### Bedienablauf nach Mahnschreiben-Vorschau – Fachabnahme Excel-Zeile 22

Am 26.09.2026 wurde der bisher nur über Hilfetexte erklärte Ablauf in Classic und Modern direkt sichtbar oberhalb der Mahnliste ergänzt. Der Workflow beschreibt vier Schritte: PDF-Vorschau öffnen, Vorschau prüfen, Mahnstufe ausdrücklich buchen und Schreiben anschließend ausgeben bzw. per E-Mail versenden. Zusätzlich wird hervorgehoben, dass die Vorschau selbst keine Datenänderung auslöst.

### Mahnung per E-Mail – Fachabnahme Excel-Zeile 24

Am 26.09.2026 wurde ein eigener `DunningMailService` ergänzt. Eine Mahnung kann erst versendet werden, wenn die betreffende Mahnstufe bereits gebucht ist. Bezahlte oder strittige Rechnungen sowie eine abweichende angeforderte Mahnstufe werden serverseitig abgewiesen. Das Mahnschreiben wird ohne VORSCHAU-Wasserzeichen als PDF-Anhang erzeugt und über das aktive, erfolgreich getestete SMTP-Profil `smtp.primary` versendet.

Der Mahnungsversand besitzt einen eigenen Sicherheitsmechanismus: `DUNNING_MAIL_EXTERNAL_DELIVERY_ENABLED` ist standardmäßig `false`. In diesem Zustand wird unabhängig von der hinterlegten Kundenadresse ausschließlich an `DUNNING_MAIL_FORCE_RECIPIENT` gesendet; als Fallback wird der bereits vorhandene interne Rechnungs-Testempfänger verwendet. Der tatsächliche und der ursprünglich vorgesehene Empfänger werden protokolliert.

**Praxistest:** Eine reale offene Rechnung mit gebuchter Mahnstufe 1 wurde über den neuen Service versendet. Der externe Versand war nachweislich deaktiviert und die E-Mail ging ausschließlich an `sw@tops.net`. Der Versand enthielt das Mahnschreiben als PDF-Anhang. Zusätzlich prüfen automatisierte Tests die erzwungene interne Empfängeradresse und die Validierung einer Kundenadresse bei externer Freigabe.

**Regressionstest:** Danach liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Abrechnungsart an Auftragspositionen – Fachabnahme Excel-Zeile 15

Am 26.09.2026 wurde die bisher nur intern aus dem Produkt übernommene `tblAuftragPos.intAbrechnungsArt` in Classic und Modern als editierbare Pflichtauswahl ergänzt. Grundlage ist die vorhandene Tabelle `BETAtblAbrechnungsArt`. Angeboten werden die sechs im Bestand definierten Varianten: Einmalig, Monatlich, 3 Monate, 6 Monate, Jährlich und 2-jährig. Beim Produktwechsel wird dessen Standard-Abrechnungsart vorgeschlagen, kann aber vor dem Speichern bewusst geändert werden. In der Auftragsdetailansicht wird die gespeicherte Abrechnungsart zusätzlich je Position angezeigt.

**Kontrollierter Schreibtest:** Eine reale Auftragsposition wurde innerhalb einer äußeren SQL-Transaktion testweise von Abrechnungsart 2 (Einmalig) auf 1 (Monatlich) geändert. Der neue Wert war nach dem Controller-Update in `tblAuftragPos.intAbrechnungsArt` sichtbar. Anschließend wurde die Transaktion zurückgerollt; der ursprüngliche Wert 2 war danach wiederhergestellt. Es blieb keine Teständerung in CARDEA zurück.

**Regressionstest:** Blade-Templates wurden neu kompiliert; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Produktgruppe, Tarif und Kontierung – Fachabnahme Excel-Zeile 16

Am 26.09.2026 wurden die bisher nur aus dem Produktstamm übernommenen positionsbezogenen Felder `intProduktGruppe`, `intStaffelgruppe` und `intDatevBezeichnungsID` in Classic und Modern in die Maske zum Anlegen und Bearbeiten von Auftragspositionen aufgenommen. Produktgruppen stammen aus `tblProduktGruppe`, DATEV-Kontierungen aus `tblDatevBezeichnungen`. Der Tarif wird abhängig vom gespeicherten Staffeltyp aus der fachlich passenden Quelle angeboten: `tblStaffelgruppe`, `tblLinearStaffel`, `tblZeittarife`, `tblBandbreiteStaffel`, `domains.dbo.tblDomainKonditionen` oder `tblBereichsStaffel`.

Beim Übernehmen eines Produkts werden dessen Produktgruppe, DATEV-Kontierung, Staffeltyp und Standardtarif vorausgewählt. Die drei fachlichen Werte können anschließend an der Auftragsposition bewusst angepasst werden. Produktgruppe und Kontierung sind Pflichtfelder; Tarif bleibt bei Positionen ohne Tarif zulässig leer. Die Auftragsdetailansicht zeigt alle drei Werte direkt je Position an.

**Kontrollierter Schreibtest:** Eine reale Auftragsposition mit Staffeltyp 1 wurde innerhalb einer äußeren SQL-Transaktion testweise von Produktgruppe 4 / Tarif 850 / DATEV-ID 15 auf Produktgruppe 1 / Tarif 1 / DATEV-ID 3 geändert. Alle drei Werte waren danach korrekt in `tblAuftragPos` gespeichert. Anschließend wurde die Transaktion zurückgerollt; die Ursprungswerte 4 / 850 / 15 waren vollständig wiederhergestellt. Es blieb keine Teständerung in CARDEA zurück.

**Webtest:** Die reale Positionsbearbeitung für Position 37002 lieferte HTTP 200; Produktgruppe, Kontierung und Tarif wurden im Formular gerendert.

**Regressionstest:** Blade-Templates wurden neu kompiliert; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### MwSt-Auswahl an Auftragspositionen – Fachabnahme Excel-Zeile 20

Am 26.09.2026 wurde die bisher im JANUS-Positionsschreibpfad fest auf 19 % gesetzte Umsatzsteuer durch eine echte positionsbezogene Auswahl ersetzt. Grundlage sind die in `tblMwstSchluessel` vorhandenen Sätze 0 %, 7 %, 16 % und 19 %. Beim Übernehmen eines Produkts wird dessen hinterlegter Steuerschlüssel als Vorschlag übernommen; bestehende Positionen behalten ihren gespeicherten historischen Wert. Die einzelne historische Bestandsposition mit 1 % bleibt deshalb beim Bearbeiten als historischer Wert erhalten, wird aber nicht als reguläre Neuauswahl angeboten.

Bei 0 % zeigt die Maske einen zusätzlichen Hinweis, dass der steuerliche Grund eindeutig im Positionstext erkennbar sein muss, beispielsweise innergemeinschaftliche Leistung oder Reverse Charge. Dies entspricht der bereits vorhandenen E-Rechnungsprüfung, die unklare 0-%-Positionen blockiert. Der gespeicherte MwSt-Satz wird zusätzlich in der Auftragsdetailansicht je Position angezeigt.

**Kontrollierter Schreibtest:** Eine reale Position mit 19 % wurde innerhalb einer SQL-Transaktion über den echten Controller-Schreibpfad auf 16 % geändert. `tblAuftragPos.intMwstSatz` enthielt danach 16. Anschließend wurde die Transaktion zurückgerollt; der Wert stand wieder auf 19 %. Es blieb keine Teständerung in CARDEA zurück.

**Regressionstest:** PHP-Syntaxprüfung und Blade-Cache waren erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Turnus- und Quartalsangaben am Auftrag – Fachabnahme Excel-Zeile 13

Am 26.09.2026 wurde die Access-Maske `Neuer Auftrag` fachlich nachgezogen. Der in `tblAuftrag.boolRechnungstool` gespeicherte Schalter wird in JANUS nun als **Turnusabrechnung (Monat/Quartal/Jahr)** bezeichnet. Zusätzlich können die vier Access-Felder `datErstesQuartal`, `datZweitesQuartal`, `datDrittesQuartal` und `datViertesQuartal` direkt im Auftrag gepflegt werden. Die Eingabe erfolgt wie im Altbestand als Tag/Monat im Format `TT.MM.`; leere Werte bleiben zulässig. In der Auftragsdetailansicht werden Turnusstatus und Quartalsangaben ebenfalls angezeigt.

**Kontrollierter Schreibtest:** Auftrag 5950 wurde innerhalb einer SQL-Transaktion testweise auf Turnusabrechnung = aktiv sowie Q1 `01.01.`, Q2 `01.04.`, Q3 `01.07.`, Q4 `01.10.` gesetzt. Alle Werte waren anschließend in `tblAuftrag` sichtbar. Nach Rollback waren die ursprünglichen Werte wiederhergestellt; insbesondere blieb der vorher vorhandene Q3-Wert `31.08.` unverändert erhalten.

**Regressionstest:** PHP-Syntaxprüfung und Blade-Cache waren erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Letztes Fakturierungsdatum – Fachabnahme Excel-Zeile 14

Am 26.09.2026 wurde die Bezeichnung des Feldes `tblAuftrag.datStorniereAb` in der Auftragsansicht sowie in `Neuer Auftrag` / `Auftrag bearbeiten` korrigiert. Die Access-Maske bezeichnet dasselbe Feld als **Letztes Fakturierungsdatum**. Die Fakturierungslogik bestätigt diese Semantik: `datStorniereAb` begrenzt den abrechenbaren Zeitraum des Auftrags und wird als obere Fakturierungsgrenze verwendet. Deshalb ist die bisherige UI-Bezeichnung **Storniert ab** fachlich missverständlich.

Die Datenbankspalte bleibt aus Kompatibilitätsgründen unverändert `datStorniereAb`; geändert wurde ausschließlich die fachliche Beschriftung im Web-Frontend. In Classic und Modern lautet die Anzeige nun **Letztes Fakturierungsdatum**.

### Preis- und Rabattdarstellung – Fachabnahme Excel-Zeilen 17, 18 und 19

Am 26.09.2026 wurde die Darstellung von Grundpreis und Rabatt an Auftragspositionen an die Access-Sicht angeglichen. `tblAuftragPos.fEndpreis` bleibt technisch der Grundpreis vor Rabatt und `fRabattInProzent` bleibt separat gespeichert. In der Auftragsansicht wird als primärer **Einzelpreis netto** jedoch der wirksame Preis nach Rabatt mit zwei Nachkommastellen, deutschem Dezimalkomma und Euro-Zeichen angezeigt. Bei vorhandenem Rabatt stehen darunter zusätzlich Grundpreis und Rabatt zusammen, z. B. `Grundpreis 19,90 € · Rabatt 25,00 %`.

In der Positionsbearbeitung stehen **Grundpreis netto (€)**, **Rabatt (%)** und **Wirksamer Einzelpreis netto** direkt zusammen. Grundpreis und Rabatt werden deutsch formatiert (`19,90`, `25,00`) und können mit Komma eingegeben werden. Vor der Validierung normalisiert der Controller deutsche Dezimalwerte wieder in das SQL-kompatible Punktformat. Der wirksame Preis wird im Browser sofort aus Grundpreis und Rabatt berechnet.

**Referenztest Position 36958 / Auftrag 5944:** CARDEA enthält `fEndpreis = 19,90` und `fRabattInProzent = 25`. Die Webansicht zeigt daraus nun **14,93 €** als wirksamen Einzelpreis netto sowie `Grundpreis 19,90 € · Rabatt 25,00 %`. Die Bearbeitungsmaske liefert `19,90` und `25,00`. Ein kontrollierter Schreibtest mit den deutschen Eingaben `19,90` und `25,00` speicherte wieder `19.9` und `25.0`; anschließend wurde die Transaktion zurückgerollt.

**Regressionstest:** Blade-Cache erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Bruttopreis an Auftragspositionen – Fachabnahme Excel-Zeile 21

Am 26.09.2026 wurde der bisher fehlende **Einzelpreis brutto** an Auftragspositionen ergänzt. In Classic und Modern zeigt die Auftragsdetailansicht nun neben dem wirksamen Einzelpreis netto eine eigene Bruttospalte. Grundlage ist der bereits rabattierte, auf zwei Nachkommastellen gerundete Nettopreis zuzüglich des an der Position gespeicherten MwSt-Satzes (`intMwstsatz`).

In der Positionsbearbeitung wurde zusätzlich ein read-only Feld **Einzelpreis brutto** direkt neben Grundpreis, Rabatt und wirksamem Nettopreis ergänzt. Die Anzeige wird im Browser bei Änderungen an Grundpreis, Rabatt oder MwSt-Satz sofort neu berechnet.

**Referenztest Position 36958 / Auftrag 5944:** Grundpreis 19,90 €, Rabatt 25,00 %, wirksamer Nettopreis 14,93 € und MwSt. 19 %. JANUS zeigt daraus **17,77 € brutto**. Die Auftragsansicht und die Positionsbearbeitung lieferten jeweils HTTP 200.

**Regressionstest:** Blade-Cache erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Angenommen von – Fachabnahme Excel-Zeilen 11 und 12

Am 27.09.2026 wurde die Übernahme des angemeldeten AD-Benutzers für neue Kunden und neue Aufträge vereinheitlicht. Aus der von `AdIdentity` bereitgestellten Identität wird das historisch verwendete Format `DOMÄNE\\Benutzer` erzeugt, z. B. `TOPSNET-ADS\\saschaw`.

**Excel-Zeile 11 / Neuer Kunde:** Das Feld `strAngenommenVon` wird beim Öffnen der Neuanlage automatisch mit dem aktuellen AD-Benutzer vorbelegt. Das Feld bleibt bewusst editierbar und der Benutzer kann den vorgeschlagenen Wert vor dem Speichern ändern.

**Excel-Zeile 12 / Neuer Auftrag:** `strAngenommenVon` wird beim Öffnen der Neuanlage automatisch angezeigt und ist read-only. Beim Speichern wird der Wert nicht aus dem Formular übernommen, sondern serverseitig erneut aus der authentifizierten AD-Identität erzeugt. Ein manipuliertes Formular kann den Bearbeiter daher nicht überschreiben.

**Webtest:** Mit `X-Remote-User: saschaw@TOPSNET-ADS.TOPS.NET` zeigten sowohl `Neuer Kunde` als auch `Neuer Auftrag` den Wert `TOPSNET-ADS\\saschaw`; beide Seiten lieferten HTTP 200.

**Manipulationstest Zeile 12:** Ein kontrollierter Auftragsschreibtest übergab absichtlich `strAngenommenVon = MANIPULIERT`. In `tblAuftrag` wurde dennoch `TOPSNET-ADS\\saschaw` gespeichert. Die äußere SQL-Transaktion wurde anschließend zurückgerollt; es blieben keine Testdaten zurück.

### Rechnungsanschrift strukturiert wie Access – Fachabnahme Excel-Zeile 7

Am 27.09.2026 wurden die Formulare zum Anlegen und Bearbeiten von Rechnungsanschriften in Classic und Modern fachlich nach der Access-Maske neu strukturiert. Die bisherige flache Zweispaltenliste wurde in drei getrennte Bereiche aufgeteilt.

**Rechnungsanschrift:** Name, Zu Händen, Straße, Ort, PLZ, USt-IdNr. und Rechnungsmail werden postalisch untereinander dargestellt.

**Bankverbindung (optional):** Kontoinhaber, Kontonummer, BLZ, Institut, BIC, IBAN und Kundenreferenz stehen gemeinsam mit Erstlastschrift und SEPA-Lastschrift in einem eigenen Bereich. Die Kundenreferenz ist damit nicht länger neben der Rechnungs-E-Mail einsortiert, sondern dort, wo sie fachlich zur Lastschrift-/Bankverbindung gehört.

**XRechnung:** XRechnung, Leitweg-ID und Lieferanten-ID bilden einen eigenen Abschnitt. Bestehende Feldnamen, Datenbankspalten und die Speicherlogik wurden nicht verändert.

**Webtest:** Die echte Rechnungsanschrift 3813 von Kunde 6434 wurde über die Bearbeitungsroute geladen; HTTP 200. Alle drei Bereiche sowie Kundenreferenz, Erstlastschrift, SEPA-Lastschrift, Leitweg-ID und Lieferanten-ID waren im gerenderten Formular vorhanden. Die Bestandsdaten, darunter IBAN `DE90370695206404890016`, wurden unverändert geladen.

**Regressionstest:** Blade-Cache erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Kundenordner auswählen – Fachabnahme Excel-Zeile 8

Am 27.09.2026 wurde die Ordnerauswahl für Kundenordner umgesetzt. Die Windows-Freigabe `\\kamino\Safe` ist auf JANUS read-only unter `/mnt/kamino-safe` eingebunden und wird in den App-Container durchgereicht. Der Auswahlbereich beginnt bei `/mnt/kamino-safe/Kunden+Interessenten` und bildet die tatsächlich vorhandene Ordnerstruktur ab. In der Kundeneinzelansicht und in `Kunde bearbeiten` steht neben dem verkleinerten Pfadfeld der Button **Auswählen**.

Der JANUS-Ordnerdialog navigiert ausschließlich innerhalb der Kundenordnerstruktur und schreibt die Auswahl bewusst im historischen Windows-Format `S:\Kunden+Interessenten\...` zurück, damit bestehende Daten und Access-Konvention kompatibel bleiben.

**Praxistest:** Host und App-Container konnten `/mnt/kamino-safe/Kunden+Interessenten` lesen. Der Dialog lieferte HTTP 200 und zeigte die echten Buchstabenordner. Unter `P` wurde `Promontoria Logistics Germany 6 B.V.` gefunden. Ein kontrollierter Schreibtest auf Kunde 6428 setzte den Pfad auf `S:\Kunden+Interessenten\P\Promontoria Logistics Germany 6 B.V.` und bestätigte den gespeicherten Wert in `topsnetdb_safe.dbo.tblKunde`; danach wurde die SQL-Transaktion zurückgerollt und der ursprüngliche Pfad wiederhergestellt.

**Regressionstest:** Blade-Cache erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Kundenordner-Pfad kopieren – Fachabnahme Excel-Zeile 9

Am 27.09.2026 wurde die ursprünglich geplante direkte Explorer-Öffnung bewusst vereinfacht. Browser können lokale bzw. gemappte Windows-Pfade nicht zuverlässig ohne zusätzlichen Client-Handler öffnen. Statt einer workstationabhängigen Zusatzinstallation steht deshalb in Kundeneinzelansicht und Kundenbearbeitung direkt neben **Auswählen** der Button **Pfad kopieren** zur Verfügung.

Der Button kopiert den hinterlegten historischen Windows-Pfad (`S:\Kunden+Interessenten\...`) über die Clipboard-API in die Zwischenablage; für Browser ohne Clipboard-API ist ein Fallback über die markierte Eingabe vorhanden. Der Benutzer kann den Pfad anschließend direkt in den Windows-Explorer einfügen. Die zuvor vorbereiteten lokalen `janusfolder`-Installer wurden wieder entfernt.

### Visitenkarte exportieren – Fachabnahme Excel-Zeile 10

Am 27.09.2026 wurde der Export von Kundendaten als **vCard 3.0 (`.vcf`)** umgesetzt. Die Dateien werden zentral unter `/mnt/visitenkarten` erzeugt und über die neue Samba-Freigabe `\\janus-smb\Visitenkarten` bereitgestellt. Die Freigabe ist für `DB-Webapp-Users` und `DB-Webapp-Rechnungstool` lesbar; Schreiben erfolgt ausschließlich durch JANUS.

Die vCard enthält vorhandene Stammdaten des Kunden: Name/Firma, Anschrift, Telefon, Fax, E-Mail, optional „Zu Händen“ sowie die tops.net-Kundennummer als Notiz. Führende und nachgestellte Leerzeichen in Altdaten werden beim Export bereinigt. Nach dem Export zeigt die Kundenseite den vollständigen UNC-Dateipfad und einen Button **Pfad kopieren**.

**Praxistest:** Kunde 6428 wurde erfolgreich nach `\\janus-smb\Visitenkarten\6428_promontoria_logistics_germany_6_bv.vcf` exportiert. Die Datei enthielt gültige vCard-Kopf-/Endzeilen, `VERSION:3.0`, `FN`, `N`, `ORG`, Anschrift, „Zu Händen“ und Kundennummer. Der zuvor vorhandene führende Tab im Firmennamen wurde durch die Exportbereinigung entfernt. Die Kundenseite lieferte HTTP 200 und zeigte den Export-Button sowie die Pfad-Kopierfunktion. `testparm` erkannte die neue Freigabe und `net ads testjoin` meldete **Join is OK**.

**Admin-Aufräumfunktion:** Die Visitenkartenfreigabe bleibt für normale Benutzer read-only. Im geschützten Adminbereich werden vorhandene `.vcf`-Dateien mit Kunde, Dateiname, Änderungsdatum und Größe aufgelistet. Einzelne Dateien können nach Sicherheitsabfrage gelöscht werden; zusätzlich gibt es eine bestätigungspflichtige Funktion **Alle löschen**. Ein künstlicher Testdatensatz `999999_janus_admin_test.vcf` wurde erfolgreich in der Adminliste angezeigt und anschließend über die Admin-Löschlogik entfernt. Die echte Test-vCard von Kunde 6428 blieb dabei bestehen. Beim erneuten Export desselben Kunden entfernt JANUS ältere vCards dieses Kunden automatisch.

**Regressionstest:** Blade-Cache erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Rechnung als bezahlt markieren – Fachabnahme Excel-Zeile 3

Am 27.09.2026 wurde die Access-Funktion zum manuellen Bezahlt-Markieren in die Rechnungs-Einzelansicht übernommen. Für offene Rechnungen stehen ein frei wählbares Bezahldatum sowie die Schnellwerte **Gestern**, **Heute** und **bei Fälligkeit** zur Verfügung. Beim Speichern setzt JANUS transaktionssicher `boolBezahlt = 1`, übernimmt das gewählte Datum in `datBezahlDatum` und setzt `fBezahlterBetrag` automatisch auf den vollständigen `fRechnungsbetrag`.

**Praxistest:** Rechnung 2026001465 / interne ID 148798 war vor dem Test offen (`boolBezahlt = 0`, kein Bezahldatum, bezahlter Betrag 0,00 €). In einer kontrollierten SQL-Transaktion wurden Bezahlt-Kennzeichen, Bezahldatum 26.09.2026 und 11,78 € bezahlter Betrag gesetzt. Danach wurde die Transaktion zurückgerollt; die Rechnung war anschließend wieder unverändert offen. Beim ersten Test fiel außerdem auf, dass CARDEA das ISO-Datum `2026-09-26` wegen der SQL-Server-Datumsinterpretation nicht zuverlässig als `datetime` annimmt. Die Schreiblogik verwendet deshalb das SQL-Server-sichere Format `YYYYMMDD`.

**UI-Test:** Die Rechnungsseite für ID 148798 lieferte HTTP 200 und zeigte **Gestern**, **Heute**, **bei Fälligkeit**, **Bezahlt?**, den automatisch vorgesehenen Betrag 11,78 € sowie **Als bezahlt markieren**. Blade-Cache und anschließend **23 Tests / 95 Assertions** liefen vollständig erfolgreich.

### Versendedatum und Fälligkeit – Fachabnahme Excel-Zeile 1

Am 27.09.2026 wurde die historische VB.NET-Logik in `Fakturierungswesen/klasseFakturierung.vb` geprüft. Das Alttool setzt bei Rechnungserzeugung ausdrücklich `datVersendeDat = Today`. Das Fälligkeitsdatum wird mit `Today + intAnzahlTage` berechnet; die Skontofristen werden ebenfalls mit `Today + intSkontoXTage` ermittelt. JANUS hatte zuvor das Fälligkeitsdatum aus dem frei wählbaren Rechnungsdatum berechnet und `datVersendeDatum` nicht gesetzt.

**Umsetzung:** Der Auftragstestlauf verwendet nun einen gemeinsamen Erzeugungs-/Versandtag in der Zeitzone `Europe/Berlin`. Fälligkeit und Skontofristen werden davon abgeleitet. Beim produktiven Insert in `tblRechnung` wird derselbe Tag in `datVersendeDatum` geschrieben. Dadurch stimmen Vorschau, Zahlungstext, Skontofristen und gespeicherte Rechnungsdaten wieder mit der bestätigten Altlogik überein.

**Datenbestand:** Von 73.823 vorhandenen Rechnungen besitzen 73.820 bereits ein Versendedatum. Die drei Datensätze ohne Versendedatum sind die im September 2026 mit JANUS erzeugten Test-/Neurechnungen 2026001463 bis 2026001465; sie wurden bei dieser Codekorrektur bewusst nicht rückwirkend verändert.

**Regressionstest:** PHP-Syntaxprüfung für `InvoiceOrderTestRunService` und `InvoiceWriteService` erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Export Rechnungslauf – Fachabnahme Excel-Zeilen 4 und 5

Am 27.09.2026 wurde der Export an das bestätigte Access-Verhalten angepasst. Das Access-Makro **„Rechnungslauf Exportieren (xlsx)“** exportiert die Abfrage `Rechnungslauf Exportieren` ohne eigene Eingabemaske; die Abfrage filtert `datRechnungsDatum` zwischen den Parametern `Startdatum` und `Enddatum`. JANUS startet den Export nun ebenfalls direkt beim Klick auf **Export Rechnungslauf**. Ohne explizite Parameter verwendet die Webapp automatisch den Zeitraum vom 01.01. des Jahres `aktuelles Jahr - 4` bis heute.

**Praxistest:** Am 27.09.2026 lieferte `/rechnungslauf` direkt HTTP 200 mit `Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` und dem Dateinamen `Rechnungslauf_2022-01-01_bis_2026-09-27.xlsx`. Die erzeugte Datei war eine gültige XLSX-Datei mit rund 947 KB.

**Datumsprüfung:** In der erzeugten Worksheet-XML wurden die Spalten **Rechnungsdatum**, **Fälligkeit**, **LS Einzug am** und **Bezahlt am** als numerische Excel-Datumswerte mit Datumsstil geschrieben. Der Stylesheet definiert dafür `dd.mm.yyyy`. Damit werden diese Werte nicht mehr als bloßer Text exportiert.

**Regressionstest:** Blade-Cache erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Lastschriften bezahlt markieren – Fachabnahme Excel-Zeile 6

Am 29.09.2026 wurde die Funktion **Lastschriften bezahlt markieren** erneut gegen die dokumentierte Access-Logik des Formulars `frmLastschriftenBezahlen` und der Abfrage `AAAmyLastschriften` geprüft. Die Soll-Logik ist: offene Rechnungen aus Aufträgen mit Zahlungsbedingung 3 oder 26, Standardzeitraum heute minus 30 Tage bis heute, Bezahldatum = Fälligkeit, `boolBezahlt` setzen und `fBezahlterBetrag` aus Rechnungsbetrag bzw. der nacheinander geprüften Skontostufen 1 → 2 → 3 bestimmen.

**Echte CARDEA-Daten:** Im Zeitraum 30.08.2026 bis 29.09.2026 waren zwei offene Lastschriften vorhanden: Rechnung `2026001462` / ID `148790` mit 740,93 € und Rechnung `2026001464` / ID `148796` mit 5,13 €. Beide verwenden Zahlungsbedingung 3 und besitzen keine Skontowerte. Die von JANUS berechnete Gesamtsumme beträgt damit **746,06 €**.

**Gefundener Fehler:** Beim ersten kontrollierten Schreibtest scheiterte das Setzen von `datBezahlDatum`, weil JANUS das Datum als ISO-Text `YYYY-MM-DD` an SQL Server übergab. Auf CARDEA führte die aktuelle Sprach-/Datumsinterpretation dabei zu SQLSTATE 22007. Die Schreiblogik wurde auf das SQL-Server-sichere Format `YYYYMMDD` korrigiert, analog zur bereits abgesicherten Einzelbuchung einer Rechnung.

**Rollback-Praxistest nach Korrektur:** Beide Rechnungen wurden innerhalb einer expliziten SQL-Transaktion mit exakt derselben Buchungslogik verarbeitet. Ergebnis innerhalb der Transaktion: **2 Datensätze**, Gesamtsumme **746,06 €**, `boolBezahlt = 1`, Bezahldatum jeweils identisch zur Fälligkeit und `fBezahlterBetrag` 740,93 € bzw. 5,13 €. Anschließend wurde die Transaktion vollständig zurückgerollt. Danach waren beide Rechnungen wieder unverändert offen, ohne Bezahldatum und mit Zahlbetrag 0,00 €.

**Regressionstest:** PHP-Syntaxprüfung erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### Historische Mahntexte und Kundensammelmahnung – Fachabnahme Excel-Zeile 26

Am 29.09.2026 wurden die aus dem Altbestand konvertierten Word-Vorlagen `Mahnung-3.docx`, `Mahnung-31.docx`, `Mahnung-32.docx`, `Mahnung-33.docx` und `Mahnung-34.docx` in `resources/templates/mahnwesen/` übernommen. Die Zuordnung ist durch den VB.NET-Altcode in `Mahnwesen/klasseMahnwesen.vb` bestätigt: Version 3 = Zahlungserinnerung, 31 = 1. Mahnung, 32 = 2. Mahnung, 33 = 3. Mahnung, 34 = Leistungsverweigerung.

**Historische Sammellogik:** Das Alttool erstellt pro Kunde ein gemeinsames Mahnschreiben und listet darin alle aktuell zu mahnenden Rechnungen mit offener Rechnungssumme, Fälligkeit, Zinsen, individueller Mahnstufe und Zahlbetrag. Die Dokumentvorlage richtet sich nach der höchsten neu fälligen Mahnstufe. Bei Stufe 1 wird zusätzlich die höchste Mahnstufe des Kunden aus den letzten sechs Monaten geprüft; war diese größer als 1, wird direkt die Vorlage der 1. Mahnung verwendet. Die historische Mahngebühr beträgt 0,00 € bei normaler Zahlungserinnerung, 5,00 € bei diesem Wiederholungstäter-Fall, 10,00 € bei Stufe 2 und 15,00 € ab Stufe 3. Verzugszinsen werden ab Stufe 2 mit 13,5 % p.a. berechnet. Die Fristen wurden auf die Altwerte 3 Tage nach Fälligkeit und danach jeweils 7 Tage bis Stufe 4 zurückgeführt.

**Umsetzung:** `DunningLetterService` befüllt die originalen DOCX-Vorlagen mit Kunden-, Datums- und Mahndaten, erzeugt die dynamische Rechnungstabelle und konvertiert das Ergebnis anschließend mit LibreOffice in PDF. Die Vorschau bleibt schreibfrei. Stufe 4/Leistungsverweigerung wurde auch in Service, Controller und Oberfläche ergänzt; ein Datum `datMahnung4Am` wird bewusst nicht geschrieben, weil dieses Feld im historischen Schema nicht existiert.

**Vorlagentest:** Alle fünf Vorlagen wurden einzeln mit Testdaten befüllt und erfolgreich in PDF konvertiert. Zusätzlich wurden zwei reale CARDEA-Fälle ohne Datenbankänderung geprüft: Kunde 5530 mit gemischten fälligen Mahnstufen erzeugte über Rechnung-ID 82974 ein 2-seitiges PDF mit 133737 Byte; Kunde 6038 mit fälliger Stufe 4 erzeugte über Rechnung-ID 86326 ein 2-seitiges Leistungsverweigerungs-PDF mit 159799 Byte.

**Regressionstest:** PHP-Syntaxprüfung und Blade-Cache waren erfolgreich; anschließend liefen **23 Tests / 95 Assertions** vollständig erfolgreich.

### AD-Dienstkonten für MIDAS und KAMINO

Am 27.09.2026 wurde die Zuordnung der serverseitigen Freigabezugriffe dokumentiert. Für MIDAS wird das AD-Dienstkonto `janus4midas`, für KAMINO das neue AD-Dienstkonto `janus4kamino` verwendet. Beide Konten befinden sich in der OU **„Dienstkonten und interne Server“**. `janus4kamino` ist Mitglied der AD-Gruppe **`Team (tops.net)`**; über diese Gruppe werden die Zugriffsrechte auf KAMINO geregelt.

### Web-End-to-End-Abnahme am 20.09.2026

Anschließend wurde der vollständige Mahnwesen-Ablauf über die echten HTTP-Routen der Laravel-Webapp geprüft. Dabei wurden `invoice.access`-Middleware, CSRF-Schutz, Controller, PDF-Vorschau, Service-Logik und SQL-Schreibpfad gemeinsam getestet.

**Geprüft:**

- Mahnwesen-Übersicht über `/fakturierung/mahnwesen`
- PDF-Vorschau für Mahnstufe 1, 2 und 3 (`HTTP 200`, `Content-Type: application/pdf`, gültiger `%PDF`-Header)
- Mahnstufe 1 über das Webformular buchen
- Mahnstufe 2 nach kontrollierter Fristsimulation buchen
- Mahnstufe 3 nach kontrollierter Fristsimulation buchen
- Rechnung als strittig markieren
- Strittig-Markierung über die Webroute wieder aufheben
- Kundensperre setzen
- Kundensperre wieder aufheben
- Abschlusskontrolle der Mahnübersicht

**Ergebnis:** Alle Webaktionen lieferten die erwarteten HTTP-Redirects und die SQL-Felder wurden korrekt geschrieben. Mahnstufe 3 wurde erfolgreich erreicht. Nach dem Test wurde Rechnung `2012002602` / interne ID `79930` vollständig auf ihren ursprünglichen Zustand zurückgesetzt; Mahnstufe, Mahndaten, Strittig-Felder und Sperrdaten sind wieder leer bzw. 0.

**Abschluss:** Die Laravel-Testsuite lief danach erneut mit **17 Tests / 71 Assertions** vollständig fehlerfrei. Die Mahnübersicht antwortete anschließend mit HTTP 200 und zeigte die Testrechnung wieder im ursprünglichen Zustand.

## 11. Rechnungsschreib-Guard

**Ziel:** Sicherstellen, dass Rechnungsschreiben vor Produktivfreigabe unmöglich ist.

**Ergebnis:** Mit `INVOICE_WRITES_ENABLED=false` wird der Schreibpfad vor SQL-Änderungen blockiert.

**Produktivfreigabe:** Nach Backup und erfolgreichem Endtest wurde Rechnungsschreiben kontrolliert freigegeben. Das Mahnwesen wurde am 19.09.2026 auf dem Testserver ebenfalls serverseitig aktiviert. Die spaltenbezogenen UPDATE-Rechte für `janus_connect` sind vergeben und die realen Mahnwesen-Schreibpfade wurden innerhalb rückgerollter Testtransaktionen erfolgreich bestätigt.

## 12. Erste kontrollierte Produktivrechnung

**Auftrag:** `5946`  
**Kunde:** `6432`  
**Rechnung:** `2026001465`  
**interne Rechnungs-ID:** `148798`  
**Accounting:** ausgeschaltet  
**Netto:** 9,90 €  
**USt.:** 1,88 €  
**Brutto:** 11,78 €

### Ergebnis der Buchung

- Rechnungsnummer korrekt reserviert
- `tblRechnung` korrekt geschrieben
- genau eine Zeile in `tblAuftragPosBerechnet`
- Fälligkeit 26.09.2026
- PDF unter `\\janus\Rechnungen\2026\2026001465.pdf`
- ZUGFeRD erzeugt

### Gefundener Fehler: PLZ und Ort vertauscht

Im erzeugten PDF stand:

`Erpel 53579`

statt:

`53579 Erpel`

### Fehleranalyse

Die PDF-Logik hatte PLZ und Ort nicht vertauscht. Die Stammdaten selbst waren in beiden Quellen falsch:

- `topsnetdb_safe.dbo.tblKunde`
- `accountings.dbo.tblRechnungsanschrift`

Gespeichert war:

- `strPLZ = Erpel`
- `strOrt = 53579`

Eine Bestandsprüfung fand insgesamt acht Rechnungsanschriften mit demselben Verdachtsmuster.

### Sofortmaßnahme

`INVOICE_WRITES_ENABLED` wurde unmittelbar wieder auf `false` gesetzt. Dadurch konnte keine weitere Rechnung erzeugt werden.

### Rollback-Prüfung

Ein gezielter DELETE-Rollback wurde innerhalb einer SQL-Transaktion versucht. Der Benutzer `janus_connect` besitzt bewusst keine DELETE-Berechtigung auf `tblAuftragPosBerechnet`.

**Ergebnis:** SQL Server verweigerte den DELETE. Die gesamte Rollback-Transaktion wurde automatisch vollständig zurückgerollt. Rechnung, Positionszeile und Nummernkreis blieben unverändert und konsistent.

**Entscheidung:** Die Sicherheitsrechte wurden nicht aufgeweicht.

### Korrektur

Für Kunde `6432` wurden Kundenstamm und Rechnungsanschrift auf:

- PLZ `53579`
- Ort `Erpel`

korrigiert.

Die bestehende Rechnung wurde anschließend mit **derselben Rechnungsnummer 2026001465** aus dem bereits gebuchten historischen September-Zustand neu gerendert. Es wurde keine zweite Rechnung erzeugt.

Der fehlerhafte Originalbeleg wurde außerhalb der Rechnungsfreigabe als Rollback-Nachweis archiviert.

### Nachkontrolle

- PDF enthält `53579 Erpel`
- alter Text `Erpel 53579` nicht mehr vorhanden
- gespeicherte Positionszeile = historische Neuberechnung
- Position 36984
- Berechnungstag 01.09.2026
- Netto 9,90 €
- Steuer 1,88 €
- Brutto 11,78 €
- ZUGFeRD XSD gültig
- EN16931 gültig
- PDF/A-3u gültig
- veraPDF 1.30.2 ohne Fehler

### Dauerhafte Schutzmaßnahme

Eine neue zentrale Rechnungsanschrift-Plausibilitätsprüfung blockiert einen Auftrag, wenn:

- `strPLZ` Text enthält und
- `strOrt` ausschließlich numerisch ist.

Die Regel läuft:

- im Auftragstestlauf,
- damit unmittelbar vor produktivem Schreiben,
- zusätzlich in der täglichen Kunden-/Rechnungsanschrift-Konsistenzprüfung.

Bei Einführung blieben zwei aktive Rechnungstool-Aufträge mit diesem Muster:

- Auftrag `5602`, Kunde `6342`: Bonn / 53177
- Auftrag `5926`, Kunde `6426`: Meckenheim / 53340

Diese Datensätze werden nicht automatisch verändert.

## 13. Dokumentations-PDF-Test

**Ziel:** Alle Dokumentationen druckbar und als PDF exportierbar machen.

**Geprüft:**

- Benutzerhandbuch
- Rechnungstool-Handbuch
- Technische Dokumentation
- SQL-Statement-Wiki

**Ergebnis:** PDF-Erzeugung erfolgreich. Automatisierter Test prüft HTTP-Status, MIME-Type und PDF-Header.

## 14. Automatisierte Testsuite

Nach Einführung der Adressprüfung:

**17 Tests / 71 Assertions bestanden.**

Abgedeckt sind unter anderem:

- Dokumentations-PDFs
- Mahnlogik
- Rechnungsschreib-Guard
- Dokumentbearbeitung
- E-Rechnung
- Word-Vorlage
- PLZ-/Ort-Plausibilitätsprüfung

## 15. Offene bzw. bewusst getrennte Punkte

- XRechnung + Lastschrift: **abgeschlossen am 20.09.2026**; Mandatsreferenz wird entsprechend Alttool aus der Kundennummer gebildet, Gläubiger-ID zentral konfiguriert, realer KoSIT-Test erfolgreich
- 0-%-USt.-E-Rechnung: **abgeschlossen am 20.09.2026**; explizite Steuerhinweise aus dem bestehenden Positionstext werden EN16931-konform abgebildet, unbekannte 0-%-Fälle bleiben blockiert
- negative E-Rechnungspositionen/Rabatte: **abgeschlossen am 20.09.2026**; Rabatte als EN16931-Allowance, reine negative Storno-/Teilstorno-Dokumente als Credit Note Typ 381; gemischte positive/negative Credit-Note-Fälle bleiben bewusst blockiert
- kontrollierte Produktivfreigabe Mahnwesen: **abgeschlossen am 20.09.2026**; Web-End-to-End mit Mahnstufen 1-3, Strittig und Kundensperre erfolgreich
- PLZ/Ort-Prüffälle **abgeschlossen am 20.09.2026**: Auftrag 5602/Kunde 6342 und Auftrag 5926/Kunde 6426 korrigiert und erneut erfolgreich durch den Rechnungstestlauf geprüft
- Compatibility-Level-Upgrade abgeschlossen: `accountings`, `domains` und `topsnetdb_safe` laufen auf Level 150; weitere fachliche Regressionstests erfolgen im normalen Abnahmeverlauf

### Korrektur vertauschter PLZ-/Ort-Stammdaten am 20.09.2026

Die zwei verbliebenen aktiven Plausibilitätsfälle wurden direkt gegen Kundenstamm und Rechnungsanschrift geprüft.

- Auftrag `5602`, Kunde `6342`, Rechnungsanschrift `3597`: In Kundenstamm und Rechnungsanschrift standen `strPLZ=Bonn` und `strOrt=53177`. Beide Quellen wurden auf `53177 / Bonn` korrigiert.
- Auftrag `5926`, Kunde `6426`, Rechnungsanschrift `3795`: Der Kundenstamm enthielt bereits die korrekte Hauptadresse `53113 / Bonn`. Nur die abweichende Rechnungsanschrift war vertauscht und wurde von `Meckenheim / 53340` auf `53340 / Meckenheim` korrigiert. Der Kundenstamm wurde bewusst nicht verändert.

Anschließend liefen beide Aufträge im Rechnungstestlauf wieder mit `status=ready`, ohne Plausibilitätsfehler.

### Sicherheitsvorgabe und Test Rechnungs-E-Mail-Versand

Am 20.09.2026 wurde der Rechnungsversand als eigener `InvoiceMailService` umgesetzt. Im Testbetrieb dürfen Rechnungs-E-Mails ausschließlich an `sw@tops.net` gesendet werden. Die in der Rechnungsanschrift gespeicherte Kunden-E-Mail bleibt Anzeige-/Plausibilitätsinformation und wird nur als `intended_recipient` protokolliert.

Dafür sind `INVOICE_MAIL_FORCE_RECIPIENT=sw@tops.net` und `INVOICE_MAIL_EXTERNAL_DELIVERY_ENABLED=false` zentral in der Serverkonfiguration hinterlegt. Solange externer Versand deaktiviert ist, verweigert der Service den Versand ohne konfigurierten internen Empfänger und verwendet niemals die Kundenadresse als SMTP-Ziel.

**Realer Versandtest:** Rechnung `2026001465` / Auftrag `5946` wurde mit PDF-Anhang über `smtp.primary` versendet. Die eigentlich hinterlegte Kundenadresse lautet `umarme@languages-live.de`; tatsächlicher SMTP-Empfänger war ausschließlich `sw@tops.net`. Der Versand wurde mit Rechnungsnummer, Auftrag, tatsächlichem Empfänger, ursprünglicher Kundenadresse, Force-Recipient und angehängtem Dokument im Laravel-Log protokolliert. Kein externer Versand fand statt.

### Kundenverwaltung: Fehler beim Öffnen eines Kunden

Am 21.09.2026 trat beim Aufruf von `/kunden/4849` ein HTTP-500-Fehler auf. Ursache war ein fehlendes `SELECT`-Recht für `janus_connect` auf `topsnetdb_safe.dbo.tblBranchen`; `tblKundenBranchen` war bereits lesbar.

`KundeController@show` wurde abgesichert: Schlägt der Branchen-Lookup wegen einer SQL-Berechtigung fehl, wird die Kundenseite weiterhin ausgeliefert und vorhandene Branchencodes werden notfalls ohne Bezeichnung angezeigt. `/kunden/4849` liefert danach wieder HTTP 200. Kunde 4849 hat aktuell keine Branchenzuordnung.

Das zunächst fehlende Leserecht auf `tblBranchen` wurde anschließend vergeben. Mit der späteren Aufnahme von `janus_connect` in `db_datareader` auf `topsnetdb_safe` ist der Lookup nun vollständig und dauerhaft abgedeckt.

### Voller Schreibzugriff auf CARDEA-Testdatenbanken / Neuer Auftrag

Am 23.09.2026 wurde `janus_connect` auf den drei CARDEA-Testdatenbanken `accountings`, `domains` und `topsnetdb_safe` den Rollen `db_datareader` und `db_datawriter` hinzugefügt sowie `EXECUTE` auf Datenbankebene gewährt. MIDAS wurde nicht verändert und bleibt über das Profil `storage.midas` im Modus `read-only` eingebunden.

Der Webapp-Einstieg `Neuer Auftrag` wurde zusätzlich direkt in der klassischen und modernen Kundenansicht sowie in der Auftragsdetailansicht sichtbar gemacht. Am 23.09.2026 wurde der Ablauf an das alte Access-Frontend angenähert: `Neuer Auftrag` öffnet nun zunächst eine freie Kundenauswahl mit Suche nach Kundennummer, Name, PLZ oder Ort. Nach Auswahl öffnet sich die leere Auftragsmaske für den gewählten Kunden. Der direkte Schnellweg bleibt separat als `Neuer Auftrag für diesen Kunden` erhalten. Der Ablauf wurde mit Kunde `6434` vollständig per HTTP 200 geprüft.

**Kontrollierter Schreibtest:** Für Kunde `6434` mit Rechnungsanschrift `3813` wurde temporär Auftrag `5958` mit dem Text `WEBAPP SCHREIBTEST - DARF GELÖSCHT WERDEN` erzeugt. Anschließend wurde die Beschreibung geändert und der Auftrag wieder gelöscht. Abschlusskontrolle: `exists_after_delete=false`; es blieb kein Testauftrag zurück.

Beim ersten Insert-Versuch trat wegen der SQL-Server-Datumssprache ein Konvertierungsfehler bei `YYYY-MM-DD` auf; dabei wurde kein Datensatz angelegt. `AuftragController` normalisiert Auftrags- und Positionsdaten deshalb nun vor dem Schreiben auf das sprachneutrale Format `YYYYMMDD`.

## 16. Breiter fachlicher PostgreSQL-Smoke-Test nach Cutover

Am 09.10.2026 wurde nach der produktiven Umschaltung auf PostgreSQL ein breiter fachlicher Smoke-Test über Classic- und Modern-Frontend durchgeführt. Geprüft wurden die zentralen Lese-, Such-, Formular-, Export- und ausgewählte reversible Schreibpfade. Alle drei logischen Fachdatenbank-Verbindungen liefen dabei auf PostgreSQL.

### Abgedeckte Bereiche

Erfolgreich per HTTP bzw. Funktionsaufruf geprüft wurden unter anderem Hauptmenü, Kunden- und Auftragsverwaltung, Ansprechpartner-/Rechnungsanschriften-Formulare, Auftragspositionen, Anbindungen, Produkte, Netze, Ports, Staffelgruppen, Linear-/Bereichs-/Bandbreitenstaffeln, Zeittarife, Dialins, SMS-Zugänge, Domains und DNS-Einträge, Domain-Zuordnung, Domainkonditionen, DATEV-Seiten, Fakturierung, Rechnungen, offene Rechnungen, Lastschriften, Mahnwesen, Fremdaccounting, IPv4-Reverse, Wiedervorlagen, Accounting-Berichte und Branchen-Auswertung. Der komplette Satz statischer Kernrouten lief nach den Korrekturen ohne HTTP-500-Fehler; repräsentative dynamische Detail-/Edit-Routen wurden ebenfalls geprüft. Das Modern-Frontend wurde mit eigener Session zusätzlich für Hauptmenü, Kunden, Aufträge, Fakturierung, Mahnwesen, Domains, Produkte, DATEV, Netze und Rechnungen getestet.

Die Rechnungsvorschau für Auftrag `5540` wurde vollständig auf PostgreSQL erzeugt und lieferte ein PDF mit HTTP 200. Der ZUGFeRD-Test für denselben historischen Zeitraum wurde fachlich mit HTTP 422 abgewiesen, weil der Auftrag für diesen Zeitraum keine abrechenbare Position mehr enthielt; dies war eine erwartete Fachvalidierung und kein PostgreSQL-Fehler. Rechnungslauf- und Branchen-Export wurden als echte XLSX-Dateien mit korrektem MIME-Type erzeugt (Rechnungslauf ca. 985 KB, Branchenexport ca. 3,7 KB).

### Im Smoke-Test gefundene und behobene PostgreSQL-Kompatibilitätsfehler

1. **DNS-Einträge:** rohe SQL-Ausdrücke referenzierten gemischt geschriebene Spalten unquoted. Die CASE-/ORDER-Ausdrücke verwenden nun die aktive Laravel-Query-Grammar.
2. **Domain → Kunde:** `MAX(p.datErstelltAm)` war unquoted. Der Ausdruck wird nun treiberspezifisch gequotet.
3. **Produkte:** `tblAbrechnungsArt` wich in der Groß-/Kleinschreibung vom tatsächlichen Kompatibilitätsobjekt `tblAbrechnungsart` ab. Unter SQL Server war das unkritisch, PostgreSQL ist hier strikt.
4. **Wiedervorlagen:** `CAST(... AS nvarchar(max))` ist SQL-Server-spezifisch. Unter PostgreSQL wird jetzt auf `text` gecastet.
5. **SMS-Zugänge:** Passwort-Statusprüfung enthielt unquoted Spalten in `selectRaw()`; sie verwendet nun die aktive Query-Grammar.
6. **Anbindungen-Suchfilter:** dynamische `CAST(alias.Spalte AS VARCHAR)`-Ausdrücke waren unquoted und schlugen bei normalen sowie technischen Filtern fehl. Die Spalten werden nun über die Query-Grammar gequotet. Beide Filtervarianten liefern wieder HTTP 200.
7. **Neuanlagen mit rowguid:** verbliebene `DB::raw('NEWID()')`-Aufrufe in Produkt-, Staffel-, Netz-, Port-, Tarif- und Dialin-Controllern wurden durch anwendungsseitig erzeugte UUIDs mit `Str::uuid()` ersetzt. Damit funktionieren dieselben Schreibpfade auf PostgreSQL und SQL Server. Ein echter transaktionaler Insert über die logische PostgreSQL-Verbindung wurde mit `tblProdukt` erfolgreich geprüft; der Datensatz war innerhalb der Transaktion sichtbar und nach Rollback vollständig verschwunden.

Nach den Korrekturen wurden sämtliche zuvor fehlerhaften Seiten erneut erfolgreich aufgerufen. Die vollständige Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**; `git diff --check` für die geänderten Dateien ist sauber.

## 17. JANUS-Backup auf ALDERAAN

Am 09.10.2026 wurde der PostgreSQL-/Webapp-Backupbereich im Admin umgesetzt. Ziel ist standardmäßig `//alderaan/Backup_Janus` mit `DB` und `Webapp`. Ziel, Unterordner, Aktivierung, Uhrzeit, Wochentage und Aufbewahrungsdauer sind getrennt konfigurierbar.

Die ursprüngliche DB-Backup-Implementierung wurde anschließend korrigiert: PostgreSQL-Dumps sollen nicht auf `janus` zwischengespeichert werden. Der neue Pfad ist **janus-db → ALDERAAN direkt**. JANUS startet dafür nur einen eingeschränkten SSH-Remotejob. Auf `janus-db` erzeugt der lokale PostgreSQL-Server die Dumps und schreibt sie über CIFS unmittelbar in den konfigurierten DB-Unterordner. Dafür wurde auf `janus` ein separater Backup-Schlüssel erzeugt und ein Installer `scripts/install-janus-db-backup.sh` vorbereitet, der auf `janus-db` den dedizierten Forced-Command-Benutzer `janus-backup`, Dispatcher, sudo-Regel und Backup-Skript einrichtet. Der bestehende Refresh-Zugang bleibt unverändert.

Korrektur zum bisherigen Test: Der 808.208-Byte-Dump von `domains` war nur ein lokaler `pg_dump`-Verbindungstest im JANUS-App-Container und wurde anschließend gelöscht. Er wurde nicht nach ALDERAAN übertragen. Der DB-Unterordner auf ALDERAAN war deshalb weiterhin leer. Der Webapp-End-to-End-Lauf dagegen wurde real übertragen; Lauf `#2` endete mit `completed`, 100 % und 102.425.816 Byte. Auf ALDERAAN liegt `Webapp/JANUS_Webapp_20261009_225527.tar.gz`.

Der Admin zeigt Laufstatus, Phase und einen regelmäßig aktualisierten Fortschrittsbalken. Der DB-Fortschritt wird direkt vom Remotejob auf `janus-db` gemeldet; innerhalb eines `pg_dump` ist der Prozentwert größenbasiert angenähert, abgeschlossene Phasen und Endstatus sind exakt. Der Scheduler arbeitet in `Europe/Berlin`.

Nach Installation des vorbereiteten Backupzugangs auf `janus-db` wurde der direkte SMB-Zieltest erfolgreich ausgeführt. `janus-db` konnte `//alderaan/Backup_Janus/DB` einbinden und dort eine Testdatei schreiben, prüfen und wieder löschen. Der Remotejob antwortete mit `RESULT|OK|SMB-Ziel auf janus-db ist schreibbar.` Damit ist der direkte Transportweg **janus-db → ALDERAAN** praktisch bestätigt. Ein vollständiger Lauf der drei PostgreSQL-Dumps wurde bei diesem Test noch nicht ausgeführt. Automatische Backups bleiben zunächst deaktiviert, bis der gewünschte Zeitplan aktiviert wurde. Die bisherigen CARDEA-Sicherungen bleiben separat als Legacy-SQL-Server-Backups erhalten.

## 19. Rechnungsdatum-Anzeige nach PostgreSQL-Cutover

Am 13.10.2026 wurde die Rückmeldung zur Rechnung **2026001624** untersucht. Der Vergleich der Rohdaten zeigt, dass die übernommenen Rechnungs-, Versand- und Fälligkeitsdaten selbst nicht verschoben waren:

- SQL Server/CARDEA: Rechnungsdatum 01.10.2026, Versanddatum 01.10.2026, Fälligkeit 08.10.2026.
- PostgreSQL: Rechnungsdatum 01.10.2026, Versanddatum 01.10.2026, Fälligkeit 08.10.2026.
- PostgreSQL zusätzlich nach produktiver Lastschrift-Aktion: Bezahlt 08.10.2026, Betrag 654,50 EUR, bezahlt=true.

Die sichtbare Abweichung um genau einen Tag entstand in der **Darstellung**, nicht in den gespeicherten Daten. pgloader hat historische SQL-Server-Datetime-Werte als PostgreSQL-`timestamptz` übernommen, z. B. `2026-10-08 00:00:00+02`. Mehrere Blade-Views formatierten diese Werte noch mit PHP `date(..., strtotime(...))`. PHP läuft in JANUS mit UTC; dadurch wurde `00:00 +02` zu `22:00 UTC` des Vortages und als **07.10.2026** angezeigt. Derselbe Fehler machte aus 01.10.2026 sichtbar 30.09.2026.

Die Lastschrift-Funktion selbst verwendet bereits `LegacyDbDate::parse()` und hat bei Rechnung 2026001624 korrekt `datBezahlDatum = 08.10.2026` geschrieben. Der Fehler lag daher nicht in der Aktion `LS auf bezahlt setzen`.

Korrigiert wurden die rechnungsrelevanten Classic- und Modern-Views für Rechnungsübersicht, Rechnungsdetail, offene Rechnungen, Mahnwesen, DATEV-Rechnungen und Lastschriften. Historische Daten werden dort nun über `App\Support\LegacyDbDate::parse()` formatiert, das die ursprüngliche SQL-Server-Wall-Clock-Zeit bewahrt. Auch der Button **bei Fälligkeit** im manuellen Bezahlt-Dialog verwendet nun diese Logik, damit aus einer angezeigten Verschiebung keine echte falsche Zahlung entstehen kann.

Direktprüfung nach der Korrektur für Rechnung 2026001624: Die gerenderte JANUS-Seite enthält nur noch **01.10.2026** für Rechnungs-/Versanddatum und **08.10.2026** für Fälligkeit/Bezahldatum; 30.09.2026 bzw. 07.10.2026 erscheinen nicht mehr. Die Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**.

## 20. Rechnungsstatus bezahlt/offen wie im Access-Frontend

Am 13.10.2026 wurde die Access-Parität für den Zahlungsstatus ergänzt. Bereits bezahlte Rechnungen können in JANUS nun wieder bewusst auf **offen** gesetzt werden. Die Oberfläche verwendet dafür absichtlich keinen beiläufigen Checkbox-Klick, sondern einen klar beschrifteten Button **Wieder auf offen setzen** mit Bestätigungsdialog.

Beim Zurücksetzen werden genau diese drei Felder konsistent geändert:

- `boolBezahlt = 0`
- `datBezahlDatum = NULL`
- `fBezahlterBetrag = 0`

Mahn-, Rechnungs-, Versand-, Skonto- und sonstige Rechnungsdaten bleiben unverändert. Die Aktion wird mit Rechnungs-ID, Rechnungsnummer, vorherigem Bezahldatum, vorherigem bezahlten Betrag und dem erkannten AD-Benutzer im Anwendungslog protokolliert. Für den Rückweg existiert ein eigener POST-Endpunkt `/rechnungen/{rechnung}/offen`; die bestehende Aktion zum Markieren als bezahlt bleibt getrennt.

Der Server schützt beide Richtungen gegen widersprüchliche Zustände: Eine bereits offene Rechnung wird beim erneuten Offen-Setzen nicht verändert, eine bereits bezahlte Rechnung wird beim erneuten Bezahlt-Setzen ebenfalls nicht verändert.

Reversibler Datenbanktest mit Rechnung **2026001624 / intID 149114**: Vorher `boolBezahlt=1`, `datBezahlDatum=08.10.2026`, `fBezahlterBetrag=654,50`. Innerhalb einer Transaktion wurde der neue Offen-Zustand erfolgreich mit `0 / NULL / 0,00` geschrieben. Nach Rollback standen wieder exakt die ursprünglichen Werte. Es entstand keine dauerhafte Teständerung.

Die Rechnungsdetailseite zeigt bei bezahlten Rechnungen Bezahldatum, bezahlten Betrag und den neuen Rücksetz-Button. Der Button ist für Rechnung 2026001624 im gerenderten JANUS-Frontend sichtbar. Beide Routen `rechnungen.mark-paid` und `rechnungen.mark-unpaid` sind registriert.

## 21. Domain-Anbindung auf neue Konditionsposition umhängen

Am 09.11.2026 wurde die Pflege bestehender Domain-Accounting-Anbindungen erweitert. In der klassischen und modernen Anbindungsmaske ist die **ID der Auftragsposition** bei bestehenden Anbindungen nun editierbar. Damit kann eine Domain-Anbindung auf eine neu angelegte Domain-Konditionsposition umgestellt werden, ohne die technische Domain-Anbindung neu anzulegen.

Beim Speichern gelten zusätzliche Schutzprüfungen:

- die neue Auftragsposition muss existieren,
- sie muss zum selben Kunden wie die bisherige Anbindung gehören,
- bei Domain-Accounting (Typ 6) muss die neue Position `intStaffelTyp = 5` besitzen,
- die ID des Auftrags bleibt abgeleitet/read-only und wird nicht separat editiert.

Historische technische Referenzen werden beim reinen Wechsel der Auftragsposition nicht erneut validiert, solange Accounting-Art und Anbindungsreferenz unverändert bleiben. Das ist für Altbestände erforderlich, deren technische Referenz im aktuellen PostgreSQL-Kompatibilitätsbestand nicht mehr vorhanden ist. Wird Accounting-Art oder Anbindungsreferenz geändert, bleibt die bisherige Referenzprüfung aktiv.

Konkreter Testfall: Anbindung **13074** (`trans-zert.info`) war mit Auftragsposition **29154** verknüpft. Für denselben Kunden 6072 existiert die neue Domain-Konditionsposition **37027** im Auftrag 5016 mit Beschreibung **“.com/.net Domain in jährlicher Abrechnung (ab 2026)”** und Staffeltyp 5. Der Controller wurde innerhalb einer expliziten Datenbanktransaktion mit dem Wechsel `29154 → 37027` aufgerufen. Innerhalb der Transaktion war `tblAnbindungen.intAuftragsPos = 37027`; nach Rollback stand wieder exakt `29154`. Es entstand keine dauerhafte Teständerung.

Die klassische Ansicht rendert für Anbindung 13074 nun ein editierbares Feld `intAuftragsPos` mit dem aktuellen Wert 29154 und einem Hinweis auf die Domain-Konditionsprüfung. PHP-/Blade-Kompilierung ist erfolgreich; die vollständige Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**.


## 23. Break-Glass-Zugang für Kerberos/SPNEGO

**Ziel:** Bei einem erneuten SPN-/Keytab-/SPNEGO-Problem muss die SSO-Reparatur möglich bleiben, obwohl Nginx den normalen Zugriff bereits vor Laravel mit HTTP 401/403 blockiert.

**Umsetzung:**
- separater Pfad `/notfall-admin`, nur dieser Pfad wird von Caddy direkt an Laravel auf `127.0.0.1:8080` geleitet
- alle normalen Pfade bleiben unverändert hinter Nginx/SPNEGO auf `127.0.0.1:8081`
- eigener lokaler Benutzer `janus-recovery`; Passwort nur als Hash in `/srv/dbapp/secrets/recovery-admin.json`, nicht im Repository
- Kennwortvergabe ausschließlich lokal und verdeckt über `/srv/dbapp/ops/set-recovery-password`; mindestens 16 Zeichen, Login bis zur ersten Vergabe deaktiviert
- das zugehörige Klartext-Kennwort wird ausschließlich in **Passwordstate** hinterlegt bzw. dort referenziert; keine Ablage in JANUS-Dokumentation, Repository, `.env` oder sonstigen Projektdateien
- Recovery-Pfad wird von Caddy nur aus privaten RFC1918-Netzen bzw. localhost angenommen
- Recovery-Sitzung 15 Minuten, Login-Fehlversuche begrenzt und protokolliert
- Recovery-Oberfläche enthält ausschließlich SSO-/Kerberos-Diagnose und Reparatur, keine Fachdaten oder normalen Adminfunktionen
- hostseitiger `janus-recovery-helper.service` über stabilen Unix-Socket unter `/srv/dbapp/run/janus-recovery/helper.sock`, im App-Container nach `/run/janus-recovery/helper.sock` gemountet; keine frei wählbaren Shell-Befehle
- verfügbare Aktionen: Status prüfen, HTTP-Keytab synchronisieren, Nginx-Konfiguration prüfen/Reload, SSSD-/JANUS-Gruppenauflösung eines Benutzers testen

**Bestätigte Prüfungen am 23.11.2026:**
- `/notfall-admin/login` liefert ohne Kerberos HTTP 200
- `/notfall-admin` ohne lokalen Login liefert HTTP 302 auf die Recovery-Anmeldung
- normaler Pfad `/` bleibt ohne Kerberos bei HTTP 401
- Recovery-Helper meldet Maschinen-Keytab KVNO 4 und Nginx-Keytab KVNO 4
- Nginx, SSSD, AD-Gruppen-Helper und Keytab-Sync-Timer melden aktiv
- Recovery-Keytab-Sync erfolgreich; bei bereits gleichem Stand erfolgt keine Änderung
- Nginx-Konfiguration erfolgreich geprüft und Reload über den Helper erfolgreich ausgeführt
- Recovery-Helper neu gestartet, ohne den App-Container neu zu erstellen; der Unix-Socket blieb aus Laravel weiterhin erreichbar
- automatisierte Recovery-Tests: 5 Tests, 11 Assertions, vollständig erfolgreich
- vollständige Laravel-Testsuite nach Integration: **31 Tests / 116 Assertions erfolgreich**

## 24. Abgleich Rechnungstool 8.2.0.9 gegen migrierten JANUS-Stand

Am 23.11.2026 wurde der bisherige Migrationsquellstand `/home/saschaw/rt` mit der neueren Version unter `/home/saschaw/rechnungstool` verglichen. Der alte Stand liegt auf Git-Commit `4b16aba`, die neue Version auf `e73d3f1` (**8.2.0.9**) und enthält zusätzlich drei lokale Änderungen in `classWordOperationen.vb`, `klasseFakturierung.vb` und `frmAuftraege.vb`.

**In JANUS übernommen:**
- Rechnungs-E-Mail als HTML in **10 pt Segoe UI**, entsprechend der aktuellen Outlook-Fassung.
- Betreff und Nachrichtentext an die neue Desktop-Fassung angenähert; der interne Testversand-Hinweis von JANUS bleibt zusätzlich erhalten.
- Zahlungszeile unterscheidet Nullrechnung, Lastschrift und Überweisung. Für Nullrechnungen wird nun auch im Rechnungsdokument exakt der neue Text **„Nullrechnungen werden in der Regel nur zu Ihrer Information erstellt.“** verwendet.
- `txtEmpfName` normalisiert CRLF/CR, entfernt Tabulatoren und reduziert doppelte Leerzeilen; `Zu Händen` wird als eigene, bereinigte Zeile angefügt.
- Neue Abrechnungsart **Sonderfälle**: Sobald mindestens eines der vier Quartalsfelder gesetzt ist, erscheint der Auftrag ausschließlich dort. Nachträglich, Voraus und Domains enthalten nur Aufträge ohne Quartals-Sonderdaten.
- Standard-Rechnungsdatum ist entsprechend der aktuellen Desktop-Version **heute**; Von/Bis bleiben standardmäßig der letzte vollständig abgeschlossene Monat.
- Noch nie abgerechnete Aufträge bleiben enthalten; diese Verbesserung war in JANUS bereits über die bestehende Latest-Invoice-Abfrage umgesetzt.

**Bewusst nicht übernommen:**
- Die Desktop-XRechnung ist teilweise auf konkrete Kundennummern (`4841`, `4882`, lokal zusätzlich `5870`) verdrahtet. JANUS bleibt allgemeiner und steuert XRechnung über `tblRechnungsanschrift.boolXRechnung` plus Leitweg-ID. Dadurch benötigt Kunde 5870 keinen Code-Sonderfall.
- Der im Desktop-Code vorhandene feste PDF-Testexport nach `Tests - Niemals verwenden\\2024\\Rechnungen\\Papier\\001-test.pdf` ist ein Debug-/Testartefakt und wurde nicht portiert.
- Das umfangreiche interne Refactoring von `rsltEmpfaenger.GetColumnString(...)` auf `Rechnungsanschrift`-/`Kunde`-Objekte wird nicht 1:1 nachgebaut, weil JANUS diese Felder bereits strukturiert über Datenbankobjekte/Services liest.

**Tests:**
- neue Paritätstests `InvoiceLegacyUpdateParityTest`: **4 Tests / 8 Assertions erfolgreich**,
- vollständige Laravel-Suite nach Übernahme: **35 Tests / 124 Assertions erfolgreich**,
- PHP-Syntaxprüfung der geänderten Services und des Fakturierungscontrollers erfolgreich.

## 25. Pflege dieses Protokolls

Dieses Dokument wird bei weiteren Abnahme-, Fehler- und Produktivtests fortgeschrieben. Ein Test gilt erst dann als abgeschlossen, wenn Ergebnis, gefundene Auffälligkeiten und gegebenenfalls die daraus entstandene Schutzmaßnahme dokumentiert sind.

## 25. DATEV-Kurzbericht und Rechnungstool-Bedienung (24.11.2026)

Die DATEV-Auswertung **Kontierungsübersicht nach Rechnungen (kurz)** wurde an den historischen Kurzbericht angeglichen. Je Rechnung werden identische DATEV-Produktkonten zusammengefasst und mit der Anzahl der enthaltenen Posten angezeigt. Nach jeder Rechnung steht eine Rechnungssumme; am Ende des gewählten Zeitraums eine Gesamtsumme. Der Vergleich für August 2026 ergab im Altbericht und in JANUS jeweils **47.371,04 EUR**.

Für die Kurzansicht wurde zusätzlich ein PDF-Export umgesetzt. Der August-Lauf wurde erfolgreich als echtes PDF erzeugt. Wegen des Speicherbedarfs langer DomPDF-Tabellen erhält nur dieser Export ein PHP-Speicherlimit von 512 MB. Der Download-Link trägt `download` und `data-db-inline="1"`, damit der JANUS-Fenstermanager keinen leeren internen Arbeitsdialog öffnet, sondern der Browser den PDF-Download direkt ausführt.

Im Classic-Rechnungstool wurde die Schnellwahl **Letzter Monat** korrigiert. Sie setzt **Beginn des Rechnungslaufs** auf den 1. des Vormonats, **Ende des Rechnungslaufs** auf dessen letzten Kalendertag und **Datum des Rechnungslaufs** ebenfalls auf den letzten Kalendertag des Vormonats. Die Datumsformatierung erfolgt lokal und nicht mehr über `Date.toISOString()`, um UTC-bedingte Tagesverschiebungen auszuschließen. In der modernen Rechnungstool-Ansicht wurde zusätzlich der direkte Link **Zur klassischen Ansicht** ergänzt.

Die klassische Auftragsliste wurde anschließend als laufbezogene Arbeitsliste nachgebildet. Für jede erzeugte Liste werden die Abrechnungs-Haken ausschließlich in der Session gehalten. Einzelne Aufträge können manuell abgewählt werden; **Nächsten abrechnen** öffnet den ersten weiterhin markierten Auftrag. Die Classic-Ansicht verwendet dafür dieselbe Berechnungs- und Dokumentlogik wie Modern und bietet die vorhandene Textbearbeitung vor der PDF-Erzeugung sowie die PDF-Vorschau an. Nach erfolgreicher produktiver Rechnungserzeugung wird der Auftrag automatisch aus dem aktuellen Lauf entfernt. Danach erscheint eine eigene Versandfrage mit **Ja, E-Mail mit Rechnung versenden** bzw. **Nein, ohne E-Mail zum Rechnungslauf zurück**. Der Versand verwendet den bestehenden `InvoiceMailService` und die bereits erzeugte PDF-Datei. Ein realer GET-Test der Classic-Liste für Sonderfälle im Oktober 2026 lieferte HTTP 200 mit 23 Treffern; die Auswahl eines realen Auftrags sowie die Versanddialog-Seite einer bestehenden Rechnung lief ebenfalls mit HTTP 200.

## 26. Fachabnahme Excel-Zeilen 38–54 (30.11.2026)

Die Rückmeldungen ab Excel-Zeile 38 wurden nach dem aktuellen Live-Refresh CARDEA → janus-db erneut gegen den PostgreSQL-Produktionsstand geprüft.

- **Zeile 38 / 42 / 45 – Nullrechnung vs. leere Domainposition:** Auftrag 5800 wurde als Referenzfall verwendet. Eine echte 0-EUR-Position (dokinora.de) bleibt fakturierbar; eine Domainposition ohne im Monat fällige Domain wird nicht mehr als künstliche 0-EUR-Zeile in die Rechnung aufgenommen. Test: Status ready, genau eine Dokumentzeile, Brutto 0,00 EUR.
- **Zeile 39 – Nachberechnung trotz letzter Rechnung 30.09.2026:** Im aktuellen Bestand existiert genau ein passender Auftrag (#3272); dieser ist für November 2026 korrekt fakturierbar. Die alte Meldung ist nicht mehr reproduzierbar.
- **Zeile 40 – mehrere Rechnungs-E-Mail-Adressen:** Empfängerlisten mit Semikolon oder Komma werden getrennt und einzeln validiert. Parser-Test mit drei Adressen erfolgreich.
- **Zeile 41 – Domain-Abrechnungszeitraum:** Domainpositionen enthalten nun pro Domain den konkreten Zeitraum. Auftrag 3678 liefert z. B. afc-rcc.de (01.11.2026-31.10.2027); sechs Domains ergeben unverändert 150,00 EUR netto.
- **Zeile 46 – E-Mail-Nachvollziehbarkeit:** Versanddialog zeigt den konfigurierten Absender. Zusätzlich wurde ein persistentes JANUS-Versandprotokoll eingeführt (Sendezeit, Von, tatsächlicher Empfänger, vorgesehener Kundenempfänger, Benutzer). Aktuell konfigurierter Absender: tops.net Rechnungen <sw@tops.net>.
- **Zeile 47 – korrigierte PDF:** Die Word-Datei ist nur eine Arbeitskopie. Der Benutzer speichert daraus lokal eine PDF und lädt diese in JANUS hoch; JANUS ordnet sie dem Auftrag und der erwarteten Rechnungsnummer zu und legt sie beim Abschluss automatisch in der zentralen Rechnungsablage ab. Die UI erklärt dies nun ausdrücklich.
- **Zeile 48 – Auftrag 4068:** Der Auftrag wird wegen einer realen Stammdateninkonsistenz blockiert. Aktive Anbindung #13130 verweist auf Domain-ID 10645, die in tblDomains fehlt. Die Fehlermeldung nennt nun Anbindung und Referenz-ID konkret. Eine automatische Umhängung wurde bewusst nicht vorgenommen.
- **Zeile 49 – Lastschrift-/SEPA-Hinweise:** Die Zahlungsbedingung ist gemäß Alttool die maßgebliche Lastschriftentscheidung. boolLastschriftErzeugen und boolSEPA werden nicht mehr als irreführende Warnungen im normalen Rechnungslauf ausgegeben; fehlende echte Bankdaten bleiben ein Fehler.
- **Zeile 50 – Produktbeschreibung mit spitzen Klammern:** Doppelte HTML-Escapierung im Produkt-Datensatzattribut entfernt. Browser-DOM liefert wieder den Originaltext <Hier die Beschreibung eingeben ...>.
- **Zeile 51 – Auftragsdaten einen Tag zurück:** Auftrags- und Positionsansichten verwenden nun durchgehend LegacyDbDate statt date()/strtotime(). Dummyauftrag 5963 zeigt wieder 28.11.2026 / 28.11.2026 / 31.12.2026 wie gespeichert.
- **Zeile 52 – gerade Auftrags-/Positionsnummern:** SQL Server verwendet für tblAuftrag und tblAuftragPos Identity-Increment 2. Die PostgreSQL-Sequenzen waren fälschlich auf 1. Sie laufen nun ebenfalls mit Schrittweite 2; nächster Auftrag ist 5964, nächste Position 37098. Der Compatibility-Rebuild stellt diese Parität nach jedem Refresh automatisch wieder her.
- **Zeile 53 – zeitweise verschwundene Abrechnungstabellen / Dummyauftrag:** Die Excel-Rückmeldung konnte inzwischen weiter eingegrenzt werden. Ein gesetzter Auftrags-/Kundennummernfilter beschränkt die Auftragsliste absichtlich auf diesen Auftrag bzw. Kunden; bei nicht passender Auswahl wirkt die Tabelle dadurch leer bzw. „verschwunden“. Im Praxistest zeigte Auftrag 5962 genau einen Treffer; nach Rücksetzen der Auftragsnummer auf 0 erschien sofort wieder die vollständige Liste mit 115 Treffern. Der Filterzustand ist nun deutlich sichtbar: Der Reiter „Auftrags/Kundennummer“ erhält bei aktivem Auftrag-/Kundenfilter ein rotes Ausrufezeichen, zusätzlich erscheint oberhalb des Formulars „Filter aktiv: Auftrag … / Kunde …“ mit dem Link „Filter zurücksetzen / alle Aufträge anzeigen“. Zeitraum, Abrechnungsart und Accountings bleiben beim Zurücksetzen erhalten. Zusätzlich kann ein explizit eingegebener Einzelauftrag auch ohne boolRechnungstool=1 geprüft werden; Sammelläufe bleiben weiterhin auf freigegebene Rechnungstool-Aufträge beschränkt.
- **Zeile 54 – Papierrechnung/Postversand:** Der Abschlussdialog unterscheidet jetzt Papier und E-Mail. Rechnung 2026001833 / Auftrag 1434 (Papier=ja, E-Mail=nein) zeigt „PDF zum Drucken öffnen“ und keinen E-Mail-Sendebutton. Die gespeicherte Rechnung wird dabei direkt aus der zentralen Rechnungsablage als PDF geöffnet.

**Offene Layoutpunkte Zeile 43/44:** Die Word-Vorlage enthält Segoe UI und den Aufbewahrungshinweis. Segoe UI wurde am 09.12.2026 im App-Container eingebunden und wird von fontconfig nun tatsächlich als Segoe UI aufgelöst. Der verbleibende Layout-Risikopunkt ist der Footer als schwebendes Word-Textfeld/Shape; Word unter Windows rendert diese Konstruktion zuverlässig, LibreOffice nicht zwingend. Der Footer wird daher separat weiter geprüft.

**Abschlussprüfung:** PHP-Syntax fehlerfrei, Blade-Cache erfolgreich, Papier-PDF HTTP 200 / application/pdf, Mehrfachempfänger-Test erfolgreich, PostgreSQL-Sequenzen mit Increment 2 bestätigt, vollständige Laravel-Suite **35 Tests / 124 Assertions erfolgreich**.


## 27. Direkter XRechnungs-XML-Zugriff für die Buchhaltung (07.12.2026)

Die Buchhaltung benötigt beim Nachberechnen direkten Zugriff auf die erzeugte XML für Kunde **4841 – German Institute of Development and Sustainability gGmbH (IDOS, ex DIE)**. Die verwendeten Rechnungsanschriften sind bereits als XRechnung markiert und enthalten die Leitweg-ID **992-01497-46**.

Der produktive Rechnungsschreibpfad erzeugt für solche Rechnungen bereits eine XRechnung, validiert sie per XSD/EN16931/KoSIT und speichert sie neben der PDF in der zentralen Rechnungsablage als `<Rechnungsnummer>.xrechnung.xml`.

Neu umgesetzt:
- geschützte Downloadroute `/rechnungen/{id}/xrechnung.xml`,
- Button **XRechnung XML herunterladen** in Classic und Modern auf der Rechnungsdetailseite,
- derselbe Button direkt im Classic-Abschluss-/Versanddialog nach der Rechnungserzeugung,
- der Button erscheint nur, wenn die XML-Datei tatsächlich in der Rechnungsablage vorhanden und lesbar ist.

End-to-End-Test ohne Fachdatenänderung: Für eine bestehende Rechnung wurde kurzzeitig über denselben Storage-Service eine Test-XML abgelegt. Detailseite und Abschlussdialog zeigten den Downloadbutton; die Downloadroute lieferte HTTP 200, Content-Type `application/xml; charset=UTF-8` und einen passenden Dateinamen. Die Testdatei wurde unmittelbar danach wieder gelöscht. PHP-Syntax, Blade-Cache und vollständige Laravel-Suite blieben erfolgreich (**35 Tests / 124 Assertions**).

## 28. XRechnung: Leitweg-ID oder Käuferreferenz BT-10 pro Rechnungsanschrift (09.12.2026)

Die XRechnungslogik wurde nach Abstimmung mit der Buchhaltung von einer zwingenden Leitweg-ID auf eine allgemeine Käuferreferenz für BT-10 umgestellt.

- Pro Rechnungsanschrift bleiben Leitweg-ID und Käuferreferenz (BT-10) getrennt pflegbar.
- Ist nur die Leitweg-ID gepflegt, verwendet JANUS diese automatisch als BT-10.
- Ist nur die Käuferreferenz gepflegt, verwendet JANUS diese automatisch als BT-10.
- Sind beide Werte leer, wird die XRechnung mit einem verständlichen Hinweis blockiert.
- Sind beide Werte gepflegt, zeigt JANUS vor dem endgültigen Rechnungsabschluss eine Radiobutton-Auswahl. Die Buchhaltung entscheidet für diese konkrete Rechnung, ob Leitweg-ID oder Käuferreferenz als BT-10 verwendet wird.
- Die Auswahl wird sowohl in der klassischen als auch in der modernen Fakturierungsansicht angeboten.
- Die Stammdatenmasken benennen strKundenreferenz nun ausdrücklich als Käuferreferenz (BT-10).
- Die moderne E-Rechnungsübersicht zeigt Leitweg-ID und Käuferreferenz getrennt.

Test mit Auftrag 5012: Der Auftrag selbst ist fakturierbar. Ohne beide Referenzen wird jetzt korrekt nur die fehlende Käuferreferenz beanstandet. Zusätzlich wurde der XML-Aufbau rein lesend mit künstlichen Testwerten geprüft: Auswahl Leitweg-ID schrieb ausschließlich die Leitweg-ID in BT-10, Auswahl Käuferreferenz schrieb ausschließlich die Käuferreferenz in BT-10.

Automatisierte Tests wurden um die Fälle beide leer, nur BT-10 und beide vorhanden mit expliziter Auswahl erweitert.

## 29. Kerio-IMAP-Ablage für versendete Rechnungsmails und Admin-Testmails (09.12.2026)

Der E-Mail-Versand über JANUS wurde um eine Kopie in den Gesendet-Ordner des Kerio-Postfachs ergänzt.

- Rechnungsmails werden weiterhin regulär per SMTP versendet.
- Nach erfolgreichem SMTP-Versand wird dieselbe vollständige MIME-Nachricht inklusive PDF-Anhang und gegebenenfalls XRechnung-XML per IMAPS in das Absenderpostfach kopiert.
- JANUS verwendet dafür die bereits im SMTP-Profil hinterlegten Zugangsdaten.
- Der Kerio-Gesendet-Ordner wird per IMAP automatisch ermittelt. Auf dem aktuellen System wurde der Ordner erfolgreich als Sent Items erkannt.
- Schlägt nur die IMAP-Ablage fehl, wird die bereits versendete Rechnung nicht erneut verschickt. Stattdessen wird eine Warnung angezeigt und der Fehler protokolliert.
- Dadurch wird ein unbeabsichtigter Doppelversand vermieden.
- Die SMTP-Testmail im Adminbereich verwendet dieselbe IMAP-Ablage. Ein vollständiger Admin-Mailtest gilt erst dann als erfolgreich, wenn sowohl SMTP-Versand als auch die Kopie nach Kerio Sent Items erfolgreich waren.
- Falls beim Admin-Test SMTP erfolgreich war, die IMAP-Kopie jedoch fehlschlägt, wird dies ausdrücklich so gemeldet.

Technische Prüfung:
- IMAPS-Verbindung zum Kerio-Server auf Port 993 erfolgreich.
- Anmeldung mit dem bestehenden SMTP-Profil erfolgreich.
- Sent-Ordner automatisch als Sent Items erkannt.
- PHP-Syntaxprüfung der geänderten Mail- und Controller-Klassen erfolgreich.
- Vollständige Laravel-Testsuite nach der Erweiterung: **37 Tests / 130 Assertions erfolgreich**.



## 30. Neue Buchhaltungsrückmeldungen vom 07.–09.12.2026

Die neue Fehler-/Abnahmeliste der Buchhaltung wurde gegen den aktuellen JANUS-Stand geprüft. Eindeutige UI- und Dokumentfehler wurden direkt korrigiert; fachlich nicht eindeutig rekonstruierbare Alttool-Logik wurde bewusst nicht geraten.

**Direkt korrigiert:**
- Rechnungsübersicht: Platzhalter im Suchfeld von „Rechnung, Auftrag, Kunde“ auf „Rechnung, Auftrag, Kundennr“ geändert.
- Kundenverwaltung: Freitextsuche arbeitet nun unabhängig von Groß-/Kleinschreibung. Reale Prüfung mit german findet unter anderem „German Institute of Development and Sustainability gGmbH - IDOS (ex DIE)“.
- Kundenansicht: Neben „Offene Rechnungen“ gibt es nun „Alle Rechnungen“; die Rechnungsübersicht wird mit der Kundennummer und Status „Alle“ geöffnet.
- Neuer/bearbeiteter Auftrag: Zahlungsbedingung ist nun ein Pflichtfeld. Leere Auswahl wird client- und serverseitig verhindert; zusätzlich wird geprüft, ob die gewählte Zahlungsbedingung existiert.
- Rechnungspositionen: Die bereits vorhandene Spalte „(Artikel)“ wird nun mit der DATEV-Produktkontierung der Position befüllt. Ursache war ein fehlendes Mapping von DATEV-Kontierung auf Artikelnummer.
- Monatliche Nicht-Domain-Positionen erhalten in der Beschreibung den Leistungszeitraum, z. B. „Zeitraum vom 01.11.2026 bis 30.11.2026“. Rechnung 2026001837 / Auftrag 1261 wurde als Referenzfall geprüft.
- Domainpositionen mit mehreren Domainnamen werden im Feld „Genutzt / Abzurechnen“ lesbarer mehrzeilig ausgegeben: Zusammenfassung („2 regulär.“) und anschließend die einzelnen Domains samt Zeitraum zeilenweise. Auftrag 5332 wurde als Referenzfall geprüft.

**Untersucht, noch nicht fachlich geändert:**
- „Genutzt / Abzurechnen“: JANUS bildet bei mehreren Accountingarten derzeit nur den genutzten Wert ab. Die vom Alttool verwendete zweite Größe „Abzurechnen“ ist noch nicht sicher aus den vorhandenen Tabellen herleitbar und wird deshalb nicht erfunden.
- AFC Consulting Group AG, Auftrag 4804 / Position 27680: JANUS und CARDEA enthalten für November 2026 denselben Accountingdatensatz mit 168.885 MB und Erstellzeitpunkt 29.11.2026 02:00:05. Die Staffel ergibt dafür 26,00 EUR. Der von der Buchhaltung genannte Alttool-Wert 181.430 MB / 31,20 EUR lässt sich aus dieser gespeicherten Quelle nicht reproduzieren. 181.430 MB würde in der vorhandenen Staffel tatsächlich 31,20 EUR ergeben. Zu klären bleibt, aus welcher zusätzlichen bzw. später aktualisierten Datenquelle das Access-Tool den Monatsendwert bezogen hat.
- Der vom Alttool angezeigte zusätzliche Wert „78.848 MB abzurechnen“ lässt sich ebenfalls nicht belastbar aus tblAnbindungAuswertung, tblStaffelpreise oder tblAccountingKonto rekonstruieren.
- Abstand vor „Einwendungen gegen Entgeltabrechnungen …“: Text ist in der Word-Vorlage vorhanden; der konkrete Absatzabstand der Vorlage wurde in diesem Schritt noch nicht verändert.
- Mahnwesen: JANUS arbeitet aktuell rechnungsweise. Die Buchhaltung mahnt dagegen kundenweise: höchste Mahnstufe bestimmt das Schreiben, darunterliegende offene Rechnungen werden absteigend mit aufgeführt und einzelne Rechnungen müssen ausgeschlossen werden können. Das ist ein eigener fachlicher Umbau und kein reiner Darstellungsfehler.

**Nullrechnung / nichts abzurechnen:**
- Auftrag 5126 (IFOAM) ist für November 2026 als echte Nullrechnung korrekt fakturierbar: Status ready, eine echte Position, Brutto 0,00 EUR.
- Für Dezember 2026 fehlt aktuell der Bandbreiten-Accountingdatensatz; JANUS blockiert deshalb mit „Bandbreiten-Accounting fehlt“. Ein fehlender Accountingwert wird damit bewusst nicht als Nullrechnung interpretiert.

**Rechnung 2026001894 / Versandstatus:**
- Rechnung 2026001894 existiert und besitzt datVersendeDatum = 09.12.2026.
- Für diese Rechnungsnummer existiert jedoch kein Eintrag im JANUS-Rechnungsmailprotokoll. Ein Versand über den aktuellen InvoiceMailService ist daher nicht belegt.
- Technisch wurde festgestellt, dass datVersendeDatum derzeit bereits beim Erzeugen der Rechnung aus dem Laufdatum gesetzt wird und somit kein belastbarer Nachweis für einen tatsächlichen E-Mail-Versand ist. Für Versandnachweise ist das persistente JANUS-Mailprotokoll maßgeblich.

Bereits vor dieser Liste erledigt waren der gemeinsame Versand von PDF und vorhandener XRechnungs-XML, die BT-10-/Leitweg-ID-Logik einschließlich Auswahl bei doppelt gepflegten Werten sowie das Kerio-Testpostfach mit IMAP-Kopie nach Sent Items.

**Abschlussprüfung:** PHP-Syntax der geänderten Klassen fehlerfrei, Blade-Cache erfolgreich, reale Such-/Dokumentdaten für die genannten Referenzfälle geprüft und vollständige Laravel-Testsuite **37 Tests / 130 Assertions erfolgreich**.

## 31. Globale Groß-/Kleinschreibungs-unabhängige Suche (11.12.2026)

Alle benutzerseitigen Textsuchen in JANUS wurden auf eine gemeinsame case-insensitive Suchlogik umgestellt. Damit liefern Suchbegriffe unabhängig von der Schreibweise dieselben Treffer, z. B. `german`, `German` und `GERMAN`.

Erfasst sind insbesondere Kunden, Aufträge, Rechnungen, Mahnwesen, Fakturierung, Produkte, Domains, Domainzuordnungen, Ports, Dialins, Netze, SMS-Zugänge sowie Staffel-/Bandbreiten-/Zeittarife und die erweiterten Anbindungsfilter. Numerische Suchkriterien bleiben unverändert numerisch. Browserseitige Suchen in Dokumentation und Branchenverwaltung waren bereits case-insensitive.

Technisch wird dafür zentral `App\Support\CaseInsensitiveSearch` verwendet. Die Implementierung berücksichtigt sowohl PostgreSQL als auch einen möglichen SQL-Server-Backendbetrieb.

Reale Vergleichstests: Kunden `german/GERMAN` 13/13 Treffer, Aufträge `server/SERVER` 474/474, Produkte `domain/DOMAIN` 157/157, Rechnungen `afc/AFC` 1136/1136 und Domains `tops/TOPS` 27/27 Treffer.

# Handbuch Rechnungstool

Dieses Handbuch beschreibt ausschließlich das in die Webanwendung integrierte Rechnungstool. Es wird parallel zur Migration des bisherigen VB.NET-Rechnungstools fortgeschrieben. Funktionen werden erst dann als verfügbar beschrieben, wenn sie in der Webanwendung tatsächlich umgesetzt und getestet sind.

## 1. Zweck

Das Rechnungstool dient der Ermittlung abrechenbarer Aufträge und Auftragspositionen, der Berechnung von Rechnungspositionen sowie später der eigentlichen Rechnungserstellung. Dazu gehören unter anderem Festpreise, Abrechnungsintervalle, Staffeln, Accountingwerte, Domainkonditionen, Rabatte, Umsatzsteuer, Skonto und Lastschriften.

Die Webmigration erfolgt schrittweise. Der vorhandene XLSX-Rechnungslauf-Export ist davon getrennt und bleibt als Auswertungsfunktion bestehen.

## 2. Zugriff und Sicherheitsprinzip

Das Rechnungstool wird über **Rechnungstool starten** im Hauptmenü geöffnet. Der Einstieg führt auf `/fakturierung`. Zusätzlich zur allgemeinen Berechtigung `DB-Webapp-Users` ist die AD-Gruppe `DB-Webapp-Rechnungstool` erforderlich. Fehlt diese Zusatzberechtigung, bleibt der Menüpunkt deaktiviert und ein direkter Aufruf des Rechnungstools wird serverseitig mit HTTP 403 verweigert. Im Rechnungstool wird der über Windows-SSO erkannte Benutzer angezeigt.

Während der Migration gilt: Berechnungslogik wird zuerst im Test- bzw. Vorschaumodus umgesetzt. Solange ein Teil noch nicht produktiv freigegeben ist, werden keine echten Rechnungen erzeugt und keine abrechnungsrelevanten Daten verändert.

Produktive Schreibvorgänge werden erst freigeschaltet, nachdem die Ergebnisse der Webberechnung mit dem bisherigen Rechnungstool anhand derselben Aufträge geprüft wurden.

## 3. Bedienoberfläche und Auftragsliste

Die Classic-Ansicht orientiert sich bewusst an der Bedienstruktur des bisherigen Rechnungstools. Sie verwendet die Bereiche **Datumsbereich**, **Test/Monatslauf**, **Auftrags/Kundennummer** und **Logging**. Noch nicht implementierte produktive Funktionen bleiben dort sichtbar, aber deaktiviert und eindeutig beschriftet. Die moderne Ansicht verwendet dagegen keine Nachbildung der alten Registerkarten, sondern eine kompakte Filterleiste mit einer geteilten Arbeitsansicht: Auftragsliste links, ausgewählter Auftrag mit Positionen direkt rechts.

Beim Öffnen ist als Zeitraum der komplette Vormonat vorbelegt, entsprechend dem bisherigen Rechnungstool. **Von** und **Bis** können geändert werden. In der Classic-Ansicht setzt **Letzter Monat** den Beginn auf den 1. und das Ende auf den letzten Kalendertag des Vormonats; zugleich wird **Datum des Rechnungslaufs** auf denselben letzten Kalendertag gesetzt. Die Datumswerte werden lokal als `YYYY-MM-DD` aufgebaut und nicht über UTC konvertiert. Über **Art** stehen derzeit die drei bestätigten Auswahlarten des Alttools zur Verfügung: **Nachträglich abrechnen**, **Im Voraus abrechnen** und **Domainaufträge**. Die Suche kann nach Auftragsnummer, Kundennummer, Rechnungsanschrift oder Auftragsbeschreibung einschränken.

Mit **Liste aktualisieren** wird ausschließlich lesend ermittelt, welche Aufträge nach den bestätigten Alttool-Filtern in den Zeitraum fallen. Die moderne Ansicht zeigt standardmäßig nur **Abrechenbar**: Aufträge mit mindestens einer neuen Dokumentzeile und einem fehlerfreien vollständigen Testlauf. Über den Umschalter **Alle Kandidaten** werden zusätzlich bereits vollständig berechnete, blockierte oder für den Zeitraum noch nicht fällige Aufträge angezeigt. Die Zähler neben beiden Ansichten machen den Unterschied unmittelbar sichtbar. Die fachliche Klassifizierung verwendet dieselbe Berechnung wie die Einzelvorschau und wird für fünf Minuten zwischengespeichert. Angezeigt werden unter anderem letzte Rechnung, Auftrag, Kunde und Beschreibung. Pro Aufruf werden höchstens 500 Kandidaten geprüft.

Im **Classic-Frontend** steht nun wieder eine eigene **Auftragsliste** wie im bisherigen Rechnungstool zur Verfügung. Sie wird aus dem aktuell gewählten Zeitraum und der Abrechnungsart erzeugt und zeigt je Auftrag den Abrechnungs-Haken, letzte Rechnung, Auftragsnummer, Kunde, Beschreibung, E-Mail-Kennzeichen, E-Mail-Adresse und Abrechnungshinweis. Alle gefundenen Aufträge sind zunächst zum Abrechnen markiert. Die Buchhaltung kann einzelne Haken entfernen; diese Auswahl wird nur für den aktuellen Rechnungslauf in der Benutzersitzung gespeichert und verändert keine Stammdaten. **Nächsten abrechnen** öffnet immer den ersten noch markierten Auftrag. Der ausgewählte Datensatz wird in der Liste mit einem Pfeil hervorgehoben.

Unterhalb der Classic-Auftragsliste steht für den ausgewählten Auftrag die Bearbeitung vor der PDF-Erzeugung zur Verfügung. Beschreibungstexte und der zusätzliche Rechnungshinweis können wie früher im Word-Zwischenschritt angepasst werden; Beträge und Steuern bleiben aus Sicherheitsgründen unveränderbar. Über **PDF-Vorschau öffnen** kann das daraus erzeugte Rechnungsbild geprüft werden. Nach einer tatsächlich erfolgreich erzeugten Rechnung wird der Auftrag automatisch aus der Hakenliste des laufenden Classic-Laufs entfernt. Anschließend fragt JANUS ausdrücklich, ob die erzeugte Rechnung per E-Mail verschickt werden soll. Nach **Ja** oder **Nein** führt der Ablauf zurück in dieselbe Auftragsliste, damit mit dem nächsten markierten Auftrag weitergearbeitet werden kann. Ein direkter Link **Moderne Ansicht** schaltet weiterhin auf die moderne Darstellung um; umgekehrt steht dort **Zur klassischen Ansicht** zur Verfügung.

## 4. Vorschau und Testlauf

In der modernen Auftragsliste besitzt jeder Auftrag rechts den sichtbaren Hinweis **Vorschau**; ein Klick auf die Auftragszeile öffnet die ausführliche Ansicht direkt daneben. Das Rechnungstool startet dafür als nahezu bildschirmfüllendes App-Fenster. Die aktuelle Phase zeigt dessen Auftragspositionen mit Menge, gespeichertem Netto-Endpreis, Rabatt, Umsatzsteuer, Fakturierungszeitraum, Abrechnungsart und Staffelreferenzen. Zusätzlich wird angezeigt, ob bzw. wie oft die Position laut `tblAuftragPosBerechnet` bereits berechnet wurde und welches das letzte Berechnungsdatum ist.

Für normale Festpreispositionen (`intStaffelTyp = 0`) ist die erste Berechnungsengine umgesetzt. Sie bildet die Berechnungstermine aus `datFakturierAb`, Abrechnungsdimension und Intervall nach, berücksichtigt `datFakturierBis` sowie ein Stornodatum des Auftrags und berechnet Menge × gespeichertem Endpreis, Positionsrabatt und Umsatzsteuer. Bereits zu demselben Berechnungstermin gespeicherte Zeilen aus `tblAuftragPosBerechnet` werden erkannt; stimmt der historische Betrag nicht mit der neuen Berechnung überein, wird die Preisabweichung wie im Alttool als Konflikt markiert. Bereits berechnete Positionen fließen nicht erneut in die Vorschau-Summe ein.

Die Option **Accountings berücksichtigen** ist nun wirksam. Ist sie ausgeschaltet, werden Accountingpositionen wie im alten Rechnungstool übersprungen. Ist sie eingeschaltet, werden inzwischen alle Staffeltypen 1 bis 7 lesend bewertet: Typ 1 nutzt Monatsnutzung und Preisstufe, Typ 2 Freimenge/Basispreis/Einheitspreis, Typ 3 die Dialin-EVN-Zeitbewertung, Typ 4 bzw. 7 die Bandbreitenbewertung nach MAX(In/Out) bzw. SUM(In+Out), Typ 5 die Domainkonditionen und Typ 6 die Bereichsstaffel. Bei Domains werden aktive Domain-Anbindungen, Registrierungsdatum, Einrichtungs-/Anfangsphase, reguläres Intervall sowie positionsbezogene Rabatte berücksichtigt. Die Vorschau zeigt Nutzung/Menge, ermittelten Basisbetrag, Rabatt, Umsatzsteuer und den Vergleich mit bereits berechneten Beträgen. Der Testlauf bildet nun außerdem die Vorberechnung/Nachberechnung nach. Bei aktiver `datVorberechnenBis` wird der Rechnungszeitraum um einen Monat vorgezogen. Für Staffeltyp 1 zeigt die Vorschau die bisher vorausbezahlte Staffel aus `tblAccountingKonto`, die aktuell erreichte Staffel und eine nötige Erstattung/Nachberechnung. Der Accounting-Stand für den Folgemonat wird nur simuliert und nicht gespeichert. Der Testlauf verändert keine Abrechnungsdaten; insbesondere werden weder `tblAccountingKonto` noch historische Dialin-Preiscaches aktualisiert. Die Vorberechnungslogik ist damit im read-only Paritätsschritt enthalten. Abweichungen zum bisherigen Tool müssen vor einer produktiven Freigabe geklärt werden.

Unter der Positionsvorschau wird für den ausgewählten Auftrag nun ein **kompletter Auftragstestlauf** angezeigt. Er enthält Rechnungsdatum, Fälligkeit, Rechnungsempfänger, Zahlungsbedingung, Papier-/E-Mail-Kennzeichen und DATEV-Kundenkonto. Nur noch nicht berechnete Termine werden zu neuen Rechnungszeilen. Festpreis-/Staffelzeilen, Rabattzeilen sowie Erstattungs- und Nachberechnungszeilen werden getrennt dargestellt und anschließend nach Netto, Umsatzsteuer und Brutto summiert. Vorhandene Skontostufen werden ebenfalls berechnet. Fehlen notwendige Stammdaten, besteht ein Preis-Konflikt oder schlägt ein Accounting fehl, steht der Auftragstestlauf auf **blockiert** und nennt die Ursachen. Hinweise, die das historische Tool nicht selbst als harten Konsistenzfehler behandelt, werden separat ausgegeben. Bankdaten erscheinen dabei nur maskiert.

Das in der Maske wählbare **Rechnungsdatum** wird für die Testrechnung und die daraus berechneten Fälligkeits-/Skontodaten verwendet. Eine Rechnungsnummer wird im Testlauf nicht vergeben.

### PDF-Rechnungsvorschau

Im Kopf des vollständigen Auftragstestlaufs öffnet **PDF-Vorschau öffnen** jederzeit ein eigenständiges A4-Dokument in einem neuen Fenster. Enthält der ausgewählte Zeitraum keine neuen Rechnungspositionen, wird dies als Nullrechnung kenntlich gemacht; der Button bleibt trotzdem sichtbar. Die serverseitig erzeugte PDF übernimmt Rechnungsempfänger, Rechnungsdatum, Positionen, Rabatte, Umsatzsteuer, Netto-/Bruttosummen, Zahlungsbedingung, Skonto, Leistungszeitraum und die wesentlichen Fußzeilen der bisherigen Papierrechnung. Sie ist mehrfach als **VORSCHAU / KEINE RECHNUNG** gekennzeichnet. Die angezeigte Rechnungsnummer ist nur simuliert und wird weder reserviert noch gespeichert; auch die PDF selbst wird nicht in der MIDAS-Ablage abgelegt.

Als unveränderte Referenz liegen auf Janus die schreibgeschützte Kopie der produktiven Vorlage unter `/srv/dbapp/reference/midas-invoice-templates/originals/Rechnung-4.dot` und die Musterrechnung `2026001462` unter `samples/`. Für Layoutarbeiten dient ausschließlich `working/Rechnung-4.dot`. Die Originalfreigabe `/mnt/midas-bh` bleibt unangetastet.

### Rechnungsnummern-Simulation

Die Box **Rechnungsnummern-Simulation** zeigt zum gewählten Rechnungsdatum den Jahresnummernkreis und die rein lesend ermittelte nächste Nummer. Das Alttool verwaltet den Jahreszähler in `tblRechnungsNummern`; die Webapp liest diesen Zähler und vergleicht ihn mit der höchsten bereits gespeicherten Rechnung. Fehlt dem Webapp-Benutzer das Leserecht, wird dies als Warnung angezeigt und vorübergehend `MAX(intRechNr)+1` verwendet. Das historisch bestätigte Format ist `JJJJ` plus sechsstelliger Jahreszähler, beispielsweise `2026001463`. Die Anzeige reserviert oder vergibt nichts. Solange das Alttool produktiv arbeitet, kann es die angezeigte Nummer jederzeit zuerst verwenden; vor einer späteren Speicherung muss die Nummer daher innerhalb derselben Datenbanktransaktion erneut ermittelt und gesperrt werden. Warnungen erscheinen außerdem bei doppelten Nummern, abweichenden Jahrespräfixen, ausgeschöpftem Nummernkreis oder einem Rechnungsdatum in einem abgeschlossenen Jahr.

### Kunden- und Gesamttestlauf

In der modernen Ansicht stehen zusätzlich **Kunde testen** und **Gesamtlauf** zur Verfügung. Für **Kunde testen** muss eine Kundennummer eingetragen sein; anschließend werden alle im gewählten Zeitraum und Abrechnungstyp passenden Aufträge dieses Kunden geprüft. **Gesamtlauf** prüft alle passenden Aufträge des gewählten Zeitraums und Abrechnungstyps. Die Auswertung zeigt Anzahl Kunden/Aufträge, fakturierbare Aufträge, Aufträge ohne neue Berechnung, blockierte Aufträge, Hinweise, Dokumentzeilen sowie Netto/Steuer/Brutto der fakturierbaren Aufträge. In der Ergebnistabelle kann jeder Auftrag für die detaillierte Einzelprüfung geöffnet werden. Ein blockierter Auftrag beendet den Gesamttestlauf nicht.

Im Classic-Modus ist der bisher deaktivierte **Start**-Button nun für read-only Testläufe aktiv. Ist eine Auftragsnummer gesetzt, wird nur dieser Auftrag geprüft; ist eine Kundennummer gesetzt, erfolgt ein Kundenlauf; bei Auftrag 0 und Kunde 0 wird der Gesamttestlauf gestartet. Unterhalb des Rechnungstools zeigt die **Tägliche Konsistenzprüfung** den automatisch um 08:00 Uhr erzeugten Prüfbericht mit direkten Links auf die betroffenen Aufträge. Die Links öffnen die ausführliche Ansicht in einem eigenen App-Fenster. Zusätzlich überwacht der Bericht entsprechend den aktiven Regeln der bisherigen SQL-Prüfungen die Aktualität von Switch-Accounting, HERMES-IP-Accounting und Accounting-Monatssummen sowie Abweichungen und veraltete Aktualisierungen bei aktiven Portbeschreibungen. Systemprobleme stehen ohne Auftragslink am Anfang der Tabelle. Fehlende SQL-Leserechte erscheinen als eigener Prüfpunkt, statt den gesamten Tageslauf abzubrechen.

### Endtest Rechnungstool

Der Endtest wurde bewusst aus der normalen Fakturierungsansicht in den **Adminbereich** verschoben. Dort steht er als **Rechnungstool-Systemtest** für die letzte read-only Abnahme vor der produktiven Freigabe zur Verfügung. Zeitraum und Rechnungsdatum sind frei wählbar. Der Lauf sucht automatisch reale Aufträge für sechs Fallklassen: normale Festpreisrechnung, Vorausberechnung, Staffel/Accounting, Domainrechnung, mehrere Dokumentpositionen und Rabatt.

Für jede Fallklasse werden bis zu 150 passende Kandidaten geprüft, bis ein vollständig fakturierbarer Auftrag gefunden wird. Domainfälle werden dabei mit aktivierter Accounting-/Staffelauswertung geprüft. Der gewählte Auftrag durchläuft dieselbe Berechnungs- und Konsistenzlogik wie die Einzelvorschau. Anschließend wird serverseitig eine echte PDF-Vorschau über die produktive Word-Vorlage und LibreOffice erzeugt und strukturell als PDF geprüft. Die Datei wird nur temporär erzeugt und danach wieder gelöscht; es wird keine Rechnung gespeichert, keine Rechnungsnummer reserviert und keine Abrechnung verbucht. Beim Mehrpositionsfall müssen tatsächlich mindestens zwei Dokumentzeilen entstehen. Der Rabattfall gilt nur dann als bestanden, wenn im erzeugten Dokument eine echte Zeile vom Typ **Rabatt** enthalten ist.

Zusätzlich prüft der Endtest die Systemvoraussetzungen: aktive Rechnungsablage ausschließlich auf `\\janus\Rechnungen`, `storage.midas` im Modus read-only, weiterhin deaktiviertes `INVOICE_WRITES_ENABLED` und die Verfügbarkeit von Word-Vorlage und LibreOffice-PDF-Konvertierung. Jeder Prüfschritt wird einzeln mit **OK**, **Kein Fall** oder **Fehler** angezeigt. Gefundene Aufträge sind direkt anklickbar.

Ein fehlgeschlagener Falltest bedeutet nicht automatisch einen Programmfehler. Der Endtest verwendet reale Aufträge und meldet deshalb auch fachlich blockierende Bestandsdaten, beispielsweise widersprüchliche Bankeinzugskennzeichen, fehlende Rechnungs-E-Mail-Adressen oder einen im gewählten Zeitraum nicht tatsächlich wirksamen Rabatt. Solche Fälle müssen vor der Produktivfreigabe entweder fachlich bereinigt oder durch einen anderen repräsentativen Zeitraum/Fall abgedeckt werden.

Der bestätigte Lauf für September 2026 bestand am 19.09.2026 vollständig. Verwendet wurden unter anderem Auftrag `5946` für Festpreis/Staffel/Mehrpositionen, Auftrag `5054` für Vorausberechnung, Auftrag `5900` für Domainrechnung und Auftrag `5418` für Rabatt. Alle vier Systemprüfungen waren ebenfalls erfolgreich.

### Vorbereitung der ersten kontrollierten Produktivrechnung

Am 19.09.2026 wurde Auftrag `5946` (Kunde `6432`, **Languages Live! Gesellschaft für Lokalisierung UG**, `WWW-Server Basic`) als erster kontrollierter Produktivfall ausgewählt. Für diesen Abnahmelauf bleibt **Accounting berücksichtigen ausgeschaltet**, damit ausschließlich der normale Festpreis-Pfad geprüft wird. Mit Accounting-Auswertung würde lediglich eine zusätzliche 0,00-€-Domainzeile erscheinen; diese Zusatzlogik wird bewusst nicht mit dem allerersten Produktivschreibvorgang kombiniert.

Für den Zeitraum 01.09.2026 bis 30.09.2026 und Rechnungsdatum 19.09.2026 ergibt der Auftrag exakt eine Rechnungszeile mit 9,90 € netto, 1,88 € Umsatzsteuer und 11,78 € brutto. Es bestehen keine Blocker oder Warnungen; Zahlungsbedingung ist Zahlung innerhalb von sieben Tagen und es handelt sich nicht um Lastschrift. Die simulierte nächste Rechnungsnummer ist `2026001465`; Zählertabelle und vorhandene Rechnungen stimmen überein, es bestehen keine doppelten Nummern oder abweichenden Jahrespräfixe.

Der exakt konfigurierte ZUGFeRD-Abnahmelauf für diesen Auftrag bestand XSD, EN16931 und PDF/A-3u mit veraPDF 1.30.2 ohne Fehler. Unmittelbar vor der Freigabe wurden auf CARDEA neue COPY_ONLY-Backups aller drei produktiven Datenbanken erstellt und in `msdb` bestätigt: `accountings` (`DB-Webapp_accountings_20260919_204540.bak`), `domains` (`DB-Webapp_domains_20260919_204955.bak`) und `topsnetdb_safe` (`DB-Webapp_topsnetdb_safe_20260919_204955.bak`). Nach Abschluss dieses Vorbereitungsschritts wurde das Rechnungsschreiben kontrolliert freigegeben. Das Mahnwesen bleibt deaktiviert.

Die erste produktive Rechnung wurde anschließend als `2026001465` / interne ID `148798` für Auftrag `5946` erzeugt. Die Buchung selbst war betrags- und zeilengleich zum Vorabtest, jedoch zeigte die PDF-Prüfung einen Stammdatenfehler: In Kundenstamm und Rechnungsanschrift waren PLZ und Ort vertauscht (`Erpel` / `53579`). Der Schreibschalter wurde sofort wieder deaktiviert. Nach Korrektur der beiden Stammdatensätze wurde die Rechnung mit **derselben Rechnungsnummer** erneut aus dem historisch gebuchten September-Zustand gerendert und die bestehende PDF ersetzt. Die korrigierte Datei enthält `53579 Erpel`, stimmt bei Position, Berechnungsdatum, Netto, Steuer und Brutto exakt mit der gespeicherten Buchung überein und bestand erneut ZUGFeRD-XSD, EN16931 sowie PDF/A-3u mit veraPDF 1.30.2. Der fehlerhafte Originalbeleg wurde außerhalb der Rechnungsfreigabe als Rollback-Nachweis archiviert.

Als dauerhafte Schutzmaßnahme prüft der Auftragstestlauf nun die Plausibilität von PLZ und Ort. Steht im Feld PLZ Text, während das Feld Ort ausschließlich Ziffern enthält, wird der Auftrag hart blockiert; dieselbe Prüfung ist in die tägliche Kunden-/Rechnungsanschrift-Konsistenzprüfung eingebunden. Zum Zeitpunkt der Einführung betraf dies noch zwei aktive Rechnungstool-Aufträge: `5602` / Kunde `6342` und `5926` / Kunde `6426`. Diese Stammdaten werden nicht automatisch verändert, sondern müssen fachlich geprüft werden.

### Historischer Paritätsvergleich

Im Feld **Rechnungsnummer oder interne Rechnungs-ID** kann eine vorhandene Altrechnung ausgewählt werden. **Rechnung vergleichen** wiederholt deren historisch gespeicherte Berechnungstermine mit der aktuellen Weblogik. Netto, Steuer und Brutto werden ebenso gegenübergestellt wie jede einzelne Position und ihr Rabatt. Eine Differenz ab einem Cent, eine fehlende Web-Zeile oder eine zusätzliche neu berechnete Zeile wird deutlich als Abweichung markiert. Der Vergleich ist vollständig lesend. Da er heutige Stammdaten, Preise und noch vorhandene Accountingwerte verwendet, kann eine Abweichung auch eine spätere Datenänderung und nicht zwingend einen Programmfehler bedeuten.

Der Paritätsvergleich ist in erster Linie ein **Abnahme- und Sicherheitswerkzeug für die Migration**. Vor der produktiven Freigabe wird damit nachgewiesen, dass die Webapp für dieselben historischen Leistungen dieselben Ergebnisse wie das Alttool erzeugt. Geprüft werden sollen repräsentative Festpreis-, Rabatt-, Mehrpositions-, Staffel-/Accounting-, Domain- und Vorausberechnungsrechnungen. Im späteren Tagesgeschäft wird die Funktion nur noch für Reklamationen, außergewöhnliche Rechnungen und zur Kontrolle nach Änderungen an Preisen oder Berechnungslogik benötigt. Nach erfolgreicher Einführung kann sie deshalb aus dem normalen Arbeitsbereich in einen Admin-/Diagnosebereich verschoben werden.

Über **Systematische Stichprobe starten** wählt die Webapp automatisch sechs unterschiedliche aktuelle Altrechnungen aus: Festpreis, Rabatt, mehrere Positionen, Accounting/Staffel, Domain und Vorausberechnung. Die Ergebnistabelle zeigt Rechnungs- und Auftragsnummer, Netto- und Steuerdifferenz sowie abweichende, fehlende und zusätzliche Zeilen; die Rechnungsnummer öffnet den ausführlichen Einzelvergleich. Der bestätigte Lauf vom 18.09.2026 verglich `2026001462`, `2026001437`, `2026001456`, `2026001425`, `2026001461` und `2026001460`. Alle sechs Rechnungen stimmten ohne Netto-, Steuer-, Brutto- oder Zeilendifferenz überein.

## 5. Festgestellte Alttool-Ungereimtheiten und Schutzmaßnahmen der Webapp

Im Zuge der Migration wurden mehrere fachlich relevante Besonderheiten und Schwachstellen des bisherigen Rechnungstools bestätigt. Es handelt sich nicht um einen einzelnen Fehler, sondern überwiegend um historisch gewachsene Geschäftslogik, die über mehrere Datenbanken, Tabellen und Anwendungskomponenten verteilt ist. Diese Punkte werden in der Webapp ausdrücklich geprüft, damit sie nicht stillschweigend in die neue Lösung übernommen werden.

### Verteilte Kundendatenquellen

Die für eine Rechnung benötigten Kundendaten stammen nicht aus einer einzigen Datenbank:

- `accountings.dbo.tblAuftrag` liefert Auftrag, Kundennummer, Zahlungsbedingung und Rechnungsanschrift-ID.
- `topsnetdb_safe.dbo.tblKunde` ist die verbindliche Quelle für den Kundenstamm und das DATEV-Kundenkonto.
- `accountings.dbo.tblRechnungsanschrift` enthält den tatsächlichen Rechnungsempfänger mit Anschrift, E-Mail, USt-ID und Bankdaten.
- `accountings.dbo.tblZahlungsbedingung` enthält die Zahlungsbedingung; sie stammt ausdrücklich nicht aus der Kundenstammdatenbank.

Diese Aufteilung war im Altsystem nicht an einer zentralen Stelle dokumentiert. Die Webapp kapselt die Prüfung deshalb in einer eigenen Kundenkonsistenzprüfung und behandelt die genannten Tabellen als verbindliche Datenquellen.

### Abweichende oder fremde Rechnungsanschriften

Das Alttool berücksichtigt einen Auftrag nur dann korrekt, wenn sowohl `tblAuftrag.intAnschriftID = tblRechnungsanschrift.intID` als auch `tblAuftrag.intKID = tblRechnungsanschrift.intKID` gilt. Historische Datensätze zeigen, dass Rechnungsanschriften vorhanden sein können, die zu einer anderen Kundennummer gehören.

Die Webapp prüft diese Zuordnung vor der Fakturierung. Eine fehlende Rechnungsanschrift oder eine abweichende Kundennummer blockiert den Auftrag. Zusätzlich prüft `InvoiceCustomerConsistencyService` die aktiven Rechnungstool-Aufträge regelmäßig gegen `topsnetdb_safe.dbo.tblKunde`. Der Kontrolllauf vom 18.09.2026 ergab für die aktive Kundenstamm-/Adresszuordnung keine Fehler.

### DATEV-Daten werden vorab validiert

Im Alttool konnten fehlende DATEV-Angaben erst relativ spät im Ablauf zum Abbruch eines einzelnen Auftrags führen. Die Webapp prüft deshalb bereits im Auftragstestlauf sowohl das DATEV-Kundenkonto als auch die DATEV-Kontierung der abzurechnenden Positionen. Fehlen diese Daten, wird der Auftrag vor einer Rechnungserzeugung blockiert und der Grund sichtbar angezeigt.

### Prüf-Procedures mit Nebenwirkungen

Einige historische SQL-Prüf-Procedures sind keine reinen Prüfungen. Sie können unter anderem E-Mails versenden oder temporäre Tabellen erzeugen. Solche Procedures werden von der Webapp nicht für den täglichen Konsistenzlauf aufgerufen.

Die weiterhin fachlich relevanten Kontrollen wurden stattdessen als reine `SELECT`-Prüfungen nachgebildet. Dadurch verändert eine Konsistenzprüfung keine Abrechnungsdaten und löst keine alten Benachrichtigungsmechanismen aus.

### Rechnungsnummernlogik außerhalb der Datenbank

Die Vergabe der Rechnungsnummer befindet sich im Altsystem nicht in einer Stored Procedure. Die bestätigte Logik steckt in `komponenteFakturierungswesen.dll` und verwendet `tblRechnungsNummern` innerhalb einer laufenden Datenbanktransaktion.

Die Webapp bildet dieses Verhalten ausdrücklich nach. In Vorschau und Testlauf wird eine Nummer nur simuliert. Bei einer späteren produktiven Rechnung muss der Zähler innerhalb derselben Transaktion erneut gelesen, gesperrt und aktualisiert werden. Dadurch soll verhindert werden, dass eine simulierte oder zwischenzeitlich bereits verwendete Nummer geschrieben wird.

### Bankeinzug und SEPA waren nicht überall streng validiert

Die historische Logik prüft an mehreren Stellen eher das Vorhandensein von Datensätzen als die fachliche Vollständigkeit der enthaltenen Bankdaten. Dadurch können Kombinationen aus Bankeinzug, SEPA-Kennzeichen und unvollständigen Kontodaten erst spät auffallen.

Die Webapp prüft deshalb zusätzlich IBAN bzw. vorhandene Kontodaten, SEPA-Freigabe und die zum Auftrag passende Zahlungsart. Fehlende Pflichtangaben blockieren die spätere Rechnungserzeugung; schwächere Abweichungen werden als Hinweis angezeigt.

### E-Mail-Versand ohne gültige Empfängeradresse

Im Bestand existieren Aufträge mit aktiviertem E-Mail-Rechnungsversand, deren Rechnungsanschrift keine gültige E-Mail-Adresse enthält. Der tägliche Konsistenzlauf macht diese Fälle sichtbar. Vor einer späteren produktiven Erzeugung blockiert die Webapp E-Mail-Rechnungen ohne gültige Empfängeradresse.

### Veraltete oder deaktivierte Accounting-Prüfungen

Im Altcode sind mehrere frühere Kontrollen deaktiviert oder auskommentiert, unter anderem für Dial-in, SMS, STHS3 und eine alte BONN9-Benachrichtigung. Diese Prüfungen wurden nicht allein deshalb reaktiviert, weil sie noch im Quellcode vorhanden sind.

Die Webapp übernimmt nur die nachweislich aktiven fachlichen Kontrollen. Dazu gehören derzeit die Aktualität von Switch-Accounting, HERMES-IP-Accounting und Accounting-Monatssummen sowie Prüfungen der aktiven Portbeschreibungen.

### Verteilte Schreiblogik und Risiko von Teilzuständen

Eine produktive Fakturierung betrifft gleichzeitig Rechnungsnummer, `tblRechnung`, `tblAuftragPosBerechnet`, gegebenenfalls `tblAccountingKonto` sowie die PDF-Ablage. Würden diese Schritte unabhängig voneinander ausgeführt, könnten bei einem Fehler unvollständige Teilzustände entstehen.

Die Webapp schützt diesen Bereich deshalb zusätzlich durch `INVOICE_WRITES_ENABLED` und den `InvoiceWriteGuard`. Solange die Freigabe deaktiviert ist, bleiben Vorschau und Testläufe read-only. Nach einer späteren Freigabe werden die Datenbankänderungen transaktionssicher ausgeführt; bei einem Fehler werden Nummer und Fachdaten gemeinsam zurückgerollt.

## 6. Aktueller Stand und noch nicht produktiv freigegeben

Der geschützte Einstieg und die erste lesende Auftrags-/Positionsvorschau sind umgesetzt. Der Rechnungstool-Bereich verwendet unabhängig vom gewählten Hauptfrontend eine moderne, responsive Karten-/Tabellenansicht. Auswahl und Rohdaten können damit bereits mit dem bisherigen Rechnungstool verglichen werden.

Die transaktionssichere Schreiblogik für Rechnungsnummer, `tblRechnung`, `tblAuftragPosBerechnet` und `tblAccountingKonto` ist vorbereitet. Die Box **Produktive Schreiblogik** zeigt, ob SQL-Rechte und serverseitige Freigabe vollständig sind. Die SQL-Rechte und ein kontrollierter Testcommit wurden am 18.09.2026 erfolgreich geprüft. Solange `INVOICE_WRITES_ENABLED` deaktiviert ist, erscheint dennoch kein aktiver Erzeugen-Button und Vorschau/PDF bleiben rein lesend. Nach einer späteren Freigabe muss vor jeder Rechnung der eingeblendete Bestätigungstext exakt eingegeben werden; unmittelbar vor dem Schreiben wird der Auftrag innerhalb der Datenbanktransaktion erneut geprüft. Bei einem Fehler werden Nummer und sämtliche Fachdaten gemeinsam zurückgerollt.

Die Rechnungsablage ist technisch umgesetzt und von MIDAS getrennt. Neue PDF-, XML- und spätere DOCX-Dateien werden ausschließlich unter `\\janus\Rechnungen` gespeichert; die Webapp sieht denselben Ordner als `/mnt/rechnungen`. Verbindliche PDFs verwenden aktuell das Schema `Jahr/Rechnungsnummer.pdf`. Die Samba-Freigabe und der Laravel-Speicherpfad wurden jeweils mit Schreib-, Lese- und Löschtest geprüft. Die bestehende MIDAS-Freigabe bleibt ausschließlich read-only für historische Rechnungen.

Im Auftragstestlauf wird ein Versand- und Zahlungsplan angezeigt. Er nennt Dokumentart, Papier- und E-Mail-Versand, Empfängeradresse, Zahlungsart sowie bei Lastschrift SEPA-Sequenz, Einzugsbetrag und Fälligkeit. Fehlende Versandart, ungültige E-Mail-Adresse, fehlende SEPA-Freigabe oder fehlende Bankdaten blockieren die spätere Erzeugung. Hinweise wie ein fehlendes Lastschrift-Auftragsmerkmal werden gesondert angezeigt. Die Vorschau versendet noch nichts; bei der tatsächlichen Rechnungserzeugung setzt JANUS `datVersendeDatum` wie das Alttool auf den Erzeugungstag. Fälligkeit und Skontofristen werden ebenfalls aus diesem Tag berechnet.

Noch nicht freigegeben sind die tatsächliche Nutzung dieser produktiven Rechnungserzeugung im normalen Bedienablauf, die Ausführung von E-Mail-Versand und Druckübergabe, die Erzeugung von SEPA-Dateien und das Mahnwesen.

### Kontext-Hilfe

Im Rechnungstool und im Mahnwesen zeigen kleine **?**-Symbole kontextbezogene Bedienhinweise an. Die Hilfe öffnet sich bei Mouseover oder Tastatur-Fokus und beschreibt, was der jeweilige Bereich prüft oder verändert. Besonders produktive oder sicherheitsrelevante Bereiche weisen ausdrücklich darauf hin, ob eine Aktion nur lesend ist oder Daten schreibt.

### E-Rechnung: XRechnung und ZUGFeRD

Die E-Rechnungsunterstützung ist technisch umgesetzt und bleibt bis zur allgemeinen Produktivfreigabe rein lesend bzw. durch `INVOICE_WRITES_ENABLED` geschützt. Die moderne Rechnungstool-Ansicht zeigt für den ausgewählten Auftrag einen eigenen Bereich **E-Rechnung** mit der Bereitschaft für XRechnung und ZUGFeRD sowie den jeweils fehlenden Pflichtangaben.

**XRechnung** wird als CII im Profil XRechnung 3.0.2 erzeugt. Als Käuferreferenz wird `tblRechnungsanschrift.strLeitwegId` verwendet; `boolXRechnung` kennzeichnet Rechnungsanschriften, für die im späteren produktiven Lauf zwingend eine XRechnung erzeugt werden muss. Die elektronische Empfängeradresse stammt aus `strEmail`, eine vorhandene Lieferanten-ID aus `strLieferantenId`. Vor Ausgabe wird das XML dreistufig geprüft: XML-Schema, EN16931-Prüfung und anschließend mit dem offiziellen KoSIT-Validator 1.6.3 gegen die XRechnung-3.0.2-Konfiguration vom 31.08.2026. Schlägt eine dieser Prüfungen fehl, wird keine XRechnung ausgegeben.

**ZUGFeRD** wird im Profil EN16931 nach dem aktuellen ZUGFeRD-2.5.2-Stand erzeugt. Das validierte XML wird in die aus der Word-Vorlage erzeugte Rechnung eingebettet und daraus ein PDF/A-3u erzeugt. Nach dem Einbetten wird das XML wieder aus dem PDF gelesen und per SHA-256 mit den zuvor validierten Rechnungsdaten verglichen. Anschließend prüft veraPDF 1.30.2 das vollständige Dokument gegen PDF/A-3u. Ein nicht konformes PDF wird nicht ausgegeben bzw. im späteren Produktivlauf nicht gespeichert.

Die XML- und PDF/A-Vorschauen verwenden wie die normale PDF-Vorschau die simulierte Rechnungsnummer und verändern keine Abrechnungsdaten. Bei einer späteren produktiven Freigabe wird für `boolXRechnung=1` zusätzlich zur visuellen PDF eine `.xrechnung.xml` in der Rechnungsablage gespeichert. Für andere technisch geeignete Rechnungen wird die visuelle PDF als ZUGFeRD-PDF/A-3 mit eingebettetem EN16931-XML gespeichert.

Echte Rabattzeilen (`kind = Rabatt`) werden EN16931-konform als Dokument-Allowance mit Reason Code 95 ausgegeben. Reine negative Storno-/Teilstorno-Läufe werden als EN16931-Credit-Note mit Dokumenttyp 381 erzeugt; eine eindeutig im Stornotext enthaltene Ursprungsrechnungsnummer wird strukturiert referenziert. Gemischte positive/negative Credit-Note-Fälle bleiben bewusst blockiert; sie wurden in der Bestandsprüfung nur in älteren historischen Rechnungen bis 2016 gefunden. Positionen mit 0 % Umsatzsteuer werden nur dann freigegeben, wenn der bestehende Positionstext selbst einen eindeutigen Steuerhinweis enthält. Unterstützt werden derzeit explizite Hinweise auf Reverse Charge/Steuerschuldnerschaft des Leistungsempfängers, innergemeinschaftliche Lieferung, nicht im Inland steuerbare Leistung und Ausfuhrlieferung. Fehlt ein solcher eindeutiger Hinweis, bleibt die E-Rechnung blockiert. An diesen Stellen werden keine steuerlichen Bedeutungen aus Alt-Daten geraten. Die historische Rechnungsanschrift enthält außerdem kein eigenes Länderfeld; die derzeitige E-Rechnungsausgabe setzt daher deutsche Rechnungsanschriften voraus. XRechnung mit Lastschrift verwendet inzwischen die bestätigte historische SEPA-Logik: Die Kundennummer dient wie im Alttool als Mandatsreferenz, die Gläubiger-ID wird zentral aus der Serverkonfiguration bezogen. Der reale KoSIT-Test am 20.09.2026 war damit vollständig gültig.

Im Adminbereich steht unter **Rechnungstool-Systemtest → E-Rechnung** ein realer read-only Prüflauf bereit. Er sucht echte fakturierbare Aufträge, erzeugt ZUGFeRD und XRechnung nur temporär und führt die vorhandenen Validatoren aus. ZUGFeRD wurde vollständig als EN16931-PDF/A-3u validiert. Beim realen XRechnungsfall mit Leitweg-ID `992-01497-46` fehlten zunächst die Direct-Debit-Pflichtangaben. Nach Analyse des Alttools und Übernahme der historischen Mandats-/Gläubigerlogik wurde derselbe Fall am 20.09.2026 erneut geprüft und bestand XSD, EN16931 und KoSIT vollständig.

### Rechnungsversand per E-Mail

Der Rechnungsversand ist als eigener Service umgesetzt. Im aktuellen Testbetrieb ist externer Versand serverseitig gesperrt. Unabhängig von der in der Rechnungsanschrift hinterlegten Kundenadresse werden alle Rechnungs-E-Mails ausschließlich an `sw@tops.net` gesendet. Im Betreff steht `[TEST – NICHT EXTERN]`; im Nachrichtentext wird die eigentlich hinterlegte Empfängeradresse nur zur Kontrolle angezeigt.

Als Anhang wird die gespeicherte Rechnungs-PDF versendet. Existiert zur Rechnung zusätzlich eine `.xrechnung.xml`, wird auch diese angehängt. Jeder Versand wird mit Rechnungsnummer, Auftrag, tatsächlichem Empfänger, ursprünglich vorgesehener Kundenadresse und verwendeten Anhängen protokolliert. Externer Versand kann erst durch eine separate spätere Freigabe aktiviert werden.

### Rechnungsanschriften

Die Rechnungsanschrift ist in drei fachliche Bereiche gegliedert. Der Block **Rechnungsanschrift** enthält Name, Zu Händen, Straße, Ort, PLZ, USt-IdNr. und Rechnungsmail. Der Block **Bankverbindung (optional)** enthält Kontoinhaber, Kontonummer, BLZ, Institut, BIC, IBAN, Kundenreferenz sowie Erstlastschrift und SEPA-Lastschrift. Die **Kundenreferenz** gehört damit bewusst zum Bank-/Lastschriftbereich und nicht zur postalischen Rechnungsanschrift.

Der dritte Block **XRechnung** enthält XRechnung, Leitweg-ID und Lieferanten-ID. Die Struktur entspricht damit wieder der Access-Maske; an den zugrunde liegenden Datenbankfeldern wurde nichts geändert.

### Kunden und Aufträge: Angenommen von

Bei **Neuer Kunde** wird `Angenommen von` automatisch aus dem aktuell angemeldeten AD-Benutzer vorbelegt. Die Darstellung folgt dem historischen Format `DOMÄNE\\Benutzer`; der vorgeschlagene Wert darf bei Kunden vor dem Speichern geändert werden.

Bei **Neuer Auftrag** wird derselbe AD-Benutzer automatisch verwendet, das Feld ist jedoch nicht editierbar. Entscheidend ist dabei nicht nur die Oberfläche: Beim Speichern ignoriert JANUS einen eventuell manipulierten Formularwert und setzt `tblAuftrag.strAngenommenVon` serverseitig aus der authentifizierten AD-Identität.

### Aufträge: Letztes Fakturierungsdatum

Das historische Datenbankfeld `tblAuftrag.datStorniereAb` wird in JANUS fachlich als **Letztes Fakturierungsdatum** bezeichnet. Die Bezeichnung folgt der Access-Maske und der tatsächlichen Verwendung in der Fakturierungslogik: Das Datum begrenzt den abrechenbaren Zeitraum des Auftrags. Die interne Spaltenbezeichnung bleibt aus Gründen der Altkompatibilität unverändert.

### Aufträge: Turnus- und Quartalsangaben

Im Bereich **Abrechnungsinformationen** eines Auftrags entspricht der Schalter **Turnusabrechnung (Monat/Quartal/Jahr)** dem historischen Feld `tblAuftrag.boolRechnungstool`. Zusätzlich können die vier Access-Quartalsangaben gepflegt werden: **1. Quartal**, **2. Quartal**, **3. Quartal** und **4. Quartal**. Gespeichert werden sie in `datErstesQuartal`, `datZweitesQuartal`, `datDrittesQuartal` und `datViertesQuartal` im Format `TT.MM.`. Die Angaben sind optional und bleiben bei bestehenden Aufträgen unverändert, solange sie nicht bearbeitet werden. Turnusstatus und Quartalswerte sind auch in der Auftragsdetailansicht sichtbar.

### Auftragspositionen: Abrechnungsart

Beim Anlegen und Bearbeiten einer Auftragsposition steht die Abrechnungsart als Pflichtfeld zur Verfügung. Die Auswahl entspricht den in `BETAtblAbrechnungsArt` hinterlegten Intervallen: **Einmalig**, **Monatlich**, **3 Monate**, **6 Monate**, **Jährlich** und **2-jährig**. Wird ein Produkt ausgewählt und die Produktinformationen übernommen, wird dessen Standard-Abrechnungsart vorausgewählt. Die Auswahl kann anschließend bewusst geändert werden und wird in `tblAuftragPos.intAbrechnungsArt` gespeichert. In der Auftragsdetailansicht wird die Abrechnungsart jeder Position angezeigt.

### Auftragspositionen: Produktgruppe, Tarif und Kontierung

Zusätzlich zur Abrechnungsart können an jeder Auftragsposition nun **Produktgruppe**, **Tarif** und **DATEV-Kontierung** gepflegt werden. Beim Übernehmen eines Produkts werden die dort hinterlegten Standardwerte vorausgewählt, bleiben aber auf Positionsebene bewusst änderbar. Produktgruppe und Kontierung sind Pflichtfelder.

Die Tarifauswahl hängt vom Staffeltyp der Position ab. Je nach Typ verwendet JANUS die vorhandenen Staffel-/Tarifstammdaten aus `tblStaffelgruppe`, `tblLinearStaffel`, `tblZeittarife`, `tblBandbreiteStaffel`, `domains.dbo.tblDomainKonditionen` oder `tblBereichsStaffel`. Positionen ohne Staffel-/Tarifabrechnung zeigen **Kein Tarif**. In der Auftragsdetailansicht werden Produktgruppe, Tarif und DATEV-Konto direkt je Position angezeigt, sodass die Kontierung vor einer späteren Übergabe geprüft werden kann.

### Auftragspositionen: Preis und Rabatt

Der in `tblAuftragPos.fEndpreis` gespeicherte Wert ist der **Grundpreis netto vor Rabatt**. Ein vorhandener `fRabattInProzent` wird separat gespeichert. In der Auftragsansicht zeigt JANUS als **Einzelpreis netto** den daraus resultierenden wirksamen Preis mit zwei Nachkommastellen, deutschem Dezimalkomma und Euro-Zeichen. Bei Rabatt werden Grundpreis und Rabatt direkt darunter gemeinsam angezeigt.

In der Positionsbearbeitung sind **Grundpreis netto (€)**, **Rabatt (%)** und der daraus berechnete **Wirksame Einzelpreis netto** räumlich zusammengefasst. Preis- und Rabattwerte werden in deutscher Schreibweise mit zwei Nachkommastellen dargestellt und dürfen mit Komma eingegeben werden. JANUS normalisiert diese Eingaben serverseitig, bevor die unveränderten Datenbankfelder geschrieben werden.

### Auftragspositionen: Bruttopreis

Zusätzlich zum wirksamen Einzelpreis netto zeigt JANUS pro Auftragsposition den **Einzelpreis brutto**. Er wird aus dem auf zwei Nachkommastellen gerundeten Nettopreis nach Rabatt und dem positionsbezogenen MwSt-Satz berechnet. In der Auftragsdetailansicht erscheint der Bruttopreis als eigene Spalte; in der Positionsbearbeitung wird er als read-only Wert live aktualisiert, sobald sich Grundpreis, Rabatt oder MwSt-Satz ändern.

### Auftragspositionen: Umsatzsteuer

Der Umsatzsteuersatz wird an der Auftragsposition gepflegt und nicht mehr pauschal mit 19 % überschrieben. Zur Auswahl stehen die vorhandenen Steuersätze **19 %**, **16 %**, **7 %** und **0 %**. Die historische 16-%-Variante bleibt damit für ältere bzw. entsprechende Abrechnungszeiträume verfügbar. Beim Übernehmen eines Produkts wird dessen hinterlegter Steuerschlüssel vorgeschlagen.

Bei **0 %** weist JANUS darauf hin, dass der steuerliche Grund im Positionstext eindeutig angegeben sein muss, etwa bei einer innergemeinschaftlichen Leistung oder Reverse Charge. Die E-Rechnung prüft diesen Hinweis später nochmals und blockiert unklare 0-%-Fälle. Bestehende historische Sonderwerte werden beim Bearbeiten nicht stillschweigend ersetzt. Der MwSt-Satz ist in der Auftragsdetailansicht direkt an jeder Position sichtbar.

### Mahnwesen

Das Mahnwesen ist auf Basis der vorhandenen Felder in `accountings.dbo.tblRechnung` umgesetzt. Die Zentrale zeigt offene und überfällige Rechnungen, offenen Hauptbetrag, bestehende Mahnstufe, Mahnhistorie, strittige Fälle, Wiedervorlagen und Kundensperren. Für die aktuell offenen Daten werden die Restbeträge aus Rechnungsbetrag abzüglich Zahlungen, Gutschriften und Verlustabschreibungen berechnet; vorhandene Verzugszinsen und Mahngebühren werden separat berücksichtigt.

Die automatische Vorschlagslogik ist bewusst als betriebliche Konfiguration und nicht als Rechtsvorgabe umgesetzt. Standardmäßig wird Stufe 1 sieben Tage nach Fälligkeit vorgeschlagen, Stufe 2 vierzehn Tage nach Mahnung 1 und Stufe 3 vierzehn Tage nach Mahnung 2. Rechnungen mit Ratenzahlung oder als strittig markierte Rechnungen werden nicht automatisch eskaliert. Strittige Rechnungen können mit Grund und Wiedervorlagedatum versehen werden. Die Mahngebühr je neuer Stufe ist konfigurierbar und standardmäßig `0,00 €`; historische bereits gespeicherte Gebühren werden unverändert angezeigt.

Für jede fällige Mahnstufe kann ein PDF-Mahnschreiben als Vorschau erzeugt werden. Es enthält Empfänger, Rechnungsnummer, Rechnungs- und Fälligkeitsdatum, offenen Rechnungsbetrag, vorhandene bzw. zusätzlich vorgesehene Mahngebühren, Verzugszinsen, Gesamtbetrag und eine konfigurierbare Zahlungsfrist. Vorschauen tragen den Hinweis **VORSCHAU** und verändern keine Daten.

Nach dem ausdrücklichen Buchen einer Mahnstufe kann das zugehörige Mahnschreiben direkt per E-Mail versendet werden. Der E-Mail-Versand verwendet dasselbe zentrale SMTP-Profil wie der Rechnungsversand, erzeugt für den Anhang jedoch ein Mahnschreiben ohne **VORSCHAU**-Wasserzeichen. Bezahlte oder strittige Rechnungen sowie ein Versand für eine andere als die aktuell gebuchte Mahnstufe werden serverseitig blockiert. Der Mahnungsversand besitzt einen eigenen Freigabeschalter. Solange `DUNNING_MAIL_EXTERNAL_DELIVERY_ENABLED=false` gilt, wird ausschließlich an den konfigurierten internen Testempfänger gesendet und die Kundenadresse nur zur Kontrolle angezeigt und protokolliert.

Die vorbereiteten produktiven Aktionen können Mahnstufe und Mahndatum buchen, zusätzliche Mahngebühren addieren, Rechnungen als strittig markieren bzw. wieder freigeben sowie eine Kundensperre über alle offenen Rechnungen eines Kunden setzen oder aufheben. Sämtliche Schreibvorgänge werden protokolliert. Sie bleiben bis zur abschließenden Produktivfreigabe durch `DUNNING_WRITES_ENABLED=false` serverseitig blockiert.

Im Adminbereich steht innerhalb des **Rechnungstool-Systemtests** zusätzlich **Mahnwesen testen** zur Verfügung. Der read-only Endtest verwendet ausschließlich reale Bestandsfälle. Er prüft fällige Mahnstufen 1, 2 und 3 einschließlich offenem Hauptbetrag, vorhandenen Mahngebühren und Verzugszinsen, eine strittige Rechnung ohne automatische Eskalation, eine fällige Wiedervorlage, eine offene Ratenzahlungsrechnung, eine aktive Kundensperre sowie die Erzeugung eines echten Mahnschreiben-PDFs. Zusätzlich ruft der Test kontrolliert eine produktive Schreibmethode auf und erwartet, dass `DUNNING_WRITES_ENABLED=false` den Vorgang vor jedem SQL-Write blockiert. Der bestätigte Lauf vom 19.09.2026 bestand alle neun Prüfungen.

### Rollback und Notfallverfahren

Im selben Adminblock wird der verbindliche **Rollback-&-Notfallablauf** angezeigt. Die Formulierung „Schreibschalter deaktivieren“ bezieht sich ausschließlich auf einen späteren Produktivbetrieb. Solange `INVOICE_WRITES_ENABLED=false` und `DUNNING_WRITES_ENABLED=false` bereits gelten, ist keine Umschaltung erforderlich. Beide Flags sind auf Janus zusätzlich explizit in `/srv/dbapp/app/.env` hinterlegt.

Bei einem schweren Produktionsfehler werden beide Flags auf `false` gesetzt, anschließend unter `/srv/dbapp` der Laravel-Konfigurationscache mit `docker compose exec -T app php artisan config:clear` geleert und der App-Container mit `docker compose restart app` neu gestartet. Danach werden keine weiteren Rechnungs- oder Mahnoperationen ausgeführt, bis der konkrete Fehler abgegrenzt ist.

Die produktive Rechnungserzeugung läuft vollständig innerhalb einer SQL-Transaktion. Rechnungsnummer, `tblRechnung`, `tblAuftragPosBerechnet` und Änderungen an `tblAccountingKonto` werden gemeinsam zurückgerollt, wenn innerhalb des Commit-Ablaufs ein Fehler auftritt. Bereits erzeugte PDF- oder XRechnung-Dateien werden im Fehlerpfad wieder aus `\\janus\Rechnungen` gelöscht. Kann ein Dokument nicht entfernt werden, wird dies als `Invoice rollback could not remove generated document` im Laravel-Log protokolliert und muss manuell geprüft werden.

Vor jeder manuellen Datenkorrektur wird zunächst eine frische CARDEA-Sicherung angelegt. Eine einzelne fehlerhafte Rechnung ist grundsätzlich gezielt zu korrigieren; ein vollständiger Datenbank-Restore ist nur für einen größeren Datenbankschaden vorgesehen und erfolgt ausschließlich in einem Wartungsfenster bei gestoppten Schreibzugriffen. Nach Restore oder manueller Korrektur werden Rechnungszähler, betroffene Rechnungs-/Positionsdatensätze und die Dateiablage geprüft, bevor die jeweils betroffene Schreibfunktion bewusst wieder freigegeben wird.

Die kontrollierte Bearbeitungsstufe vor der PDF-Erzeugung ist umgesetzt. In der modernen Ansicht können die Beschreibungstexte der erzeugten Dokumentzeilen sowie ein zusätzlicher Rechnungshinweis angepasst und anschließend ausdrücklich bestätigt werden. Netto, Umsatzsteuersatz, Steuerbetrag und Gesamtsummen sind dabei absichtlich nicht frei editierbar. Der bestätigte Bearbeitungsstand wird an einen Fingerprint aus Dokumentzeilen, Netto, Steuer und Brutto gebunden. Verändert sich danach die zugrunde liegende Berechnung, wird der Bearbeitungsstand automatisch als veraltet verworfen. Bestätigung und Verwerfen werden mit Benutzer und Änderungen im Anwendungslog protokolliert. Der Bearbeitungsstand selbst liegt nur in der Benutzersitzung und verändert keine Auftrags- oder Rechnungsdaten. PDF-Vorschau und spätere produktive PDF-Erzeugung verwenden denselben bestätigten Stand.

Die Rechnungsausgabe verwendet inzwischen nicht mehr die separat nachgebaute HTML-/DomPDF-Vorlage. Grundlage ist die aus der historischen `Rechnung-4.dot` unverändert nach DOCX konvertierte Word-Vorlage unter `resources/invoicing/Rechnung-4.docx`. Janus befüllt deren vorhandene Word-Formularfelder für Kundennummer, Auftragsnummer, Buchungskonto, E-Mail, USt-ID des Empfängers, Rechnungsdatum, Empfänger, Dokumentart, Rechnungsnummer, Zahlungsbedingung, Skonto und Rücklastschrifttext. Die Positionstabelle wird mit Zeilen im Stil der historischen Musterrechnung erweitert; Netto-, Steuer- und Bruttosummen werden aus dem bestätigten Testlauf übernommen. Anschließend konvertiert LibreOffice im App-Container das erzeugte DOCX im Headless-Modus nach PDF. Dadurch bleiben Logo, Kopfbereich, Textfelder, Firmen- und Bankfuß sowie die Seitengeometrie der bisherigen Vorlage erhalten. Vorschauen tragen im Dokumenttitel ausdrücklich den Zusatz **VORSCHAU**, während eine spätere produktive Rechnung dieselbe Vorlage ohne Vorschaukennzeichnung verwendet. Das originale `.dot` unter `reference/midas-invoice-templates/originals/` bleibt unverändert und dient weiterhin als Referenz.

Die frühere HTML-PDF-Vorlage bleibt vorerst nur als technische Altimplementierung im Projekt, wird aber weder für die PDF-Vorschau noch für die produktive Rechnungserzeugung verwendet.

Für mehrseitige Rechnungen wurde die Word-Vorlage zusätzlich gehärtet: Die Tabellenkopfzeile ist als wiederholte Kopfzeile markiert, Positions- und Summenzeilen dürfen nicht über einen Seitenumbruch zerrissen werden, und mehrzeilige Positionsbeschreibungen sowie zusätzliche Rechnungshinweise werden mit echten Word-Zeilenumbrüchen erhalten. Ein Stresstest mit 24 dreizeiligen Positionen erzeugt eine dreiseitige Rechnung ohne Konvertierungsfehler. Der Firmen-/Bankfuß bleibt über die vorhandene Word-Fußzeile auf den Seiten erhalten; der Geschäftsführertext wurde bereits so umgebrochen, dass `Tamás Lányi` nicht mehr außerhalb des rechten Seitenrandes liegt.

Die historische Artikelzeile zwischen Positionsnummer und MwSt. ist im Layout ebenfalls wieder vorhanden. Die konkrete Quelle der in der Referenzrechnung `2026001462` angezeigten Artikelnummer `(04412)` konnte jedoch weder in `tblProdukt`, `tblAuftragPos`, `tblAuftragPosBerechnet` noch in ähnlich benannten Artikel-/Produktfeldern bestätigt werden. Die Rechnungserzeugung unterstützt deshalb bereits ein optionales `articleNumber` pro Dokumentzeile, lässt die Artikelzeile aber leer, solange die Altquelle nicht eindeutig identifiziert ist. Janus erfindet an dieser Stelle bewusst keine Zuordnung aus interner Produkt-, Positions- oder DATEV-ID.

Dieses Kapitel wird bei jeder umgesetzten Funktion ergänzt, damit das Bedienhandbuch stets dem tatsächlich freigegebenen Funktionsstand entspricht.

## 7. Dokumentation und SQL

Technische Details des Rechnungstools werden in der allgemeinen **Technischen Doku** gepflegt. Alle bestätigten SQL-Abfragen und Berechtigungs-Statements des Rechnungstools werden im bestehenden **SQL-Statement-Wiki** ergänzt. Dieses Handbuch enthält dagegen nur den tatsächlichen Bedienablauf des Rechnungstools.

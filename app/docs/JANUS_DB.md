# JANUS-DB

## Zweck

`janus-db` ist die zukünftige PostgreSQL-Zielplattform für JANUS. Der Server wird zunächst parallel zum bestehenden SQL-Server-2019-System CARDEA betrieben. Die produktiven Datenbanken `accountings`, `domains` und `topsnetdb_safe` verbleiben bis zu einer separat getesteten und freigegebenen Migration auf CARDEA.

Ziel ist, PostgreSQL zunächst als zusätzliche Testplattform aufzubauen, Daten und Schema kontrolliert aus Microsoft SQL Server zu übernehmen und JANUS anschließend schrittweise gegen PostgreSQL zu testen. Eine produktive Umschaltung erfolgt ausdrücklich nicht im Rahmen der Grundinstallation.

## System

- Hostname: `janus-db`
- Betriebssystem: Debian 13
- Rolle: PostgreSQL-Test- und spätere Zielplattform für JANUS
- Status 08.10.2026: PostgreSQL 17.11 installiert und betriebsbereit; `domains` vollständig migriert/validiert, `accountings` weitgehend migriert/validiert, `topsnetdb_safe` noch offen
- GUI: nicht erforderlich

## Hardware / VM

Bestätigter Ist-Stand am 07.10.2026:

- Virtualisierung: Microsoft Hyper-V
- virtuelle Festplatte: 250 GiB laut Linux / 268,4 GB im Debian-Installer
- RAM: 15 GiB nutzbar, entspricht 16 GB bereitgestellt
- Swap: 7,4 GiB nutzbar, entspricht 8 GB angelegt
- Architektur: x86-64
- Kernel: Linux 6.12.111+deb13-amd64
- Netzwerkinterface: `eth0`
- MAC-Adresse: `00:15:5d:a0:13:06`
- aktuelle IPv4-Adresse: `10.79.160.154/24`, derzeit per DHCP
- Default-Gateway: `10.79.160.1`
- DNS-Suffix: `topsnet-ads.tops.net`
- DNS-Server: `10.79.160.32` und `10.79.160.8`
- Netzwerk: 1 Gbit/s ausreichend
- Storage: SSD/NVMe empfohlen
- aktuell erkannte CPU-Anzahl: **4 vCPU**

Damit entspricht die VM jetzt der vorgesehenen Ausstattung für Aufbau und Migration: **4 vCPU / 16 GB RAM / 250 GiB Disk**. Bei späterer produktiver Nutzung kann abhängig von realer Last auf etwa 8 vCPU / 32 GB RAM erweitert werden.

## Partitionierung und LVM

Volume Group:

- `janus-db-vg`

| LV | Größe | Dateisystem | Mountpoint | Zweck |
| --- | ---: | --- | --- | --- |
| `root` | 40 GB geplant / 37,3 GiB LV | ext4 | `/` | Betriebssystem |
| `var` | 20 GB geplant / 18,6 GiB LV | ext4 | `/var` | variable Systemdaten und Logs |
| `swap` | 8 GB geplant / 7,4 GiB LV | Swap | - | Auslagerungsspeicher |
| `postgresql` | 180 GB geplant / 167,6 GiB LV | ext4 | `/var/lib/postgresql` | PostgreSQL-Datenverzeichnis |

Bestätigter Mount-Stand:

- `/`: 37 GiB, ca. 34 GiB frei
- `/var`: 19 GiB, ca. 18 GiB frei
- `/var/lib/postgresql`: 164 GiB nutzbar, ca. 163 GiB frei
- Swap: 7,4 GiB, derzeit unbenutzt
- EFI-Systempartition: ca. 976 MiB
- `/boot`: ca. 977 MiB ext4
- reservierte ext4-Blöcke auf dem PostgreSQL-LV auf 1 % reduziert
- die Abweichung zwischen den geplanten GB-Werten und `lsblk`/`df` ist die übliche Dezimal-/GiB-Darstellung und kein Größenfehler

## Zeit und NTP

Bestätigter Stand am 07.10.2026:
- Zeitzone: `Europe/Berlin`
- Systemzeit synchronisiert: ja
- NTP-Dienst: aktiv
- RTC in UTC

## Nächste Basisschritte

Vor Installation von PostgreSQL:

```bash
hostnamectl
df -h
lsblk
free -h
ip addr
```

Danach:

1. Debian aktualisieren.
2. endgültige Netzwerkkonfiguration festlegen.
3. Namensauflösung für `janus-db` prüfen.
4. SSH-Zugriff prüfen und absichern.
5. Zeitsynchronisation kontrollieren.
6. Mount von `/var/lib/postgresql` prüfen.
7. PostgreSQL installieren.
8. Netzwerkzugriff nur für benötigte JANUS-/Admin-Systeme erlauben.
9. Backup- und Restore-Konzept einrichten und testen.
10. PostgreSQL-Rollen und Datenbank(en) für JANUS anlegen.
11. MSSQL→PostgreSQL-Migration zunächst ausschließlich testweise durchführen.

## Geplante Migration Microsoft SQL Server → PostgreSQL

1. SQL-Server-Schema inventarisieren: Tabellen, Primär- und Fremdschlüssel, Identity-Spalten, Defaults, Views, Trigger, Funktionen und Stored Procedures.
2. SQL-Server-spezifische Datentypen und Konstrukte erfassen.
3. PostgreSQL-Zielschema erzeugen.
4. Datentypen explizit abbilden, z. B. `bit` → `boolean`, `uniqueidentifier` → `uuid`.
5. Daten zunächst read-only importieren.
6. Zeilenzahlen, Schlüsselbereiche und fachliche Kontrollsummen zwischen CARDEA und PostgreSQL vergleichen.
7. JANUS mit zusätzlicher PostgreSQL-Verbindung parallel testen.
8. Module schrittweise gegen PostgreSQL prüfen.
9. Schreibtests nur kontrolliert und mit Rückfallmöglichkeit durchführen.
10. Produktivumschaltung erst nach vollständiger technischer und fachlicher Abnahme.

## Aktueller PostgreSQL-Migrationsstand (08.10.2026)

### PostgreSQL-Grundkonfiguration

- PostgreSQL-Version: **17.11**
- Datenverzeichnis: `/var/lib/postgresql/17/main`
- `listen_addresses = 'localhost,10.79.160.154'`
- Zugriff im internen Netz über `pg_hba.conf` mit `10.79.160.0/24 scram-sha-256`
- PostgreSQL-Rolle für JANUS/Migration: `janus`
- Zielprinzip: `accountings`, `domains` und `topsnetdb_safe` bleiben als **getrennte PostgreSQL-Datenbanken** bestehen.
- JANUS bleibt bis zur vollständigen Migration und Abnahme aller drei Datenbanken auf MSSQL/CARDEA. Ein Teil-Cutover ist nicht vorgesehen.
- Die zusätzlich vorhandene PostgreSQL-Datenbank `janus` ist keine der drei zu migrierenden Fachdatenbanken.

Der PostgreSQL-LV hat rund 164 GiB nutzbare Kapazität. Nach dem vollständigen `accountings`-Import waren rund 81 GiB belegt und 82 GiB frei (50 %). Aufgrund der vorhandenen Zwei-Jahres-Retention der großen Accountingtabellen ist derzeit keine Storage-Erweiterung erforderlich.

### Migration `domains`

`domains` ist technisch und fachlich vollständig migriert und validiert. SQL-Server-Legacyobjekte wie `dtproperties`, `sysdiagrams` und Diagramm-Hilfsroutinen wurden bewusst nicht übernommen.

Bestätigter Zielstand:

- 32 fachliche Tabellen
- 40.306 Datensätze
- 29 Primärschlüssel
- 27 Fremdschlüssel
- 37 Indizes
- 32 Sequenzen
- 58 Defaults, davon 32 Sequenz-Defaults und 26 fachliche Defaults
- 3 fachlich benötigte Routinen: `dbo.gethandleidbyhandlename`, `dbo.updatedomainklartextname`, `dbo.deletedbdomain`
- Daten-Refresh erfolgreich mit 0 Importfehlern

Für wiederholbare Daten-Refreshes existieren `/opt/janus-db-migration/domains/domains-data-only.load` und `/opt/janus-db-migration/domains/refresh-domains.sh`. Schema, Defaults und Routinen bleiben dabei erhalten.

### Migration `accountings`

Der vollständige pgloader-Lauf für `accountings` wurde erfolgreich abgeschlossen:

- 82 fachliche Tabellen
- **287.204.983 Datensätze**
- ca. **36,4 GB** durch pgloader übertragene Nutzdaten
- Laufzeit: **2:25:51.797**
- 194 Indizes
- 73 Sequenzen
- 71 Primärschlüssel

Für große Tabellen musste pgloader ressourcenschonend mit `workers = 2`, `concurrency = 1`, `batch rows = 2500`, `batch size = 2MB`, `prefetch rows = 5000` und `max parallel create index = 1` betrieben werden. Ein erster Lauf mit höheren Parallelitäts-/Speicheranforderungen scheiterte am SBCL-Heap; ein Lauf mit nur einem Worker blieb im Reader-Pfad hängen.

#### Sonderfall `tblPort`

`tblPort.decOverrunLimit` enthält Werte bis `18446744073709551616` (2^64). pgloader scheiterte bei der Konvertierung dieses MSSQL-`decimal(28,0)`-Werts, obwohl das PostgreSQL-Ziel `numeric` geeignet ist. Deshalb wird `tblPort` mit dem separaten Skript

`/opt/janus-db-migration/accountings/import-tblport.py`

direkt über `pymssql` und `psycopg` übertragen. Der Lauf wurde mit 811 Datensätzen sowie identischem MIN/MAX erfolgreich validiert. Künftige `accountings`-Data-only-Refreshes müssen `tblPort` aus pgloader ausschließen und anschließend dieses Skript ausführen.

#### Fremdschlüssel

Im PostgreSQL-Ziel sind exakt die zwei im MSSQL-System tatsächlich aktiven fachlichen Fremdschlüssel vorhanden: `fk_mahnung` und `fk_rechnung`. Neun weitere MSSQL-FKs sind im Quellsystem gleichzeitig `is_disabled = 1`, `is_not_trusted = 1` und `is_not_for_replication = 1` und werden deshalb bewusst nicht übernommen. Beim ersten pgloader-Import war `fk_tbldomains_tbldomainregistraturen` trotz deaktiviertem Quellstatus zusätzlich angelegt worden; dieser FK wurde am 08.10.2026 entfernt. Ein PostgreSQL-`NOT VALID` wäre kein gleichwertiger Ersatz, weil er neue Schreibvorgänge trotzdem erzwingen würde.

#### Defaults

Die 188 fachlichen MSSQL-Defaults wurden vollständig typgerecht nach PostgreSQL übertragen. Zusammen mit 73 Sequence-Defaults ergibt die Abschlussprüfung:

- **261 Defaults gesamt**
- **188 fachliche Defaults**
- **73 Sequence-Defaults**

Dabei wurden unter anderem `newid()` zu `gen_random_uuid()`, `getdate()` zu `CURRENT_TIMESTAMP`, `dateadd(day,-90,getdate())` zu `CURRENT_TIMESTAMP - INTERVAL '90 days'` sowie MSSQL-Bitwerte passend zu PostgreSQL-`boolean` abgebildet.

#### Trigger und Funktionen

Die beiden aktiven MSSQL-Trigger wurden nicht als fehleranfällige `@@identity`-/Procedure-Kette nachgebaut, sondern als zeilenbasierte PostgreSQL-`BEFORE INSERT`-Trigger:

- `trg_updateverbindungsdauer` auf `dbo.tblanbindungendialinwerte`
- `trg_updateverbindungsdauerandere` auf `dbo.tblaccountingdialinandere`

Beide Trigger wurden per Transaktion getestet. Die Testfälle ergaben korrekt 330 bzw. 135 Sekunden; anschließend erfolgte jeweils `ROLLBACK`.

Die Funktion `dbo.getrechnungsbetragfuerjetzt(integer, timestamptz)` wurde portiert und mit einer realen Rechnung validiert: innerhalb der Skontofrist 11,43 €, nach Ablauf 11,78 €.

Die alten Funktionen `getUTCDateTime` und `TimeSQLtoUnixEpoch` werden nicht portiert. Sie besitzen keine Abhängigkeiten aus anderen MSSQL-Modulen und eine Volltextsuche im JANUS-Code unter `/srv/dbapp` ergab ebenfalls keine Aufrufe.

#### Stored Procedures

Nach Entfernung der SQL-Diagramm-/Legacyobjekte verbleiben in `accountings` 66 fachliche MSSQL-Stored-Procedures. Eine vollständige Suche aller 66 Namen gegen den JANUS-Anwendungscode, mit Ausschluss von `docs`, `vendor`, `node_modules`, `.git` und Logs, ergab **0 direkte Laufzeitaufrufe**.

Daher werden diese Procedures nicht pauschal 1:1 nach PostgreSQL portiert. Fachliche Logik wird nur dort erhalten, wo JANUS sie tatsächlich benötigt. Die aktiven Prüfungen aus `spCheckAufAbrechnungsStart` und `spCheckAufAktuelleAccountings` sind bereits als read-only Laravel-Prüfungen umgesetzt. Die Logik von `UpdateVerbindungsDauer` und `UpdateVerbindungsDauerAndere` wurde durch die beiden PostgreSQL-Trigger ersetzt.

Mehrere alte Procedures besitzen MSSQL-Cross-Database-Zugriffe, z. B. nach `domains` oder `topsnetdb_safe`. Da die PostgreSQL-Zieldatenbanken getrennt bleiben, werden solche Dreiteilnamen nicht blind nachgebaut. Wo zukünftig erforderlich, erfolgt die Orchestrierung vorzugsweise in Laravel; `postgres_fdw` kommt nur gezielt in Betracht.

#### View

Die einzige fachliche View `dbo.tblAuftragDomainsHakenFehlen` wurde nach PostgreSQL portiert. Sie verwendet ausschließlich `accountings`-Tabellen. Die Validierung ergab sowohl auf MSSQL als auch auf PostgreSQL exakt **1 Treffer**.

### `topsnetdb_safe`

`topsnetdb_safe` wurde am 09.10.2026 vollständig nach PostgreSQL migriert und der reproduzierbare Data-only-Refresh erfolgreich validiert. Der bestätigte Zielstand umfasst 19 fachliche Tabellen mit 167.089 Datensätzen, 17 Primärschlüssel, 5 Fremdschlüssel, 36 Indizes, 46 wirksame PostgreSQL-Defaults, 0 Views und 0 Trigger. Die Tabellen `Bild` und `mdb_tblArbeitszeit` besitzen bereits im MSSQL-Quellsystem keinen fachlichen Primärschlüssel und werden daher auch im Ziel bewusst ohne PK geführt.

Alle 5 MSSQL-FKs auf `tblBestellungen` sind im Quellsystem aktiv, aber `is_not_trusted = 1`. Sie werden deshalb in PostgreSQL bewusst als `NOT VALID` geführt (`convalidated = false`), wodurch neue Schreibvorgänge weiterhin geprüft werden, ohne den historischen Altbestand nachträglich als validiert zu deklarieren.

Von 32 fachlichen MSSQL-Default-Constraints sind 31 als wirksame PostgreSQL-Defaults abgebildet; `strTitel DEFAULT NULL` erzeugt in PostgreSQL keinen zählbaren Default. Zusammen mit 15 Sequence-/Identity-Defaults ergibt dies exakt 46 Defaults. `newid()` wurde dabei als `gen_random_uuid()` abgebildet; Bit-/Integer-Defaults wurden anhand des tatsächlichen PostgreSQL-Zieltyps umgesetzt.

Die einzige MSSQL-Funktion `fn_diagramobjects` sowie 7 Diagramm-Procedures sind reine SQL-Server-Diagrammobjekte und werden nicht portiert. Von den verbleibenden 24 fachlichen Stored Procedures wird keine direkt vom JANUS-Anwendungscode aufgerufen; deshalb erfolgt auch hier kein pauschaler 1:1-Port.

Der Data-only-Refresh verwendet `/opt/janus-db-migration/topsnetdb_safe/topsnetdb_safe-data-only.load` und den Wrapper `/opt/janus-db-migration/topsnetdb_safe/refresh-topsnetdb_safe.sh`. Der bestätigte Testlauf vom 09.10.2026 importierte 167.089 Datensätze / 21,1 MB in rund 4,3 Sekunden ohne Fehler, stellte anschließend die 5 FKs wieder als `NOT VALID` her und validierte 19 Tabellen, 17 PKs, 5 FKs, 36 Indizes, 46 Defaults, 0 Trigger und 167.089 Gesamtzeilen.

### JANUS-Kompatibilitätsschicht und paralleler Anwendungstest

Am 09.10.2026 wurde in JANUS eine zentrale MSSQL/PostgreSQL-Kompatibilitätsschicht ergänzt. Ziel ist, die vorhandenen historischen Laravel-Zugriffe wie `DB::connection('sqlsrv_accountings')->table('tblAuftrag')` und die bestehenden Eloquent-Modelle nicht an hunderten Stellen einzeln umzubenennen.

Die physischen PostgreSQL-Verbindungen heißen `pgsql_accountings`, `pgsql_domains` und `pgsql_topsnetdb_safe`. Die bisherigen `sqlsrv_*`-Namen bleiben als logische Anwendungsslots bestehen. Über `config/janus_database.php` und die drei Umgebungsvariablen `JANUS_DB_BACKEND_ACCOUNTINGS`, `JANUS_DB_BACKEND_DOMAINS` und `JANUS_DB_BACKEND_TOPSNETDB_SAFE` kann jeder logische Slot zentral zwischen `sqlserver` und `postgres` geroutet werden. Bis zum kontrollierten Cutover bleibt standardmäßig `sqlserver` aktiv. Vor einer Umschaltung werden die aktuellen MSSQL-Konfigurationen zusätzlich als `mssql_accountings`, `mssql_domains` und `mssql_topsnetdb_safe` verfügbar gehalten, damit Paritätsvergleiche und Rollback-Prüfungen weiterhin direkt auf CARDEA zugreifen können.

Da pgloader PostgreSQL-Bezeichner überwiegend kleingeschrieben anlegt, JANUS aber historische MSSQL-Schreibweisen wie `tblKunde`, `tblAuftrag` oder `intID` verwendet, wird pro PostgreSQL-Datenbank das Schema `janus_compat` erzeugt. Es enthält einfache, automatisch aktualisierbare Views mit den originalen MSSQL-Tabellen- und Spaltennamen und verweist auf die realen Tabellen im Schema `dbo`. Die PostgreSQL-Verbindungen verwenden den Suchpfad `janus_compat,dbo`. Dadurch funktionieren Laravel Query Builder und Eloquent mit den bisherigen Namen, ohne die Basistabellen umzubenennen.

Der Neuaufbau erfolgt reproduzierbar mit:

```bash
php artisan db:postgres-compat
```

Optional kann nur eine Datenbank neu aufgebaut werden:

```bash
php artisan db:postgres-compat accountings
php artisan db:postgres-compat domains
php artisan db:postgres-compat topsnetdb_safe
```

Der bestätigte Lauf erzeugte:

- `accountings`: 82 Compatibility-Views / 705 Spalten
- `domains`: 32 Compatibility-Views / 226 Spalten
- `topsnetdb_safe`: 19 Compatibility-Views / 204 Spalten

Für read-only Paritätsprüfungen existiert zusätzlich:

```bash
php artisan db:postgres-parity
```

Der Test vom 09.10.2026 verglich kritische Tabellen parallel gegen MSSQL und PostgreSQL. Alle geprüften Rowcounts waren identisch, unter anderem `tblAuftrag` 3.309, `tblAuftragPos` 19.710, `tblRechnung` 73.994, `tblAnbindungen` 7.645, `tblPort` 811, `tblDomains` 1.066, `tblDomainEintraege` 14.521, `tblKunde` 1.437 und `tblArbeitszeit` 161.251. Zusätzlich wurde JANUS in einem separaten Prozess testweise mit allen drei logischen Backends auf PostgreSQL geroutet. Die historischen Connection-Namen lieferten dabei tatsächlich den Treiber `pgsql`; Zugriffe auf Auftrag 4316, die Domain-Tabelle und Kunde 6432 funktionierten über die unveränderten MSSQL-Bezeichner. Join- und Aggregat-Smoke-Tests für Auftrag/Positionen, Rechnungen und Anbindungen waren ebenfalls fachlich identisch. Numerische MSSQL-Werte können über PDO als Strings und über PostgreSQL als Integer zurückkommen; dies ist ein PHP-Typunterschied, kein Datenunterschied.

Die bestehende Laravel-Testsuite wurde nach der Umstellung vollständig ausgeführt: **23 Tests / 99 Assertions, vollständig erfolgreich**.

#### Neutralisierung der SQL-Dialekte und Datumssemantik

Die bei der ersten Parallelprüfung gefundenen SQL-Server-spezifischen Laufzeitstellen wurden am 09.10.2026 neutralisiert. `DATEFROMPARTS`, `DATEADD`, `GETDATE()`, `ISNULL`, `CONVERT(NVARCHAR...)`, `OUTPUT INSERTED` sowie die Lock-Hints `UPDLOCK/HOLDLOCK` werden in den fachlichen JANUS-Laufzeitpfaden nicht mehr verwendet. Inserts mit Rückgabe der ID nutzen Laravel-`insertGetId`, Sperren `lockForUpdate`, Nullbehandlung `COALESCE` beziehungsweise Query Builder und Datumsfilter `whereDate`. `SELECT TOP` verbleibt ausschließlich im `SqlServerBackupService`; dieser Dienst ist absichtlich an die physischen `mssql_*`-Verbindungen gebunden und bleibt eine reine CARDEA-Backupfunktion.

Bei den Datumsvergleichen zeigte sich zusätzlich ein ODBC-Sonderfall: ein direkt gebundener ISO-Datumsstring in einem normalen `where` lieferte auf SQL Server bei historischen `datetime`-Spalten nicht zuverlässig dieselbe Semantik wie PostgreSQL. Die fachlich datumsbezogenen Filter wurden deshalb auf Laravels `whereDate` umgestellt. Damit liefern beide Treiber dieselben Kandidaten.

Ein zweites Problem entstand durch pgloader: historische SQL-Server-`datetime`/`smalldatetime`-Werte wurden als PostgreSQL-`timestamptz` importiert. SQL Server behandelt diese Werte jedoch als zeitzonenlose Wall-Clock-Zeit. JANUS normalisiert DB-Zeitwerte deshalb zentral über `App\Support\LegacyDbDate`: ein PostgreSQL-Offset wird beim Einlesen bewusst nicht als Zeitverschiebung interpretiert, sondern die ursprüngliche lokale Uhrzeit wie im MSSQL-Bestand beibehalten. Dafür existieren drei Unit-Tests.

Nach diesen Korrekturen wurde der komplette Rechnungs-Konsistenzlauf einmal gegen MSSQL und einmal mit **allen drei logischen JANUS-Datenbanken auf PostgreSQL** ausgeführt. Beide Läufe lieferten exakt dieselben **40 Auffälligkeiten**, einschließlich identischer Reihenfolge und Texte (`exact=YES`). Auch das Mahnwesen lieferte dieselben Kennzahlen: 387 offene Rechnungen, 370 überfällige, 13 strittige und 13 Wiedervorlagen; der offene Überfälligkeitsbetrag war bis auf reine Float-Darstellung identisch. Der echte PostgreSQL-Lauf von `invoice:check-consistency` endete regulär mit „40 Auffälligkeiten“ und Exit-Code 0.

Die vollständige Laravel-Testsuite wurde anschließend erneut ausgeführt: **26 Tests / 105 Assertions, vollständig erfolgreich**. Darin enthalten sind die neuen Tests für die Legacy-Datumssemantik.

#### Kontrollierte PostgreSQL-Schreibpfadtests

Die zuvor noch offene Schreibpfadprüfung wurde anschließend ausschließlich auf PostgreSQL und konsequent innerhalb expliziter Transaktionen mit anschließendem `ROLLBACK` durchgeführt. Dabei wurden keine produktiven MSSQL-Daten verändert und nach jedem Test der ursprüngliche PostgreSQL-Zustand verifiziert.

Bestätigt wurden:

- `insertGetId()` über `janus_compat` auf `tblDomains`, `tblAnbindungen` und `tblProdukt`
- normale `UPDATE`-Operationen auf `tblProdukt` und `tblKunde`
- `DELETE` über `janus_compat` auf `tblDomainEintraege`
- `lockForUpdate()` auf `tblAuftrag` und `tblRechnungsnummern`
- Update des Rechnungsnummernzählers innerhalb einer Transaktion mit vollständigem Rollback
- automatische Rücknahme aller erzeugten Testdatensätze und Änderungen nach `ROLLBACK`
- Mahnwesen-Übersicht gegen PostgreSQL mit 370 überfälligen Rechnungen

Konkrete Rücklaufprüfungen ergaben unter anderem: temporär erzeugte Domain nach Rollback nicht vorhanden, temporäre Anbindung nach Rollback nicht vorhanden, Produktänderung vollständig zurückgesetzt, Kunde 6432 vollständig wiederhergestellt, gelöschter Domain-Eintrag nach Rollback wieder vorhanden und Rechnungsnummernzähler auf den ursprünglichen Wert zurückgesetzt.

Damit sind die für den geplanten Backend-Wechsel kritischen generischen CRUD- und Sperrmechanismen der automatisch aktualisierbaren `janus_compat`-Views technisch bestätigt.

#### Gemeinsamer Refresh-Orchestrator

Der gemeinsame Refresh-Orchestrator wurde am 09.10.2026 im JANUS-Repository unter `scripts/janus-db-refresh-all.sh` angelegt. Er ersetzt die drei bereits einzeln validierten Refresh-Wrapper nicht, sondern ruft sie in definierter Reihenfolge auf: `domains`, danach `accountings`, danach `topsnetdb_safe`.

Der Orchestrator besitzt eine globale `flock`-Sperre, einen eigenen Gesamtlog unter `/opt/janus-db-migration/logs/refresh-all-<timestamp>.log`, eine Sicherheitsabfrage vor dem Live-Lauf, `--dry-run` sowie optionale Skip-Schalter für einzelne Datenbanken. Vor dem Start werden alle drei Child-Skripte auf Existenz, Ausführbarkeit und Bash-Syntax geprüft und die drei PostgreSQL-Zieldatenbanken verifiziert. Bricht ein Child-Refresh ab, stoppt der Gesamtlauf sofort mit Fehlerstatus. Nach erfolgreichem Abschluss werden Tabellen, Views, PKs, FKs, Indizes, Defaults und Trigger aller drei PostgreSQL-Datenbanken zusammengefasst.

Die produktive Kopie liegt auf `janus-db` unter `/opt/janus-db-migration/refresh-all.sh`. Der Syntaxcheck und der erste Dry-Run wurden am 09.10.2026 um 09:05 Uhr erfolgreich ausgeführt. Geprüft wurden die drei Child-Wrapper für `domains`, `accountings` und `topsnetdb_safe`, deren Ausführbarkeit/Bash-Syntax sowie die drei PostgreSQL-Zieldatenbanken. Der Dry-Run endete ohne Änderungen mit `Voraussetzungen: OK`; Gesamtlog: `/opt/janus-db-migration/logs/refresh-all-20261009-090513.log`.

Der erste Live-Gesamtlauf startete um 09:08 Uhr und brach bereits im `domains`-Child ab. Ursache war, dass der Domain-Wrapper die vorhandene FreeTDS-Konfiguration `/opt/janus-db-migration/freetds-pgloader.conf` nicht an pgloader übergab. Dadurch trat bei einem CP1252/UTF-8-Zeichen der Fehler `INVALID-UTF8-CONTINUATION-BYTE` auf. Der Wrapper wurde so korrigiert, dass pgloader mit `FREETDSCONF=/opt/janus-db-migration/freetds-pgloader.conf` gestartet wird. Anschließend wurde `domains` am 09.10.2026 um 09:13 Uhr einzeln erneut ausgeführt und erfolgreich beendet: 32 Tabellen, 40.306 Datensätze, 0 Importfehler; die drei Routinen `deletedbdomain`, `gethandleidbyhandlename` und `updatedomainklartextname` blieben vorhanden. Log: `/opt/janus-db-migration/logs/domains-refresh-20261009-091359.log`. Die weiterhin ausgegebenen FreeTDS-Hinweise `Max connections reached, increase value of TDS_MAX_CONN` waren in diesem Lauf nicht fatal und führten zu keinem Daten- oder Importfehler.

Der fortgesetzte Live-Gesamtlauf lief anschließend über `accountings` und `topsnetdb_safe`. `accountings` wurde am 09.10.2026 um 11:52:57 Uhr erfolgreich abgeschlossen; die Strukturprüfung bestätigte 82 Tabellen, 1 View, 71 Primärschlüssel, 2 Fremdschlüssel, 194 Indizes, 261 Defaults und 2 Trigger. `tblPort` enthielt 811 Zeilen mit MIN `4290000000` und MAX `18446744073709551616`. `topsnetdb_safe` wurde unmittelbar danach um 11:53:05 Uhr erfolgreich abgeschlossen; bestätigt wurden 19 Tabellen, 17 Primärschlüssel, 5 Fremdschlüssel als `NOT VALID`, 36 Indizes, 46 Defaults, 0 Trigger und 167.089 Gesamtzeilen. Log: `/opt/janus-db-migration/logs/topsnetdb_safe-refresh-20261009-115257.log`.

Nach dem erfolgreichen Gesamtlauf werden auf dem JANUS-Webserver `php artisan db:postgres-compat` und `php artisan db:postgres-parity` ausgeführt.

Der vollständige Live-Gesamtlauf des Refresh-Orchestrators wurde am 09.10.2026 erfolgreich abgeschlossen. Abschlusszeit: 11:53:06 Uhr; Gesamtlog: `/opt/janus-db-migration/logs/refresh-all-20261009-091619.log`. Der Zielzustand nach dem Lauf wurde mit 32/82/19 Tabellen für `domains`/`accountings`/`topsnetdb_safe` sowie den erwarteten PK-, FK-, Index-, Default-, View- und Triggerzahlen bestätigt.

Anschließend wurden auf dem JANUS-Webserver die PostgreSQL-Kompatibilitätsviews vollständig neu aufgebaut und die Parität gegen MSSQL geprüft. `db:postgres-compat` erzeugte 82 Views/705 Spalten für `accountings`, 32 Views/226 Spalten für `domains` und 19 Views/204 Spalten für `topsnetdb_safe`. `db:postgres-parity` bestätigte für alle geprüften Tabellen identische Rowcounts zwischen MSSQL und PostgreSQL, darunter `tblAuftrag`, `tblAuftragPos`, `tblRechnung`, `tblAnbindungen`, `tblProdukt`, `tblPort`, `tblStaffelgruppe`, `tblDomains`, `tblDomainKonditionen`, `tblDomainEintraege`, `tblKunde`, `tblAnsprechpartner`, `tblProjekt`, `tblArbeitszeit`, `tblBranchen` und `tblMitarbeiter`. Ergebnis: `Paritätsprüfung: alle geprüften Tabellen stimmen.`

Damit ist der gemeinsame Refresh-/Migrationsablauf technisch vollständig validiert.

#### Admin-Umschalter SQL Server/PostgreSQL

Am 09.10.2026 wurde im JANUS-Adminbereich ein gemeinsamer Backend-Umschalter für `accountings`, `domains` und `topsnetdb_safe` umgesetzt. Teilumschaltungen einzelner Fachdatenbanken sind bewusst ausgeschlossen. Der persistente Zustand wird in `admin_database_backend_states` gespeichert und beim Start jeder Anfrage vor dem logischen Routing der historischen `sqlsrv_*`-Connection-Namen ausgewertet.

Vor einer Umschaltung auf PostgreSQL werden Schutzprüfungen ausgeführt: Rechnungsschreiben und Mahnwesen müssen deaktiviert sein, alle drei PostgreSQL-Profile und alle drei SQL-Server-Rückfallprofile müssen aktiv und zuletzt erfolgreich getestet sein, beide Zielplattformen werden live per `SELECT 1` geprüft, die erwarteten 82/32/19 `janus_compat`-Views müssen vorhanden sein und definierte kritische Tabellen werden per Rowcount zwischen MSSQL und PostgreSQL verglichen. Die Umschaltung wird nur freigegeben, wenn sämtliche Prüfungen grün sind. Zusätzlich ist die manuelle Texteingabe `POSTGRESQL` erforderlich.

Der direkte Rückfall auf SQL Server ist absichtlich unabhängig von einer funktionierenden PostgreSQL-Verbindung. Er prüft die drei SQL-Server-Profile sowie die Live-Erreichbarkeit von `accountings`, `domains` und `topsnetdb_safe`; zur Bestätigung muss `SQLSERVER` eingegeben werden. Damit bleibt der Rückfallweg auch dann verfügbar, wenn PostgreSQL selbst gestört ist. Backend-Wechsel werden mit Zielsystem und AD-Benutzer im Laravel-Log protokolliert.

Die Implementierung wurde mit PHP-Syntaxprüfung, Blade-Compile, Route-Registrierung und der vollständigen Laravel-Suite validiert: **26 Tests / 105 Assertions erfolgreich**. Der Live-Preflight für PostgreSQL ist technisch vollständig grün, sobald die beiden produktiven Schreibschalter deaktiviert werden. Im aktuellen Produktivzustand sind `INVOICE_WRITES_ENABLED=true` und `DUNNING_WRITES_ENABLED=true`; deshalb zeigt der Admin-Umschalter PostgreSQL derzeit korrekt als **BLOCKIERT** an. Der SQL-Server-Rückfallweg wurde live als bereit bestätigt. Eine echte PostgreSQL-Umschaltung wurde bewusst noch nicht durchgeführt, da diese Teil des kontrollierten Cutovers ist.

#### Datenübernahme aus dem Adminbereich

Am 09.10.2026 wurde zusätzlich die Datenübernahme **CARDEA → janus-db** in den JANUS-Adminbereich integriert. JANUS verwendet dafür keinen allgemeinen SSH-Zugang, sondern den dedizierten Benutzer `janus-refresh` mit eigenem ED25519-Schlüssel. Auf `janus-db` erzwingt `authorized_keys` den Dispatcher `/usr/local/bin/janus-refresh-dispatch`; erlaubt sind ausschließlich `status`, `log`, `refresh-all`, `refresh-domains`, `refresh-accountings` und `refresh-tops`. Der Dispatcher ruft über eine eng begrenzte sudoers-Regel `/usr/local/sbin/janus-refresh-root` auf. Port-/Agent-/X11-Forwarding sowie eine normale Shell sind durch `restrict` und den Forced Command ausgeschlossen.

Im Webserver-Stack wird der Schlüssel nur lesend unter `/run/janus-ssh` eingebunden. Für lange Übernahmen wurde der eigene Container `dbapp-migration-worker` mit der Queue `migrations` und sechs Stunden Timeout ergänzt. Die Webanfrage startet daher lediglich einen Hintergrundjob; der mehrstündige `accountings`-Import blockiert weder Browser noch PHP-Webprozess.

Der Adminbereich zeigt SSH-Erreichbarkeit, aktives Backend, laufende Remote-Prozesse/Queue-Status und die letzten Übernahmeläufe. Gestartet werden können der Gesamt-Refresh oder optional `domains`, `accountings` und `topsnetdb_safe` einzeln. Vor dem Start muss `REFRESH` eingegeben werden. Eine Datenübernahme wird serverseitig blockiert, wenn nicht alle drei JANUS-Fachdatenbanken aktuell auf SQL Server geroutet sind, wenn `janus-db` nicht per eingeschränktem SSH erreichbar ist oder bereits ein Refresh/pgloader-Prozess beziehungsweise ein JANUS-Refreshjob läuft.

Nach einem erfolgreichen Remote-Refresh führt der Hintergrundjob automatisch `db:postgres-compat` und danach `db:postgres-parity` aus. Erst wenn auch diese Nachprüfungen erfolgreich sind, erhält der Lauf den Status `succeeded`; Fehler werden mit Abschlusszeit und gekürztem Protokoll in `admin_database_refresh_runs` gespeichert und im Adminbereich angezeigt.

Die Integration wurde ohne erneuten Datenimport validiert: eingeschränktes SSH aus dem App- und Migration-Worker-Container erreichbar, kein laufender Refresh erkannt, letzter Gesamtlog lesbar, Route und Migration aktiv, Blade-Templates erfolgreich kompiliert und vollständige Laravel-Suite **26 Tests / 105 Assertions erfolgreich**. Ein neuer produktiver Refresh wurde für diesen Funktionstest bewusst nicht ausgelöst.

#### Cutover-Vorbereitung gestartet

Am 09.10.2026 wurden die ersten beiden Cutover-Schritte begonnen. Auf `janus` wurden `INVOICE_WRITES_ENABLED=false` und `DUNNING_WRITES_ENABLED=false` gesetzt, der Laravel-Konfigurationscache geleert und `dbapp-app`, `dbapp-scheduler` sowie `dbapp-migration-worker` neu gestartet. Die Laufzeitprüfung bestätigte beide Schreibschalter als `false`; das aktive Backend blieb für `accountings`, `domains` und `topsnetdb_safe` vollständig auf SQL Server. Der PostgreSQL-Preflight war danach vollständig grün.

Anschließend wurde über den neuen Admin-/Queue-Pfad der finale Gesamt-Refresh **CARDEA → janus-db** als Lauf `#1` gestartet. Der Hintergrundjob wechselte auf `running`; auf `janus-db` läuft `/opt/janus-db-migration/refresh-all.sh --yes`. `domains` wurde bereits erfolgreich durchlaufen und `accountings` ist seit 12:27 Uhr aktiv. Gesamtlog: `/opt/janus-db-migration/logs/refresh-all-20261009-122745.log`, aktuelles `accountings`-Log: `/opt/janus-db-migration/logs/accountings-refresh-20261009-122749.log`. Nach erfolgreichem Remote-Refresh führt der Worker automatisch `db:postgres-compat` und `db:postgres-parity` aus.

#### Globale Cutover-Schreibsperre

Am 09.10.2026 wurde im Adminbereich eine globale Cutover-Schreibsperre ergänzt. Der Zustand wird historisiert in `admin_cutover_write_locks`. Bei aktiver Sperre blockiert die globale Middleware `BlockWritesDuringCutover` alle fachlichen `POST`-, `PUT`-, `PATCH`- und `DELETE`-Anfragen außerhalb von `/admin`; sichere Lesezugriffe (`GET`/`HEAD`) bleiben verfügbar. Der komplette Adminbereich ist bewusst ausgenommen, damit Datenrefresh, Backend-Umschaltung und das spätere Aufheben der Sperre weiterhin möglich sind.

Die Sperre wird im Adminbereich mit Status, Aktivierungszeit, Benutzer und optionalem Grund angezeigt. Aktivierung erfordert die Texteingabe `SCHREIBSPERRE`, das Aufheben `FREIGEBEN`. Zusätzlich ist die aktive globale Schreibsperre nun eine zwingende PostgreSQL-Schutzprüfung; solange sie nicht aktiv ist, bleibt die Backend-Umschaltung auf PostgreSQL blockiert.

Validierung: Migration erfolgreich, PHP-/Blade-/Route-Prüfungen erfolgreich, Middleware-Test mit aktiver Sperre lieferte für einen fachlichen POST HTTP 423, während Admin-POST und fachlicher GET weiterhin HTTP 200 lieferten. Der Testzustand wurde transaktional zurückgerollt; die produktive Cutover-Schreibsperre ist nach der Implementierung zunächst **nicht aktiviert**. Vollständige Laravel-Suite: **26 Tests / 105 Assertions erfolgreich**.

#### Cutover-Schreibsperre aktiviert und Nachabgleich durchgeführt

Am 09.10.2026 wurde die globale Cutover-Schreibsperre produktiv aktiviert (`updated_by=cutover-prep`, Grund `Finaler PostgreSQL-Cutover`). Seit diesem Zeitpunkt sind fachliche POST-/PUT-/PATCH-/DELETE-Zugriffe außerhalb des Adminbereichs blockiert; Lesen und Adminfunktionen bleiben verfügbar.

Unmittelbar danach wurde `db:postgres-parity` erneut unter aktiver Schreibsperre ausgeführt. Alle definierten kritischen Tabellen in `accountings`, `domains` und `topsnetdb_safe` stimmen exakt zwischen CARDEA/MSSQL und janus-db/PostgreSQL überein. Zusätzlich wurden für `domains` und `topsnetdb_safe` sämtliche fachlichen Tabellen per exaktem `COUNT(*)` verglichen; es gab keine einzige Abweichung. Damit war für diese beiden kleineren Datenbanken kein zusätzlicher Nachrefresh erforderlich. Der PostgreSQL-Preflight ist nach Aktivierung der Schreibsperre vollständig grün.

#### Rechnungsnummern-Concurrency PostgreSQL-sicher gemacht

Der bekannte Sonderfall im `InvoiceWriteService` wurde vor dem Cutover behoben. Das bisherige `lockForUpdate()` schützt nur eine bereits vorhandene Zählerzeile in `tblRechnungsnummern`; beim ersten Beleg eines neuen Rechnungsjahres existiert diese Zeile noch nicht und zwei parallele Transaktionen könnten deshalb gleichzeitig dieselbe erste Sequenz ableiten.

Vor dem Lesen bzw. Anlegen der Jahreszeile wird nun eine transaktionsgebundene, jahresspezifische Sperre gesetzt. Unter PostgreSQL verwendet JANUS `pg_advisory_xact_lock(124579, <Jahr>)` mit lokalem Lock-Timeout von 10 Sekunden. Unter SQL Server wird äquivalent `sys.sp_getapplock` mit `Exclusive`, `LockOwner=Transaction` und 10 Sekunden Timeout verwendet. Erst danach werden Zählerstand und vorhandene Rechnungen geprüft und die nächste Nummer vergeben. Damit ist auch der Fall „Zählerzeile existiert noch nicht“ serialisiert.

Beide Sperrpfade wurden direkt gegen die produktiven physischen Verbindungen `mssql_accountings` und `pgsql_accountings` innerhalb rückrollbarer Transaktionen erfolgreich getestet (`LOCK_OK`). PHP-Syntax und `git diff --check` sind sauber; die vollständige Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**. Produktive Rechnungsschreibvorgänge wurden dabei nicht aktiviert oder ausgeführt.

#### Produktiver PostgreSQL-Cutover und Smoke-Test

Am 09.10.2026 wurde bei aktiver globaler Cutover-Schreibsperre auf PostgreSQL umgeschaltet. Der PostgreSQL-Preflight war vollständig grün; anschließend wurden alle drei logischen JANUS-Verbindungen gemeinsam auf `postgres` gesetzt. Eine Laufzeitprüfung bestätigte für `accountings`, `domains` und `topsnetdb_safe` jeweils den Treiber `pgsql`. Repräsentative Lesezugriffe lieferten weiterhin die erwarteten Datenmengen (`tblAuftrag=3309`, `tblRechnung=73994`, `tblDomains=1066`, `tblKunde=1437`). Compatibility-Views und Paritätsprüfung liefen erneut erfolgreich.

Beim ersten HTTP-Smoke-Test fiel ausschließlich `/fakturierung` mit HTTP 500 auf. Ursache war ein MSSQL-spezifischer `selectRaw('intAufNr, MAX(datRechnungsDatum) ...')`, dessen unquotierte gemischt geschriebene Bezeichner PostgreSQL in Kleinbuchstaben umwandelte. Die betroffenen Subqueries in `FakturierungController` und `InvoiceDocumentPreviewService` verwenden nun die aktive Query-Grammar zum treiberspezifischen Quoting. Danach lieferte `/fakturierung` HTTP 200. Weitere Smoke-Tests waren ebenfalls erfolgreich: Hauptmenü, Kundenverwaltung, Domain-Eintragen, Administration, DATEV, Produkte, Netze und Mahnwesen jeweils HTTP 200.

Der SQL-Server-Rückfallweg wurde anschließend praktisch getestet: Preflight grün, alle drei Backends gemeinsam auf `sqlserver`, Treiberprüfung `sqlsrv` erfolgreich und Rechnungsbestand lesbar. Danach wurde erneut auf PostgreSQL umgeschaltet; alle drei logischen Verbindungen melden wieder `pgsql`. Die globale Cutover-Schreibsperre bleibt vorerst aktiv, ebenso bleiben `INVOICE_WRITES_ENABLED=false` und `DUNNING_WRITES_ENABLED=false`. Die vollständige Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**.

#### Globale Schreibsperre aufgehoben und PostgreSQL-Schreibpfade getestet

Am 09.10.2026 wurde die globale Cutover-Schreibsperre nach erfolgreichem Cutover aufgehoben (`updated_by=cutover-2026-10-09`, Grund `CRUD-Schreibtests auf PostgreSQL`). Die Middleware lässt fachliche POST-Anfragen wieder passieren; ein direkter Middleware-Test lieferte HTTP 200. Alle drei JANUS-Backends bleiben dabei auf PostgreSQL. Rechnungsschreiben und Mahnwesen bleiben unabhängig davon weiterhin deaktiviert.

Die normalen PostgreSQL-Schreibpfade wurden anschließend transaktional und ohne fachliche Datenänderung geprüft. Über die logischen Verbindungen `sqlsrv_accountings`, `sqlsrv_domains` und `sqlsrv_topsnetdb_safe` wurde jeweils bestätigt, dass tatsächlich der Treiber `pgsql` aktiv ist. Reversible UPDATE-Tests auf bestehenden Datensätzen waren erfolgreich für `tblAuftrag`, `tblAuftragPos`, `tblProdukt`, `tblDomains`, `tblKunde` und `tblAnsprechpartner`; jeder UPDATE betraf genau eine Zeile und der gelesene Wert blieb identisch. Alle Testtransaktionen wurden zurückgerollt. Damit wurden Schreibrechte, Routing über die Compatibility-Views und die grundlegende PostgreSQL-Update-Fähigkeit für die zentralen Fachbereiche bestätigt.

Die vollständige Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**. Aktueller Zustand: alle drei JANUS-Fachdatenbanken auf PostgreSQL, globale Cutover-Schreibsperre aus, `INVOICE_WRITES_ENABLED=false`, `DUNNING_WRITES_ENABLED=false`.

#### Rechnungsschreiben und Mahnwesen auf PostgreSQL freigegeben

Am 09.10.2026 wurde zunächst `INVOICE_WRITES_ENABLED=true` gesetzt, der Laravel-Konfigurationscache geleert und App/Scheduler neu gestartet. Die Laufzeitprüfung bestätigte PostgreSQL als aktives Backend und die Invoice-Readiness vollständig: Schreibfunktion aktiv, alle benötigten SELECT/INSERT/UPDATE/DELETE-Rechte vorhanden, Rechnungsablage `/mnt/rechnungen` schreibbereit und Dokumentrenderer verfügbar. Der Rechnungsnummern-Pfad wurde innerhalb einer expliziten PostgreSQL-Transaktion geprüft: Nummer `2026001637` wurde ausgehend von Zählerstand `1636` reserviert und der Zähler danach durch Rollback wieder auf `1636` zurückgesetzt. `/fakturierung` lieferte mit aktivierter Schreibfunktion HTTP 200. Es wurde dabei bewusst keine echte Rechnung erzeugt.

Anschließend wurde `DUNNING_WRITES_ENABLED=true` gesetzt, Konfiguration neu geladen und App/Scheduler erneut gestartet. Ein schreibender Mahnwesen-Test wurde gegen PostgreSQL mit Rechnung `intID=149138` innerhalb einer expliziten Transaktion durchgeführt: `markDisputed()` setzte `bolRechnungStrittig=true` und den Testgrund `JANUS PostgreSQL Cutover-Test`; nach Rollback standen `bolRechnungStrittig=false` und der Grund wieder auf `NULL`. Damit ist der reale `DunningWriteService`-Schreibpfad auf PostgreSQL bestätigt, ohne Fachdaten dauerhaft zu verändern. `/fakturierung/mahnwesen` lieferte HTTP 200.

Aktueller Zustand: alle drei JANUS-Fachdatenbanken auf PostgreSQL, globale Cutover-Schreibsperre aus, `INVOICE_WRITES_ENABLED=true`, `DUNNING_WRITES_ENABLED=true`. Die vollständige Laravel-Suite bleibt bei **26 Tests / 105 Assertions erfolgreich**.

#### Breiter fachlicher Smoke-Test nach Cutover

Der breite fachliche Smoke-Test über Classic- und Modern-Frontend wurde am 09.10.2026 durchgeführt. Dabei wurden die zentralen JANUS-Module, dynamische Detail-/Edit-Seiten, Such-/Filterpfade, Rechnungsvorschau sowie XLSX-Exporte gegen das aktive PostgreSQL-Backend geprüft. Gefundene PostgreSQL-Spezialfälle wurden unmittelbar korrigiert: unquoted Mixed-Case-Spalten in Raw-SQL (DNS-Einträge, Domain-Kundenzuordnung, SMS, Anbindungsfilter), SQL-Server-spezifisches `nvarchar(max)` in Wiedervorlagen, ein Case-Mismatch bei `tblAbrechnungsart` sowie verbliebene `NEWID()`-Ausdrücke in Neuanlagepfaden. Rowguids werden dort nun anwendungsseitig als UUID erzeugt.

Nach den Korrekturen laufen die statischen Kernrouten ohne HTTP-500-Fehler; repräsentative dynamische Seiten und die zuvor fehlerhaften Filter liefern ebenfalls erfolgreich. Rechnungsvorschau und XLSX-Exporte wurden real erzeugt. Ein transaktionaler Produkt-Insert über die logische PostgreSQL-Verbindung war erfolgreich und wurde vollständig zurückgerollt. Details und Fehleranalyse stehen im `TESTPROTOKOLL.md`. Laravel-Suite weiterhin **26 Tests / 105 Assertions erfolgreich**.

#### Konfigurierbares JANUS-Backup auf ALDERAAN

Am 09.10.2026 wurde der produktive Backupbereich für PostgreSQL und die Webapp in den JANUS-Adminbereich integriert. Ziel ist standardmäßig `//alderaan/Backup_Janus` mit den Unterordnern `DB` und `Webapp`. Ziel, Unterordner, Aktivierung des jeweiligen Zeitplans, Uhrzeit, Wochentage und Aufbewahrungsdauer sind im Adminbereich getrennt konfigurierbar. Automatische Läufe bleiben nach der Ersteinrichtung bewusst deaktiviert, bis ein gewünschter Zeitplan fachlich festgelegt wurde.

Die Architektur wurde anschließend korrigiert: **PostgreSQL-Backups laufen nicht mehr über den Webserver `janus`.** Für DB-Sicherungen stößt JANUS ausschließlich einen eingeschränkten SSH-Remotejob auf `janus-db` an. Dort erzeugt der lokale PostgreSQL-Server die Custom-Dumps von `accountings`, `domains` und `topsnetdb_safe` mit `pg_dump -Fc --no-owner --no-acl` und schreibt sie über einen temporären CIFS-Mount direkt nach `//alderaan/Backup_Janus/DB`. Auf `janus` entsteht dabei keine Zwischenkopie der produktiven Datenbanken.

Für diesen Pfad wurde auf `janus` ein eigener ED25519-Schlüssel `/srv/dbapp/ssh/janus_db_backup` erzeugt. Der Backup-Worker erhält den Schlüssel read-only. Auf `janus-db` ist dafür ein separater, ausschließlich per Forced Command nutzbarer Benutzer `janus-backup` vorgesehen. Der vorbereitete Installer `scripts/install-janus-db-backup.sh` legt Dispatcher, eng begrenzten sudo-Zugriff, CIFS-Unterstützung und die serverseitige Backup-Routine an. Die DB-SMB-Zugangsdaten liegen danach ausschließlich auf `janus-db` in `/etc/janus-backup.credentials` (root:root, 0600). Der vorhandene Refresh-Zugang `janus-refresh` wird dabei nicht verändert.

Der DB-Fortschritt wird vom Remotejob zeilenweise an JANUS zurückgemeldet. Der Admin zeigt aktuelle Phase, Prozentwert und bereits geschriebene Bytes. Da `pg_dump` selbst keinen belastbaren Prozentwert liefert, ist der Zwischenfortschritt innerhalb eines einzelnen Dumps größenbasiert angenähert; abgeschlossene Datenbanken und der Endstatus sind exakt. Die Aufbewahrungsbereinigung für DB-Dumps läuft ebenfalls direkt auf `janus-db` am gemounteten Backupziel.

Die **Webapp-Sicherung bleibt auf `janus`**. Sie erstellt einen Dump der internen JANUS-Systemdatenbank und archiviert Anwendung, Compose-/Docker-Konfiguration und persistente Daten als komprimiertes TAR-Archiv. `vendor`, `node_modules`, Git-Metadaten sowie Cache-/Log-Inhalte werden ausgelassen. Die Webapp-SMB-Credentials bleiben dafür auf `janus` und werden read-only in App/Backup-Worker eingebunden.

Der bisherige Testdump von `domains` (808.208 Byte) war ausdrücklich nur ein lokaler `pg_dump`-Verbindungstest im JANUS-App-Container und wurde anschließend gelöscht; er war **keine** Sicherung nach ALDERAAN. Der vollständige Webapp-Testlauf dagegen wurde real nach `Webapp` übertragen und erfolgreich abgeschlossen: `JANUS_Webapp_20261009_225527.tar.gz`, ca. 102,4 MB.

Die bisherigen CARDEA-SQL-Server-Backups bleiben separat als Legacy-/Rollback-Sicherung erhalten.

Der serverseitige DB-Backup-Remotezugang wurde anschließend auf `janus-db` installiert und `/etc/janus-backup.credentials` dort mit dem AD-Benutzer `janus4backup` hinterlegt. Der direkte Zieltest über den neuen eingeschränkten Remotezugang war erfolgreich: `janus-db` konnte `//alderaan/Backup_Janus/DB` per CIFS einbinden, eine Testdatei schreiben, prüfen und wieder löschen. Rückmeldung des Remotejobs: `RESULT|OK|SMB-Ziel auf janus-db ist schreibbar.` Damit ist die Verbindungskette **janus-db → ALDERAAN** einschließlich Authentisierung und Schreibrecht bestätigt. Ein vollständiger PostgreSQL-Dump-Lauf wurde dabei noch nicht gestartet.

#### Zahlungsstatus bezahlt/offen

Die Access-Funktion zum Umschalten des Zahlungsstatus ist in JANUS wieder vorhanden. Offene Rechnungen können mit Bezahldatum als bezahlt markiert werden. Bereits bezahlte Rechnungen können über **Wieder auf offen setzen** zurückgesetzt werden. Dabei werden ausschließlich `boolBezahlt`, `datBezahlDatum` und `fBezahlterBetrag` konsistent auf offen / NULL / 0 gesetzt. Mahn- und übrige Rechnungsdaten bleiben unverändert. Beide Aktionen laufen getrennt, transaktional und werden protokolliert; der Offen-Rückweg verwendet `POST /rechnungen/{rechnung}/offen`.

#### Domain-Anbindung auf andere Konditionsposition umstellen

Bestehende Domain-Accounting-Anbindungen können in der Anbindungsmaske auf eine andere Auftragsposition umgehängt werden. Dazu ist `tblAnbindungen.intAuftragsPos` in Classic und Modern editierbar. Für Domain-Accounting wird serverseitig geprüft, dass die Zielposition existiert, zum selben Kunden gehört und `tblAuftragPos.intStaffelTyp = 5` besitzt. Die Auftrags-ID wird nicht separat geschrieben, sondern ergibt sich weiterhin aus der gewählten Auftragsposition.

Beim bloßen Wechsel der Auftragsposition werden unveränderte historische technische Referenzen nicht erneut auf Existenz geprüft. Wird `intTyp` oder `intAnbindungReferenz` geändert, greift die normale Referenzprüfung weiterhin. Reversibler Test am 09.11.2026: Anbindung 13074 wurde innerhalb einer Transaktion von Auftragsposition 29154 auf die neue Domain-Konditionsposition 37027 umgestellt und anschließend vollständig zurückgerollt.

### Noch offen

- vollständigen PostgreSQL-DB-Backup-Lauf von `accountings`, `domains` und `topsnetdb_safe` direkt nach ALDERAAN durchführen
- Restore-Test der PostgreSQL-Dumps in getrennte Testdatenbanken durchführen und dokumentieren
- ersten echten Rechnungs-/Mahnvorgang im normalen Fachbetrieb beobachten und das Ergebnis fachlich prüfen

## Dokumentationsregel

Alle Änderungen an `janus-db` werden fortlaufend hier dokumentiert, insbesondere:

- Betriebssystem- und Paketstand
- IP-Adresse, DNS und Firewall
- PostgreSQL-Version
- relevante Änderungen an `postgresql.conf` und `pg_hba.conf`
- Rollen und Berechtigungen
- Datenbanken und Schemas
- Backup-/Restore-Verfahren
- Monitoring
- Performanceparameter
- Migrationswerkzeuge und Mappings
- Importläufe mit Datum, Quelle und Ergebnis
- Vergleichs- und Abnahmetests
- Fehler, Ursachen und Behebungen

Kennwörter, Secrets und Zugangsdaten werden niemals in dieser Datei oder im Git-Repository gespeichert.

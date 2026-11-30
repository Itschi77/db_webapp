#!/bin/bash
set -euo pipefail

BASE="/opt/janus-db-migration"
LOGDIR="$BASE/logs"
LOCKFILE="$BASE/refresh-all.lock"

DOMAINS_SCRIPT="$BASE/domains/refresh-domains.sh"
ACCOUNTINGS_SCRIPT="$BASE/accountings/refresh-accountings.sh"
TOPS_SCRIPT="$BASE/topsnetdb_safe/refresh-topsnetdb_safe.sh"

YES=0
DRY_RUN=0
SKIP_DOMAINS=0
SKIP_ACCOUNTINGS=0
SKIP_TOPS=0

usage() {
    cat <<'EOF'
JANUS PostgreSQL Gesamt-Refresh

Verwendung:
  sudo ./refresh-all.sh [Optionen]

Optionen:
  --yes                keine Sicherheitsrueckfrage
  --dry-run            nur Voraussetzungen und geplante Schritte pruefen
  --skip-domains       domains nicht aktualisieren
  --skip-accountings   accountings nicht aktualisieren
  --skip-tops          topsnetdb_safe nicht aktualisieren
  -h, --help           Hilfe anzeigen
EOF
}

while [ "$#" -gt 0 ]; do
    case "$1" in
        --yes) YES=1 ;;
        --dry-run) DRY_RUN=1 ;;
        --skip-domains) SKIP_DOMAINS=1 ;;
        --skip-accountings) SKIP_ACCOUNTINGS=1 ;;
        --skip-tops) SKIP_TOPS=1 ;;
        -h|--help) usage; exit 0 ;;
        *) echo "FEHLER: Unbekannte Option: $1"; usage; exit 2 ;;
    esac
    shift
done

mkdir -p "$LOGDIR"
STAMP="$(date +%Y%m%d-%H%M%S)"
LOG="$LOGDIR/refresh-all-$STAMP.log"

exec > >(tee -a "$LOG") 2>&1

trap 'rc=$?;
      echo;
      echo "============================================================";
      echo "FEHLER: JANUS Gesamt-Refresh abgebrochen";
      echo "Zeit:   $(date --iso-8601=seconds)";
      echo "Code:   $rc";
      echo "Log:    $LOG";
      echo "============================================================";
      exit $rc' ERR

exec 9>"$LOCKFILE"
if ! flock -n 9; then
    echo "FEHLER: Es laeuft bereits ein JANUS Gesamt-Refresh."
    exit 1
fi

echo "============================================================"
echo "JANUS POSTGRESQL GESAMT-REFRESH"
echo "Start:  $(date --iso-8601=seconds)"
echo "Host:   $(hostname -f 2>/dev/null || hostname)"
echo "Log:    $LOG"
echo "Modus:  $([ "$DRY_RUN" -eq 1 ] && echo DRY-RUN || echo LIVE)"
echo "============================================================"

if [ "$(id -u)" -ne 0 ]; then
    echo "FEHLER: Das Skript muss mit sudo/root gestartet werden."
    exit 1
fi

REQUIRED=()
[ "$SKIP_DOMAINS" -eq 1 ] || REQUIRED+=("$DOMAINS_SCRIPT")
[ "$SKIP_ACCOUNTINGS" -eq 1 ] || REQUIRED+=("$ACCOUNTINGS_SCRIPT")
[ "$SKIP_TOPS" -eq 1 ] || REQUIRED+=("$TOPS_SCRIPT")

if [ "${#REQUIRED[@]}" -eq 0 ]; then
    echo "FEHLER: Alle drei Datenbanken wurden uebersprungen."
    exit 2
fi

echo
echo "[1/5] Voraussetzungen pruefen"

for child in "${REQUIRED[@]}"; do
    if [ ! -f "$child" ]; then
        echo "FEHLER: Refresh-Skript fehlt: $child"
        exit 1
    fi
    if [ ! -x "$child" ]; then
        echo "FEHLER: Refresh-Skript ist nicht ausfuehrbar: $child"
        exit 1
    fi
    bash -n "$child"
    echo "OK: $child"
done

command -v psql >/dev/null 2>&1 || {
    echo "FEHLER: psql nicht gefunden."
    exit 1
}

for db in domains accountings topsnetdb_safe; do
    sudo -u postgres psql -d postgres -Atc "SELECT 1 FROM pg_database WHERE datname='$db';" | grep -qx 1 || {
        echo "FEHLER: PostgreSQL-Datenbank fehlt: $db"
        exit 1
    }
done

echo "Voraussetzungen: OK"

echo
echo "Geplanter Ablauf:"
[ "$SKIP_DOMAINS" -eq 1 ] || echo "  1. domains"
[ "$SKIP_ACCOUNTINGS" -eq 1 ] || echo "  2. accountings  (mehrstuendiger Lauf)"
[ "$SKIP_TOPS" -eq 1 ] || echo "  3. topsnetdb_safe"
echo
echo "HINWEIS: accountings kann mehrere Stunden dauern."

if [ "$DRY_RUN" -eq 1 ]; then
    echo
    echo "DRY-RUN erfolgreich. Es wurden keine Daten veraendert."
    echo "Log: $LOG"
    trap - ERR
    exit 0
fi

if [ "$YES" -ne 1 ]; then
    echo
    read -r -p "Gesamt-Refresh jetzt starten? [ja/NEIN] " ANSWER
    if [ "$ANSWER" != "ja" ]; then
        echo "Abgebrochen."
        trap - ERR
        exit 0
    fi
fi

run_step() {
    local number="$1"
    local label="$2"
    local child="$3"
    local start end duration

    echo
    echo "============================================================"
    echo "[$number/5] $label"
    echo "Start: $(date --iso-8601=seconds)"
    echo "============================================================"

    start="$(date +%s)"
    "$child"
    end="$(date +%s)"
    duration=$((end - start))

    echo
    echo "$label erfolgreich."
    printf 'Dauer: %02d:%02d:%02d\n' $((duration/3600)) $(((duration%3600)/60)) $((duration%60))
}

if [ "$SKIP_DOMAINS" -eq 0 ]; then
    run_step 2 "domains refreshen" "$DOMAINS_SCRIPT"
else
    echo "[2/5] domains: UEBERSPRUNGEN"
fi

if [ "$SKIP_ACCOUNTINGS" -eq 0 ]; then
    run_step 3 "accountings refreshen" "$ACCOUNTINGS_SCRIPT"
else
    echo "[3/5] accountings: UEBERSPRUNGEN"
fi

if [ "$SKIP_TOPS" -eq 0 ]; then
    run_step 4 "topsnetdb_safe refreshen" "$TOPS_SCRIPT"
else
    echo "[4/5] topsnetdb_safe: UEBERSPRUNGEN"
fi

echo
echo "============================================================"
echo "[5/5] PostgreSQL-Zielzustand zusammenfassen"
echo "============================================================"

for db in domains accountings topsnetdb_safe; do
    echo
    echo "--- $db ---"
    sudo -u postgres psql -d "$db" -v ON_ERROR_STOP=1 -Atc "
SELECT 'tables=' || COUNT(*)
FROM information_schema.tables
WHERE table_schema='dbo' AND table_type='BASE TABLE';
SELECT 'views=' || COUNT(*)
FROM information_schema.views
WHERE table_schema='dbo';
SELECT 'pk=' || COUNT(*)
FROM pg_constraint c JOIN pg_namespace n ON n.oid=c.connamespace
WHERE n.nspname='dbo' AND c.contype='p';
SELECT 'fk=' || COUNT(*)
FROM pg_constraint c JOIN pg_namespace n ON n.oid=c.connamespace
WHERE n.nspname='dbo' AND c.contype='f';
SELECT 'indexes=' || COUNT(*) FROM pg_indexes WHERE schemaname='dbo';
SELECT 'defaults=' || COUNT(*)
FROM information_schema.columns
WHERE table_schema='dbo' AND column_default IS NOT NULL;
SELECT 'triggers=' || COUNT(*)
FROM information_schema.triggers
WHERE trigger_schema='dbo';
"
done

echo
echo "============================================================"
echo "JANUS Gesamt-Refresh erfolgreich abgeschlossen"
echo "Ende: $(date --iso-8601=seconds)"
echo "Log:  $LOG"
echo
echo "Danach auf dem JANUS-Webserver:"
echo "  cd /srv/dbapp/app"
echo "  php artisan db:postgres-compat"
echo "  php artisan db:postgres-parity"
echo "============================================================"

trap - ERR
exit 0

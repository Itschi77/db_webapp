#!/usr/bin/env bash
set -euo pipefail
BACKUP_USER="janus-backup"
PUBKEY='ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIGH5LCGrWW8Y+DzNX/oeksch+8BqgT383IMjIfAi/5ZA janus-db-backup'
if [ "$(id -u)" -ne 0 ]; then echo "Bitte als root bzw. mit sudo ausführen." >&2; exit 1; fi
apt-get update
DEBIAN_FRONTEND=noninteractive apt-get install -y cifs-utils
if ! id "$BACKUP_USER" >/dev/null 2>&1; then useradd --system --create-home --shell /bin/bash "$BACKUP_USER"; fi
install -d -m 700 -o "$BACKUP_USER" -g "$BACKUP_USER" "/home/$BACKUP_USER/.ssh"
cat >/usr/local/bin/janus-backup-dispatch <<'DISPATCH'
#!/usr/bin/env bash
set -euo pipefail
cmd="${SSH_ORIGINAL_COMMAND:-}"
read -r action share_b64 dir_b64 retention extra <<<"$cmd"
case "$action" in
  test)
    [ -n "${share_b64:-}" ] && [ -n "${dir_b64:-}" ] && [ -z "${retention:-}" ] && [ -z "${extra:-}" ] || exit 64
    exec sudo /usr/local/sbin/janus-db-backup-root test "$share_b64" "$dir_b64"
    ;;
  run)
    [ -n "${share_b64:-}" ] && [ -n "${dir_b64:-}" ] && [ -n "${retention:-}" ] && [ -z "${extra:-}" ] || exit 64
    [[ "$retention" =~ ^[0-9]{1,4}$ ]] || exit 64
    exec sudo /usr/local/sbin/janus-db-backup-root run "$share_b64" "$dir_b64" "$retention"
    ;;
  *) echo "Nicht erlaubte Backup-Aktion." >&2; exit 64 ;;
esac
DISPATCH
chmod 755 /usr/local/bin/janus-backup-dispatch
chown root:root /usr/local/bin/janus-backup-dispatch
cat >/usr/local/sbin/janus-db-backup-root <<'ROOTSCRIPT'
#!/usr/bin/env bash
set -euo pipefail
umask 077
CREDENTIALS="/etc/janus-backup.credentials"
MOUNT="/mnt/janus-backup"
LOCK="/run/lock/janus-db-backup.lock"
DBS=(accountings domains topsnetdb_safe)
decode_arg(){ printf '%s' "$1" | base64 -d; }
validate_share(){ [[ "$1" =~ ^//[A-Za-z0-9._-]+/[A-Za-z0-9._\ -]+$ ]]; }
validate_dir(){ [[ "$1" =~ ^[A-Za-z0-9._\ /-]+$ ]] && [[ "$1" != /* ]] && [[ "$1" != *".."* ]]; }
mount_backup(){
  local share="$1"
  [ -r "$CREDENTIALS" ] || { echo "Credentials-Datei fehlt oder ist nicht lesbar: $CREDENTIALS" >&2; exit 70; }
  install -d -m 700 "$MOUNT"
  if mountpoint -q "$MOUNT"; then umount "$MOUNT"; fi
  mount -t cifs "$share" "$MOUNT" -o "credentials=$CREDENTIALS,vers=3.0,iocharset=utf8,noserverino"
}
cleanup_mount(){ sync || true; mountpoint -q "$MOUNT" && umount "$MOUNT" || true; }
trap cleanup_mount EXIT
action="${1:-}"
share="$(decode_arg "${2:-}")"
target_dir="$(decode_arg "${3:-}")"
validate_share "$share" || { echo "Ungültige SMB-Freigabe." >&2; exit 64; }
validate_dir "$target_dir" || { echo "Ungültiger Backup-Unterordner." >&2; exit 64; }
exec 9>"$LOCK"
flock -n 9 || { echo "Es läuft bereits ein DB-Backup auf janus-db." >&2; exit 75; }
mount_backup "$share"
install -d -m 770 "$MOUNT/$target_dir"
if [ "$action" = "test" ]; then
  probe="$MOUNT/$target_dir/.janus-db-write-test-$$"
  printf 'JANUS DB backup write test %s\n' "$(date -Is)" >"$probe"
  test -s "$probe"
  rm -f "$probe"
  echo "RESULT|OK|SMB-Ziel auf janus-db ist schreibbar."
  exit 0
fi
[ "$action" = "run" ] || { echo "Unbekannte Aktion." >&2; exit 64; }
retention="${4:-}"
[[ "$retention" =~ ^[0-9]{1,4}$ ]] || { echo "Ungültige Aufbewahrungsdauer." >&2; exit 64; }
(( retention >= 1 && retention <= 3650 )) || { echo "Aufbewahrungsdauer außerhalb 1..3650." >&2; exit 64; }
stamp="$(TZ=Europe/Berlin date +%Y%m%d_%H%M%S)"
total_expected=0
declare -A db_size
for db in "${DBS[@]}"; do
  size="$(runuser -u postgres -- psql -Atqc "SELECT pg_database_size('$db')" postgres)"
  db_size["$db"]="${size:-0}"
  total_expected=$((total_expected + ${size:-0}))
done
echo "PROGRESS|3|Vorbereitung auf janus-db|0|$total_expected"
bases=(5 30 55); ends=(30 55 80); written_total=0
for i in "${!DBS[@]}"; do
  db="${DBS[$i]}"; base="${bases[$i]}"; end="${ends[$i]}"
  final="$MOUNT/$target_dir/JANUS_DB_${stamp}_${db}.dump"; partial="${final}.partial"; rm -f "$partial"
  echo "PROGRESS|$base|PostgreSQL-Dump: $db|$written_total|$total_expected"
  runuser -u postgres -- pg_dump -Fc --no-owner --no-acl "$db" >"$partial" & pid=$!
  while kill -0 "$pid" 2>/dev/null; do
    bytes=0; [ -f "$partial" ] && bytes="$(stat -c %s "$partial" 2>/dev/null || echo 0)"
    estimate="${db_size[$db]}"; within=0
    if [ "$estimate" -gt 0 ]; then
      within=$(( bytes * (end-base) / estimate )); maxwithin=$((end-base-2)); [ "$within" -gt "$maxwithin" ] && within="$maxwithin"
    fi
    pct=$((base + within)); echo "PROGRESS|$pct|PostgreSQL-Dump: $db|$((written_total + bytes))|$total_expected"; sleep 2
  done
  if ! wait "$pid"; then rm -f "$partial"; echo "ERROR|pg_dump für $db ist fehlgeschlagen." >&2; exit 1; fi
  mv "$partial" "$final"; bytes="$(stat -c %s "$final")"; written_total=$((written_total + bytes))
  echo "PROGRESS|$end|PostgreSQL-Dump abgeschlossen: $db|$written_total|$total_expected"
done
echo "PROGRESS|90|Aufbewahrung bereinigen|$written_total|$total_expected"
find "$MOUNT/$target_dir" -maxdepth 1 -type f -name 'JANUS_DB_*.dump' -mtime "+$retention" -delete
echo "PROGRESS|97|Daten auf Backupserver synchronisieren|$written_total|$total_expected"
sync
echo "PROGRESS|100|Abgeschlossen|$written_total|$total_expected"
echo "RESULT|OK|DB-Backup direkt von janus-db nach SMB abgeschlossen."
ROOTSCRIPT
chmod 750 /usr/local/sbin/janus-db-backup-root
chown root:root /usr/local/sbin/janus-db-backup-root
cat >/etc/sudoers.d/janus-backup <<'SUDOERS'
janus-backup ALL=(root) NOPASSWD: /usr/local/sbin/janus-db-backup-root *
SUDOERS
chmod 440 /etc/sudoers.d/janus-backup
visudo -cf /etc/sudoers.d/janus-backup
AUTH="/home/$BACKUP_USER/.ssh/authorized_keys"
touch "$AUTH"
grep -Fq "$PUBKEY" "$AUTH" || printf 'restrict,command="/usr/local/bin/janus-backup-dispatch" %s\n' "$PUBKEY" >>"$AUTH"
chown "$BACKUP_USER:$BACKUP_USER" "$AUTH"; chmod 600 "$AUTH"
if [ ! -f "$CREDENTIALS" ]; then
  cat >"$CREDENTIALS" <<'CREDS'
username=janus4backup
password=BITTE_KENNWORT_EINTRAGEN
domain=TOPS
CREDS
  chmod 600 "$CREDENTIALS"; chown root:root "$CREDENTIALS"
  echo "WICHTIG: $CREDENTIALS wurde als Vorlage angelegt. Kennwort dort eintragen."
else
  chmod 600 "$CREDENTIALS"; chown root:root "$CREDENTIALS"
fi
echo "JANUS DB-Backup-Remotezugang installiert."
echo "Credentials: $CREDENTIALS"

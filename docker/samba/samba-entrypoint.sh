#!/bin/sh
set -eu

mkdir -p /run/samba /var/lib/samba /var/cache/samba

if ! net ads testjoin >/dev/null 2>&1; then
    echo "Samba ist noch nicht der AD-Domaene beigetreten."
    echo "Bitte einmalig 'net ads join -U TOPSNET-ADS\\<Admin>' im Container ausfuehren und den Container danach neu starten."
    exec sleep infinity
fi

winbindd --daemon
exec smbd --foreground --no-process-group --debug-stdout

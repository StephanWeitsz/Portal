#!/usr/bin/env bash
set -euo pipefail
root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
case "${1:-status}" in
  start) systemctl --user start vrp-portal.service vrp-portal-queue.service vrp-portal-scheduler.service vrp-portal-tunnel.service ;;
  stop) systemctl --user stop vrp-portal-tunnel.service vrp-portal-queue.service vrp-portal-scheduler.service vrp-portal.service ;;
  status)
    systemctl --user --no-pager status vrp-portal.service vrp-portal-queue.service vrp-portal-scheduler.service vrp-portal-tunnel.service
    if [[ -f "$root_dir/.local/run/portal-url.txt" ]]; then cat "$root_dir/.local/run/portal-url.txt"; fi ;;
  add-email)
    email="${2:?Usage: control.sh add-email person@example.com}"
    python3 - "$root_dir/.local/committee-allowed-emails.txt" "$email" <<'PY'
import pathlib,re,sys
path=pathlib.Path(sys.argv[1]);email=sys.argv[2].strip().lower()
if not re.fullmatch(r'[^\s,@*]+@[^\s,@*]+\.[^\s,@*]+', email):sys.exit('Enter an individual email address, without wildcards.')
existing=path.read_text().splitlines()
if email not in existing:path.write_text('\n'.join(existing+[email])+'\n')
PY
    systemctl --user restart vrp-portal-tunnel.service
    echo 'Allowlist updated. The tunnel will issue a new address; existing visitors must reconnect.' ;;
  *) echo 'Usage: control.sh {start|stop|status|add-email EMAIL}' >&2; exit 2 ;;
esac

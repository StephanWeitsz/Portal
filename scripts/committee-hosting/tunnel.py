#!/usr/bin/env python3
"""Run an email-restricted testing tunnel and keep Laravel's URL in sync."""
import os
from pathlib import Path
import re
import signal
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[2]
STATE = ROOT / '.local'
os.umask(0o077)
emails = [line.strip() for line in (STATE / 'committee-allowed-emails.txt').read_text().splitlines() if line.strip()]
if not emails or any(not re.fullmatch(r'[^\s,@*]+@[^\s,@*]+\.[^\s,@*]+', e) for e in emails):
    sys.exit('A list of individual allowed email addresses is required.')
client = STATE / 'bin/cloudflared'
help_text = subprocess.check_output([str(client), 'tunnel', '--help'], text=True)
if '--allowed-mail' not in help_text:
    sys.exit('This client lacks email protection; refusing to start.')
args = [str(client), 'tunnel', '--no-autoupdate', '--url', 'http://127.0.0.1:8092', '--protocol', 'http2', '--metrics', '127.0.0.1:20992']
for email in emails:
    args.extend(['--allowed-mail', email])
child = subprocess.Popen(args, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True, bufsize=1)
def stop(signum, frame):
    child.terminate()
signal.signal(signal.SIGTERM, stop)
signal.signal(signal.SIGINT, stop)
url = None
with (STATE / 'run/tunnel.log').open('w') as log:
    for line in child.stdout:
        log.write(line)
        log.flush()
        match = re.search(r'https://[a-z0-9-]+\.trycloudflare\.com', line)
        if match and match.group() != url:
            url = match.group()
            path = STATE / 'committee.env'
            content = re.sub(r'^APP_URL=.*$', f'APP_URL={url}', path.read_text(), flags=re.M)
            temp = path.with_suffix('.tmp')
            temp.write_text(content)
            temp.replace(path)
            (STATE / 'run/portal-url.txt').write_text(url + '\n')
            subprocess.run(['systemctl', '--user', 'restart', 'vrp-portal.service', 'vrp-portal-queue.service'], check=True)
            print(f'Email-restricted portal URL: {url}', flush=True)
    result = child.wait()
sys.exit(result if result else 1)

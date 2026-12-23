# Committee testing on this PC

This hosts the original Laravel portal and its existing SQLite database on Fedora. The camera tool remains in its existing Docker containers. Portal processes bind only to localhost port 8092; no router port forwarding is needed.

## First-time installation

These steps are for a Linux machine with systemd user services, PHP and the
extensions required by `composer.json`, Composer, Node.js/npm, and Python 3.
Use an existing working Portal checkout with its `.env`, application key,
database, and uploaded files already configured. Do not generate a replacement
application key for an existing database.

1. Install the locked dependencies and build the frontend:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

2. Prepare private local directories and copy the environment example:

   ```bash
   mkdir -p .local/bin .local/run .local/backups
   chmod 700 .local .local/bin .local/run .local/backups
   cp scripts/committee-hosting/committee.env.example .local/committee.env
   chmod 600 .local/committee.env
   ```

   Edit `.local/committee.env` and set `DB_DATABASE` to the absolute path of the
   intended SQLite database. The example uses this PC's checkout path. It
   overrides selected settings only; Laravel still reads the existing `.env`
   for settings such as `APP_KEY`. `APP_URL` starts as a local placeholder and
   is replaced by the tunnel launcher. Do not copy secrets into the example.
   Values in this file are literal systemd environment values, not shell
   expressions.

3. Place a trusted, compatible `cloudflared` executable at
   `.local/bin/cloudflared` and make it executable. This launcher specifically
   requires a client exposing `--allowed-mail`; it refuses to start if that
   option is absent. Check the actual client before proceeding:

   ```bash
   chmod 700 .local/bin/cloudflared
   .local/bin/cloudflared --version
   .local/bin/cloudflared tunnel --help | rg -- --allowed-mail
   ```

   If the flag is unavailable, stop here and configure an authenticated tunnel
   separately. Do not remove the launcher's email-protection check.

4. Create `.local/committee-allowed-emails.txt` with one individual email address
   per line, then restrict its permissions:

   ```bash
   chmod 600 .local/committee-allowed-emails.txt
   ```

   The file must exist and contain at least one address before starting the
   tunnel. Keep it out of Git. Do not use wildcard addresses.

5. Back up the database and uploads before applying pending migrations. For a
   consistent SQLite backup, run this from the project directory, substituting
   the configured database path if different:

   ```bash
   python3 - <<'PYCODE'
   import sqlite3
   from datetime import datetime
   from pathlib import Path
   source = Path('database/database.sqlite').resolve()
   if not source.is_file():
       raise SystemExit('Configured SQLite database not found; check the path.')
   backup = Path('.local/backups') / ('portal-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f') + '.sqlite')
   with sqlite3.connect(source.as_uri() + '?mode=ro', uri=True) as original:
       with sqlite3.connect(backup) as destination:
           original.backup(destination)
   backup.chmod(0o600)
   print(backup)
   PYCODE
   ```

   Back up `storage/app` separately using your normal backup process. Apply
   pending migrations under the same database settings as the services. For
   this setup's SQLite database, an explicit command is:

   ```bash
   php artisan config:clear
   DB_CONNECTION=sqlite DB_URL= DB_DATABASE="$(pwd)/database/database.sqlite" php artisan migrate --force
   ```

   Review the database path first. This includes the marketplace fee migration
   if it has not yet been applied. Do not seed test users into the existing
   database. Avoid generating a configuration cache with development settings
   while committee services are running.

6. Install the three service units. The checked-in units target
   `/home/stevewe/Projects/Portal`. Replace that path in the installed copies
   if the checkout is elsewhere:

   ```bash
   mkdir -p ~/.config/systemd/user
   cp scripts/committee-hosting/*.service ~/.config/systemd/user/
   ```

   Verify `WorkingDirectory`, `EnvironmentFile`, and the tunnel's `ExecStart`
   in all installed units. PHP and Python executable paths must also match
   the machine. The user must be able to write `storage`, `bootstrap/cache`,
   the SQLite database and its directory, and `.local`.

   ```bash
   systemctl --user daemon-reload
   systemctl --user enable vrp-portal.service vrp-portal-queue.service vrp-portal-tunnel.service
   ./scripts/committee-hosting/control.sh start
   ./scripts/committee-hosting/control.sh status
   ```

   To keep user services running after logout, a machine administrator can
   enable lingering with `loginctl enable-linger USERNAME`. This is optional;
   it does not keep the computer awake.

7. Read `.local/run/portal-url.txt`, open that HTTPS URL, and verify the email
   access challenge, normal Laravel login, and an uploaded file download.
   Check that an address outside the allowlist is refused. HTTPS-only cookies
   mean a direct HTTP login on port 8092 is not the committee access path.

## Access

The current HTTPS URL is in `.local/run/portal-url.txt`. Cloudflare requires an allowlisted email address and one-time email code before a visitor reaches the portal. Visitors then log in with their normal portal accounts. The email allowlist does not create Laravel users or grant portal roles.

The initial allowed email is stored in the ignored `.local/committee-allowed-emails.txt`. Add a member from the project directory:

```bash
./scripts/committee-hosting/control.sh add-email person@example.com
```

Changing the allowlist restarts the tunnel, issues a new URL, and disconnects existing visitors. Share the new URL after each change. No invitation is sent by this command.

## Start, stop, and check

```bash
./scripts/committee-hosting/control.sh status
./scripts/committee-hosting/control.sh stop
./scripts/committee-hosting/control.sh start
cat .local/run/portal-url.txt
```

These commands operate only on VRP services. They do not stop Docker or the camera tool. Services start automatically only after the enable step above. Keep the PC awake and connected to the internet. A new tunnel URL is issued after a tunnel restart. User lingering, if enabled, allows services to continue after logout; it does not prevent suspend.

Logs:

```bash
journalctl --user -u vrp-portal -u vrp-portal-queue -u vrp-portal-tunnel --since today
```

Detailed tunnel diagnostics are in the ignored `.local/run/tunnel.log`. The URL file is the last issued address; verify the tunnel service is running before sharing it.

## Configuration and data

`.local/committee.env` overrides the application environment for these services only: production mode, no debug output, HTTPS-only session cookies, a distinct session cookie name, and trusted loopback proxy headers. The development `.env` is preserved. Do not cache configuration using a different environment while these services run.

The tunnel launcher updates APP_URL and restarts the portal and queue when Cloudflare supplies a new address. Existing HTTPS links in emails can become stale when the address changes.

The portal uses the existing database at `database/database.sqlite` and existing uploads. Committee actions change that same data. Keep consistent SQLite backups under `.local/backups/` and retain a separate copy of uploads. Check pending migrations when updating the code; the launcher does not run them.

Outgoing application mail is currently logged, not delivered. Cloudflare sends its access codes independently; Laravel password reset and verification emails need a separately configured mail provider or administrator assistance. Scheduled reminders are not configured by this setup.

The PHP development server with four workers is suitable for this limited committee test. This setup is not a permanent production hosting deployment. For the tunnel service limitations, see the [Cloudflare Quick Tunnels documentation](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).

## Troubleshooting and updates

- **Missing file or directory:** check `.local/committee.env`, the allowlist,
  the client executable, and `.local/run`. They are deliberately ignored and
  are not created by a checkout alone.
- **No email-protection option:** install a compatible trusted client or use
  a separately configured authenticated tunnel; the launcher will fail closed.
- **Login loop or HTTP links:** verify `SESSION_SECURE_COOKIE=true`,
  `PORTAL_TRUST_LOOPBACK_PROXY=true`, the tunnel-generated `APP_URL`, and that
  configuration is not cached from another environment. The PHP listener must
  remain bound to `127.0.0.1`.
- **Old URL:** check service status and the tunnel log. The URL file can outlive
  a stopped tunnel. Restarting or changing the allowlist can change the address.
- **Missing database table:** back up first, then run pending migrations against
  the service database. Never switch to a fresh empty database to hide the error.

When updating the application, stop these services, back up the database and
uploads, update dependencies/build assets as required, apply pending migrations,
and start the services again. Queue workers must restart to load new code.
Do not commit `.local`, email allowlists, live environment files, tunnel logs,
database backups, or uploaded proof documents.

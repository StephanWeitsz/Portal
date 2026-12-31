# Testing mail on HCode

Use test accounts. Telescope stores all captured mail in the portal database, including private password reset and invitation links. Only the mail watcher is enabled.

1. In HCode, remove `HOUSEHOLD_PREVIEW_SENDER` and `HOUSEHOLD_PREVIEW_RECIPIENT`. Set `TELESCOPE_ENABLED=true` and `MAIL_MAILER=array`. This prevents delivery through the default mailer for everyone. Keep `APP_ENV=production` and `APP_DEBUG=false`.
2. Access requires an approved Super Admin whose email matches `INITIAL_ADMIN_EMAIL`. Set `TELESCOPE_ADMIN_EMAIL` to that account's exact email if it differs. Do not use the invite recipient's address.
3. Manually deploy the updated project including the Composer lock file and migrations. Keep the existing HCode release command `php artisan migrate --force`. Verify the Telescope migration succeeds. Restart any long-running workers with the new configuration.
4. If the Laravel scheduler already runs, it prunes entries hourly. Otherwise schedule `php artisan telescope:prune --hours=24` hourly in HCode Commands.
5. Resend the invitation as the household manager. Only new messages are captured. As the designated administrator, open [Telescope Mail](https://vrp-portal.hcode.site/telescope/mail), select the newest **Your household invitation** for the recipient and copy the invitation URL from the preview. Open it in a signed-out private window and complete registration.

If the dashboard is missing, check that both test settings reached the running deployment and refresh any cached configuration and routes. If access is denied, check the signed-in account's exact email, role and approval status.

After testing, run `php artisan telescope:clear` to delete all Telescope entries. Set `TELESCOPE_ENABLED=false`, restore the intended mailer and redeploy. The log mailer records messages without delivering them. Use a configured delivery service for real email.

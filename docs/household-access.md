# Household access rollout

## Before enabling the new release

- Keep a database backup and the previous release. The pre-change Git checkpoint is `4ad9432`. A code checkout alone cannot restore data or retract invitations.
- Put the portal into maintenance mode for the release and run `php artisan migrate --force` with the new code. The new access middleware reads the tenancy tables. Clear stale route and view caches and restart long-running workers.
- Check the public application URL, mail transport and the managing agents' role assignments. Test invitation delivery and login on a test address. For the private committee tunnel, recipients still need to be on its allowlist.
- Run the Laravel scheduler every minute. For the existing committee systemd setup, install `scripts/committee-hosting/vrp-portal-scheduler.service` alongside the existing user units, reload the user daemon and enable the scheduler unit. Only one scheduler is needed. Check `php artisan schedule:list` for `end-tenancies`.
- An authenticated request or an invitation visit also checks for due closures. Effective dates use South African calendar days. A future closure takes effect at the first processing run on that date. Notices go out when the date is recorded.

## Testing a single invitation without SMTP

Use a dedicated test household and a new test email address you control. With `MAIL_MAILER=log`, set both of these runtime values on the web service and refresh the deployed configuration.

- `HOUSEHOLD_PREVIEW_SENDER` is the exact portal email of the verified household manager performing the test.
- `HOUSEHOLD_PREVIEW_RECIPIENT` is the exact email of the additional test resident. The sender can activate an account for this address, so never use a real resident's address.

In Residents, invite the test resident or select **Resend invitation**. Copy the link displayed once after the redirect into a signed-out private window. The link expires after 72 hours and a resend invalidates the old link. This preview skips the mail transport for that pair. Other log-mode invitations still write confidential links to the configured Laravel log at debug level.

Cancel unused invitations, remove both preview settings after testing and refresh the configuration. Removing the settings alone does not invalidate previously issued invitations. Preview is disabled for SMTP.

## Existing records

1. In Admin → Residents, review each active record marked **Needs review**. Check the property, resident, primary contact, household and linked account. Correct exceptions before confirming a role. Ownership must be recorded in Ownerships before confirming a resident owner.
2. Confirm the primary tenant or resident owner first, then the other household members. Confirm each resident co-owner separately. An owner who lives elsewhere belongs in Ownerships and should have no active resident record for that property. Resolve historical duplicate or obsolete links before granting household management.
3. Check the dashboard for outstanding classifications and property gaps. Review verified ownership percentages before adding a co-owner. New registrations default to a full share only when there are no other active shares.
4. Check the active household with a test owner, primary tenant and invited member. An additional resident must not see household controls. A non-resident owner may end their property's tenancy but must not see individual tenant household records.

## Move-out checks

Use **Residents → End Tenancy Record**. Review the address, primary tenant, affected count, reason and date before confirming. The portal records the action and sends notices to the primary tenant, owners and managing agents. Check mail logs if delivery fails.

Ending a record closes the household's linked occupancies and pending invitations, removes membership, and soft-deletes vehicle tag applications for departing occupants. Check physical gate tags and any separate visitor system with security. No external gate controller is operated by this portal. Verify that independent ownership and other active household links still work.

## Rollback

Stop the scheduler and pause writes. If the migration has received live data, preserve that data and reconcile changes before restoring a backup and the previous release. Dropping the new tables loses invitation and ending history, and does not reverse occupancy, account, or vehicle changes. Do not roll back a shared migration batch blindly.

# Visitor analytics

The portal uses the local `packages/visitor-analytics` package. Composer autoloads
its namespace, ModuleServiceProvider registers its provider, and the web middleware
group runs TrackVisitor after each page request. No external analytics service or
JavaScript tracking snippet is required. Livewire `wire:navigate` page GET requests
are tracked; background Livewire updates are excluded.

## Deployment

On the application host, after installing dependencies:

```bash
php artisan migrate --force
php artisan db:seed --class=RbacSeeder --force
php artisan optimize:clear
```

The RBAC seeder synchronizes role permissions with `config/rbac.php`; review any
permissions customized directly in the database before running it on an existing
installation. The configured super-admin, hoa-admin, and managing-agent roles have
`analytics.view` access. Residents and committee members do not have it by default.

Open **Admin → Analytics** (`/admin/analytics`) to see recent visitors, browser and
device breakdowns, popular pages, and activity. Select **Journey** to inspect a
visitor session's pages in chronological order. Logged-in visits are associated
with the user; guest sessions appear as anonymous visitors.

## Tracking and retention

The package records session ID, user ID where available, IP address, user agent,
browser, platform, device type, referrer, page URL, route, visit time, and server
response time. Anonymous means no associated user account; IP and browser details
are still stored. Visits represent browser sessions, rather than a count of
distinct people. Active visitors means a page request within the last five minutes,
not a continuous presence or time-on-page measurement.

Authentication pages, analytics pages, assets, JSON/AJAX requests, and non-GET
requests are excluded. URL token, signature, and password parameters are removed
from recorded page URLs. Other query parameters and referrers are retained.

The `VISITOR_ANALYTICS_*` settings in `.env.example` control enablement, retention,
active window, statistics cache, and dashboard prefix. The default retention is
180 days and dashboard summary counts can lag by 60 seconds. Refresh the dashboard
to reload page activity. Package settings can be overridden in
`config/visitor-analytics.php` after publishing them with:

```bash
php artisan vendor:publish --tag=visitor-analytics-config
```

Run Laravel's scheduler on the application host (`php artisan schedule:run` every
minute) for the registered daily 02:15 pruning task. Manual pruning is available:

```bash
php artisan visitor-analytics:prune
```

The dashboard's Reset analytics action removes tracking records after saving a
backup on the local storage disk under `visitor-analytics/backups`. These backup
files are separate from the scheduled database retention cleanup.

## Verification

```bash
php artisan test --compact tests/Feature/VisitorAnalyticsTest.php
```

For a browser smoke check, visit two public pages in a private browser window,
then sign in as an authorized administrator in another window. Open Analytics and
the guest's Journey: both pages should appear with browser/platform information.
Repeat while signed in as a resident and navigate using sidebar links to confirm
that the resident account is associated with those visits.

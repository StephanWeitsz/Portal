# Activity Logging Strategy

The portal uses `spatie/laravel-activitylog` as the central audit store. All audit records land in the `activity_log` table and are exposed through the admin audit viewer at `admin.audit.index`.

## Log Names

- `finance`: billing accounts, charges, invoices, payments, allocations, imports, receipts, recurring payments, ledger transactions, and ledger entries.
- `approvals`: approval decisions such as vehicle tag approval, rejection, and collection.
- `moderation`: community posts, comments, reports, and moderation decisions.
- `roles`: user role assignment and role permission changes.
- `ownership`: property, household, and ownership changes.
- `rules`: HOA rule and rule-version changes.
- `compliance`: compliance cases, notices, and fines.

## Model Integration

Use `Packages\Audit\Concerns\LogsAuditActivity` for models that only need consistent dirty-attribute logging:

```php
use Packages\Audit\Concerns\LogsAuditActivity;

class Example extends Model
{
    use LogsAuditActivity;

    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['status', 'amount'];
}
```

Keep explicit `activity()` calls for business events that need intent, context, or extra properties beyond model diffs. Examples include approvals, rejections, role syncs, and generated rule versions.

## Viewer Workflow

Admins can filter the audit log by log name, event type, date range, search text, subject, and causer. Each audit entry has a detail page with changed attributes, extra properties, causer/subject labels, and a subject-history sidebar.

## Retention

`config/activitylog.php` currently keeps audit records for 365 days. Increase `delete_records_older_than_days` if financial or governance retention requirements demand a longer period.

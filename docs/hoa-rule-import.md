# Importing HOA rules

Open **Admin → HOA rules** and use **Import HOA rules**. The importer is available
to super administrators, HOA administrators and managing agents who have the
`rules.create`, `rules.update` and `rules.approve` permissions.

1. Select **Download sample CSV**, or **Download current table CSV** to edit
   existing rules. The sample is at `public/samples/imports/rules.csv`.
2. Replace the example row with your rules, keeping the header row. Save as
   UTF-8 CSV. Quote descriptions containing commas or line breaks.
3. Upload the file (maximum 2 MB), select **Preview only**, and run the import.
4. Correct any reported errors. Upload the file again, clear **Preview only**,
   and run the import to save it.

Required columns are `category`, `title`, and `description`. Optional columns
are `effective_date` in `YYYY-MM-DD` format and `status`: `draft`, `approved`, or
`discard`. An empty or omitted status becomes `draft`; an empty effective date
is saved without a date. Use `draft` to review rules before publishing.

Rows match existing rules by category and title. Changing either value creates
a different rule rather than renaming the existing one. A matching row replaces
its description, effective date and status, and adds a version-history entry.
The importing user is recorded for web imports. Current-table downloads include
all non-deleted rules, including draft and discarded rules.

The entire file is validated before saving. If any row is invalid, no rule
changes are saved. Preview checks the same content and saves no rules or versions.

For command-line use against your configured database:

```bash
php artisan hoa-rules:import /path/to/rules.csv --dry-run
php artisan hoa-rules:import /path/to/rules.csv
```

Command-line imports record versions without a signed-in user. Back up the
database before bulk updates, and review the preview report first.

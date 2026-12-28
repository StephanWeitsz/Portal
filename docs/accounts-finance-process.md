# Accounts Finance Process

This process is for the accounts team to generate monthly levies, import finance ledger history, process EFT payments, and check the portal after processing.

## Before You Start

Confirm that the queue worker is running. Imports are queued by the portal and processed in the background.

```bash
php artisan queue:work --queue=imports,reconciliation,default
```

For production, this should run under a service manager such as Supervisor or systemd, not from a user terminal.

## File Rules

Ledger import files and EFT import files are different files.

Ledger import file columns:

```csv
external_reference,property_number,street,household_name,entry_type,direction,amount,effective_date,description,source,notes
```

EFT import file columns:

```csv
reference,date,amount,currency,account_reference,payer_name,description
```

For EFT files, `account_reference` should be the billing account number, for example `ACC-10-0011`.

Do not use only the owner name for EFT imports. If a person owns more than one property, the system cannot know which property/account the payment belongs to. Owner email may be used only when that email belongs to exactly one active billing account.

## Monthly Process

1. Confirm billing accounts

Open **Financials → Billing accounts**. Search by property, account number or owner. Use **Edit** to change an account's monthly rate or active status. Only active accounts receive new monthly levies.

When you create or activate a property in the portal, a missing account starts at R0. Enter the approved monthly rate and select **Sync Billing Accounts** to create missing accounts for active properties, refresh owner or household details and fill zero rates. Residents are optional. Leave the replacement checkbox clear to keep individual rates. Sync preserves inactive account status. Review the account status separately when a property leaves billing.

2. Generate monthly levies

Open:

```text
Finance > Levies
```

Enter:

```text
Period start
Period end
Due date
Override amount, if required
```

Check the preview count and total before selecting **Generate levies**. A blank override uses individual rates and skips zero rates. An override applies to every eligible active account, including those with zero rates.

After an interrupted run, select the same period and check the preview and recent charges. Accounts already charged for that cycle are skipped. A cycle with charges or invoices retains its original due date and override. An empty cycle accepts corrected terms.

Check that the recent charges list shows the created levy charges.

3. Import ledger file, when required

Open:

```text
Finance > Ledger
```

Use:

```text
Import ledger CSV
```

Upload the ledger CSV and click:

```text
Queue ledger import
```

The ledger import posts ledger transactions from the CSV. It should be used for opening balances, legacy history, corrections, or bulk ledger entries that are not created by the normal levy run.

4. Import EFT payments

Open:

```text
Finance > EFT reconciliation
```

Upload the EFT CSV and click:

```text
Queue import
```

The EFT import creates billing payments and allocates them to outstanding charges for the matching billing account.

5. Check import results

Stay on:

```text
Finance > EFT reconciliation
```

Review the queued imports list.

Expected statuses:

```text
completed
completed_with_errors
failed
```

If the import shows `completed_with_errors`, review the failed rows. Common causes are:

```text
Missing account_reference
No active billing account matched the account_reference
The account_reference matched more than one active billing account
The bank reference was already imported
```

6. Review reflected payments

Open:

```text
Finance > Payments
```

Check that recent payments show the imported EFT references and amounts.

7. Generate or refresh statements

Open:

```text
Finance > Statements
```

Enter the statement period start and end dates.

Click:

```text
Generate statements
```

If statements already exist for the period, the portal refreshes them instead of creating duplicates.

8. Review payment status

Open:

```text
Finance > Reports
```

Review:

```text
Member payment status
Vehicle tags linked to non-paying members
```

This is the main check after importing payments.

9. Check the summary cards

Set the Summary start and Summary end fields to the month being processed.

The Charges and Payments cards show totals for that selected period. The Outstanding card shows the current live unpaid balance across all charges.

## Daily Payment Process

For one-off payments with proof of payment:

1. Open `Finance > Payments`.
2. Search for the billing account.
3. Select the account.
4. Enter amount, payment date, reference, and method.
5. Upload proof of payment.
6. Click `Record payment`.

The portal records the payment and allocates it to the oldest outstanding charges first.

## Re-import Rules

Do not re-import the same EFT file unless duplicate references have been removed or corrected.

The EFT import rejects rows where the bank reference already exists in billing payments. This prevents a payment from being allocated twice.

If a row was allocated to the wrong account, reverse or correct the payment before importing replacement data.

## Recommended Month-End Checklist

1. Confirm billing accounts are up to date.
2. Generate levies.
3. Import any required ledger history or adjustments.
4. Import EFT payments.
5. Review import errors.
6. Review reflected payments.
7. Generate or refresh statements.
8. Review payment status report.
9. Follow up on unmatched or ambiguous EFT rows.
10. Export or save month-end reports as required by the HOA.

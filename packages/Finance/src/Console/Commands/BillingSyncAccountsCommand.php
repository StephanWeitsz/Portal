<?php

namespace Packages\Finance\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Packages\Finance\Services\Billing\BillingAccountSync;

#[Signature('billing:sync-accounts {--amount=700 : Monthly levy amount to use for new accounts} {--update-levy : Update levy amount on existing accounts too} {--dry-run : Preview account changes without saving}')]
#[Description('Create or update billing accounts from active properties, current ownerships, and households.')]
class BillingSyncAccountsCommand extends Command
{
    public function handle(BillingAccountSync $sync): int
    {
        $amount = (float) $this->option('amount');

        if ($amount <= 0) {
            $this->error('The monthly levy amount must be greater than zero.');

            return Command::FAILURE;
        }

        ['created' => $created, 'updated' => $updated, 'unchanged' => $unchanged] = $sync->sync(
            $amount, $this->option('update-levy'), $this->option('dry-run'), $this->line(...)
        );

        $action = $this->option('dry-run') ? 'Would sync' : 'Synced';
        $this->info("{$action} billing accounts: {$created} created, {$updated} updated, {$unchanged} unchanged.");

        return Command::SUCCESS;
    }
}

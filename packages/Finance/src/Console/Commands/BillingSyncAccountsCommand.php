<?php

namespace Packages\Finance\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Packages\Finance\Models\BillingAccount;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;

#[Signature('billing:sync-accounts {--amount=700 : Monthly levy amount to use for new accounts} {--update-levy : Update levy amount on existing accounts too} {--dry-run : Preview account changes without saving}')]
#[Description('Create or update billing accounts from active properties, current ownerships, and households.')]
class BillingSyncAccountsCommand extends Command
{
    public function handle(): int
    {
        $amount = (float) $this->option('amount');

        if ($amount <= 0) {
            $this->error('The monthly levy amount must be greater than zero.');

            return Command::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $unchanged = 0;

        Property::query()
            ->with(['currentOwnerships.owner'])
            ->where('status', 'active')
            ->orderBy('id')
            ->chunkById(100, function (Collection $properties) use ($amount, &$created, &$updated, &$unchanged): void {
                foreach ($properties as $property) {
                    $attributes = $this->attributesFor($property, $amount);
                    $account = BillingAccount::query()
                        ->where('unit_id', $property->id)
                        ->orWhere('account_number', $attributes['account_number'])
                        ->first();

                    if ($account === null) {
                        $created++;
                        $this->line("Create {$attributes['account_number']} for {$attributes['property_reference']} ({$attributes['owner_name']})");

                        if (! $this->option('dry-run')) {
                            BillingAccount::query()->create($attributes);
                        }

                        continue;
                    }

                    $changes = $this->changesFor($account, $attributes);

                    if ($changes === []) {
                        $unchanged++;
                        continue;
                    }

                    $updated++;
                    $this->line("Update {$account->account_number} for {$attributes['property_reference']}");

                    if (! $this->option('dry-run')) {
                        $account->update($changes);
                    }
                }
            });

        $action = $this->option('dry-run') ? 'Would sync' : 'Synced';
        $this->info("{$action} billing accounts: {$created} created, {$updated} updated, {$unchanged} unchanged.");

        return Command::SUCCESS;
    }

    private function attributesFor(Property $property, float $amount): array
    {
        $owners = $property->currentOwnerships
            ->pluck('owner')
            ->filter();

        $householdName = Household::query()
            ->where('property_id', $property->id)
            ->orderByDesc('primary_contact_id')
            ->orderBy('id')
            ->value('household_name');

        $ownerNames = $owners->pluck('name')->filter()->unique()->values();
        $ownerEmails = $owners->pluck('email')->filter()->unique()->values();
        $primaryOwner = $owners->first();
        $propertyReference = trim("{$property->property_number} {$property->street}");

        return [
            'account_number' => $this->accountNumber($property),
            'owner_user_id' => $primaryOwner?->id,
            'unit_id' => $property->id,
            'owner_name' => $ownerNames->isNotEmpty() ? $ownerNames->implode(' / ') : ($householdName ?: $propertyReference),
            'owner_email' => $ownerEmails->first(),
            'property_reference' => $propertyReference,
            'status' => 'active',
            'opening_balance' => 0,
            'monthly_levy_amount' => $amount,
            'metadata' => [
                'source' => $owners->isNotEmpty() ? 'ownerships' : 'households',
                'synced_by' => 'billing:sync-accounts',
            ],
        ];
    }

    private function changesFor(BillingAccount $account, array $attributes): array
    {
        $changes = [];

        foreach (['owner_user_id', 'unit_id', 'owner_name', 'owner_email', 'property_reference', 'status'] as $key) {
            if ($account->{$key} !== $attributes[$key]) {
                $changes[$key] = $attributes[$key];
            }
        }

        if ($this->option('update-levy') || (float) $account->monthly_levy_amount <= 0) {
            $changes['monthly_levy_amount'] = $attributes['monthly_levy_amount'];
        }

        $metadata = array_replace($account->metadata ?: [], $attributes['metadata']);

        if ($metadata !== ($account->metadata ?: [])) {
            $changes['metadata'] = $metadata;
        }

        return $changes;
    }

    private function accountNumber(Property $property): string
    {
        $prefix = Str::of((string) $property->property_number)
            ->upper()
            ->replaceMatches('/[^A-Z0-9]+/', '');

        return 'ACC-'.$prefix.'-'.str_pad((string) $property->id, 4, '0', STR_PAD_LEFT);
    }
}

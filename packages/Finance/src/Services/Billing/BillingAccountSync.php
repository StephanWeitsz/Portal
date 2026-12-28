<?php

namespace Packages\Finance\Services\Billing;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Packages\Finance\Models\BillingAccount;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;

class BillingAccountSync
{
    public function onActivation(Property $property): void
    {
        if (! $property->wasRecentlyCreated && ! $property->wasChanged('status')) {
            return;
        }

        if (($property->status ?? $property->fresh()?->status) === 'active') {
            $property->loadMissing('currentOwnerships.owner');
            BillingAccount::query()->firstOrCreate(
                ['unit_id' => $property->id],
                $this->attributesFor($property, 0)
            );
        }
    }

    public function sync(float $amount, bool $updateLevy = false, bool $dryRun = false, ?callable $log = null): array
    {
        return DB::transaction(function () use ($amount, $updateLevy, $dryRun, $log) {
            $created = 0;
            $updated = 0;
            $unchanged = 0;

            Property::query()
                ->with(['currentOwnerships.owner'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->orderBy('id')
                ->chunkById(100, function (Collection $properties) use ($amount, $updateLevy, $dryRun, $log, &$created, &$updated, &$unchanged): void {
                    foreach ($properties as $property) {
                        $attributes = $this->attributesFor($property, $amount);
                        $account = BillingAccount::query()
                            ->where('unit_id', $property->id)
                            ->orWhere('account_number', $attributes['account_number'])
                            ->first();

                        if ($account === null) {
                            $created++;
                            $log && $log("Create {$attributes['account_number']} for {$attributes['property_reference']} ({$attributes['owner_name']})");

                            if (! $dryRun) {
                                BillingAccount::query()->create($attributes);
                            }

                            continue;
                        }

                        $changes = $this->changesFor($account, $attributes, $updateLevy);

                        if ($changes === []) {
                            $unchanged++;
                            continue;
                        }

                        $updated++;
                        $log && $log("Update {$account->account_number} for {$attributes['property_reference']}");

                        if (! $dryRun) {
                            $account->update($changes);
                        }
                    }
                });

            return compact('created', 'updated', 'unchanged');
        });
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

    private function changesFor(BillingAccount $account, array $attributes, bool $updateLevy): array
    {
        $changes = [];

        foreach (['owner_user_id', 'unit_id', 'owner_name', 'owner_email', 'property_reference'] as $key) {
            if ($account->{$key} !== $attributes[$key]) {
                $changes[$key] = $attributes[$key];
            }
        }

        if ($updateLevy || (float) $account->monthly_levy_amount <= 0) {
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

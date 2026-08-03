<?php

use App\Models\User;
use Illuminate\Support\Facades\Date;
use Packages\Finance\Models\LedgerEntry;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Finance\Services\FinanceService;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;
use Spatie\Activitylog\Models\Activity;

it('calculates property balances from posted ledger entries', function (): void {
    Date::setTestNow('2026-08-03 10:00:00');

    $property = Property::create([
        'property_number' => 'A-101',
        'street' => 'Village Road',
        'section' => 'A',
        'status' => 'active',
    ]);

    $service = app(FinanceService::class);

    $levy = $service->generateLevy($property, '1500.00', '2026-08-01', [
        'external_reference' => 'LEVY-2026-08-A101',
        'metadata' => ['period' => '2026-08'],
    ]);
    $service->recordPayment($property, 500, '2026-08-05', ['external_reference' => 'PAY-0001']);
    $service->applyPenalty($property, 125, '2026-08-10');
    $service->applyCredit($property, '25.00', '2026-08-11');
    $service->postAdjustment($property, 10, 'debit', '2026-08-12');

    expect($service->balanceForProperty($property))->toBe('1110.00')
        ->and($service->balanceForProperty($property, '2026-08-09'))->toBe('1000.00')
        ->and(LedgerEntry::count())->toBe(5)
        ->and($levy->transaction_number)->toStartWith('FIN-')
        ->and($levy->entries->first()->entry_type)->toBe('levy')
        ->and($levy->entries->first()->direction)->toBe('debit');

    expect(Activity::query()->where('log_name', 'finance')->exists())->toBeTrue();
});

it('posts reversal transactions instead of mutating historical entries', function (): void {
    $property = Property::create([
        'property_number' => 'B-202',
        'street' => 'Village Road',
        'section' => 'B',
        'status' => 'active',
    ]);

    $service = app(FinanceService::class);
    $payment = $service->recordPayment($property, 300, '2026-08-05', ['external_reference' => 'PAY-0002']);

    expect($service->balanceForProperty($property))->toBe('-300.00');

    $reversal = $service->reverseTransaction($payment, 'Payment allocated to wrong property', '2026-08-06');

    expect($service->balanceForProperty($property))->toBe('0.00')
        ->and($payment->fresh()->status)->toBe('posted')
        ->and($reversal->type)->toBe('reversal')
        ->and($reversal->reversed_transaction_id)->toBe($payment->id)
        ->and($reversal->entries)->toHaveCount(1)
        ->and($reversal->entries->first()->direction)->toBe('debit')
        ->and($reversal->entries->first()->reversed_ledger_entry_id)->toBe($payment->entries->first()->id);
});

it('calculates household and owner balances without stored balance columns', function (): void {
    $property = Property::create([
        'property_number' => 'C-303',
        'street' => 'Village Road',
        'section' => 'C',
        'status' => 'active',
    ]);
    $household = Household::create([
        'property_id' => $property->id,
        'household_name' => 'C-303 Household',
        'payment_status' => 'current',
    ]);
    $owner = User::factory()->create();

    $service = app(FinanceService::class);
    $service->generateLevy($property, 900, '2026-08-01', [
        'household_id' => $household->id,
        'owner_id' => $owner->id,
    ]);
    $service->recordPayment($property, 400, '2026-08-02', [
        'household_id' => $household->id,
        'owner_id' => $owner->id,
    ]);

    expect($service->balanceForHousehold($household->id))->toBe('500.00')
        ->and($service->balanceForOwner($owner->id))->toBe('500.00')
        ->and(LedgerTransaction::query()->where('type', 'payment')->exists())->toBeTrue();
});

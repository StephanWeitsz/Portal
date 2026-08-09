<?php

use App\Models\User;
use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingInvoice;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Models\PaymentMethod;
use Packages\Finance\Models\RecurringPayment;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Date;
use Livewire\Livewire;
use Packages\Finance\DTOs\BillingPaymentData;
use Packages\Finance\DTOs\EftImportData;
use Packages\Finance\DTOs\LevyRunData;
use Packages\Finance\DTOs\RecurringPaymentData;
use Packages\Finance\Models\LedgerEntry;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Finance\Livewire\Pages\ManageFinancials;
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

it('runs monthly levies and invoices through the finance service', function (): void {
    BillingAccount::create([
        'account_number' => 'ACC-1001',
        'owner_name' => 'Unit Owner',
        'owner_email' => 'owner@example.test',
        'property_reference' => 'A-101',
        'monthly_levy_amount' => 1250,
    ]);

    $result = app(FinanceService::class)->runMonthlyLevies(new LevyRunData(
        periodStart: '2026-08-01',
        periodEnd: '2026-08-31',
        dueDate: '2026-09-07',
    ));

    expect($result['charges'])->toBe(1)
        ->and($result['invoices'])->toBe(1)
        ->and(BillingCharge::query()->where('type', 'levy')->value('amount'))->toBe('1250.00')
        ->and(BillingInvoice::query()->value('balance'))->toBe('1250.00');

    $rerun = app(FinanceService::class)->runMonthlyLevies(new LevyRunData(
        periodStart: '2026-08-01',
        periodEnd: '2026-08-31',
        dueDate: '2026-09-07',
    ));

    expect($rerun['charges'])->toBe(0)
        ->and($rerun['invoices'])->toBe(0)
        ->and(BillingInvoice::query()->count())->toBe(1);
});

it('records and allocates billing payments through the finance service', function (): void {
    $account = BillingAccount::create([
        'account_number' => 'ACC-1002',
        'owner_name' => 'Unit Owner',
        'monthly_levy_amount' => 1000,
    ]);

    $charge = BillingCharge::create([
        'billing_account_id' => $account->id,
        'type' => 'levy',
        'description' => 'August levy',
        'charge_date' => '2026-08-01',
        'due_date' => '2026-09-07',
        'amount' => 1000,
        'balance' => 1000,
    ]);

    $payment = app(FinanceService::class)->recordBillingPayment(new BillingPaymentData(
        billingAccountId: $account->id,
        amount: 600,
        paymentDate: '2026-08-15',
        reference: 'EFT-123',
        method: 'eft',
    ));

    expect($payment)->toBeInstanceOf(BillingPayment::class)
        ->and($charge->fresh()->balance)->toBe('400.00')
        ->and($payment->allocations)->toHaveCount(1)
        ->and($payment->allocations[0]['amount'])->toBe(600.0);
});

it('creates recurring payments and EFT imports from typed finance data', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $method = PaymentMethod::create([
        'user_id' => $user->id,
        'provider' => 'manual',
        'provider_payment_method_id' => 'pm-test-1',
        'type' => 'eft',
    ]);

    $recurring = app(FinanceService::class)->createRecurringPayment(new RecurringPaymentData(
        userId: $user->id,
        paymentMethodId: $method->id,
        amount: '750.00',
        frequency: 'monthly',
        startsOn: '2026-08-01',
        nextRunOn: '2026-09-01',
    ));

    $import = app(FinanceService::class)->createEftImport(new EftImportData(
        uploadedBy: $user->id,
        disk: 'local',
        path: 'imports/eft-august.csv',
    ));

    expect($recurring)->toBeInstanceOf(RecurringPayment::class)
        ->and($recurring->status)->toBe(RecurringPayment::STATUS_ACTIVE)
        ->and($recurring->next_run_on->toDateString())->toBe('2026-09-01')
        ->and($import)->toBeInstanceOf(PaymentImport::class)
        ->and($import->status)->toBe('queued');
});

it('posts ledger entries from the financials Livewire page', function (): void {
    $user = User::factory()->create();
    $property = Property::create([
        'property_number' => 'D-404',
        'street' => 'Village Road',
        'section' => 'D',
        'status' => 'active',
    ]);

    $this->actingAs($user);

    Livewire::test(ManageFinancials::class)
        ->set('ledgerPropertyId', $property->id)
        ->set('ledgerType', 'adjustment')
        ->set('ledgerDirection', 'debit')
        ->set('ledgerAmount', '50.00')
        ->set('ledgerEffectiveDate', '2026-08-20')
        ->set('ledgerDescription', 'Meter reading correction')
        ->call('postLedgerEntry')
        ->assertHasNoErrors()
        ->assertSee('Ledger entry posted.');

    expect(app(FinanceService::class)->balanceForProperty($property))->toBe('50.00')
        ->and(LedgerEntry::query()->where('description', 'Meter reading correction')->exists())->toBeTrue();
});

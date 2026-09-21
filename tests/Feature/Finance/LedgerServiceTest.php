<?php

use App\Models\User;
use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingInvoice;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\PaymentImport;
use Packages\Finance\Models\PaymentMethod;
use Packages\Finance\Models\RecurringPayment;
use Packages\Finance\Jobs\ProcessFinanceLedgerImport;
use Packages\Finance\Jobs\ProcessPaymentImport;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Packages\Finance\DTOs\BillingPaymentData;
use Packages\Finance\DTOs\EftImportData;
use Packages\Finance\DTOs\LevyRunData;
use Packages\Finance\DTOs\RecurringPaymentData;
use Packages\Finance\Models\LedgerEntry;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Finance\Livewire\Pages\ManageFinancials;
use Packages\Finance\Services\Payments\EftCsvImportService;
use Packages\Finance\Services\FinanceService;
use Packages\Households\Models\Household;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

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

it('syncs billing accounts from active properties and ownerships', function (): void {
    $owner = User::factory()->create([
        'name' => 'Levy Owner',
        'email' => 'levy.owner@example.test',
    ]);
    $property = Property::create([
        'property_number' => '15',
        'street' => 'Avoset Road',
        'section' => 'AR',
        'status' => 'active',
    ]);

    Ownership::create([
        'owner_id' => $owner->id,
        'property_id' => $property->id,
        'start_date' => '2025-01-01',
        'ownership_percentage' => 100,
    ]);

    $this->artisan('billing:sync-accounts', ['--amount' => '700'])
        ->assertSuccessful();

    expect(BillingAccount::query()->count())->toBe(1)
        ->and(BillingAccount::query()->value('owner_user_id'))->toBe($owner->id)
        ->and(BillingAccount::query()->value('owner_name'))->toBe('Levy Owner')
        ->and(BillingAccount::query()->value('owner_email'))->toBe('levy.owner@example.test')
        ->and(BillingAccount::query()->value('property_reference'))->toBe('15 Avoset Road')
        ->and(BillingAccount::query()->value('monthly_levy_amount'))->toBe('700.00');
});

it('syncs billing accounts from households when ownerships are missing', function (): void {
    $property = Property::create([
        'property_number' => '16',
        'street' => 'Avoset Road',
        'section' => 'AR',
        'status' => 'active',
    ]);

    Household::create([
        'property_id' => $property->id,
        'household_name' => 'Fallback Household',
        'payment_status' => 'current',
    ]);

    $this->artisan('billing:sync-accounts', ['--amount' => '650'])
        ->assertSuccessful();

    expect(BillingAccount::query()->count())->toBe(1)
        ->and(BillingAccount::query()->value('owner_user_id'))->toBeNull()
        ->and(BillingAccount::query()->value('owner_name'))->toBe('Fallback Household')
        ->and(BillingAccount::query()->value('monthly_levy_amount'))->toBe('650.00');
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

it('imports EFT rows into billing payments and allocates charges', function (): void {
    Storage::fake('local');

    $account = BillingAccount::create([
        'account_number' => 'ACC-EFT-1001',
        'owner_name' => 'EFT Owner',
        'owner_email' => 'eft.owner@example.test',
        'property_reference' => '10 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);

    $charge = BillingCharge::create([
        'billing_account_id' => $account->id,
        'type' => 'levy',
        'description' => 'March levy',
        'charge_date' => '2026-03-01',
        'due_date' => '2026-03-31',
        'amount' => 700,
        'balance' => 700,
    ]);

    Storage::disk('local')->put('imports/eft/march.csv', implode("\n", [
        'reference,date,amount,currency,account_reference,payer_name,description',
        'BANK-202603-0001,2026-03-31,700.00,ZAR,ACC-EFT-1001,EFT Owner,March levy EFT',
    ]));

    $import = PaymentImport::create([
        'uploaded_by' => null,
        'source' => 'eft_csv',
        'disk' => 'local',
        'path' => 'imports/eft/march.csv',
        'status' => 'queued',
    ]);

    app(EftCsvImportService::class)->import($import);

    $payment = BillingPayment::query()->firstOrFail();

    expect($import->fresh()->status)->toBe('completed')
        ->and($import->fresh()->matched_rows)->toBe(1)
        ->and($payment->billing_account_id)->toBe($account->id)
        ->and($payment->reference)->toBe('BANK-202603-0001')
        ->and($payment->method)->toBe('eft')
        ->and($charge->fresh()->balance)->toBe('0.00')
        ->and($charge->fresh()->status)->toBe('paid');
});

it('does not guess EFT payments when an account reference is ambiguous', function (): void {
    Storage::fake('local');

    BillingAccount::create([
        'account_number' => 'ACC-EFT-2001',
        'owner_name' => 'Multi Owner',
        'owner_email' => 'multi.owner@example.test',
        'property_reference' => '20 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);

    BillingAccount::create([
        'account_number' => 'ACC-EFT-2002',
        'owner_name' => 'Multi Owner',
        'owner_email' => 'multi.owner@example.test',
        'property_reference' => '21 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);

    Storage::disk('local')->put('imports/eft/ambiguous.csv', implode("\n", [
        'reference,date,amount,currency,account_reference,payer_name,description',
        'BANK-202603-0002,2026-03-31,700.00,ZAR,multi.owner@example.test,Multi Owner,March levy EFT',
    ]));

    $import = PaymentImport::create([
        'uploaded_by' => null,
        'source' => 'eft_csv',
        'disk' => 'local',
        'path' => 'imports/eft/ambiguous.csv',
        'status' => 'queued',
    ]);

    app(EftCsvImportService::class)->import($import);

    expect($import->fresh()->status)->toBe('completed_with_errors')
        ->and($import->fresh()->matched_rows)->toBe(0)
        ->and($import->fresh()->failed_rows)->toBe(1)
        ->and(BillingPayment::query()->count())->toBe(0);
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

it('uploads and queues EFT imports from the financials page', function (): void {
    Queue::fake();
    Storage::fake('local');

    $user = User::factory()->create();
    Role::findOrCreate('managing-agent', 'web');
    $user->assignRole('managing-agent');

    $this->actingAs($user);

    Livewire::test(ManageFinancials::class)
        ->set('tab', 'eft')
        ->set('eftImportFile', UploadedFile::fake()->create('eft.csv', 12, 'text/csv'))
        ->call('createEftImport')
        ->assertHasNoErrors()
        ->assertSee('EFT import queued.');

    $import = PaymentImport::query()->firstOrFail();

    expect($import->uploaded_by)->toBe($user->id)
        ->and($import->source)->toBe('eft_csv')
        ->and($import->disk)->toBe('local')
        ->and($import->path)->toStartWith('imports/eft/');

    Storage::disk('local')->assertExists($import->path);
    Queue::assertPushed(ProcessPaymentImport::class);
});

it('uploads and queues finance ledger imports from the financials page', function (): void {
    Queue::fake();
    Storage::fake('local');

    $user = User::factory()->create();
    Role::findOrCreate('managing-agent', 'web');
    $user->assignRole('managing-agent');

    $this->actingAs($user);

    Livewire::test(ManageFinancials::class)
        ->set('tab', 'ledger')
        ->set('ledgerImportFile', UploadedFile::fake()->create('finance-ledger.csv', 12, 'text/csv'))
        ->call('createLedgerImport')
        ->assertHasNoErrors()
        ->assertSee('Ledger import queued.');

    $import = PaymentImport::query()->firstOrFail();

    expect($import->uploaded_by)->toBe($user->id)
        ->and($import->source)->toBe('finance_ledger_csv')
        ->and($import->disk)->toBe('local')
        ->and($import->path)->toStartWith('imports/ledger/');

    Storage::disk('local')->assertExists($import->path);
    Queue::assertPushed(ProcessFinanceLedgerImport::class);
});

it('posts ledger entries from the financials Livewire page', function (): void {
    $user = User::factory()->create();
    Role::findOrCreate('managing-agent', 'web');
    $user->assignRole('managing-agent');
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

it('filters billing accounts on the payment form', function (): void {
    $user = User::factory()->create();

    BillingAccount::create([
        'account_number' => 'ACC-ALPHA',
        'owner_name' => 'Alpha Owner',
        'property_reference' => '10 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);
    BillingAccount::create([
        'account_number' => 'ACC-BETA',
        'owner_user_id' => $user->id,
        'owner_email' => $user->email,
        'owner_name' => 'Beta Owner',
        'property_reference' => '22 Langeberg Avenue',
        'monthly_levy_amount' => 700,
    ]);

    $this->actingAs($user);

    Livewire::test(ManageFinancials::class)
        ->set('tab', 'payments')
        ->set('paymentAccountSearch', 'Langeberg')
        ->assertSee('ACC-BETA')
        ->assertSee('22 Langeberg Avenue')
        ->assertDontSee('ACC-ALPHA');
});

it('requires and stores proof of payment from the payment form', function (): void {
    Storage::fake('local');

    $user = User::factory()->create();
    $account = BillingAccount::create([
        'account_number' => 'ACC-PROOF',
        'owner_user_id' => $user->id,
        'owner_email' => $user->email,
        'owner_name' => 'Proof Owner',
        'property_reference' => '15 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);

    $this->actingAs($user);

    Livewire::test(ManageFinancials::class)
        ->set('tab', 'payments')
        ->set('paymentBillingAccountId', $account->id)
        ->set('paymentAmount', '700.00')
        ->set('paymentDate', '2026-08-10')
        ->set('paymentReference', 'EFT-555')
        ->set('paymentMethod', 'eft')
        ->set('paymentProof', UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'))
        ->call('recordPayment')
        ->assertHasNoErrors()
        ->assertSee('Payment recorded and allocated.');

    $payment = BillingPayment::query()->firstOrFail();

    expect($payment->proof_disk)->toBe('local')
        ->and($payment->recorded_by_id)->toBe($user->id)
        ->and($payment->proof_original_name)->toBe('proof.pdf')
        ->and($payment->proof_mime_type)->toBe('application/pdf')
        ->and($payment->proof_path)->not->toBeNull();

    Storage::disk('local')->assertExists($payment->proof_path);
});

it('downloads proof of payment for the account owner', function (): void {
    Storage::fake('local');

    $owner = User::factory()->create(['email' => 'proof-owner@example.test']);
    $account = BillingAccount::create([
        'account_number' => 'ACC-OWNER-PROOF',
        'owner_user_id' => $owner->id,
        'owner_name' => 'Proof Owner',
        'owner_email' => $owner->email,
        'property_reference' => '16 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);
    $path = 'payment-proofs/2026/08/proof.pdf';

    Storage::disk('local')->put($path, 'proof');

    $payment = BillingPayment::create([
        'billing_account_id' => $account->id,
        'payment_date' => '2026-08-10',
        'amount' => 700,
        'reference' => 'EFT-OWNER',
        'method' => 'eft',
        'proof_disk' => 'local',
        'proof_path' => $path,
        'proof_original_name' => 'owner-proof.pdf',
    ]);

    $this->actingAs($owner)
        ->get(route('finance.payments.proof', $payment))
        ->assertOk()
        ->assertDownload('owner-proof.pdf');
});

it('shows residents only the payments they submitted', function (): void {
    $resident = User::factory()->create(['email' => 'resident-payments@example.test']);
    $otherResident = User::factory()->create(['email' => 'other-payments@example.test']);
    $account = BillingAccount::create([
        'account_number' => 'ACC-RESIDENT',
        'owner_user_id' => $resident->id,
        'owner_name' => 'Resident Owner',
        'owner_email' => $resident->email,
        'property_reference' => '18 Avoset Road',
        'monthly_levy_amount' => 700,
    ]);

    BillingPayment::create([
        'billing_account_id' => $account->id,
        'recorded_by_id' => $resident->id,
        'payment_date' => '2026-08-10',
        'amount' => 700,
        'reference' => 'EFT-MINE',
        'method' => 'eft',
    ]);
    BillingPayment::create([
        'billing_account_id' => $account->id,
        'recorded_by_id' => $otherResident->id,
        'payment_date' => '2026-08-11',
        'amount' => 700,
        'reference' => 'EFT-OTHER',
        'method' => 'eft',
    ]);

    $this->actingAs($resident);

    Livewire::test(ManageFinancials::class)
        ->assertSet('tab', 'payments')
        ->assertSee('EFT-MINE')
        ->assertDontSee('EFT-OTHER');
});

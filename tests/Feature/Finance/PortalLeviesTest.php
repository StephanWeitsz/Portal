<?php

use App\Models\User;
use Livewire\Livewire;
use Packages\Finance\Livewire\Pages\ManageFinancials;
use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingInvoice;
use Packages\Finance\Services\Billing\InvoiceGenerationService;
use Packages\Properties\Models\Property;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('managing-agent', 'web'));
    $this->actingAs($manager);
});

it('syncs old properties and bills active properties without residents only once', function () {
    Property::withoutEvents(fn () => Property::create([
        'property_number' => '100', 'street' => 'Test Road', 'section' => 'A', 'status' => 'active',
    ]));
    $property = Property::create([
        'property_number' => '101', 'street' => 'Test Road', 'section' => 'A', 'status' => 'inactive',
    ]);
    expect(BillingAccount::count())->toBe(0);
    $property->update(['status' => 'active']);
    $account = BillingAccount::sole();
    expect($account->monthly_levy_amount)->toBe('0.00');

    $page = Livewire::test(ManageFinancials::class)
        ->set('tab', 'levies')
        ->assertSee('Active properties without billing accounts: 1')
        ->assertSee('Skipped without a positive monthly rate: 1')
        ->call('runLevies')->assertSee('No new charges')
        ->set('tab', 'accounts')
        ->set('syncAmount', '700')->call('syncAccounts')->assertHasNoErrors()
        ->assertSee('1 created, 1 updated')
        ->call('editAccount', $account->id)->set('accountRate', '650')
        ->call('saveAccount')->call('syncAccounts')
        ->set('tab', 'levies')->assertSee('2 new levies · R 1,350.00')
        ->set('levyAmount', '800')->assertSee('2 new levies · R 1,600.00')
        ->call('runLevies')->assertHasNoErrors()->assertSee('2 levy charges and 2 invoices')
        ->assertSee('Already billed for this period: 2')
        ->call('runLevies')->assertSee('No new charges');
    expect(BillingCharge::count())->toBe(2)
        ->and(BillingInvoice::count())->toBe(2)
        ->and((float) BillingInvoice::sum('total'))->toBe(1600.0);
});

it('preserves inactive accounts when replacing rates', function () {
    Property::create(['property_number' => '102', 'street' => 'Test Road', 'status' => 'active']);
    $account = BillingAccount::sole();
    Livewire::test(ManageFinancials::class)->set('tab', 'accounts')
        ->call('editAccount', $account->id)->call('cancelAccountEdit')->assertSet('editingAccount', null)
        ->call('editAccount', $account->id)->set('accountActive', false)->set('accountRate', '500')
        ->call('saveAccount')->set('syncAmount', '750')->set('replaceRates', true)
        ->call('syncAccounts')->assertHasNoErrors()->set('tab', 'levies')->assertSee('No active billing accounts');
    expect($account->refresh()->status)->toBe('inactive')->and($account->monthly_levy_amount)->toBe('750.00');
});

it('bills across multiple batches and skips a previously issued invoice number', function () {
    BillingAccount::insert(collect(range(1, 102))->map(fn ($id) => [
        'account_number' => "BULK-$id", 'owner_name' => "Owner $id", 'monthly_levy_amount' => 700,
    ])->all());
    $finance = app(\Packages\Finance\Services\FinanceService::class);
    $data = new \Packages\Finance\DTOs\LevyRunData('2026-08-01');
    $result = $finance->runMonthlyLevies($data);
    expect($result['charges'])->toBe(102)->and($result['invoices'])->toBe(102);
    BillingInvoice::first()->delete();
    $retry = $finance->runMonthlyLevies($data);
    expect($retry['charges'])->toBe(0)->and($retry['invoices'])->toBe(1)
        ->and(BillingInvoice::count())->toBe(102);
});

it('rolls back charges and displays an error when invoicing fails', function () {
    BillingAccount::create(['account_number' => 'ACC-TEST', 'owner_name' => 'Example', 'monthly_levy_amount' => 100]);
    $this->mock(InvoiceGenerationService::class)->shouldReceive('generateForCycle')->once()
        ->andThrow(new RuntimeException('Simulated invoice error'));
    Livewire::test(ManageFinancials::class)->set('tab', 'levies')->call('runLevies')
        ->assertSee('Levy generation failed')->assertDontSee('Simulated invoice error');
    expect(BillingCharge::count())->toBe(0);
});

it('restricts billing actions to managers', function (string $action) {
    $this->actingAs(User::factory()->create());
    Livewire::test(ManageFinancials::class)->call($action)->assertForbidden();
})->with(['syncAccounts', 'saveAccount', 'runLevies']);

<?php

use App\Models\User;
use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Services\FinanceService;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Models\VehicleTagApplication;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findOrCreate('hoa-admin', 'web'));
});

function exportedImportRows($response): array
{
    $stream = fopen('php://temp', 'w+');
    fwrite($stream, $response->streamedContent());
    rewind($stream);
    $rows = [];
    while (($row = fgetcsv($stream)) !== false) {
        $rows[] = $row;
    }
    fclose($stream);

    return $rows;
}

it('exports the sample headers even for an empty table', function (string $type): void {
    $response = $this->actingAs($this->admin)->get(route('admin.import-exports.download', $type))->assertOk();
    $sample = fopen(public_path("samples/imports/{$type}.csv"), 'r');
    $headers = fgetcsv($sample);
    fclose($sample);
    expect(exportedImportRows($response))->toBe([$headers]);
})->with(['properties', 'households', 'residents', 'vehicles', 'ledger', 'eft', 'rules']);

it('exports linked community records in import column order', function (): void {
    $property = Property::create(['property_number' => '8', 'street' => 'Crake Place', 'section' => 'A', 'status' => 'active']);
    $household = Household::create(['property_id' => $property->id, 'household_name' => 'Example, Household', 'payment_status' => 'current']);
    $occupant = Occupant::create(['household_id' => $household->id, 'name' => 'Example Resident', 'email' => 'resident@example.com', 'phone' => '0821234567']);
    Occupancy::create(['occupant_id' => $occupant->id, 'property_id' => $property->id, 'status' => 'resident', 'start_date' => '2026-10-01']);
    VehicleTagApplication::create(['occupant_id' => $occupant->id, 'household_id' => $household->id, 'plate_number' => 'ABC123GP', 'make' => 'Toyota', 'model' => 'Corolla', 'color' => 'White', 'state' => 'pending', 'application_reason' => 'new']);

    $expected = [
        'properties' => ['8', 'Crake Place', 'A', 'active'],
        'households' => [(string) $property->id, 'Example, Household', 'current'],
        'residents' => ['8', 'Crake Place', 'Example, Household', 'Example Resident', 'resident@example.com', '0821234567', 'resident', '2026-10-01', ''],
        'vehicles' => ['8', 'Crake Place', 'Example Resident', 'resident@example.com', 'ABC123GP', 'Toyota', 'Corolla', 'White', 'pending'],
    ];
    foreach ($expected as $type => $row) {
        $response = $this->actingAs($this->admin)->get(route('admin.import-exports.download', $type))->assertOk();
        expect(exportedImportRows($response)[1])->toBe($row);
    }
});

it('rejects unauthorized table downloads', function (string $type): void {
    $this->actingAs(User::factory()->create())->get(route('admin.import-exports.download', $type))->assertForbidden();
})->with(['properties', 'households', 'residents', 'vehicles', 'ledger', 'eft', 'rules']);

it('rejects unknown export types', function (): void {
    $this->actingAs($this->admin)->get(route('admin.import-exports.download', 'users'))->assertNotFound();
});

it('exports finance amounts dates and references in import format', function (): void {
    $property = Property::create(['property_number' => '8', 'street' => 'Crake Place', 'status' => 'active']);
    app(FinanceService::class)->generateLevy($property, '1500.00', '2026-10-01', ['external_reference' => 'LEVY-001', 'description' => 'Monthly levy']);
    $account = BillingAccount::create(['account_number' => 'ACCOUNT-001', 'owner_name' => 'Example Owner', 'status' => 'active']);
    BillingPayment::create(['billing_account_id' => $account->id, 'amount' => '1500.00', 'reference' => 'EFT-001', 'method' => 'eft', 'payment_date' => '2026-10-01', 'notes' => 'Levy payment']);

    $ledger = $this->actingAs($this->admin)->get(route('admin.import-exports.download', 'ledger'))->assertOk();
    expect(exportedImportRows($ledger)[1])->toBe(['8', 'Crake Place', 'levy', '1500.00', 'debit', '2026-10-01', 'Monthly levy', 'LEVY-001']);
    $eft = $this->get(route('admin.import-exports.download', 'eft'))->assertOk();
    expect(exportedImportRows($eft)[1])->toBe(['ACCOUNT-001', '1500.00', 'EFT-001', '2026-10-01', 'Levy payment']);
});

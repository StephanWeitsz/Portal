<?php

use App\Livewire\CommunityImport;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Packages\Rules\Models\HoaRule;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RbacSeeder::class);
    $this->admin = User::factory()->create()->assignRole('hoa-admin');
});

it('shows the HOA rule import with sample and current table downloads', function (): void {
    $this->actingAs($this->admin)->get(route('admin.rules.index'))
        ->assertOk()->assertSeeLivewire(CommunityImport::class)
        ->assertSee('Import HOA rules')->assertSee('/samples/imports/rules.csv')
        ->assertSee(route('admin.import-exports.download', 'rules'));
});

it('previews and imports the downloadable example and records the importing user', function (): void {
    $csv = file_get_contents(public_path('samples/imports/rules.csv'));
    $component = Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'rules'])
        ->set('file', UploadedFile::fake()->createWithContent('rules.csv', $csv))
        ->set('dryRun', true)->call('runImport')->assertHasNoErrors()
        ->assertSet('successful', true)->assertSee('Validated 1 HOA rules.');
    expect(HoaRule::count())->toBe(0);

    $component->set('dryRun', false)
        ->set('file', UploadedFile::fake()->createWithContent('rules.csv', $csv))
        ->call('runImport')->assertHasNoErrors()->assertSet('successful', true)->assertDispatched('hoa-rules-imported');
    $rule = HoaRule::sole();
    expect($rule->status)->toBe('draft')
        ->and($rule->effective_date)->toBeNull()
        ->and($rule->created_by_id)->toBe($this->admin->id)
        ->and($rule->versions()->sole()->changed_by_id)->toBe($this->admin->id);
});

it('matches existing rules and adds version history with BOM and reordered headers', function (): void {
    $this->actingAs($this->admin);
    $rule = HoaRule::create(['category' => 'Parking', 'title' => 'Parking bays', 'description' => 'Original', 'status' => 'draft']);
    $rule->recordVersion();
    $csv = "\xEF\xBB\xBFtitle,description,category,status,effective_date\nParking bays,Updated description,Parking,approved,2026-12-23\n";
    Livewire::test(CommunityImport::class, ['type' => 'rules'])
        ->set('file', UploadedFile::fake()->createWithContent('rules.csv', $csv))
        ->call('runImport')->assertHasNoErrors()->assertSet('successful', true);
    expect(HoaRule::count())->toBe(1)
        ->and($rule->refresh()->description)->toBe('Updated description')
        ->and($rule->status)->toBe('approved')
        ->and($rule->effective_date->toDateString())->toBe('2026-12-23')
        ->and($rule->versions()->count())->toBe(2);
});

it('validates the entire rule file before writing in preview and import modes', function (string $badRow, bool $dryRun): void {
    $csv = "category,title,description,effective_date,status\nParking,Valid rule,Valid description,,draft\n{$badRow}\n";
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'rules'])
        ->set('file', UploadedFile::fake()->createWithContent('rules.csv', $csv))
        ->set('dryRun', $dryRun)->call('runImport')->assertSet('successful', false)->assertSee('Row 3:');
    expect(HoaRule::count())->toBe(0);
})->with([
    'missing description' => ['Parking,Incomplete,,,draft'],
    'bad date' => ['Parking,Invalid date,Description,2026-02-30,draft'],
    'bad status' => ['Parking,Invalid status,Description,,published'],
    'unquoted comma' => ['Parking,Bad CSV,Description, with comma,,draft'],
])->with([false, true]);

it('rejects missing and duplicate headers without changing rules', function (string $csv): void {
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'rules'])
        ->set('file', UploadedFile::fake()->createWithContent('rules.csv', $csv))
        ->call('runImport');
    expect(HoaRule::count())->toBe(0);
})->with([
    "category,title\nParking,Title\n",
    "category,title,description,title\nParking,Title,Description,Other\n",
]);

it('blocks residents and administrators without rule approval permission from rule imports', function (): void {
    $resident = User::factory()->create()->assignRole('resident');
    Livewire::actingAs($resident)->test(CommunityImport::class, ['type' => 'rules'])->assertForbidden();
    $this->admin->givePermissionTo('rules.create');
    $this->admin->roles()->detach();
    $role = Role::findByName('hoa-admin');
    $role->revokePermissionTo('rules.approve');
    $this->admin->assignRole($role);
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'rules'])->assertForbidden();
});

it('exports HOA rule values in the same format as the sample for reimport', function (): void {
    $rule = HoaRule::create(['category' => 'Parking', 'title' => 'Bays', 'description' => "Keep clear, please.\nSecond line.", 'effective_date' => '2026-12-23', 'status' => 'draft']);
    $response = $this->actingAs($this->admin)->get(route('admin.import-exports.download', 'rules'))->assertOk();
    $stream = fopen('php://temp', 'w+');
    fwrite($stream, $response->streamedContent());
    rewind($stream);
    expect(fgetcsv($stream))->toBe(['category', 'title', 'description', 'effective_date', 'status']);
    expect(fgetcsv($stream))->toBe(['Parking', 'Bays', $rule->description, '2026-12-23', 'draft']);
    fclose($stream);
    Livewire::actingAs($this->admin)->test(CommunityImport::class, ['type' => 'rules'])
        ->set('file', UploadedFile::fake()->createWithContent('rules.csv', $response->streamedContent()))
        ->call('runImport')->assertSet('successful', true);
    expect(HoaRule::count())->toBe(1);
});

<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Packages\Documents\Livewire\Pages\ManageDocuments;
use Packages\Documents\Models\CommitteeDocument;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('creates google managed committee document records for SOPs and HOA files', function (): void {
    $user = documentsUser(['documents.view', 'documents.create', 'documents.update']);

    Livewire::actingAs($user)
        ->test(ManageDocuments::class)
        ->call('create')
        ->set('category', 'sop')
        ->set('title', 'Gate access SOP')
        ->set('description', 'Committee maintained gate access procedure.')
        ->set('storageProvider', CommitteeDocument::PROVIDER_GOOGLE_DRIVE)
        ->set('externalUrl', 'https://docs.google.com/document/d/gate-access-sop/edit')
        ->set('externalDocumentId', 'gate-access-sop')
        ->set('externalFolder', 'HOA SOPs')
        ->set('reviewDate', '2027-08-08')
        ->call('save')
        ->assertHasNoErrors();

    $document = CommitteeDocument::query()->firstOrFail();

    expect($document->category)->toBe('Sop')
        ->and($document->storage_provider)->toBe(CommitteeDocument::PROVIDER_GOOGLE_DRIVE)
        ->and($document->external_url)->toBe('https://docs.google.com/document/d/gate-access-sop/edit')
        ->and($document->accessUrl())->toBe('https://docs.google.com/document/d/gate-access-sop/edit');

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'documents',
        'description' => 'committee document created',
    ]);

    Livewire::actingAs($user)
        ->test(ManageDocuments::class)
        ->set('search', 'gate-access')
        ->assertSee('Gate access SOP');
});

it('publishes and archives committee documents', function (): void {
    $committee = documentsUser(['documents.view', 'documents.approve']);

    $document = CommitteeDocument::query()->create([
        'category' => 'Security',
        'title' => 'Security camera placement',
        'description' => 'Camera placement plan.',
        'status' => CommitteeDocument::STATUS_DRAFT,
        'storage_provider' => CommitteeDocument::PROVIDER_EXTERNAL_LINK,
        'external_url' => 'https://example.test/cameras',
    ]);

    Livewire::actingAs($committee)
        ->test(ManageDocuments::class)
        ->call('publish', $document->id)
        ->call('archive', $document->id)
        ->assertHasNoErrors();

    expect($document->refresh()->status)->toBe(CommitteeDocument::STATUS_ARCHIVED)
        ->and($document->published_at)->toBeNull();
});

it('shows the authenticated document library route', function (): void {
    $user = documentsUser(['documents.view']);

    CommitteeDocument::query()->create([
        'category' => 'Maintenance',
        'title' => 'Generator SOP',
        'description' => 'Generator startup and shutdown procedure.',
        'status' => CommitteeDocument::STATUS_PUBLISHED,
        'storage_provider' => CommitteeDocument::PROVIDER_GOOGLE_DRIVE,
        'external_url' => 'https://docs.google.com/document/d/generator-sop/edit',
    ]);

    $this->actingAs($user)
        ->get(route('documents.index'))
        ->assertOk()
        ->assertSee('Generator SOP')
        ->assertSee('Google document management');
});

function documentsUser(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::create(['name' => 'documents-tester-'.User::query()->count(), 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->givePermissionTo($permissions);
    $user->assignRole($role);

    return $user;
}

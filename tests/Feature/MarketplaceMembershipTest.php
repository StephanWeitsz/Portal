<?php

use App\Livewire\MarketplaceMembership;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Packages\Marketplace\Models\MarketplaceFeePayment;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Livewire\Pages\PostForm;
use Packages\Posts\Models\CommunityPost;

it('unlocks only posting after an administrator verifies the annual EFT fee', function (): void {
    $this->withoutVite();
    $this->seed(RbacSeeder::class);
    Storage::fake('local');
    $resident = User::factory()->create()->assignRole('resident');
    $admin = User::factory()->create()->assignRole('hoa-admin');
    $adType = [CommunityPost::class, PostType::MarketplaceAd];

    $this->actingAs($resident)->get(route('marketplace.index'))->assertOk()->assertSee('Request posting access');
    $this->get(route('community.posts.create', ['type' => 'marketplace_ad']))->assertForbidden();
    Livewire::actingAs($resident)->test(PostForm::class)
        ->set('type', 'marketplace_ad')->set('title', 'Unpaid ad')->call('save')->assertForbidden();

    $request = Livewire::actingAs($resident)->test(MarketplaceMembership::class);
    $request->call('requestAccess')->call('requestAccess');
    $payment = MarketplaceFeePayment::sole();
    expect($payment->amount)->toBe('100.00');

    Livewire::actingAs($admin)->test(MarketplaceMembership::class)
        ->set('fee', '120.00')->call('saveSettings')->assertHasNoErrors()
        ->call('confirmPayment', $payment->id);
    expect($payment->refresh()->confirmed_at)->toBeNull();

    Livewire::actingAs($resident)->test(MarketplaceMembership::class)
        ->set('proof', UploadedFile::fake()->createWithContent('eft.pdf', "%PDF-1.4\n"))
        ->call('uploadProof')->assertHasNoErrors();
    $proof = route('marketplace.fee-payments.proof', $payment);
    $this->actingAs($resident)->get($proof)->assertForbidden();
    Livewire::actingAs($resident)->test(MarketplaceMembership::class)->call('confirmPayment', $payment->id)->assertForbidden();
    expect($resident->can('createType', $adType))->toBeFalse();

    $this->actingAs($admin)->get($proof)->assertDownload();
    Livewire::actingAs($admin)->test(MarketplaceMembership::class)->call('confirmPayment', $payment->id);
    $payment->refresh();
    expect($payment->amount)->toBe('100.00')
        ->and($payment->confirmed_by)->toBe($admin->id)
        ->and($payment->expires_at->eq($payment->confirmed_at->copy()->addYearNoOverflow()))->toBeTrue();
    expect($resident->can('createType', $adType))->toBeTrue();
    Livewire::actingAs($resident)->test(PostForm::class, ['type' => 'marketplace_ad'])
        ->set('title', 'Paid member ad')->call('save')->assertRedirect(route('marketplace.index'));

    $this->travelTo($payment->expires_at->copy()->addSecond());
    expect($resident->can('createType', $adType))->toBeFalse();
    Livewire::actingAs($resident)->test(MarketplaceMembership::class)->call('requestAccess');
    expect(MarketplaceFeePayment::whereNull('confirmed_at')->sole()->amount)->toBe('120.00');
    $this->assertDatabaseCount('billing_payments', 0);
    $this->assertDatabaseCount('ledger_entries', 0);
});

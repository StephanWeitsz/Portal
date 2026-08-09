<?php

use Packages\Finance\Models\PaymentWebhookEvent;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

function paymentNavigationAdmin(): User
{
    Permission::findOrCreate('finance.view', 'web');

    $role = Role::findOrCreate('hoa-admin', 'web');
    $role->givePermissionTo('finance.view');

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('exposes payment and finance links in the authenticated menu', function (): void {
    $this->actingAs(paymentNavigationAdmin())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Payments')
        ->assertSee('Financials')
        ->assertSee('finance?tab=payments', false);
});

it('registers the payment webhook route through the payments package wiring', function (): void {
    $this->postJson(route('payments.webhook'), [
        'provider' => 'manual',
        'id' => 'evt-test-payment-ignored',
        'type' => 'payment.updated',
        'payment_reference' => 'PAY-NOT-FOUND',
    ])->assertOk();

    expect(PaymentWebhookEvent::query()
        ->where('event_id', 'evt-test-payment-ignored')
        ->where('status', 'ignored')
        ->exists())->toBeTrue();
});

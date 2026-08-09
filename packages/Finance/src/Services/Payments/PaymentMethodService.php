<?php

namespace Packages\Finance\Services\Payments;

use Packages\Finance\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentMethodService
{
    public function save(User $user, array $attributes): PaymentMethod
    {
        return DB::transaction(function () use ($user, $attributes): PaymentMethod {
            if (($attributes['is_default'] ?? false) === true) {
                PaymentMethod::where('user_id', $user->id)->update(['is_default' => false]);
            }

            return PaymentMethod::create([
                'user_id' => $user->id,
                'provider' => $attributes['provider'] ?? 'manual',
                'provider_payment_method_id' => $attributes['provider_payment_method_id'] ?? null,
                'type' => $attributes['type'] ?? 'card',
                'brand' => $attributes['brand'] ?? null,
                'last_four' => $attributes['last_four'] ?? null,
                'exp_month' => $attributes['exp_month'] ?? null,
                'exp_year' => $attributes['exp_year'] ?? null,
                'is_default' => $attributes['is_default'] ?? false,
                'verified_at' => $attributes['verified_at'] ?? now(),
                'metadata' => $attributes['metadata'] ?? [],
            ]);
        });
    }
}

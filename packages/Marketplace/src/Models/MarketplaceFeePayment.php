<?php

namespace Packages\Marketplace\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceFeePayment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public static function canManage(?User $user): bool
    {
        return $user?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']) ?? false;
    }

    public static function canPost(User $user): bool
    {
        return self::canManage($user) || ($user->can('marketplace.create') && self::query()
            ->where('user_id', $user->id)->whereNotNull('confirmed_at')->where('expires_at', '>', now())->exists());
    }
}

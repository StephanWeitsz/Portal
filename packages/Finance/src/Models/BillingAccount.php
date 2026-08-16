<?php

namespace Packages\Finance\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BillingAccount extends Model
{
    use HasFactory, LogsAuditActivity;


    protected string $auditLogName = 'finance';

    protected array $auditLogAttributes = ['account_number', 'owner_user_id', 'unit_id', 'owner_name', 'owner_email', 'property_reference', 'status', 'opening_balance', 'monthly_levy_amount', 'metadata'];

    protected $fillable = [
        'account_number',
        'owner_user_id',
        'unit_id',
        'owner_name',
        'owner_email',
        'property_reference',
        'status',
        'opening_balance',
        'monthly_levy_amount',
        'metadata',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'monthly_levy_amount' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(BillingCharge::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function latestStatement(): HasOne
    {
        return $this->hasOne(BillingStatement::class)->latestOfMany('period_end');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class);
    }

    public function statements(): HasMany
    {
        return $this->hasMany(BillingStatement::class);
    }
}

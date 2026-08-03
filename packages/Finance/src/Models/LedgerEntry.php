<?php

namespace Packages\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'ledger_transaction_id',
    'property_id',
    'household_id',
    'owner_id',
    'entry_type',
    'direction',
    'amount',
    'effective_date',
    'description',
    'reference_type',
    'reference_id',
    'reversed_ledger_entry_id',
    'metadata',
])]
class LedgerEntry extends Model
{
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_date' => 'date',
            'metadata' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('finance')
            ->logOnly(['entry_type', 'direction', 'amount', 'effective_date', 'property_id', 'household_id', 'owner_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "ledger entry {$event}");
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class, 'ledger_transaction_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reversedLedgerEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversed_ledger_entry_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopePosted(Builder $query): Builder
    {
        return $query->whereHas('transaction', fn (Builder $transaction): Builder => $transaction->where('status', 'posted'));
    }

    public function signedAmount(): string
    {
        $amount = (float) $this->amount;

        return number_format($this->direction === 'debit' ? $amount : -$amount, 2, '.', '');
    }
}

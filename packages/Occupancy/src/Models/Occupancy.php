<?php

namespace Packages\Occupancy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Audit\Concerns\LogsAuditActivity;
use Packages\Properties\Models\Property;

#[Fillable(['household_role', 'household_id', 'tenancy_id', 'occupant_id', 'resident_id', 'property_id', 'start_date', 'end_date', 'status'])]
class Occupancy extends Model
{
    protected string $auditLogName = 'occupancy';

    protected array $auditLogAttributes = ['household_role', 'household_id', 'tenancy_id', 'occupant_id', 'resident_id', 'property_id', 'start_date', 'end_date', 'status'];

    use HasFactory, LogsAuditActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resident_id');
    }

    public function occupant(): BelongsTo
    {
        return $this->belongsTo(Occupant::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

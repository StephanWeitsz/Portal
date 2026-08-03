<?php

namespace Packages\Ownerships\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Packages\Audit\Concerns\LogsAuditActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Packages\Properties\Models\Property;

#[Fillable(['owner_id', 'property_id', 'start_date', 'end_date', 'ownership_percentage'])]
class Ownership extends Model
{
    protected string $auditLogName = 'ownership';

    protected array $auditLogAttributes = ['owner_id', 'property_id', 'start_date', 'end_date', 'ownership_percentage'];

    use HasFactory, LogsAuditActivity;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'ownership_percentage' => 'decimal:2',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

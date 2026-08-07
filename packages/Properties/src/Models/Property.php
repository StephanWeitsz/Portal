<?php

namespace Packages\Properties\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Packages\Audit\Concerns\LogsAuditActivity;
use Packages\Occupancy\Models\Occupancy;
use Packages\Ownerships\Models\Ownership;

#[Fillable(['property_number', 'street', 'section', 'status'])]
class Property extends Model
{
    protected string $auditLogName = 'properties';

    protected array $auditLogAttributes = ['property_number', 'street', 'section', 'status'];

    use HasFactory, LogsAuditActivity, SoftDeletes;

    public function ownerships(): HasMany
    {
        return $this->hasMany(Ownership::class);
    }

    public function currentOwnerships(): HasMany
    {
        return $this->ownerships()->whereNull('end_date');
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class);
    }

    public function currentOccupancies(): HasMany
    {
        return $this->occupancies()->whereNull('end_date');
    }
}

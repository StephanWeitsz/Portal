<?php

namespace Packages\Households\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['household_name', 'payment_status', 'primary_contact_id'])]
class Household extends Model
{
    use HasFactory;

    public function primaryContact(): BelongsTo
    {
        return $this->belongsTo(User::class, 'primary_contact_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }
}

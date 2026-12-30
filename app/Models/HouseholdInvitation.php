<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HouseholdInvitation extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')->whereNull('cancelled_at')->where('expires_at', '>', now());
    }
}

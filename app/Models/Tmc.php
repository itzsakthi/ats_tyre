<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tmc extends Model
{
    protected $fillable = [
        'name',
        'code',
        'contact_person',
        'phone',
        'location',
        'status',
    ];

    public function fleets(): HasMany
    {
        return $this->hasMany(Fleet::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

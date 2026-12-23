<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fleet extends Model
{
    protected $fillable = [
        'tmc_id',
        'name',
        'code',
        'branch_city',
        'vehicle_types',
        'contact_person',
        'contact_phone',
        'status',
    ];

    public function tmc(): BelongsTo
    {
        return $this->belongsTo(Tmc::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function tyres(): HasMany
    {
        return $this->hasMany(Tyre::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function maintenanceHistories(): HasMany
    {
        return $this->hasMany(MaintenanceHistory::class);
    }

    public function tyreCostLogs(): HasMany
    {
        return $this->hasMany(TyreCostLog::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = [
        'fleet_id',
        'registration_no',
        'category',
        'vehicle_type',
        'axle_layout',
        'make_model',
        'odometer_km',
        'driver_name',
        'driver_phone',
        'branch',
        'route',
        'inspection_location',
        'tyre_slots_count',
        'health_status',
        'health_score',
        'status',
        'inspection_status',
        'last_inspection_at',
    ];

    protected function casts(): array
    {
        return [
            'odometer_km' => 'integer',
            'tyre_slots_count' => 'integer',
            'health_score' => 'integer',
            'last_inspection_at' => 'datetime',
        ];
    }

    public function getResolvedTypeAttribute(): string
    {
        if ($this->vehicle_type) {
            return $this->vehicle_type;
        }

        return explode(' ', trim((string) $this->category))[0] ?: 'HCV';
    }

    public function getResolvedLayoutAttribute(): string
    {
        if ($this->axle_layout) {
            return $this->axle_layout;
        }

        $parts = preg_split('/\s+/', trim((string) $this->category), 2);

        return $parts[1] ?? '6x2';
    }

    public function getFormattedOdometerAttribute(): string
    {
        $num = (string) ((int) $this->odometer_km);
        if (strlen($num) <= 3) {
            return $num;
        }

        $lastThree = substr($num, -3);
        $rest = substr($num, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);

        return $rest.','.$lastThree;
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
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

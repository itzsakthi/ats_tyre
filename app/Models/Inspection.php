<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    protected $fillable = [
        'vehicle_id',
        'fleet_id',
        'fleet_name',
        'inspector_id',
        'inspector_name',
        'driver_name',
        'odometer_km',
        'speed_kmh',
        'location',
        'route',
        'inspection_location',
        'inspection_date',
        'inspection_time',
        'total_tyres',
        'critical_count',
        'avg_rtd_mm',
        'overall_score',
        'recommended_psi',
        'status',
        'notes',
        'work_done',
        'observations_summary',
        'recommendations_summary',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'avg_rtd_mm' => 'decimal:2',
            'work_done' => 'array',
            'observations_summary' => 'array',
            'recommendations_summary' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InspectionItem::class);
    }
}

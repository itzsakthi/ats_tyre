<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceHistory extends Model
{
    protected $fillable = [
        'maintenance_schedule_id',
        'fleet_id',
        'vehicle_id',
        'tyre_id',
        'performed_by',
        'technician_name',
        'task_type',
        'summary',
        'notes',
        'cost',
        'odometer_km',
        'next_due_km',
        'performed_at',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'odometer_km' => 'integer',
            'next_due_km' => 'integer',
            'performed_at' => 'date',
        ];
    }

    public function getTaskTypeLabelAttribute(): string
    {
        $normalized = strtolower((string) $this->task_type);

        return match ($normalized) {
            'alignment' => 'Alignment',
            'rotation' => 'Rotation',
            'powdering', 'retread' => 'Powdering',
            'tyre_replacement', 'replacement' => 'Tyre Replacement',
            default => ucwords(str_replace('_', ' ', $normalized)),
        };
    }

    public function getResolvedTechnicianAttribute(): string
    {
        return $this->technician_name ?: ($this->performer?->name ?? 'System');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'maintenance_schedule_id');
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function tyre(): BelongsTo
    {
        return $this->belongsTo(Tyre::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}

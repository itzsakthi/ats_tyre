<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceSchedule extends Model
{
    public const TASK_TYPES = [
        'alignment' => 'Alignment',
        'rotation' => 'Rotation',
        'powdering' => 'Powdering',
        'tyre_replacement' => 'Tyre Replacement',
    ];

    protected $fillable = [
        'fleet_id',
        'vehicle_id',
        'tyre_id',
        'assigned_to',
        'task_type',
        'last_done_km',
        'last_done_date',
        'interval_km',
        'title',
        'due_date',
        'scheduled_at',
        'due_km',
        'priority',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'last_done_km' => 'integer',
            'last_done_date' => 'date',
            'interval_km' => 'integer',
            'due_km' => 'integer',
            'due_date' => 'date',
            'scheduled_at' => 'datetime',
        ];
    }

    public static function formatKm(?int $km): string
    {
        if ($km === null) {
            return '—';
        }

        $num = (string) max(0, $km);
        if (strlen($num) <= 3) {
            return $num;
        }

        $lastThree = substr($num, -3);
        $rest = substr($num, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);

        return $rest.','.$lastThree;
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

    public function getDueAtKmAttribute(): int
    {
        if ($this->due_km !== null && $this->due_km > 0) {
            return (int) $this->due_km;
        }

        return (int) $this->last_done_km + (int) $this->interval_km;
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MaintenanceHistory::class);
    }
}

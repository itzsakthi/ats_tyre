<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tyre extends Model
{
    protected $fillable = [
        'serial_no',
        'brand',
        'tyre_type',
        'model',
        'size',
        'fleet_id',
        'vehicle_id',
        'slot_position',
        'lifecycle_stage',
        'stock_category',
        'current_rtd_mm',
        'initial_rtd_mm',
        'current_psi',
        'purchase_cost',
        'total_km_run',
        'installed_at',
    ];

    protected function casts(): array
    {
        return [
            'current_rtd_mm' => 'decimal:2',
            'initial_rtd_mm' => 'decimal:2',
            'purchase_cost' => 'decimal:2',
            'installed_at' => 'date',
        ];
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function inspectionItems(): HasMany
    {
        return $this->hasMany(InspectionItem::class);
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

    /**
     * Auto-compute tyre health status ('healthy', 'watchlist', 'critical') from system_settings thresholds.
     */
    public function computeHealthStatus(?array $thresholds = null): string
    {
        $thresholds ??= SystemSetting::thresholds();

        $rtd = (float) $this->current_rtd_mm;
        $psi = (int) $this->current_psi;

        $criticalRtd = (float) ($thresholds['critical_rtd_mm'] ?? 3.0);
        $watchlistRtd = (float) ($thresholds['watchlist_rtd_max_mm'] ?? 6.0);
        $minPsi = (int) ($thresholds['min_psi'] ?? 80);
        $maxPsi = (int) ($thresholds['max_psi'] ?? 100);

        if ($rtd < $criticalRtd || $rtd <= 0) {
            return 'critical';
        }

        if ($rtd <= $watchlistRtd) {
            return 'watchlist';
        }

        if ($psi > 0 && ($psi < $minPsi || $psi > $maxPsi)) {
            return 'watchlist';
        }

        return 'healthy';
    }
}

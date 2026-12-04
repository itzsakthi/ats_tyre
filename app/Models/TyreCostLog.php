<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TyreCostLog extends Model
{
    protected $fillable = [
        'fleet_id',
        'vehicle_id',
        'tyre_id',
        'cost_type',
        'amount',
        'savings_amount',
        'km_covered',
        'logged_at',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'savings_amount' => 'decimal:2',
            'logged_at' => 'date',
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

    public function tyre(): BelongsTo
    {
        return $this->belongsTo(Tyre::class);
    }
}

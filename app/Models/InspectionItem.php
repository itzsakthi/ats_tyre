<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionItem extends Model
{
    protected $fillable = [
        'inspection_id',
        'tyre_id',
        'slot_position',
        'brand',
        'tyre_type',
        'rtd_mm',
        'psi',
        'condition',
        'issue_type',
        'damage_type',
        'alert_category',
        'rectification_status',
        'image_path',
        'remarks',
        'observations',
        'recommendations',
        'work_done',
    ];

    protected function casts(): array
    {
        return [
            'rtd_mm' => 'decimal:2',
            'observations' => 'array',
            'recommendations' => 'array',
            'work_done' => 'array',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    public function tyre(): BelongsTo
    {
        return $this->belongsTo(Tyre::class);
    }
}

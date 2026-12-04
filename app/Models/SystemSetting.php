<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'label',
        'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function thresholds(): array
    {
        $settings = static::query()
            ->where('group', 'thresholds')
            ->pluck('value', 'key')
            ->toArray();

        return [
            'critical_rtd_mm' => (float) ($settings['critical_rtd_mm'] ?? 3.0),
            'watchlist_rtd_max_mm' => (float) ($settings['watchlist_rtd_max_mm'] ?? 6.0),
            'min_psi' => (int) ($settings['min_psi'] ?? 80),
            'max_psi' => (int) ($settings['max_psi'] ?? 100),
            'recommended_psi' => (int) ($settings['recommended_psi'] ?? 95),
            'due_soon_km_buffer' => (int) ($settings['due_soon_km_buffer'] ?? 2000),
        ];
    }

    public static function companyProfile(): array
    {
        $settings = static::query()
            ->where('group', 'general')
            ->pluck('value', 'key')
            ->toArray();

        return [
            'company_name' => $settings['company_name'] ?? 'ATS — Engineering & Tyre Solutions',
            'company_tagline' => $settings['company_tagline'] ?? 'Solutions For Extra Miles',
            'company_phone' => $settings['company_phone'] ?? '+91 98421 00100',
            'company_email' => $settings['company_email'] ?? 'support@ats-tyres.in',
            'company_address' => $settings['company_address'] ?? 'Madurai & Chennai Operations Hub, Tamil Nadu',
        ];
    }
}

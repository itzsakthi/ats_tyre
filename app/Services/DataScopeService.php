<?php

namespace App\Services;

use App\Models\Fleet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DataScopeService
{
    /**
     * Scope any Eloquent query by the authenticated user's assigned fleet.
     * Admins see all fleets; Fleet Managers, Inspectors, and Maintenance users
     * are automatically restricted to their assigned fleet_id.
     */
    public function scopeByFleet(Builder $query, ?User $user = null, string $fleetColumn = 'fleet_id'): Builder
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->fleet_id) {
            return $query->where($fleetColumn, $user->fleet_id);
        }

        if ($user->tmc_id) {
            $fleetIds = Fleet::where('tmc_id', $user->tmc_id)->pluck('id')->all();

            return $fleetIds !== []
                ? $query->whereIn($fleetColumn, $fleetIds)
                : $query->whereRaw('1 = 0');
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Scope a Fleet query itself.
     */
    public function scopeFleets(Builder $query, ?User $user = null): Builder
    {
        return $this->scopeByFleet($query, $user, 'id');
    }

    /**
     * Return accessible fleet IDs for the user, or null if unrestricted (Admin).
     */
    public function accessibleFleetIds(?User $user = null): ?array
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            return [];
        }

        if ($user->isAdmin()) {
            return null;
        }

        if ($user->fleet_id) {
            return [$user->fleet_id];
        }

        if ($user->tmc_id) {
            return Fleet::where('tmc_id', $user->tmc_id)->pluck('id')->all();
        }

        return [];
    }

    public function can(User $user, string $module, string $action = 'read'): bool
    {
        return $user->hasPermission($module, $action);
    }
}

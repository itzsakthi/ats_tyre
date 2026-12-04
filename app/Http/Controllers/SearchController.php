<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\Tyre;
use App\Models\Vehicle;
use App\Services\DataScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private readonly DataScopeService $scope) {}

    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = $request->user();

        $vehicles = $this->scope->scopeByFleet(Vehicle::query(), $user)
            ->where(function ($query) use ($q) {
                $query->where('registration_no', 'like', "%{$q}%")
                    ->orWhere('make_model', 'like', "%{$q}%")
                    ->orWhere('driver_name', 'like', "%{$q}%");
            })
            ->take(4)
            ->get()
            ->map(fn (Vehicle $v) => [
                'type' => 'Vehicle',
                'title' => $v->registration_no,
                'subtitle' => "{$v->category} · {$v->make_model}",
                'url' => route('vehicles.index', ['search' => $v->registration_no]),
                'badge' => ucfirst($v->health_status),
            ]);

        $tyres = $this->scope->scopeByFleet(Tyre::query(), $user)
            ->with('vehicle')
            ->where(function ($query) use ($q) {
                $query->where('serial_no', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%");
            })
            ->take(4)
            ->get()
            ->map(fn (Tyre $t) => [
                'type' => 'Tyre',
                'title' => "{$t->serial_no} ({$t->brand})",
                'subtitle' => $t->vehicle
                    ? "Mounted on {$t->vehicle->registration_no} · {$t->slot_position} · {$t->current_rtd_mm}mm"
                    : "In Stock · {$t->lifecycle_stage} · {$t->current_rtd_mm}mm",
                'url' => route('tyres.index', ['search' => $t->serial_no]),
                'badge' => "{$t->current_rtd_mm}mm",
            ]);

        $fleets = $this->scope->scopeFleets(Fleet::query(), $user)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('branch_city', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            })
            ->take(3)
            ->get()
            ->map(fn (Fleet $f) => [
                'type' => 'Fleet',
                'title' => $f->name,
                'subtitle' => "{$f->branch_city} · {$f->vehicle_types}",
                'url' => route('fleets.index', ['search' => $f->code]),
                'badge' => $f->code,
            ]);

        return response()->json([
            'results' => $vehicles->concat($tyres)->concat($fleets)->values(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Fleet;
use App\Models\Role;
use App\Models\Tmc;
use App\Models\User;
use App\Services\DataScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FleetController extends Controller
{
    public function __construct(private readonly DataScopeService $scope) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $baseQuery = $this->scope->scopeFleets(Fleet::query(), $user);
        $totalFleets = (clone $baseQuery)->count();
        $activeAlertsCount = $this->scope->scopeByFleet(Alert::query(), $user)
            ->where('is_resolved', false)
            ->count();

        $query = (clone $baseQuery)
            ->with('tmc:id,name,code')
            ->withCount(['vehicles', 'tyres'])
            ->withMax('inspections', 'inspection_date')
            ->withMax('vehicles', 'last_inspection_at');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('branch_city', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('contact_phone', 'like', "%{$search}%")
                    ->orWhere('vehicle_types', 'like', "%{$search}%");
            });
        }

        $fleets = $query->orderBy('name')->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'totalFleets' => $totalFleets,
                'filteredCount' => $fleets->total(),
                'activeAlertsCount' => $activeAlertsCount,
                'html' => view('modules.partials.fleets-table-body', compact('fleets'))->render(),
                'pagination' => $fleets->hasPages() ? $fleets->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        $tmcs = Tmc::where('status', 'active')->orderBy('name')->get(['id', 'name', 'code', 'location']);

        return view('modules.fleets', compact('fleets', 'totalFleets', 'activeAlertsCount', 'tmcs'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tmc_id' => ['required', 'integer', 'exists:tmcs,id'],
            'name' => ['required', 'string', 'max:120'],
            'branch_city' => ['required', 'string', 'max:120'],
            'contact_person' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'vehicle_types' => ['nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'status' => ['required', 'in:active,on_hold,inactive'],
        ]);

        $managerEmail = null;

        $fleet = DB::transaction(function () use ($validated, &$managerEmail) {
            $fleet = Fleet::create([
                'tmc_id' => $validated['tmc_id'],
                'name' => $validated['name'],
                'code' => $this->generateUniqueCode($validated['name']),
                'branch_city' => $validated['branch_city'],
                'vehicle_types' => ! empty($validated['vehicle_types']) ? $validated['vehicle_types'] : 'HCV / Trailer',
                'contact_person' => $validated['contact_person'],
                'contact_phone' => $validated['contact_phone'],
                'status' => $validated['status'],
            ]);

            if (! empty($validated['password'])) {
                $managerEmail = $this->syncFleetManagerUser($fleet, $validated['password']);
            }

            return $fleet;
        });

        $message = $managerEmail
            ? "Fleet \"{$fleet->name}\" created with Fleet Manager account ({$managerEmail})."
            : "Fleet \"{$fleet->name}\" created successfully.";

        return response()->json([
            'ok' => true,
            'message' => $message,
            'fleet' => $fleet,
            'manager_email' => $managerEmail,
        ], 201);
    }

    public function update(Request $request, Fleet $fleet): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($fleet->id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this fleet.'], 403);
        }

        $validated = $request->validate([
            'tmc_id' => ['required', 'integer', 'exists:tmcs,id'],
            'name' => ['required', 'string', 'max:120'],
            'branch_city' => ['required', 'string', 'max:120'],
            'contact_person' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'vehicle_types' => ['nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'status' => ['required', 'in:active,on_hold,inactive'],
        ]);

        DB::transaction(function () use ($fleet, $validated) {
            $fleet->update([
                'tmc_id' => $validated['tmc_id'],
                'name' => $validated['name'],
                'branch_city' => $validated['branch_city'],
                'vehicle_types' => ! empty($validated['vehicle_types']) ? $validated['vehicle_types'] : $fleet->vehicle_types,
                'contact_person' => $validated['contact_person'],
                'contact_phone' => $validated['contact_phone'],
                'status' => $validated['status'],
            ]);

            if (! empty($validated['password'])) {
                $this->syncFleetManagerUser($fleet, $validated['password']);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => "Fleet \"{$fleet->name}\" updated successfully.",
            'fleet' => $fleet->fresh(),
        ]);
    }

    public function destroy(Request $request, Fleet $fleet): JsonResponse
    {
        $accessible = $this->scope->accessibleFleetIds($request->user());
        if ($accessible !== null && ! in_array($fleet->id, $accessible, true)) {
            return response()->json(['message' => 'Unauthorized for this fleet.'], 403);
        }

        $name = $fleet->name;
        $fleet->delete();

        return response()->json([
            'ok' => true,
            'message' => "Fleet \"{$name}\" deleted.",
        ]);
    }

    private function generateUniqueCode(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [$name];
        $initials = collect($words)
            ->map(fn ($w) => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 1)))
            ->filter()
            ->implode('');

        $base = substr($initials ?: strtoupper(Str::slug($name, '')), 0, 4);
        if (strlen($base) < 2) {
            $base = str_pad($base, 3, 'F');
        }

        $code = $base;
        $suffix = 1;
        while (Fleet::where('code', $code)->exists()) {
            $code = $base.$suffix;
            $suffix++;
        }

        return $code;
    }

    private function syncFleetManagerUser(Fleet $fleet, string $password): string
    {
        $role = Role::where('slug', 'fleet-manager')->first();

        $existingManager = User::where('fleet_id', $fleet->id)
            ->when($role, fn ($q) => $q->where('role_id', $role->id))
            ->first();

        $userStatus = $fleet->status === 'active' ? 'active' : 'inactive';
        $managerName = $fleet->contact_person ?: ($fleet->name.' Manager');

        if ($existingManager) {
            $existingManager->update([
                'name' => $managerName,
                'tmc_id' => $fleet->tmc_id,
                'branch' => $fleet->branch_city,
                'password' => Hash::make($password),
                'status' => $userStatus,
            ]);

            return $existingManager->email;
        }

        $slugBase = Str::slug($fleet->contact_person ?: $fleet->name, '.');
        $slugBase = $slugBase !== '' ? $slugBase : 'fleet.manager';
        $email = $slugBase.'@ats.in';
        $counter = 1;
        while (User::where('email', $email)->exists()) {
            $email = $slugBase.$counter.'@ats.in';
            $counter++;
        }

        $user = User::create([
            'name' => $managerName,
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $role?->id,
            'fleet_id' => $fleet->id,
            'tmc_id' => $fleet->tmc_id,
            'branch' => $fleet->branch_city,
            'status' => $userStatus,
        ]);

        return $user->email;
    }
}

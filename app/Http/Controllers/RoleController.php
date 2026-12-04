<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public const MODULES = [
        'dashboard' => 'Dashboard',
        'alerts' => 'Alerts',
        'fleets' => 'Fleet Master',
        'vehicles' => 'Vehicles',
        'inspections' => 'Inspections',
        'tyres' => 'Tyre Master',
        'maintenance' => 'Maintenance',
        'reports' => 'Reports',
        'users' => 'User Management',
        'roles' => 'Roles & Permission',
        'settings' => 'Settings',
    ];

    public const ACTIONS = [
        'read' => 'View',
        'create' => 'Create',
        'update' => 'Edit',
        'delete' => 'Delete',
        'approve' => 'Approve',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $activeCount = Role::query()->where('status', 'active')->count();

        $query = Role::query()->withCount('users');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('created_by', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $roles = $query->orderBy('id')->get();
        $modules = self::MODULES;
        $actions = self::ACTIONS;

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeCount' => $activeCount,
                'html' => view('modules.partials.roles-table-body', compact('roles'))->render(),
            ]);
        }

        return view('modules.roles', compact('roles', 'activeCount', 'modules', 'actions'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')],
            'created_by' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
            'permissions' => ['nullable', 'array'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'created_by' => $validated['created_by'] ?: ($request->user()?->name ?? 'Admin'),
            'status' => $validated['status'],
            'permissions' => $this->normalizePermissions($request->input('permissions', [])),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Role \"{$role->name}\" created successfully.",
            'role' => $role,
        ]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'created_by' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
            'permissions' => ['nullable', 'array'],
        ]);

        if ($role->slug === 'admin' && $validated['status'] !== 'active') {
            return response()->json([
                'message' => 'The Admin role cannot be deactivated.',
            ], 422);
        }

        $role->update([
            'name' => $validated['name'],
            'created_by' => $validated['created_by'] ?: ($role->created_by ?? 'Admin'),
            'status' => $validated['status'],
            'permissions' => $this->normalizePermissions($request->input('permissions', [])),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Role \"{$role->name}\" updated successfully.",
            'role' => $role->fresh(),
        ]);
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->slug === 'admin') {
            return response()->json([
                'message' => 'The Admin role cannot be deleted.',
            ], 422);
        }

        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'Reassign users from this role before deleting it.',
            ], 422);
        }

        $name = $role->name;
        $role->delete();

        return response()->json([
            'ok' => true,
            'message' => "Role \"{$name}\" deleted.",
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        $counter = 2;

        while (Role::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, array<string, bool>>
     */
    private function normalizePermissions(array $raw): array
    {
        $matrix = [];

        foreach (array_keys(self::MODULES) as $module) {
            $moduleInput = is_array($raw[$module] ?? null) ? $raw[$module] : [];
            $matrix[$module] = [];

            foreach (array_keys(self::ACTIONS) as $action) {
                $matrix[$module][$action] = filter_var($moduleInput[$action] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $matrix;
    }
}

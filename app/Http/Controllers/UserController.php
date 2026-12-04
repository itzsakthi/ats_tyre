<?php

namespace App\Http\Controllers;

use App\Models\Fleet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $activeCount = User::query()->where('status', 'active')->count();
        $roles = Role::query()->where('status', 'active')->orderBy('id')->get();
        $fleets = Fleet::query()->orderBy('name')->get();

        $query = User::query()->with(['role', 'fleet']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('branch', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($roleId = $request->query('role_id')) {
            $query->where('role_id', (int) $roleId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $users = $query->orderBy('name')->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'activeCount' => $activeCount,
                'html' => view('modules.partials.users-table-body', compact('users'))->render(),
                'pagination' => $users->hasPages() ? $users->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        return view('modules.users', compact('users', 'activeCount', 'roles', 'fleets'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'role_id' => ['required', 'exists:roles,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'fleet_id' => ['nullable', 'exists:fleets,id'],
            'branch' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'phone' => $validated['phone'] ?? null,
            'fleet_id' => ! empty($validated['fleet_id']) ? (int) $validated['fleet_id'] : null,
            'branch' => $validated['branch'] ?: null,
            'status' => $validated['status'],
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "User \"{$user->name}\" created successfully.",
            'user' => $user->load(['role', 'fleet']),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'fleet_id' => ['nullable', 'exists:fleets,id'],
            'branch' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $validated['role_id'],
            'phone' => $validated['phone'] ?? null,
            'fleet_id' => ! empty($validated['fleet_id']) ? (int) $validated['fleet_id'] : null,
            'branch' => $validated['branch'] ?: null,
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return response()->json([
            'ok' => true,
            'message' => "User \"{$user->name}\" updated successfully.",
            'user' => $user->fresh(['role', 'fleet']),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return response()->json([
                'message' => 'You cannot delete your own active account.',
            ], 422);
        }

        $name = $user->name;
        $user->delete();

        return response()->json([
            'ok' => true,
            'message' => "User \"{$name}\" deleted.",
        ]);
    }
}

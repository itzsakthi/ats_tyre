<?php

namespace App\Http\Controllers;

use App\Models\Tmc;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TmcController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $totalTmcs = Tmc::count();
        $activeTmcs = Tmc::where('status', 'active')->count();

        $query = Tmc::query()->withCount(['fleets', 'users']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $tmcs = $query->orderBy('name')->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'totalTmcs' => $totalTmcs,
                'activeTmcs' => $activeTmcs,
                'filteredCount' => $tmcs->total(),
                'html' => view('modules.partials.tmcs-table-body', compact('tmcs'))->render(),
                'pagination' => $tmcs->hasPages() ? $tmcs->onEachSide(1)->links()->toHtml() : '',
            ]);
        }

        return view('modules.tmcs', compact('tmcs', 'totalTmcs', 'activeTmcs'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30', 'unique:tmcs,code'],
            'contact_person' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'location' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $code = ! empty($validated['code'])
            ? strtoupper(trim($validated['code']))
            : $this->generateUniqueCode($validated['name']);

        $tmc = Tmc::create([
            'name' => $validated['name'],
            'code' => $code,
            'contact_person' => $validated['contact_person'],
            'phone' => $validated['phone'],
            'location' => $validated['location'],
            'status' => $validated['status'],
        ]);

        return response()->json([
            'ok' => true,
            'message' => "TMC \"{$tmc->name}\" created successfully.",
            'tmc' => $tmc,
        ], 201);
    }

    public function update(Request $request, Tmc $tmc): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('tmcs', 'code')->ignore($tmc->id)],
            'contact_person' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'location' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $tmc->update([
            'name' => $validated['name'],
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $tmc->code,
            'contact_person' => $validated['contact_person'],
            'phone' => $validated['phone'],
            'location' => $validated['location'],
            'status' => $validated['status'],
        ]);

        return response()->json([
            'ok' => true,
            'message' => "TMC \"{$tmc->name}\" updated successfully.",
            'tmc' => $tmc->fresh(),
        ]);
    }

    public function destroy(Tmc $tmc): JsonResponse
    {
        $name = $tmc->name;
        $tmc->delete();

        return response()->json([
            'ok' => true,
            'message' => "TMC \"{$name}\" deleted.",
        ]);
    }

    private function generateUniqueCode(string $name): string
    {
        $slug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', Str::slug($name, '')), 0, 5));
        $base = 'TMC-'.($slug !== '' ? $slug : 'HUB');

        $code = $base;
        $suffix = 1;
        while (Tmc::where('code', $code)->exists()) {
            $code = $base.$suffix;
            $suffix++;
        }

        return $code;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\GembaLocation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GembaLocationController extends Controller
{
    public function index(Request $request): View
    {
        $query = GembaLocation::query()->with(['creator:id,name', 'pics:id,name']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('pics', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        $locations = $query->orderBy('name')->paginate(15)->withQueryString();
        $users = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role']);

        return view('gemba.locations', [
            'locations' => $locations,
            'users' => $users,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:gemba_locations,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'pic_ids' => ['nullable', 'array'],
            'pic_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'name.required' => 'Nama lokasi wajib diisi.',
            'name.unique' => 'Nama lokasi sudah terdaftar.',
        ]);

        $location = GembaLocation::create([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $request->user()->id,
        ]);

        $location->pics()->sync($validated['pic_ids'] ?? []);

        return redirect()
            ->route('gemba.locations')
            ->with('success', "Lokasi \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, GembaLocation $gembaLocation): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('gemba_locations', 'name')->ignore($gembaLocation->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'pic_ids' => ['nullable', 'array'],
            'pic_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'name.required' => 'Nama lokasi wajib diisi.',
            'name.unique' => 'Nama lokasi sudah digunakan lokasi lain.',
        ]);

        $gembaLocation->update([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', false),
        ]);

        $gembaLocation->pics()->sync($validated['pic_ids'] ?? []);

        return redirect()
            ->route('gemba.locations')
            ->with('success', "Lokasi \"{$gembaLocation->name}\" berhasil diperbarui.");
    }

    public function toggleStatus(GembaLocation $gembaLocation): RedirectResponse
    {
        $gembaLocation->update(['is_active' => ! $gembaLocation->is_active]);
        $label = $gembaLocation->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Lokasi \"{$gembaLocation->name}\" berhasil {$label}.");
    }

    public function destroy(GembaLocation $gembaLocation): RedirectResponse
    {
        $name = $gembaLocation->name;
        $gembaLocation->delete();

        return redirect()
            ->route('gemba.locations')
            ->with('success', "Lokasi \"{$name}\" berhasil dihapus.");
    }
}

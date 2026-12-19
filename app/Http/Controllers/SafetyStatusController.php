<?php

namespace App\Http\Controllers;

use App\Models\SafetyStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SafetyStatusController extends Controller
{
    public function index(): View
    {
        $statuses = SafetyStatus::orderBy('sort_order')->get();

        return view('safety_statuses.index', compact('statuses'));
    }

    public function update(Request $request, SafetyStatus $safetyStatus): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color_hex' => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
            'requires_photo' => ['nullable', 'boolean'],
            'triggers_notification' => ['nullable', 'boolean'],
            'priority' => ['required', 'in:normal,high,critical'],
        ]);

        $safetyStatus->update([
            'name' => $validated['name'],
            'color_hex' => $validated['color_hex'],
            'description' => $validated['description'] ?? null,
            'requires_photo' => $request->boolean('requires_photo', false),
            'triggers_notification' => $request->boolean('triggers_notification', false),
            'priority' => $validated['priority'],
        ]);

        return back()->with('success', "Kategori status '{$safetyStatus->name}' berhasil diperbarui.");
    }
}

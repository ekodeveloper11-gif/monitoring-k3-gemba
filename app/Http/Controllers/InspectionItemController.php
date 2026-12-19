<?php

namespace App\Http\Controllers;

use App\Models\GembaWalk;
use App\Models\InspectionTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InspectionItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = InspectionTemplate::query()
            ->with(['items', 'creator:id,name']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_text', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        $templates = $query->orderBy('title')->paginate(12)->withQueryString();

        return view('gemba.inspection_items', [
            'templates' => $templates,
            'categories' => GembaWalk::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(GembaWalk::CATEGORIES))],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['nullable', 'string', 'max:255'],
        ], [
            'title.required' => 'Judul pemeriksaan wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item pemeriksaan.',
        ]);

        $cleanItems = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $validated['items']),
            fn ($v) => $v !== ''
        ));

        if (empty($cleanItems)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Minimal harus ada 1 item pemeriksaan yang tidak kosong.']);
        }

        DB::transaction(function () use ($request, $validated, $cleanItems) {
            $template = InspectionTemplate::create([
                'category' => $validated['category'],
                'title' => trim($validated['title']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'is_active' => $request->boolean('is_active', true),
                'created_by' => $request->user()->id,
            ]);

            foreach ($cleanItems as $idx => $text) {
                $template->items()->create([
                    'sort_order' => $idx + 1,
                    'item_text' => $text,
                ]);
            }
        });

        return redirect()
            ->route('gemba.inspection-items')
            ->with('success', "Master Item Pemeriksaan \"{$validated['title']}\" berhasil ditambahkan (".count($cleanItems).' item).');
    }

    public function update(Request $request, InspectionTemplate $inspectionTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(GembaWalk::CATEGORIES))],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['nullable', 'string', 'max:255'],
        ], [
            'title.required' => 'Judul pemeriksaan wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item pemeriksaan.',
        ]);

        $cleanItems = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $validated['items']),
            fn ($v) => $v !== ''
        ));

        if (empty($cleanItems)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Minimal harus ada 1 item pemeriksaan yang tidak kosong.']);
        }

        DB::transaction(function () use ($request, $inspectionTemplate, $validated, $cleanItems) {
            $inspectionTemplate->update([
                'category' => $validated['category'],
                'title' => trim($validated['title']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'is_active' => $request->boolean('is_active', false),
            ]);

            $inspectionTemplate->items()->delete();
            foreach ($cleanItems as $idx => $text) {
                $inspectionTemplate->items()->create([
                    'sort_order' => $idx + 1,
                    'item_text' => $text,
                ]);
            }
        });

        return redirect()
            ->route('gemba.inspection-items')
            ->with('success', "Master Item Pemeriksaan \"{$inspectionTemplate->title}\" berhasil diperbarui (".count($cleanItems).' item).');
    }

    public function toggleStatus(InspectionTemplate $inspectionTemplate): RedirectResponse
    {
        $inspectionTemplate->update(['is_active' => ! $inspectionTemplate->is_active]);
        $label = $inspectionTemplate->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Master Item Pemeriksaan \"{$inspectionTemplate->title}\" berhasil {$label}.");
    }

    public function destroy(InspectionTemplate $inspectionTemplate): RedirectResponse
    {
        $title = $inspectionTemplate->title;
        $inspectionTemplate->delete();

        return redirect()
            ->route('gemba.inspection-items')
            ->with('success', "Master Item Pemeriksaan \"{$title}\" berhasil dihapus.");
    }
}

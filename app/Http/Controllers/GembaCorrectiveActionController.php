<?php

namespace App\Http\Controllers;

use App\Models\GembaLocation;
use App\Models\GembaWalk;
use App\Models\GembaWalkResult;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GembaCorrectiveActionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $baseQuery = GembaWalkResult::query()
            ->where('result', GembaWalkResult::RESULT_NOT_OK)
            ->with([
                'gembaWalk.auditor:id,name',
                'gembaWalk.location:id,name',
                'template:id,title',
                'templateItem:id,item_text',
                'pic:id,name',
                'correctiveUpdater:id,name',
                'correctiveApprover:id,name',
            ]);

        // Scoping ketat: Non-Admin HANYA melihat temuan inspeksi yang di-assign ke dirinya sebagai PIC
        if (! $user->isAdmin()) {
            $baseQuery->where('pic_user_id', $user->id);
        } elseif ($request->filled('pic_user_id')) {
            $baseQuery->where('pic_user_id', $request->integer('pic_user_id'));
        }

        if ($request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)) {
            $cat = $request->string('category')->toString();
            $baseQuery->whereHas('gembaWalk', fn ($q) => $q->where('category', $cat));
        }

        if ($request->filled('gemba_location_id')) {
            $locId = $request->integer('gemba_location_id');
            $baseQuery->whereHas('gembaWalk', fn ($q) => $q->where('gemba_location_id', $locId));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $baseQuery->where(function ($q) use ($search) {
                $q->where('finding_notes', 'like', "%{$search}%")
                    ->orWhere('corrective_action', 'like', "%{$search}%")
                    ->orWhereHas('templateItem', fn ($iq) => $iq->where('item_text', 'like', "%{$search}%"))
                    ->orWhereHas('gembaWalk', fn ($gq) => $gq->where('document_number', 'like', "%{$search}%"));
            });
        }

        $kpi = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where('corrective_status', GembaWalkResult::CORRECTIVE_OPEN)->count(),
            'in_progress' => (clone $baseQuery)->where('corrective_status', GembaWalkResult::CORRECTIVE_IN_PROGRESS)->count(),
            'closed' => (clone $baseQuery)->where('corrective_status', GembaWalkResult::CORRECTIVE_CLOSED)->count(),
            'approved' => (clone $baseQuery)->where('corrective_status', GembaWalkResult::CORRECTIVE_APPROVED)->count(),
        ];

        $listQuery = clone $baseQuery;
        if ($request->filled('corrective_status') && array_key_exists($request->string('corrective_status')->toString(), GembaWalkResult::CORRECTIVE_STATUSES)) {
            $listQuery->where('corrective_status', $request->string('corrective_status')->toString());
        }

        $findings = $listQuery
            ->orderByRaw("CASE corrective_status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'closed' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('gemba.corrective_actions', [
            'findings' => $findings,
            'kpi' => $kpi,
            'locations' => GembaLocation::active()->orderBy('name')->get(['id', 'name']),
            'pics' => $user->isAdmin() ? User::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'statuses' => GembaWalkResult::CORRECTIVE_STATUSES,
            'editableStatuses' => GembaWalkResult::CORRECTIVE_EDITABLE_STATUSES,
            'categories' => GembaWalk::CATEGORIES,
        ]);
    }

    public function show(Request $request, GembaWalkResult $gembaWalkResult): View
    {
        abort_if($gembaWalkResult->result !== GembaWalkResult::RESULT_NOT_OK, 404);

        $user = $request->user();
        if (! $user->isAdmin() && (int) $gembaWalkResult->pic_user_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat melihat detail temuan yang ditugaskan kepada Anda.');
        }

        $gembaWalkResult->load([
            'gembaWalk.auditor:id,name',
            'gembaWalk.location:id,name',
            'template:id,title',
            'templateItem:id,item_text',
            'pic:id,name',
            'correctiveUpdater:id,name',
            'correctiveApprover:id,name',
        ]);

        return view('gemba.corrective_action_show', [
            'finding' => $gembaWalkResult,
            'editableStatuses' => GembaWalkResult::CORRECTIVE_EDITABLE_STATUSES,
        ]);
    }

    public function update(Request $request, GembaWalkResult $gembaWalkResult): RedirectResponse
    {
        abort_if($gembaWalkResult->result !== GembaWalkResult::RESULT_NOT_OK, 404);

        $user = $request->user();
        if (! $user->isAdmin() && (int) $gembaWalkResult->pic_user_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengisi tindakan perbaikan untuk temuan yang ditugaskan kepada Anda.');
        }

        if ($gembaWalkResult->corrective_status === GembaWalkResult::CORRECTIVE_APPROVED && ! $user->isAdmin()) {
            abort(403, 'Tindakan korektif yang sudah di-approve tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'target_date' => ['required', 'date'],
            'corrective_action' => ['required', 'string', 'max:2000'],
            'corrective_status' => ['required', Rule::in(array_keys(GembaWalkResult::CORRECTIVE_EDITABLE_STATUSES))],
            'existing_corrective_photos' => ['nullable', 'array'],
            'existing_corrective_photos.*' => ['nullable', 'string', 'max:500'],
            'corrective_photos' => ['nullable', 'array'],
            'corrective_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'target_date.required' => 'Target selesai wajib diisi.',
            'corrective_action.required' => 'Tindakan perbaikan wajib diisi.',
            'corrective_photos.*.image' => 'Foto tindakan perbaikan harus berupa gambar (JPG/PNG/WEBP).',
            'corrective_photos.*.max' => 'Ukuran maksimal tiap foto adalah 5 MB.',
        ]);

        $oldPaths = is_array($gembaWalkResult->corrective_photo_paths) ? $gembaWalkResult->corrective_photo_paths : [];
        $keptPaths = array_values(array_intersect(
            $oldPaths,
            array_filter((array) $request->input('existing_corrective_photos', []), fn ($p) => is_string($p) && trim($p) !== '')
        ));

        $newFiles = $request->file('corrective_photos', []);
        if (! is_array($newFiles)) {
            $newFiles = $newFiles ? [$newFiles] : [];
        }

        if (count($keptPaths) + count($newFiles) === 0) {
            return back()
                ->withInput()
                ->withErrors(['corrective_photos' => 'Foto tindakan perbaikan wajib diunggah (minimal 1 foto).']);
        }

        foreach (array_diff($oldPaths, $keptPaths) as $removedPath) {
            Storage::disk('public')->delete($removedPath);
        }

        foreach ($newFiles as $file) {
            if ($file && $file->isValid()) {
                $keptPaths[] = $file->store('gemba_corrective_photos', 'public');
            }
        }

        $gembaWalkResult->update([
            'target_date' => $validated['target_date'],
            'corrective_action' => trim($validated['corrective_action']),
            'corrective_photo_paths' => array_values($keptPaths),
            'corrective_status' => $validated['corrective_status'],
            'corrective_updated_by' => $user->id,
            'corrective_completed_at' => $validated['corrective_status'] === GembaWalkResult::CORRECTIVE_CLOSED
                ? ($gembaWalkResult->corrective_completed_at ?? now())
                : null,
            'corrective_approved_by' => null,
            'corrective_approved_at' => null,
        ]);

        if ($request->input('redirect_to') === 'show') {
            return redirect()
                ->route('gemba.corrective-actions.show', $gembaWalkResult)
                ->with('success', 'Tindakan perbaikan berhasil disimpan beserta foto bukti perbaikan.');
        }

        return redirect()
            ->route('gemba.corrective-actions')
            ->with('success', 'Tindakan perbaikan berhasil disimpan beserta foto bukti perbaikan.');
    }

    public function approve(Request $request, GembaWalkResult $gembaWalkResult): RedirectResponse
    {
        abort_if($gembaWalkResult->result !== GembaWalkResult::RESULT_NOT_OK, 404);
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin yang dapat melakukan approval tindakan korektif.');

        $photos = is_array($gembaWalkResult->corrective_photo_paths) ? $gembaWalkResult->corrective_photo_paths : [];
        if (blank($gembaWalkResult->corrective_action) || count($photos) === 0) {
            return back()->withErrors([
                'approve' => 'Tindakan perbaikan dan foto bukti perbaikan wajib diisi sebelum dapat di-approve.',
            ]);
        }

        $gembaWalkResult->update([
            'corrective_status' => GembaWalkResult::CORRECTIVE_APPROVED,
            'corrective_completed_at' => $gembaWalkResult->corrective_completed_at ?? now(),
            'corrective_approved_by' => $request->user()->id,
            'corrective_approved_at' => now(),
        ]);

        return back()->with('success', 'Tindakan korektif berhasil di-approve.');
    }

    public function unapprove(Request $request, GembaWalkResult $gembaWalkResult): RedirectResponse
    {
        abort_if($gembaWalkResult->result !== GembaWalkResult::RESULT_NOT_OK, 404);
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin yang dapat membatalkan approval.');

        $gembaWalkResult->update([
            'corrective_status' => GembaWalkResult::CORRECTIVE_CLOSED,
            'corrective_approved_by' => null,
            'corrective_approved_at' => null,
        ]);

        return back()->with('success', 'Approval tindakan korektif berhasil dibatalkan.');
    }
}

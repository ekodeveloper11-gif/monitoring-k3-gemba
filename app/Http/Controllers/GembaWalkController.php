<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\GembaLocation;
use App\Models\GembaWalk;
use App\Models\GembaWalkResult;
use App\Models\InspectionTemplate;
use App\Models\InspectionTemplateItem;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GembaWalkController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('category')->toString();
        $hasValidCategory = $category !== '' && array_key_exists($category, GembaWalk::CATEGORIES);

        $query = GembaWalk::query()
            ->when($hasValidCategory, fn ($q) => $q->where('category', $category))
            ->with(['auditor:id,name', 'location:id,name', 'department:id,code,name'])
            ->withCount([
                'results as ok_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_OK),
                'results as not_ok_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_NOT_OK),
                'results as na_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_NA),
            ]);

        if ($request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('auditor', fn ($aq) => $aq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('gemba_location_id')) {
            $query->where('gemba_location_id', $request->integer('gemba_location_id'));
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('status') && array_key_exists($request->string('status')->toString(), GembaWalk::STATUSES)) {
            $query->where('status', $request->string('status')->toString());
        }

        $gembaWalks = $query
            ->orderByDesc('inspection_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('gemba.index', [
            'gembaWalks' => $gembaWalks,
            'category' => $hasValidCategory ? $category : '',
            'categories' => GembaWalk::CATEGORIES,
            'locations' => GembaLocation::active()->orderBy('name')->get(['id', 'name']),
            'departments' => Department::forGemba()->orderBy('code')->get(['id', 'code', 'name']),
            'auditors' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => GembaWalk::STATUSES,
            'nextDocumentNumber' => GembaWalk::generateDocumentNumber(GembaWalk::CATEGORY_K3),
            'nextDocumentNumbers' => [
                GembaWalk::CATEGORY_K3 => GembaWalk::generateDocumentNumber(GembaWalk::CATEGORY_K3),
                GembaWalk::CATEGORY_QUALITY => GembaWalk::generateDocumentNumber(GembaWalk::CATEGORY_QUALITY),
                GembaWalk::CATEGORY_ENERGI => GembaWalk::generateDocumentNumber(GembaWalk::CATEGORY_ENERGI),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', Rule::in(array_keys(GembaWalk::CATEGORIES))],
            'auditor_id' => ['required', 'integer', 'exists:users,id'],
            'gemba_location_id' => ['required', 'integer', 'exists:gemba_locations,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'inspection_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'auditor_id.required' => 'Auditor wajib dipilih.',
            'gemba_location_id.required' => 'Lokasi Gemba Walk wajib dipilih.',
            'inspection_date.required' => 'Tanggal Gemba Walk wajib diisi.',
        ]);

        $auditorId = $request->user()->isAuditor()
            ? $request->user()->id
            : (int) $validated['auditor_id'];

        $docCategory = $validated['category'] ?? GembaWalk::CATEGORY_K3;

        $gembaWalk = GembaWalk::create([
            'document_number' => GembaWalk::generateDocumentNumber($docCategory),
            'category' => $docCategory,
            'auditor_id' => $auditorId,
            'gemba_location_id' => (int) $validated['gemba_location_id'],
            'department_id' => ! empty($validated['department_id']) ? (int) $validated['department_id'] : null,
            'inspection_date' => $validated['inspection_date'],
            'status' => GembaWalk::STATUS_DRAFT,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('gemba.inspect', $gembaWalk)
            ->with('success', "Dokumen {$gembaWalk->document_number} berhasil dibuat. Silakan isi item pemeriksaan Gemba Walk.");
    }

    protected function canInspect(User $user, GembaWalk $gembaWalk): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($gembaWalk->status === GembaWalk::STATUS_APPROVED) {
            return false;
        }

        return (int) $gembaWalk->auditor_id === (int) $user->id
            || (int) $gembaWalk->created_by === (int) $user->id;
    }

    public function inspect(Request $request, GembaWalk $gembaWalk): View
    {
        abort_unless(
            $this->canInspect($request->user(), $gembaWalk),
            403,
            'Anda tidak memiliki hak untuk mengisi atau mengedit Gemba Walk milik auditor lain (atau dokumen sudah Approved).'
        );

        $gembaWalk->load(['auditor:id,name', 'location.pics:id,name', 'results']);

        $templates = InspectionTemplate::active()
            ->where('category', $gembaWalk->category ?? GembaWalk::CATEGORY_K3)
            ->with('items')
            ->orderBy('title')
            ->get();

        $existingResults = $gembaWalk->results->keyBy('inspection_template_item_id');

        // Ambil PIC dari Master Lokasi; jika lokasi belum punya PIC, fallback ke semua user aktif
        $locationPics = $gembaWalk->location?->pics ?? collect();
        if ($locationPics->isEmpty()) {
            $locationPics = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        }

        return view('gemba.inspect', [
            'gembaWalk' => $gembaWalk,
            'templates' => $templates,
            'existingResults' => $existingResults,
            'locationPics' => $locationPics,
            'statuses' => GembaWalk::STATUSES,
        ]);
    }

    public function saveInspection(Request $request, GembaWalk $gembaWalk): RedirectResponse
    {
        abort_unless(
            $this->canInspect($request->user(), $gembaWalk),
            403,
            'Anda tidak memiliki hak untuk mengisi atau mengedit Gemba Walk milik auditor lain (atau dokumen sudah Approved).'
        );

        $validated = $request->validate([
            'action_status' => ['required', Rule::in([GembaWalk::STATUS_DRAFT, GembaWalk::STATUS_PENDING])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'results' => ['required', 'array', 'min:1'],
            'results.*' => ['required', Rule::in([GembaWalkResult::RESULT_OK, GembaWalkResult::RESULT_NOT_OK, GembaWalkResult::RESULT_NA])],
            'finding_notes' => ['nullable', 'array'],
            'finding_notes.*' => ['nullable', 'string', 'max:2000'],
            'pic_user_ids' => ['nullable', 'array'],
            'pic_user_ids.*' => ['nullable', 'integer', 'exists:users,id'],
            'existing_photos' => ['nullable', 'array'],
            'existing_photos.*' => ['nullable', 'array'],
            'existing_photos.*.*' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['nullable', 'array'],
            'photos.*.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'results.required' => 'Minimal isi 1 item pemeriksaan.',
            'photos.*.*.image' => 'Semua lampiran harus berupa file gambar (JPG/PNG/WEBP).',
            'photos.*.*.max' => 'Ukuran maksimal tiap foto adalah 5 MB.',
        ]);

        $resultsInput = $validated['results'];
        $findingNotesInput = $request->input('finding_notes', []);
        $picUserIdsInput = $request->input('pic_user_ids', []);
        $existingPhotosInput = $request->input('existing_photos', []);
        $uploadedPhotosInput = $request->file('photos', []);

        $itemModels = InspectionTemplateItem::query()
            ->whereIn('id', array_keys($resultsInput))
            ->get()
            ->keyBy('id');

        // Validasi khusus: jika NOT OK, WAJIB mengisi catatan temuan, minimal 1 foto, dan PIC Lokasi
        $customErrors = [];
        foreach ($resultsInput as $itemId => $resValue) {
            if (! $itemModels->has($itemId)) {
                continue;
            }
            if ($resValue === GembaWalkResult::RESULT_NOT_OK) {
                $note = trim((string) ($findingNotesInput[$itemId] ?? ''));
                $picId = $picUserIdsInput[$itemId] ?? null;
                $keptPhotos = array_values(array_filter(
                    is_array($existingPhotosInput[$itemId] ?? null) ? $existingPhotosInput[$itemId] : [],
                    fn ($p) => is_string($p) && trim($p) !== ''
                ));
                $newFiles = is_array($uploadedPhotosInput[$itemId] ?? null) ? $uploadedPhotosInput[$itemId] : [];

                $itemLabel = $itemModels->get($itemId)->item_text;
                if ($note === '') {
                    $customErrors["finding_notes.{$itemId}"] = "Catatan temuan wajib diisi untuk item NOT OK: \"{$itemLabel}\".";
                }
                if (count($keptPhotos) + count($newFiles) === 0) {
                    $customErrors["photos.{$itemId}"] = "Minimal 1 foto bukti wajib diunggah untuk item NOT OK: \"{$itemLabel}\".";
                }
                if (empty($picId)) {
                    $customErrors["pic_user_ids.{$itemId}"] = "PIC Lokasi wajib dipilih untuk item NOT OK: \"{$itemLabel}\".";
                }
            }
        }

        if (! empty($customErrors)) {
            return back()
                ->withInput()
                ->withErrors($customErrors);
        }

        $gembaWalk->load('results');
        $oldResultsByItem = $gembaWalk->results->keyBy('inspection_template_item_id');

        DB::transaction(function () use (
            $gembaWalk,
            $validated,
            $resultsInput,
            $findingNotesInput,
            $picUserIdsInput,
            $existingPhotosInput,
            $uploadedPhotosInput,
            $itemModels,
            $oldResultsByItem
        ) {
            foreach ($resultsInput as $itemId => $resValue) {
                $itemModel = $itemModels->get($itemId);
                if (! $itemModel) {
                    continue;
                }

                $oldResult = $oldResultsByItem->get($itemId);
                $oldPaths = is_array($oldResult?->photo_paths) ? $oldResult->photo_paths : [];

                if ($resValue === GembaWalkResult::RESULT_NOT_OK) {
                    $keptPaths = array_values(array_intersect(
                        $oldPaths,
                        is_array($existingPhotosInput[$itemId] ?? null) ? $existingPhotosInput[$itemId] : []
                    ));

                    // Hapus foto lama yang dibuang user
                    foreach (array_diff($oldPaths, $keptPaths) as $removedPath) {
                        Storage::disk('public')->delete($removedPath);
                    }

                    // Simpan foto-foto baru (multi-foto)
                    $newFiles = is_array($uploadedPhotosInput[$itemId] ?? null) ? $uploadedPhotosInput[$itemId] : [];
                    foreach ($newFiles as $file) {
                        if ($file && $file->isValid()) {
                            $keptPaths[] = $file->store('gemba_photos', 'public');
                        }
                    }

                    $finalNote = trim((string) ($findingNotesInput[$itemId] ?? ''));
                    $finalPhotos = array_values($keptPaths);
                    $finalPicId = ! empty($picUserIdsInput[$itemId]) ? (int) $picUserIdsInput[$itemId] : null;
                } else {
                    // Jika berubah menjadi OK atau N/A, bersihkan foto lama & PIC
                    foreach ($oldPaths as $removedPath) {
                        Storage::disk('public')->delete($removedPath);
                    }
                    $finalNote = null;
                    $finalPhotos = [];
                    $finalPicId = null;
                }

                GembaWalkResult::updateOrCreate(
                    [
                        'gemba_walk_id' => $gembaWalk->id,
                        'inspection_template_item_id' => $itemModel->id,
                    ],
                    [
                        'inspection_template_id' => $itemModel->inspection_template_id,
                        'result' => $resValue,
                        'finding_notes' => $finalNote,
                        'photo_paths' => $finalPhotos,
                        'pic_user_id' => $finalPicId,
                    ]
                );
            }

            $gembaWalk->update([
                'status' => $validated['action_status'],
                'notes' => isset($validated['notes']) ? trim($validated['notes']) : $gembaWalk->notes,
            ]);
        });

        $msg = $validated['action_status'] === GembaWalk::STATUS_PENDING
            ? "Hasil Gemba Walk {$gembaWalk->document_number} berhasil disubmit (Status: Pending)."
            : "Hasil Gemba Walk {$gembaWalk->document_number} berhasil disimpan sebagai Draft.";

        return redirect()
            ->route('gemba.show', $gembaWalk)
            ->with('success', $msg);
    }

    public function show(GembaWalk $gembaWalk): View
    {
        $gembaWalk->load([
            'auditor:id,name',
            'location:id,name,description',
            'reviewer:id,name',
            'results.template:id,title,description',
            'results.templateItem:id,item_text,sort_order',
            'results.pic:id,name',
        ]);

        $groupedResults = $gembaWalk->results->groupBy('inspection_template_id');

        return view('gemba.show', [
            'gembaWalk' => $gembaWalk,
            'groupedResults' => $groupedResults,
            'statuses' => GembaWalk::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, GembaWalk $gembaWalk): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin / MR yang dapat mengubah status approval Gemba Walk.');

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(GembaWalk::STATUSES))],
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $gembaWalk->update([
            'status' => $validated['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => isset($validated['review_notes']) ? trim($validated['review_notes']) : null,
        ]);

        return back()->with('success', "Status dokumen {$gembaWalk->document_number} diperbarui menjadi {$gembaWalk->status_label}.");
    }

    /**
     * Batalkan persetujuan (Un-approve) oleh Admin agar dokumen kembali ke Pending & bisa direvisi.
     */
    public function unapprove(Request $request, GembaWalk $gembaWalk): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin / MR yang dapat melakukan Un-approve.');

        if ($gembaWalk->status !== GembaWalk::STATUS_APPROVED) {
            return back()->with('error', "Dokumen {$gembaWalk->document_number} tidak sedang berstatus Approved.");
        }

        $gembaWalk->update([
            'status' => GembaWalk::STATUS_PENDING,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => 'Persetujuan dibatalkan (Un-approved) oleh '.$request->user()->name,
        ]);

        return back()->with('success', "Dokumen {$gembaWalk->document_number} berhasil di-Unapprove (status kembali ke Pending).");
    }

    public function destroy(Request $request, GembaWalk $gembaWalk): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && ($gembaWalk->created_by !== $user->id || $gembaWalk->status === GembaWalk::STATUS_APPROVED)) {
            abort(403, 'Anda tidak memiliki hak menghapus dokumen Gemba Walk ini.');
        }

        $gembaWalk->load('results');
        foreach ($gembaWalk->results as $res) {
            foreach ((array) $res->photo_paths as $path) {
                if ($path) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $docNo = $gembaWalk->document_number;
        $gembaWalk->delete();

        return redirect()
            ->route('gemba.index')
            ->with('success', "Dokumen Gemba Walk {$docNo} berhasil dihapus.");
    }

    /**
     * Export PDF Laporan Gemba Walk K3 (DomPDF) lengkap dengan foto temuan.
     */
    public function exportPdf(GembaWalk $gembaWalk): Response
    {
        $gembaWalk->load([
            'auditor:id,name',
            'location:id,name,description',
            'reviewer:id,name',
            'results.template:id,title,description',
            'results.templateItem:id,item_text,sort_order',
            'results.pic:id,name',
        ]);

        $groupedResults = $gembaWalk->results->groupBy('inspection_template_id');

        // Konversi foto temuan ke base64 data URI agar 100% muncul di DomPDF
        $resultPhotoUris = [];
        foreach ($gembaWalk->results as $res) {
            $uris = [];
            foreach ((array) $res->photo_paths as $path) {
                if ($path && Storage::disk('public')->exists($path)) {
                    $full = Storage::disk('public')->path($path);
                    $mime = @mime_content_type($full) ?: 'image/jpeg';
                    $uris[] = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($full));
                }
            }
            $resultPhotoUris[$res->id] = $uris;
        }

        $safeFileName = 'GembaWalk-'.str_replace(['/', '\\', ' '], '-', $gembaWalk->document_number).'.pdf';

        $pdf = Pdf::loadView('gemba.print_pdf', [
            'gembaWalk' => $gembaWalk,
            'groupedResults' => $groupedResults,
            'resultPhotoUris' => $resultPhotoUris,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($safeFileName);
    }

    /**
     * Export Excel (.xls) untuk 1 dokumen Gemba Walk K3.
     */
    public function exportExcel(GembaWalk $gembaWalk): StreamedResponse
    {
        $gembaWalk->load([
            'auditor:id,name',
            'location:id,name',
            'reviewer:id,name',
            'results.template:id,title',
            'results.templateItem:id,item_text',
            'results.pic:id,name',
        ]);

        $safeFileName = 'GembaWalk-'.str_replace(['/', '\\', ' '], '-', $gembaWalk->document_number).'.xls';

        return response()->streamDownload(function () use ($gembaWalk) {
            echo "\xEF\xBB\xBF";
            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"><style>
                table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
                th, td { border: 1px solid #334155; padding: 6px 8px; vertical-align: top; }
                th { background: #1e3a8a; color: #ffffff; font-weight: bold; text-align: left; }
                .ok { background: #dcfce7; color: #166534; font-weight: bold; text-align: center; }
                .not_ok { background: #fee2e2; color: #991b1b; font-weight: bold; text-align: center; }
                .na { background: #f1f5f9; color: #475569; font-weight: bold; text-align: center; }
            </style></head><body>';

            echo '<h3>LAPORAN GEMBA WALK K3 — PT. BEVANANDA MUSTIKA</h3>';
            echo '<table style="margin-bottom: 12px; width: auto;">';
            echo '<tr><td><strong>No. Dokumen</strong></td><td>'.e($gembaWalk->document_number).'</td></tr>';
            echo '<tr><td><strong>Tanggal</strong></td><td>'.e($gembaWalk->inspection_date->translatedFormat('d F Y')).'</td></tr>';
            echo '<tr><td><strong>Lokasi</strong></td><td>'.e($gembaWalk->location?->name ?? '-').'</td></tr>';
            echo '<tr><td><strong>Auditor</strong></td><td>'.e($gembaWalk->auditor?->name ?? '-').'</td></tr>';
            echo '<tr><td><strong>Status</strong></td><td>'.e($gembaWalk->status_label).'</td></tr>';
            echo '</table>';

            echo '<table><thead><tr>
                <th>No</th>
                <th>Kelompok Pemeriksaan</th>
                <th>Item Pemeriksaan</th>
                <th>Hasil</th>
                <th>Catatan Temuan</th>
                <th>PIC Lokasi</th>
                <th>Jumlah Foto</th>
            </tr></thead><tbody>';

            $no = 1;
            foreach ($gembaWalk->results as $res) {
                $cls = $res->result === 'ok' ? 'ok' : ($res->result === 'not_ok' ? 'not_ok' : 'na');
                $photoCount = is_array($res->photo_paths) ? count($res->photo_paths) : 0;
                echo '<tr>';
                echo '<td>'.$no++.'</td>';
                echo '<td>'.e($res->template?->title ?? '-').'</td>';
                echo '<td>'.e($res->templateItem?->item_text ?? '-').'</td>';
                echo '<td class="'.$cls.'">'.e($res->result_label).'</td>';
                echo '<td>'.nl2br(e($res->finding_notes ?: '-')).'</td>';
                echo '<td>'.e($res->pic?->name ?? '-').'</td>';
                echo '<td style="text-align:center;">'.$photoCount.'</td>';
                echo '</tr>';
            }

            echo '</tbody></table></body></html>';
        }, $safeFileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * Export Excel (.xls) rekap daftar seluruh dokumen Gemba Walk sesuai filter aktif.
     */
    public function exportListExcel(Request $request): StreamedResponse
    {
        $query = GembaWalk::query()
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', 'admin@bevananda.co.id'))
            ->with(['auditor:id,name', 'location:id,name'])
            ->withCount([
                'results as ok_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_OK),
                'results as not_ok_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_NOT_OK),
                'results as na_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_NA),
            ]);

        if ($request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('auditor', fn ($aq) => $aq->where('name', 'like', "%{$search}%"));
            });
        }
        if ($request->filled('gemba_location_id')) {
            $query->where('gemba_location_id', $request->integer('gemba_location_id'));
        }
        if ($request->filled('status') && array_key_exists($request->string('status')->toString(), GembaWalk::STATUSES)) {
            $query->where('status', $request->string('status')->toString());
        }

        $rows = $query->orderByDesc('inspection_date')->orderByDesc('id')->get();
        $filename = 'Rekap-Gemba-Walk-K3-'.now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($rows) {
            echo "\xEF\xBB\xBF";
            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"><style>
                table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
                th, td { border: 1px solid #334155; padding: 6px 8px; }
                th { background: #1e3a8a; color: #ffffff; font-weight: bold; }
            </style></head><body>';
            echo '<h3>REKAP DOKUMEN GEMBA WALK K3 — PT. BEVANANDA MUSTIKA</h3>';
            echo '<table><thead><tr>
                <th>No</th>
                <th>No Dokumen</th>
                <th>Jenis Gemba</th>
                <th>Tanggal</th>
                <th>Lokasi</th>
                <th>Auditor</th>
                <th>OK</th>
                <th>NOT OK</th>
                <th>N/A</th>
                <th>Status</th>
            </tr></thead><tbody>';
            foreach ($rows as $i => $gw) {
                echo '<tr>';
                echo '<td>'.($i + 1).'</td>';
                echo '<td>'.e($gw->document_number).'</td>';
                echo '<td>'.e($gw->category_label).'</td>';
                echo '<td>'.e($gw->inspection_date->translatedFormat('d M Y')).'</td>';
                echo '<td>'.e($gw->location?->name ?? '-').'</td>';
                echo '<td>'.e($gw->auditor?->name ?? '-').'</td>';
                echo '<td style="text-align:center;">'.$gw->ok_count.'</td>';
                echo '<td style="text-align:center;">'.$gw->not_ok_count.'</td>';
                echo '<td style="text-align:center;">'.$gw->na_count.'</td>';
                echo '<td>'.e($gw->status_label).'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * Export PDF rekap daftar dokumen Gemba Walk K3 (sesuai filter aktif).
     */
    public function exportListPdf(Request $request): Response
    {
        $query = GembaWalk::query()
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', 'admin@bevananda.co.id'))
            ->with(['auditor:id,name', 'location:id,name'])
            ->withCount([
                'results as ok_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_OK),
                'results as not_ok_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_NOT_OK),
                'results as na_count' => fn ($q) => $q->where('result', GembaWalkResult::RESULT_NA),
            ]);

        if ($request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('auditor', fn ($aq) => $aq->where('name', 'like', "%{$search}%"));
            });
        }
        if ($request->filled('gemba_location_id')) {
            $query->where('gemba_location_id', $request->integer('gemba_location_id'));
        }
        if ($request->filled('status') && array_key_exists($request->string('status')->toString(), GembaWalk::STATUSES)) {
            $query->where('status', $request->string('status')->toString());
        }

        $rows = $query->orderByDesc('inspection_date')->orderByDesc('id')->get();

        $categoryFilter = $request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)
            ? GembaWalk::CATEGORIES[$request->string('category')->toString()]
            : 'Semua Jenis Gemba';

        $pdf = Pdf::loadView('gemba.list_pdf', [
            'rows' => $rows,
            'categoryFilter' => $categoryFilter,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Rekap-Gemba-Walk-K3-'.now()->format('Ymd-His').'.pdf');
    }
}

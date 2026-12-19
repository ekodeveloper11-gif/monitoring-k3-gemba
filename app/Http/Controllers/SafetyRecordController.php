<?php

namespace App\Http\Controllers;

use App\Http\Requests\SafetyRecordRequest;
use App\Models\SafetyRecord;
use App\Models\SafetyRecordLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SafetyRecordController extends Controller
{
    public function __construct(
        protected CalendarController $calendarController
    ) {}

    /**
     * Simpan / perbarui status harian OK (Hijau) pada tanggal tertentu.
     * Hanya diperbolehkan jika tanggal tersebut belum memiliki kejadian (safety_incidents = 0).
     */
    public function store(SafetyRecordRequest $request): JsonResponse
    {
        $user = $request->user();
        $departmentId = $request->integer('department_id');
        $recordDate = $request->string('record_date')->toString();
        $notes = $request->filled('notes') ? trim($request->string('notes')->toString()) : null;
        $removePhoto = $request->boolean('remove_photo');

        $existing = SafetyRecord::query()
            ->withCount('incidents')
            ->where('department_id', $departmentId)
            ->whereDate('record_date', $recordDate)
            ->first();

        if ($existing && $existing->incidents_count > 0) {
            return response()->json([
                'message' => 'Tanggal ini sudah memiliki '.$existing->incidents_count.' kejadian tercatat. Hapus seluruh kejadian terlebih dahulu jika ingin mengubah status menjadi OK (Hijau).',
            ], 422);
        }

        $oldStatus = $existing?->overall_status;
        $oldNotes = $existing?->notes;
        $oldPhotoPath = $existing?->photo_path;
        $photoPath = $oldPhotoPath;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf(
                'dept-%d_%s_%s.%s',
                $departmentId,
                str_replace('-', '', $recordDate),
                Str::lower(Str::random(8)),
                $extension
            );

            $storedPath = $file->storeAs('safety_photos', $filename, 'public');

            if ($oldPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            $photoPath = $storedPath;
        } elseif ($removePhoto) {
            if ($oldPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }
            $photoPath = null;
        }

        $record = DB::transaction(function () use (
            $existing,
            $departmentId,
            $recordDate,
            $notes,
            $photoPath,
            $user,
            $oldStatus,
            $oldNotes,
            $oldPhotoPath,
            $request
        ) {
            if ($existing) {
                $existing->update([
                    'overall_status' => SafetyRecord::STATUS_OK,
                    'incidents_count' => 0,
                    'notes' => $notes,
                    'photo_path' => $photoPath,
                    'updated_by' => $user->id,
                ]);
                $saved = $existing->fresh(['department', 'creator', 'updater', 'incidents']);
                $action = 'updated';
            } else {
                $saved = SafetyRecord::create([
                    'department_id' => $departmentId,
                    'record_date' => $recordDate,
                    'overall_status' => SafetyRecord::STATUS_OK,
                    'incidents_count' => 0,
                    'notes' => $notes,
                    'photo_path' => $photoPath,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
                $saved->load(['department', 'creator', 'updater', 'incidents']);
                $action = 'created';
            }

            SafetyRecordLog::create([
                'safety_record_id' => $saved->id,
                'department_id' => $departmentId,
                'record_date' => $recordDate,
                'action' => $action,
                'old_status' => $oldStatus,
                'new_status' => SafetyRecord::STATUS_OK,
                'old_notes' => $oldNotes,
                'new_notes' => $notes,
                'old_photo_path' => $oldPhotoPath,
                'new_photo_path' => $photoPath,
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);

            return $saved;
        });

        $dateObj = Carbon::parse($recordDate);
        $calendarPayload = $this->calendarController->buildCalendarPayload(
            $departmentId,
            $dateObj->year,
            $dateObj->month
        );

        return response()->json([
            'message' => 'Status tanggal '.$dateObj->translatedFormat('d F Y').' berhasil disimpan sebagai OK / Aman.',
            'record' => CalendarController::formatRecord($record),
            'kpi' => $calendarPayload['kpi'],
        ]);
    }

    /**
     * Mode Klik Cepat (Cycle):
     * - Belum diisi -> OK / Aman (Hijau)
     * - OK / Aman (Hijau) tanpa kejadian -> Reset (Belum diisi)
     * - Jika sudah ada kejadian (Oranye/Merah) -> buka Modal agar tidak terhapus tidak sengaja.
     */
    public function quickCycle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'record_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $user = $request->user();
        $departmentId = (int) $validated['department_id'];
        $recordDate = $validated['record_date'];

        if (! $user->canEditDepartment($departmentId)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak edit untuk departemen ini.',
            ], 403);
        }

        $existing = SafetyRecord::query()
            ->withCount('incidents')
            ->where('department_id', $departmentId)
            ->whereDate('record_date', $recordDate)
            ->first();

        if ($existing && ($existing->isIssue() || $existing->incidents_count > 0)) {
            return response()->json([
                'open_modal' => true,
                'message' => 'Tanggal ini memiliki kejadian K3/Lingkungan. Membuka modal detail agar tidak terhapus tidak sengaja.',
            ]);
        }

        $dateObj = Carbon::parse($recordDate);

        if (! $existing) {
            $record = DB::transaction(function () use ($departmentId, $recordDate, $user, $request) {
                $created = SafetyRecord::create([
                    'department_id' => $departmentId,
                    'record_date' => $recordDate,
                    'overall_status' => SafetyRecord::STATUS_OK,
                    'incidents_count' => 0,
                    'notes' => null,
                    'photo_path' => null,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);

                SafetyRecordLog::create([
                    'safety_record_id' => $created->id,
                    'department_id' => $departmentId,
                    'record_date' => $recordDate,
                    'action' => 'created',
                    'old_status' => null,
                    'new_status' => SafetyRecord::STATUS_OK,
                    'user_id' => $user->id,
                    'ip_address' => $request->ip(),
                ]);

                return $created->load(['creator', 'updater', 'incidents']);
            });

            $calendarPayload = $this->calendarController->buildCalendarPayload(
                $departmentId,
                $dateObj->year,
                $dateObj->month
            );

            return response()->json([
                'action' => 'set_ok',
                'message' => 'Tanggal '.$dateObj->translatedFormat('d M Y').' ditandai OK / Aman.',
                'record' => CalendarController::formatRecord($record),
                'kpi' => $calendarPayload['kpi'],
            ]);
        }

        // OK (Hijau) -> Reset (Hapus)
        DB::transaction(function () use ($existing, $user, $request) {
            if ($existing->photo_path && Storage::disk('public')->exists($existing->photo_path)) {
                Storage::disk('public')->delete($existing->photo_path);
            }

            SafetyRecordLog::create([
                'safety_record_id' => $existing->id,
                'department_id' => $existing->department_id,
                'record_date' => $existing->record_date->format('Y-m-d'),
                'action' => 'deleted',
                'old_status' => $existing->overall_status,
                'new_status' => null,
                'old_notes' => $existing->notes,
                'old_photo_path' => $existing->photo_path,
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);

            $existing->delete();
        });

        $calendarPayload = $this->calendarController->buildCalendarPayload(
            $departmentId,
            $dateObj->year,
            $dateObj->month
        );

        return response()->json([
            'action' => 'reset',
            'message' => 'Status tanggal '.$dateObj->translatedFormat('d M Y').' di-reset menjadi Belum Diisi.',
            'record' => null,
            'kpi' => $calendarPayload['kpi'],
        ]);
    }

    /**
     * Hapus / reset seluruh catatan pada sebuah tanggal (termasuk seluruh kejadian & foto terkait).
     */
    public function destroy(Request $request, SafetyRecord $safetyRecord): JsonResponse
    {
        $user = $request->user();

        if (! $user->canEditDepartment($safetyRecord->department_id)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak untuk menghapus catatan departemen ini.',
            ], 403);
        }

        $departmentId = $safetyRecord->department_id;
        $dateObj = $safetyRecord->record_date->copy();
        $safetyRecord->load('incidents');

        DB::transaction(function () use ($safetyRecord, $user, $request) {
            foreach ($safetyRecord->incidents as $incident) {
                if ($incident->photo_path && Storage::disk('public')->exists($incident->photo_path)) {
                    Storage::disk('public')->delete($incident->photo_path);
                }
            }

            if ($safetyRecord->photo_path && Storage::disk('public')->exists($safetyRecord->photo_path)) {
                Storage::disk('public')->delete($safetyRecord->photo_path);
            }

            SafetyRecordLog::create([
                'safety_record_id' => $safetyRecord->id,
                'department_id' => $safetyRecord->department_id,
                'record_date' => $safetyRecord->record_date->format('Y-m-d'),
                'action' => 'deleted',
                'old_status' => $safetyRecord->overall_status,
                'new_status' => null,
                'old_notes' => $safetyRecord->notes ?: ($safetyRecord->incidents_count > 0 ? "Reset tanggal beserta {$safetyRecord->incidents_count} kejadian" : null),
                'old_photo_path' => $safetyRecord->photo_path,
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);

            $safetyRecord->delete();
        });

        $calendarPayload = $this->calendarController->buildCalendarPayload(
            $departmentId,
            $dateObj->year,
            $dateObj->month
        );

        return response()->json([
            'message' => 'Catatan tanggal '.$dateObj->translatedFormat('d F Y').' berhasil di-reset.',
            'record' => null,
            'kpi' => $calendarPayload['kpi'],
        ]);
    }
}

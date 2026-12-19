<?php

namespace App\Http\Controllers;

use App\Http\Requests\SafetyIncidentRequest;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\SafetyRecordLog;
use App\Services\SafetyNotificationDispatcher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SafetyIncidentController extends Controller
{
    public function __construct(
        protected SafetyNotificationDispatcher $notificationDispatcher,
        protected CalendarController $calendarController
    ) {}

    /**
     * Tambahkan satu kejadian baru (Isu Lingkungan / Isu K3) pada tanggal & departemen tertentu.
     * Otomatis membuat header safety_records jika belum ada, menghitung ulang overall_status & incidents_count,
     * serta mengirim notifikasi khusus untuk kejadian baru ini.
     */
    public function store(SafetyIncidentRequest $request): JsonResponse
    {
        $user = $request->user();
        $departmentId = $request->integer('department_id');
        $recordDate = $request->string('record_date')->toString();
        $category = $request->string('category')->toString();
        $k3Category = $category === SafetyRecord::STATUS_K3_ISSUE && $request->filled('k3_category')
            ? $request->string('k3_category')->toString()
            : null;
        $incidentTime = $request->filled('incident_time') ? $request->string('incident_time')->toString() : null;
        $location = $request->filled('location') ? trim($request->string('location')->toString()) : null;
        $notes = trim($request->string('notes')->toString());

        $file = $request->file('photo');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = sprintf(
            'dept-%d_%s_%s.%s',
            $departmentId,
            str_replace('-', '', $recordDate),
            Str::lower(Str::random(10)),
            $extension
        );
        $photoPath = $file->storeAs('safety_photos', $filename, 'public');

        [$record, $incident] = DB::transaction(function () use (
            $departmentId,
            $recordDate,
            $category,
            $k3Category,
            $incidentTime,
            $location,
            $notes,
            $photoPath,
            $user,
            $request
        ) {
            $record = SafetyRecord::query()
                ->where('department_id', $departmentId)
                ->whereDate('record_date', $recordDate)
                ->first();

            $oldStatus = $record?->overall_status;

            if (! $record) {
                $record = SafetyRecord::create([
                    'department_id' => $departmentId,
                    'record_date' => $recordDate,
                    'overall_status' => $category,
                    'incidents_count' => 0,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            }

            $incident = SafetyIncident::create([
                'safety_record_id' => $record->id,
                'incident_time' => $incidentTime,
                'category' => $category,
                'k3_category' => $k3Category,
                'location' => $location,
                'notes' => $notes,
                'photo_path' => $photoPath,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $record->refresh();

            $logSummary = trim(sprintf(
                '[Kejadian #%d%s%s%s] %s',
                $incident->id,
                $incident->k3_category_label ? ' - '.$incident->k3_category_label : '',
                $incident->formatted_time ? ' '.$incident->formatted_time : '',
                $location ? ' @ '.$location : '',
                $notes
            ));

            SafetyRecordLog::create([
                'safety_record_id' => $record->id,
                'department_id' => $departmentId,
                'record_date' => $recordDate,
                'action' => 'created',
                'old_status' => $oldStatus,
                'new_status' => $record->overall_status,
                'old_notes' => null,
                'new_notes' => $logSummary,
                'old_photo_path' => null,
                'new_photo_path' => $photoPath,
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);

            return [$record, $incident];
        });

        // Picu notifikasi baru untuk kejadian ini (tidak menimpa notifikasi sebelumnya)
        $notifiedCount = $this->notificationDispatcher->dispatchForIncident($incident, $user);

        $dateObj = Carbon::parse($recordDate);
        $calendarPayload = $this->calendarController->buildCalendarPayload(
            $departmentId,
            $dateObj->year,
            $dateObj->month
        );

        $message = 'Kejadian baru pada '.$dateObj->translatedFormat('d F Y').' berhasil ditambahkan.';
        if ($notifiedCount > 0) {
            $message .= " Notifikasi otomatis dikirim ke {$notifiedCount} penerima.";
        }

        return response()->json([
            'message' => $message,
            'incident' => CalendarController::formatIncident($incident->load(['creator:id,name', 'updater:id,name'])),
            'record' => CalendarController::formatRecord($record),
            'kpi' => $calendarPayload['kpi'],
            'notified_count' => $notifiedCount,
        ], 201);
    }

    /**
     * Perbarui detail kejadian yang sudah tercatat.
     */
    public function update(SafetyIncidentRequest $request, SafetyIncident $safetyIncident): JsonResponse
    {
        $user = $request->user();
        $safetyIncident->load('safetyRecord');
        $record = $safetyIncident->safetyRecord;

        $oldStatus = $record->overall_status;
        $oldNotes = $safetyIncident->notes;
        $oldPhotoPath = $safetyIncident->photo_path;

        $category = $request->string('category')->toString();
        $k3Category = $category === SafetyRecord::STATUS_K3_ISSUE && $request->filled('k3_category')
            ? $request->string('k3_category')->toString()
            : null;
        $incidentTime = $request->filled('incident_time') ? $request->string('incident_time')->toString() : null;
        $location = $request->filled('location') ? trim($request->string('location')->toString()) : null;
        $notes = trim($request->string('notes')->toString());
        $photoPath = $oldPhotoPath;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf(
                'dept-%d_%s_%s.%s',
                $record->department_id,
                $record->record_date->format('Ymd'),
                Str::lower(Str::random(10)),
                $extension
            );
            $photoPath = $file->storeAs('safety_photos', $filename, 'public');

            if ($oldPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }
        }

        DB::transaction(function () use (
            $safetyIncident,
            $record,
            $category,
            $k3Category,
            $incidentTime,
            $location,
            $notes,
            $photoPath,
            $user,
            $oldStatus,
            $oldNotes,
            $oldPhotoPath,
            $request
        ) {
            $safetyIncident->update([
                'incident_time' => $incidentTime,
                'category' => $category,
                'k3_category' => $k3Category,
                'location' => $location,
                'notes' => $notes,
                'photo_path' => $photoPath,
                'updated_by' => $user->id,
            ]);

            $record->refresh();

            $logSummary = trim(sprintf(
                '[Edit Kejadian #%d%s%s%s] %s',
                $safetyIncident->id,
                $safetyIncident->k3_category_label ? ' - '.$safetyIncident->k3_category_label : '',
                $safetyIncident->formatted_time ? ' '.$safetyIncident->formatted_time : '',
                $location ? ' @ '.$location : '',
                $notes
            ));

            SafetyRecordLog::create([
                'safety_record_id' => $record->id,
                'department_id' => $record->department_id,
                'record_date' => $record->record_date->format('Y-m-d'),
                'action' => 'updated',
                'old_status' => $oldStatus,
                'new_status' => $record->overall_status,
                'old_notes' => $oldNotes,
                'new_notes' => $logSummary,
                'old_photo_path' => $oldPhotoPath,
                'new_photo_path' => $photoPath,
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);
        });

        $record->refresh();
        $dateObj = $record->record_date->copy();
        $calendarPayload = $this->calendarController->buildCalendarPayload(
            $record->department_id,
            $dateObj->year,
            $dateObj->month
        );

        return response()->json([
            'message' => 'Detail kejadian berhasil diperbarui.',
            'incident' => CalendarController::formatIncident($safetyIncident->fresh(['creator:id,name', 'updater:id,name'])),
            'record' => CalendarController::formatRecord($record),
            'kpi' => $calendarPayload['kpi'],
        ]);
    }

    /**
     * Hapus satu kejadian. Otomatis menghitung ulang overall_status & incidents_count pada safety_records.
     */
    public function destroy(Request $request, SafetyIncident $safetyIncident): JsonResponse
    {
        $user = $request->user();
        $safetyIncident->load('safetyRecord');
        $record = $safetyIncident->safetyRecord;

        if (! $record || ! $user->canEditDepartment($record->department_id)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak untuk menghapus kejadian departemen ini.',
            ], 403);
        }

        $oldStatus = $record->overall_status;
        $oldNotes = $safetyIncident->notes;
        $oldPhotoPath = $safetyIncident->photo_path;
        $incidentId = $safetyIncident->id;
        $departmentId = $record->department_id;
        $dateObj = $record->record_date->copy();

        DB::transaction(function () use (
            $safetyIncident,
            $record,
            $oldStatus,
            $oldNotes,
            $oldPhotoPath,
            $incidentId,
            $user,
            $request
        ) {
            if ($oldPhotoPath && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            $safetyIncident->delete();
            $record->refresh();
            $record->update(['updated_by' => $user->id]);

            SafetyRecordLog::create([
                'safety_record_id' => $record->id,
                'department_id' => $record->department_id,
                'record_date' => $record->record_date->format('Y-m-d'),
                'action' => 'deleted',
                'old_status' => $oldStatus,
                'new_status' => $record->overall_status,
                'old_notes' => "[Hapus Kejadian #{$incidentId}] {$oldNotes}",
                'new_notes' => null,
                'old_photo_path' => $oldPhotoPath,
                'new_photo_path' => null,
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
            ]);
        });

        $record->refresh();
        $calendarPayload = $this->calendarController->buildCalendarPayload(
            $departmentId,
            $dateObj->year,
            $dateObj->month
        );

        return response()->json([
            'message' => $record->incidents_count === 0
                ? 'Kejadian dihapus. Tidak ada kejadian tersisa sehingga status tanggal kembali OK / Aman.'
                : 'Kejadian berhasil dihapus dan status harian telah dihitung ulang.',
            'record' => CalendarController::formatRecord($record),
            'kpi' => $calendarPayload['kpi'],
        ]);
    }
}

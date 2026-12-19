<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Services\AutoOkStatusService;
use App\Services\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Daftar lengkap notifikasi In-App untuk user yang sedang login.
     */
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        $unreadCount = $request->user()->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Endpoint JSON untuk lonceng notifikasi di navbar.
     */
    public function unreadSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();

        $latest = $user->notifications()
            ->latest()
            ->take(8)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data;

                return [
                    'id' => $notification->id,
                    'is_read' => ! is_null($notification->read_at),
                    'created_at_human' => $notification->created_at->diffForHumans(),
                    'department_code' => $data['department_code'] ?? '-',
                    'department_name' => $data['department_name'] ?? '-',
                    'record_date_formatted' => $data['record_date_formatted'] ?? '-',
                    'incident_time' => $data['incident_time'] ?? null,
                    'location' => $data['location'] ?? null,
                    'status' => $data['status'] ?? 'env_issue',
                    'k3_category_label' => $data['k3_category_label'] ?? null,
                    'status_label' => $data['status_label'] ?? 'Temuan',
                    'reporter_name' => $data['reporter_name'] ?? '-',
                    'notes' => $data['notes'] ?? '-',
                    'photo_url' => $data['photo_url'] ?? null,
                    'url' => $data['url'] ?? route('calendar.index'),
                ];
            });

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $latest,
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Notifikasi ditandai sudah dibaca.',
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        if ($request->boolean('redirect') && ! empty($notification->data['url'])) {
            return redirect()->to($notification->data['url']);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Tandai seluruh notifikasi milik user sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Semua notifikasi telah ditandai sudah dibaca.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Halaman Pengaturan Notifikasi (khusus Admin / MR).
     */
    public function settings(WhatsAppNotificationService $waService): View
    {
        $settings = NotificationSetting::current();
        $subscribers = User::notificationSubscribers()
            ->with('department')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $waConfigured = $waService->isConfigured();
        $waDriver = config('services.whatsapp.driver', 'fonnte');
        $waApiUrl = config('services.whatsapp.api_url', '');
        $mailMailer = config('mail.default', 'log');
        $mailFrom = config('mail.from.address', '');
        $queueConnection = config('queue.default', 'database');
        $activeDepartments = Department::forCalendar()->orderBy('code')->get(['id', 'code', 'name']);
        $activeDepartmentsCount = $activeDepartments->count();

        return view('notifications.settings', compact(
            'settings',
            'subscribers',
            'waConfigured',
            'waDriver',
            'waApiUrl',
            'mailMailer',
            'mailFrom',
            'queueConnection',
            'activeDepartments',
            'activeDepartmentsCount'
        ));
    }

    /**
     * Simpan pengaturan channel notifikasi, Baseline Date LTI, dan Auto-Update OK.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lti_baseline_date' => ['nullable', 'date', 'before_or_equal:today'],
            'auto_ok_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'auto_ok_department_ids' => ['nullable', 'array'],
            'auto_ok_department_ids.*' => ['integer', 'exists:departments,id'],
        ], [
            'auto_ok_time.regex' => 'Format jam Auto-Update harus HH:MM (contoh: 17:00).',
        ]);

        $settings = NotificationSetting::current();

        $assignedDeptIds = $request->has('auto_ok_departments_submitted')
            ? array_values(array_unique(array_map('intval', $validated['auto_ok_department_ids'] ?? [])))
            : $settings->auto_ok_department_ids;

        $settings->update([
            'in_app_enabled' => $request->boolean('in_app_enabled', false),
            'email_enabled' => $request->boolean('email_enabled', false),
            'whatsapp_enabled' => $request->boolean('whatsapp_enabled', false),
            'notify_on_env_issue' => $request->boolean('notify_on_env_issue', false),
            'notify_on_k3_issue' => $request->boolean('notify_on_k3_issue', false),
            'lti_baseline_date' => $validated['lti_baseline_date'] ?? null,
            'auto_ok_enabled' => $request->boolean('auto_ok_enabled', false),
            'auto_ok_time' => $validated['auto_ok_time'] ?? ($settings->auto_ok_time ?: '17:00'),
            'auto_ok_include_weekends' => $request->boolean('auto_ok_include_weekends', false),
            'auto_ok_department_ids' => $assignedDeptIds,
            'updated_by' => $request->user()->id,
        ]);

        NotificationSetting::clearCache();

        return back()->with('success', 'Pengaturan sistem, notifikasi & Auto-Update OK berhasil disimpan.');
    }

    /**
     * Jalankan Auto-Update OK (Hijau) secara manual oleh Admin untuk tanggal tertentu (default hari ini).
     */
    public function runAutoOkNow(Request $request, AutoOkStatusService $autoOkService): RedirectResponse
    {
        $validated = $request->validate([
            'target_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $targetDate = ! empty($validated['target_date'])
            ? Carbon::parse($validated['target_date'])
            : Carbon::today();

        $result = $autoOkService->runForDate($targetDate, true, $request->user()->id);

        return back()->with(
            'success',
            "Auto-Update OK untuk {$targetDate->translatedFormat('d F Y')} selesai: {$result['created']} departemen diisi OK (Hijau), {$result['skipped']} departemen sudah memiliki data."
        );
    }

    /**
     * Kirim pesan uji coba WhatsApp Gateway (Admin / MR).
     */
    public function testWhatsApp(Request $request, WhatsAppNotificationService $waService): RedirectResponse
    {
        $validated = $request->validate([
            'test_phone' => ['required', 'string', 'regex:/^(62|0)[0-9]{8,15}$/'],
        ], [
            'test_phone.required' => 'Nomor WhatsApp tujuan uji coba wajib diisi.',
            'test_phone.regex' => 'Format nomor WhatsApp harus 628xxx atau 08xxx.',
        ]);

        $message = implode("\n", [
            '[TEST - ALERT K3 & LINGKUNGAN]',
            'Status: Uji Koneksi Gateway WhatsApp',
            'Perusahaan: PT. Bevananda Mustika',
            'Waktu: '.now()->translatedFormat('d F Y H:i').' WIB',
            'Pengirim: '.$request->user()->name,
            'Koneksi WhatsApp Gateway berjalan normal.',
        ]);

        $result = $waService->send($validated['test_phone'], $message);

        if ($result['success']) {
            return back()->with('success', 'Uji kirim WhatsApp berhasil ke '.$validated['test_phone'].'.');
        }

        return back()->with('error', 'Uji kirim WhatsApp gagal: '.$result['message']);
    }
}

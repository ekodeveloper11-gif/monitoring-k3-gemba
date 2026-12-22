<?php

use App\Http\Controllers\AccidentReportController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GembaAnalyticsController;
use App\Http\Controllers\GembaCorrectiveActionController;
use App\Http\Controllers\GembaLocationController;
use App\Http\Controllers\GembaScheduleController;
use App\Http\Controllers\GembaWalkController;
use App\Http\Controllers\InspectionItemController;
use App\Http\Controllers\ManHourController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SafetyIncidentController;
use App\Http\Controllers\SafetyRecordController;
use App\Http\Controllers\SafetyStatusController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Redirect root ke halaman sesuai role atau halaman login
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isAuditor()
        ? redirect()->route('gemba.index')
        : redirect()->route('calendar.index');
});

// =========================================================================
// AUTENTIKASI (GUEST)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

// =========================================================================
// MODE TV PUBLIK (TANPA LOGIN) — Kiosk Dashboard
// =========================================================================
Route::get('/tv', [CalendarController::class, 'tv'])->name('tv');
Route::get('/tv/data', [CalendarController::class, 'tvData'])->name('tv.data');

// =========================================================================
// ROUTE TERAUTENTIKASI (SEMUA ROLE AKTIF: ADMIN, PIC, VIEWER)
// =========================================================================
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Ubah password akun pribadi
    Route::get('/profile/password', [LoginController::class, 'showChangePasswordForm'])->name('profile.password');
    Route::put('/profile/password', [LoginController::class, 'updatePassword'])->name('profile.password.update');

    // =====================================================================
    // MODUL MONITORING K3 (ADMIN, PIC, VIEWER — AUDITOR TIDAK MEMILIKI AKSES)
    // =====================================================================
    Route::middleware('role:admin,pic,viewer')->group(function () {
        // Dashboard & Kalender K3 (Semua role bisa melihat; hak edit dicek per departemen)
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/calendar/data', [CalendarController::class, 'data'])->name('calendar.data');
        Route::get('/calendar/print', [CalendarController::class, 'print'])->name('calendar.print');
        Route::get('/calendar/tv', [CalendarController::class, 'tv'])->name('calendar.tv');
        Route::get('/calendar/tv/data', [CalendarController::class, 'tvData'])->name('calendar.tv.data');

        // Laporan Kecelakaan Kerja (BM-F-WM-12 R02) — Admin, PIC, Viewer dapat melihat & cetak PDF; Admin & PIC dapat membuat/mengelola
        Route::get('/accident-reports', [AccidentReportController::class, 'index'])->name('accident-reports.index');
        Route::middleware('role:admin,pic')->group(function () {
            Route::get('/accident-reports/create', [AccidentReportController::class, 'create'])->name('accident-reports.create');
            Route::post('/accident-reports', [AccidentReportController::class, 'store'])->name('accident-reports.store');
            Route::get('/accident-reports/{accidentReport}/edit', [AccidentReportController::class, 'edit'])->name('accident-reports.edit');
            Route::put('/accident-reports/{accidentReport}', [AccidentReportController::class, 'update'])->name('accident-reports.update');
            Route::delete('/accident-reports/{accidentReport}', [AccidentReportController::class, 'destroy'])->name('accident-reports.destroy');
        });
        Route::get('/accident-reports/{accidentReport}', [AccidentReportController::class, 'show'])->name('accident-reports.show');
        Route::get('/accident-reports/{accidentReport}/print', [AccidentReportController::class, 'print'])->name('accident-reports.print');

        // Rekap Log Temuan (Oranye & Merah)
        Route::get('/findings', [CalendarController::class, 'findings'])->name('findings.index');

        // Dashboard Analytics & Grafik K3 / Lingkungan
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/data', [AnalyticsController::class, 'data'])->name('analytics.data');

        // Input Man-Hours Bulanan (Hak akses dicek di Controller & Request: hanya Admin / MR atau HR)
        Route::get('/man-hours', [ManHourController::class, 'index'])->name('man-hours.index');
        Route::post('/man-hours', [ManHourController::class, 'store'])->name('man-hours.store');
        Route::put('/man-hours/{manHour}', [ManHourController::class, 'update'])->name('man-hours.update');
        Route::delete('/man-hours/{manHour}', [ManHourController::class, 'destroy'])->name('man-hours.destroy');

        // Ekspor Laporan CSV / Excel
        Route::get('/export/calendar', [ExportController::class, 'exportCalendar'])->name('export.calendar');
        Route::get('/export/findings', [ExportController::class, 'exportFindings'])->name('export.findings');

        // Notifikasi In-App (Lonceng Navbar & Inbox)
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread-summary', [NotificationController::class, 'unreadSummary'])->name('notifications.unread-summary');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });

    // Gemba Walk K3 (Dapat diakses oleh semua role termasuk Auditor)
    Route::get('/gemba-walk', [GembaWalkController::class, 'index'])->name('gemba.index');
    Route::post('/gemba-walk', [GembaWalkController::class, 'store'])->name('gemba.store');
    Route::get('/gemba-walk/export/excel', [GembaWalkController::class, 'exportListExcel'])->name('gemba.export.list-excel');
    Route::get('/gemba-walk/export/pdf', [GembaWalkController::class, 'exportListPdf'])->name('gemba.export.list-pdf');
    Route::get('/gemba-walk/schedules', [GembaScheduleController::class, 'index'])->name('gemba.schedules.index');
    Route::post('/gemba-walk/schedules/generate', [GembaScheduleController::class, 'generate'])->name('gemba.schedules.generate');
    Route::post('/gemba-walk/schedules', [GembaScheduleController::class, 'store'])->name('gemba.schedules.store');
    Route::put('/gemba-walk/schedules/{gembaSchedule}', [GembaScheduleController::class, 'update'])->name('gemba.schedules.update');
    Route::delete('/gemba-walk/schedules/{gembaSchedule}', [GembaScheduleController::class, 'destroy'])->name('gemba.schedules.destroy');
    Route::post('/gemba-walk/schedules/{gembaSchedule}/start', [GembaScheduleController::class, 'start'])->name('gemba.schedules.start');
    Route::get('/gemba-walk/schedules/export/pdf', [GembaScheduleController::class, 'exportPdf'])->name('gemba.schedules.export.pdf');
    Route::get('/gemba-walk/schedules/export/excel', [GembaScheduleController::class, 'exportExcel'])->name('gemba.schedules.export.excel');
    Route::get('/gemba-walk/analytics', [GembaAnalyticsController::class, 'index'])->name('gemba.analytics');
    Route::get('/gemba-walk/analytics/data', [GembaAnalyticsController::class, 'data'])->name('gemba.analytics.data');
    Route::get('/gemba-walk/analytics/export/excel', [GembaAnalyticsController::class, 'exportExcel'])->name('gemba.analytics.export.excel');
    Route::get('/gemba-walk/analytics/export/pdf', [GembaAnalyticsController::class, 'exportPdf'])->name('gemba.analytics.export.pdf');
    Route::get('/gemba-walk/corrective-actions', [GembaCorrectiveActionController::class, 'index'])->name('gemba.corrective-actions');
    Route::get('/gemba-walk/corrective-actions/{gembaWalkResult}', [GembaCorrectiveActionController::class, 'show'])->name('gemba.corrective-actions.show');
    Route::put('/gemba-walk/corrective-actions/{gembaWalkResult}', [GembaCorrectiveActionController::class, 'update'])->name('gemba.corrective-actions.update');
    Route::patch('/gemba-walk/corrective-actions/{gembaWalkResult}/approve', [GembaCorrectiveActionController::class, 'approve'])->name('gemba.corrective-actions.approve');
    Route::patch('/gemba-walk/corrective-actions/{gembaWalkResult}/unapprove', [GembaCorrectiveActionController::class, 'unapprove'])->name('gemba.corrective-actions.unapprove');
    Route::get('/gemba-walk/{gembaWalk}/inspect', [GembaWalkController::class, 'inspect'])->name('gemba.inspect');
    Route::post('/gemba-walk/{gembaWalk}/inspect', [GembaWalkController::class, 'saveInspection'])->name('gemba.inspect.save');
    Route::get('/gemba-walk/{gembaWalk}/export/pdf', [GembaWalkController::class, 'exportPdf'])->name('gemba.export.pdf');
    Route::get('/gemba-walk/{gembaWalk}/export/excel', [GembaWalkController::class, 'exportExcel'])->name('gemba.export.excel');
    Route::patch('/gemba-walk/{gembaWalk}/status', [GembaWalkController::class, 'updateStatus'])->name('gemba.status.update');
    Route::patch('/gemba-walk/{gembaWalk}/unapprove', [GembaWalkController::class, 'unapprove'])->name('gemba.unapprove');
    Route::get('/gemba-walk/{gembaWalk}', [GembaWalkController::class, 'show'])->name('gemba.show');
    Route::delete('/gemba-walk/{gembaWalk}', [GembaWalkController::class, 'destroy'])->name('gemba.destroy');

    // =====================================================================
    // TRANSAKSI CATATAN K3 (HANYA ADMIN & PIC DEPARTEMEN)
    // =====================================================================
    Route::middleware('role:admin,pic')->group(function () {
        Route::post('/safety-records', [SafetyRecordController::class, 'store'])->name('safety-records.store');
        Route::post('/safety-records/quick-cycle', [SafetyRecordController::class, 'quickCycle'])->name('safety-records.quick-cycle');
        Route::delete('/safety-records/{safetyRecord}', [SafetyRecordController::class, 'destroy'])->name('safety-records.destroy');

        // Detail Multi-Kejadian (Safety Incidents) per Tanggal
        Route::post('/safety-incidents', [SafetyIncidentController::class, 'store'])->name('safety-incidents.store');
        Route::put('/safety-incidents/{safetyIncident}', [SafetyIncidentController::class, 'update'])->name('safety-incidents.update');
        Route::delete('/safety-incidents/{safetyIncident}', [SafetyIncidentController::class, 'destroy'])->name('safety-incidents.destroy');
    });

    // =====================================================================
    // ADMINISTRASI, MASTER DATA & PENGATURAN (HANYA ADMIN / MR)
    // =====================================================================
    Route::middleware('role:admin')->group(function () {
        // Master Departemen
        Route::resource('departments', DepartmentController::class)->except(['show']);
        Route::patch('/departments/{department}/toggle-status', [DepartmentController::class, 'toggleStatus'])
            ->name('departments.toggle-status');

        // Master User
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');
        Route::patch('/users/{user}/toggle-notification', [UserController::class, 'toggleNotification'])
            ->name('users.toggle-notification');

        // Master Kategori Status K3 & Lingkungan
        Route::get('/safety-statuses', [SafetyStatusController::class, 'index'])->name('safety-statuses.index');
        Route::put('/safety-statuses/{safetyStatus}', [SafetyStatusController::class, 'update'])->name('safety-statuses.update');

        // Pengaturan Notifikasi, Auto-Update OK & Uji WhatsApp Gateway
        Route::get('/settings/notifications', [NotificationController::class, 'settings'])->name('settings.notifications');
        Route::put('/settings/notifications', [NotificationController::class, 'updateSettings'])->name('settings.notifications.update');
        Route::post('/settings/auto-ok/run', [NotificationController::class, 'runAutoOkNow'])->name('settings.auto-ok.run');
        Route::post('/settings/notifications/test-whatsapp', [NotificationController::class, 'testWhatsApp'])->name('settings.notifications.test-whatsapp');

        // Master Lokasi (Gemba Walk K3)
        Route::get('/master/locations', [GembaLocationController::class, 'index'])->name('gemba.locations');
        Route::post('/master/locations', [GembaLocationController::class, 'store'])->name('gemba.locations.store');
        Route::put('/master/locations/{gembaLocation}', [GembaLocationController::class, 'update'])->name('gemba.locations.update');
        Route::patch('/master/locations/{gembaLocation}/toggle-status', [GembaLocationController::class, 'toggleStatus'])->name('gemba.locations.toggle-status');
        Route::delete('/master/locations/{gembaLocation}', [GembaLocationController::class, 'destroy'])->name('gemba.locations.destroy');

        // Master Item Pemeriksaan (Gemba Walk K3)
        Route::get('/master/inspection-items', [InspectionItemController::class, 'index'])->name('gemba.inspection-items');
        Route::post('/master/inspection-items', [InspectionItemController::class, 'store'])->name('gemba.inspection-items.store');
        Route::put('/master/inspection-items/{inspectionTemplate}', [InspectionItemController::class, 'update'])->name('gemba.inspection-items.update');
        Route::patch('/master/inspection-items/{inspectionTemplate}/toggle-status', [InspectionItemController::class, 'toggleStatus'])->name('gemba.inspection-items.toggle-status');
        Route::delete('/master/inspection-items/{inspectionTemplate}', [InspectionItemController::class, 'destroy'])->name('gemba.inspection-items.destroy');

        // Audit Trail ISO / K3
        Route::get('/audit-logs', [CalendarController::class, 'auditLogs'])->name('audit.index');

        // Backup & Restore Database (.sql)
        Route::get('/database-backup', [DatabaseBackupController::class, 'index'])->name('database-backup.index');
        Route::post('/database-backup/create', [DatabaseBackupController::class, 'create'])->name('database-backup.create');
        Route::get('/database-backup/download/{filename}', [DatabaseBackupController::class, 'download'])->name('database-backup.download');
        Route::post('/database-backup/restore', [DatabaseBackupController::class, 'restore'])->name('database-backup.restore');
        Route::post('/database-backup/convert/{filename}', [DatabaseBackupController::class, 'convert'])->name('database-backup.convert');
        Route::delete('/database-backup/{filename}', [DatabaseBackupController::class, 'destroy'])->name('database-backup.destroy');
    });
});

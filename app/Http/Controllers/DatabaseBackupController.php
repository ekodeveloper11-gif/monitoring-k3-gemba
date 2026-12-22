<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function __construct(
        protected DatabaseBackupService $backupService
    ) {}

    /**
     * Halaman utama Backup & Restore Database (.sql) khusus Admin / MR.
     */
    public function index(): View
    {
        return view('database_backup.index', [
            'dbInfo' => $this->backupService->getDatabaseInfo(),
            'backups' => $this->backupService->listBackups(),
        ]);
    }

    /**
     * Buat file backup SQL baru (opsional langsung diunduh).
     */
    public function create(Request $request): BinaryFileResponse|RedirectResponse
    {
        try {
            $entry = $this->backupService->createBackupFile('backup-k3');

            if ($request->boolean('download')) {
                $path = $this->backupService->resolveBackupPath($entry['filename']);

                return response()->download($path, $entry['filename'], [
                    'Content-Type' => 'application/sql',
                ]);
            }

            return redirect()
                ->route('database-backup.index')
                ->with('success', "Backup SQL berhasil dibuat: {$entry['filename']} ({$entry['size_human']}).");
        } catch (Throwable $e) {
            return redirect()
                ->route('database-backup.index')
                ->with('error', 'Gagal membuat backup database: '.$e->getMessage());
        }
    }

    /**
     * Unduh file backup SQL yang tersimpan di server.
     */
    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        try {
            $path = $this->backupService->resolveBackupPath($filename);

            return response()->download($path, basename($path), [
                'Content-Type' => 'application/sql',
            ]);
        } catch (Throwable $e) {
            return redirect()
                ->route('database-backup.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus file backup SQL dari server.
     */
    public function destroy(string $filename): RedirectResponse
    {
        try {
            $this->backupService->deleteBackup($filename);

            return redirect()
                ->route('database-backup.index')
                ->with('success', "File backup {$filename} berhasil dihapus.");
        } catch (Throwable $e) {
            return redirect()
                ->route('database-backup.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Konversi file backup dump SQLite di server menjadi file *-mysql.sql.
     */
    public function convert(string $filename): RedirectResponse
    {
        try {
            $result = $this->backupService->convertBackupFileToMysql($filename);
            $entry = $result['entry'];

            $message = "File {$filename} berhasil dikonversi menjadi {$entry['filename']} ({$entry['size_human']}). Silakan restore file hasil konversi tersebut.";

            if ($result['report']['warnings'] !== []) {
                $message .= ' Catatan: '.implode(' ', $result['report']['warnings']);
            }

            return redirect()
                ->route('database-backup.index')
                ->with('success', $message);
        } catch (Throwable $e) {
            return redirect()
                ->route('database-backup.index')
                ->with('error', 'Gagal mengonversi file SQL: '.$e->getMessage());
        }
    }

    /**
     * Restore database dari file .sql (baik hasil upload maupun dari riwayat backup di server).
     */
    public function restore(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_restore' => ['accepted'],
            'backup_file' => ['nullable', 'file', 'max:51200'], // maks 50 MB
            'server_filename' => ['nullable', 'string', 'max:255'],
        ], [
            'confirm_restore.accepted' => 'Anda harus mencentang konfirmasi sebelum melakukan restore database.',
            'backup_file.max' => 'Ukuran file SQL maksimal 50 MB.',
        ]);

        if (! $request->hasFile('backup_file') && ! $request->filled('server_filename')) {
            return redirect()
                ->route('database-backup.index')
                ->with('error', 'Pilih file .sql untuk di-upload atau pilih salah satu arsip backup di server.');
        }

        try {
            if ($request->hasFile('backup_file')) {
                $uploaded = $request->file('backup_file');
                $ext = strtolower((string) $uploaded->getClientOriginalExtension());
                if (! in_array($ext, ['sql', 'txt'], true)) {
                    return redirect()
                        ->route('database-backup.index')
                        ->with('error', 'Format file harus berekstensi .sql.');
                }

                $sql = File::get($uploaded->getRealPath());
                $sourceLabel = $uploaded->getClientOriginalName();
            } else {
                $path = $this->backupService->resolveBackupPath($request->string('server_filename')->toString());
                $sql = File::get($path);
                $sourceLabel = basename($path);
            }

            $result = $this->backupService->restoreFromSql($sql, $request->boolean('convert_sqlite'));

            return redirect()
                ->route('database-backup.index')
                ->with('success', "Database berhasil di-restore dari {$sourceLabel}. Snapshot pengaman otomatis tersimpan sebagai {$result['safety_snapshot']}.");
        } catch (Throwable $e) {
            return redirect()
                ->route('database-backup.index')
                ->with('error', $e->getMessage());
        }
    }
}

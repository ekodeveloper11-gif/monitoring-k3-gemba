<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Throwable;

class DatabaseBackupService
{
    protected string $backupDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/backups');
    }

    public function ensureBackupDirectory(): void
    {
        if (! File::isDirectory($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true);
        }
    }

    /**
     * Informasi ringkas database aktif saat ini.
     */
    public function getDatabaseInfo(): array
    {
        $connectionName = config('database.default');
        $driver = DB::connection($connectionName)->getDriverName();
        $database = config("database.connections.{$connectionName}.database");

        $fileSize = null;
        if ($driver === 'sqlite' && is_string($database) && $database !== ':memory:' && File::exists($database)) {
            $fileSize = File::size($database);
        }

        $tables = $this->getTableNames();

        $summaryTables = [
            'departments' => 'Departemen',
            'users' => 'Pengguna',
            'safety_records' => 'Catatan Kalender',
            'safety_incidents' => 'Kejadian K3/Lingk.',
            'accident_reports' => 'Laporan Kecelakaan',
            'monthly_man_hours' => 'Data Man-Hours',
        ];

        $counts = [];
        foreach ($summaryTables as $table => $label) {
            if (in_array($table, $tables, true)) {
                $counts[] = [
                    'table' => $table,
                    'label' => $label,
                    'total' => DB::table($table)->count(),
                ];
            }
        }

        return [
            'connection' => $connectionName,
            'driver' => strtoupper($driver),
            'database' => $driver === 'sqlite' ? basename((string) $database) : (string) $database,
            'file_size_human' => $fileSize !== null ? $this->formatBytes($fileSize) : '-',
            'tables_count' => count($tables),
            'counts' => $counts,
        ];
    }

    /**
     * Hasilkan isi SQL Dump lengkap (DDL + INSERT data) untuk SQLite maupun MySQL/MariaDB.
     */
    public function generateSqlDump(): string
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $now = now()->format('Y-m-d H:i:s');

        $lines = [
            '-- ============================================================================',
            '-- BACKUP DATABASE: Safety & Environmental Cross Calendar',
            '-- PT. Bevananda Mustika (ISO 45001 & ISO 14001)',
            "-- Driver : {$driver}",
            "-- Dibuat : {$now} WIB",
            '-- ============================================================================',
            '',
        ];

        if ($driver === 'sqlite') {
            $lines[] = 'PRAGMA foreign_keys = OFF;';
            $lines[] = 'BEGIN TRANSACTION;';
            $lines[] = '';

            $tableRows = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            foreach ($tableRows as $tableObj) {
                $table = $tableObj->name;
                $createSql = rtrim((string) $tableObj->sql, "; \t\n\r");
                $quotedTable = '"'.str_replace('"', '""', $table).'"';

                $lines[] = "-- Struktur & Data tabel: {$table}";
                $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";
                $lines[] = $createSql.';';

                $rows = DB::table($table)->get();
                if ($rows->isNotEmpty()) {
                    $columns = array_keys((array) $rows->first());
                    $quotedCols = implode(', ', array_map(
                        fn ($c) => '"'.str_replace('"', '""', $c).'"',
                        $columns
                    ));

                    foreach ($rows as $row) {
                        $values = [];
                        foreach ($columns as $col) {
                            $values[] = $this->quoteSqlValue($pdo, $row->{$col});
                        }
                        $lines[] = "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES (".implode(', ', $values).');';
                    }
                }
                $lines[] = '';
            }

            // Sertakan index kustom (bukan autoindex internal SQLite)
            $indexes = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'index' AND sql IS NOT NULL AND name NOT LIKE 'sqlite_%' ORDER BY name");
            if (! empty($indexes)) {
                $lines[] = '-- Indeks Tabel';
                foreach ($indexes as $idx) {
                    $idxSql = rtrim((string) $idx->sql, "; \t\n\r");
                    $lines[] = $idxSql.';';
                }
                $lines[] = '';
            }

            $lines[] = 'COMMIT;';
            $lines[] = 'PRAGMA foreign_keys = ON;';
        } else {
            // MySQL / MariaDB
            $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
            $lines[] = 'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";';
            $lines[] = '';

            $tables = $this->getTableNames();
            foreach ($tables as $table) {
                $quotedTable = '`'.str_replace('`', '``', $table).'`';
                $createRow = DB::selectOne("SHOW CREATE TABLE {$quotedTable}");
                $createArr = (array) $createRow;
                $createSql = $createArr['Create Table'] ?? end($createArr);

                $lines[] = "-- Struktur & Data tabel: {$table}";
                $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";
                $lines[] = rtrim((string) $createSql, "; \t\n\r").';';

                $rows = DB::table($table)->get();
                if ($rows->isNotEmpty()) {
                    $columns = array_keys((array) $rows->first());
                    $quotedCols = implode(', ', array_map(
                        fn ($c) => '`'.str_replace('`', '``', $c).'`',
                        $columns
                    ));

                    foreach ($rows as $row) {
                        $values = [];
                        foreach ($columns as $col) {
                            $values[] = $this->quoteSqlValue($pdo, $row->{$col});
                        }
                        $lines[] = "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES (".implode(', ', $values).');';
                    }
                }
                $lines[] = '';
            }

            $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Simpan file backup .sql ke storage/app/backups.
     */
    public function createBackupFile(string $prefix = 'backup-k3'): array
    {
        $this->ensureBackupDirectory();

        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '', $prefix) ?: 'backup-k3';
        $filename = sprintf('%s-%s.sql', $safePrefix, now()->format('Ymd-His'));
        $path = $this->backupDir.DIRECTORY_SEPARATOR.$filename;

        // Hindari bentrok nama bila dibuat dalam detik yang sama
        $counter = 1;
        while (File::exists($path)) {
            $filename = sprintf('%s-%s-%d.sql', $safePrefix, now()->format('Ymd-His'), $counter++);
            $path = $this->backupDir.DIRECTORY_SEPARATOR.$filename;
        }

        $sql = $this->generateSqlDump();
        File::put($path, $sql);

        return $this->formatFileEntry($path);
    }

    /**
     * Daftar seluruh file backup .sql di storage/app/backups (terbaru di atas).
     */
    public function listBackups(): array
    {
        $this->ensureBackupDirectory();

        $files = File::files($this->backupDir);
        $items = [];

        foreach ($files as $file) {
            if (strtolower($file->getExtension()) !== 'sql') {
                continue;
            }
            $items[] = $this->formatFileEntry($file->getPathname());
        }

        usort($items, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);

        return $items;
    }

    /**
     * Ambil path absolut file backup yang aman (validasi anti path traversal).
     */
    public function resolveBackupPath(string $filename): string
    {
        $clean = basename($filename);
        if ($clean !== $filename || ! preg_match('/^[A-Za-z0-9._-]+\.sql$/', $clean)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }

        $path = $this->backupDir.DIRECTORY_SEPARATOR.$clean;
        if (! File::exists($path)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return $path;
    }

    public function deleteBackup(string $filename): void
    {
        $path = $this->resolveBackupPath($filename);
        File::delete($path);
    }

    /**
     * Restore database dari string SQL.
     * Otomatis membuat snapshot cadangan (auto-pre-restore-*.sql) sebelum eksekusi.
     */
    public function restoreFromSql(string $sql): array
    {
        $trimmed = trim($sql);
        if ($trimmed === '' || (! preg_match('/\b(CREATE\s+TABLE|INSERT\s+INTO)\b/i', $trimmed))) {
            throw new RuntimeException('File SQL tidak valid atau tidak berisi perintah CREATE TABLE / INSERT INTO.');
        }

        // Buat backup pengaman otomatis sebelum restore
        $safetySnapshot = $this->createBackupFile('auto-pre-restore');
        $safetyPath = $this->resolveBackupPath($safetySnapshot['filename']);

        $driver = DB::connection()->getDriverName();
        $pdo = DB::connection()->getPdo();

        try {
            if ($driver === 'sqlite') {
                // Pastikan tidak ada transaksi menggantung sebelum menjalankan dump
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                // Hapus tabel lama agar tidak bentrok dengan DDL di file SQL
                $pdo->exec('PRAGMA foreign_keys = OFF;');
                $pdo->exec($trimmed);
                $pdo->exec('PRAGMA foreign_keys = ON;');
            } else {
                // MySQL / MariaDB: jalankan per statement dengan pemisah aman
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
                foreach ($this->splitSqlStatements($trimmed) as $statement) {
                    if ($statement !== '') {
                        $pdo->exec($statement);
                    }
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
            }

            Cache::flush();

            return [
                'safety_snapshot' => $safetySnapshot['filename'],
            ];
        } catch (Throwable $e) {
            // Rollback otomatis ke snapshot sebelum restore jika gagal
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $rollbackSql = File::get($safetyPath);
                if ($driver === 'sqlite') {
                    $pdo->exec('PRAGMA foreign_keys = OFF;');
                    $pdo->exec($rollbackSql);
                    $pdo->exec('PRAGMA foreign_keys = ON;');
                }
            } catch (Throwable) {
                // Abaikan error sekunder saat rollback
            }

            throw new RuntimeException('Gagal merestore database SQL: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function getTableNames(): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            return array_map(fn ($r) => (string) $r->name, $rows);
        }

        $rows = DB::select('SHOW TABLES');

        return array_map(function ($r) {
            $arr = (array) $r;

            return (string) reset($arr);
        }, $rows);
    }

    protected function quoteSqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }

    /**
     * Pecah script SQL multi-statement dengan menghormati kutip tunggal/ganda dan komentar.
     *
     * @return array<int, string>
     */
    protected function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $inSingle = false;
        $inDouble = false;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            // Lewati komentar baris (-- ...) saat di luar tanda kutip
            if (! $inSingle && ! $inDouble && $ch === '-' && $next === '-') {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if ($ch === "'" && ! $inDouble) {
                if ($inSingle && $next === "'") {
                    $buffer .= "''";
                    $i++;

                    continue;
                }
                if ($i > 0 && $sql[$i - 1] === '\\' && ! ($i > 1 && $sql[$i - 2] === '\\')) {
                    $buffer .= $ch;

                    continue;
                }
                $inSingle = ! $inSingle;
            } elseif ($ch === '"' && ! $inSingle) {
                $inDouble = ! $inDouble;
            }

            if ($ch === ';' && ! $inSingle && ! $inDouble) {
                $stmt = trim($buffer);
                if ($stmt !== '') {
                    $statements[] = $stmt;
                }
                $buffer = '';
            } else {
                $buffer .= $ch;
            }
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }

    protected function formatFileEntry(string $path): array
    {
        $size = File::size($path);
        $mtime = File::lastModified($path);

        return [
            'filename' => basename($path),
            'size' => $size,
            'size_human' => $this->formatBytes($size),
            'timestamp' => $mtime,
            'created_at' => Carbon::createFromTimestamp($mtime)->translatedFormat('d M Y H:i:s').' WIB',
            'is_auto' => str_starts_with(basename($path), 'auto-pre-restore-'),
        ];
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }
}

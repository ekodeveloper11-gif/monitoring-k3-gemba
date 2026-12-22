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

    public function __construct(
        protected SqlDialectConverter $converter
    ) {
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
        $this->prepareLongRunningOperation();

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

                    foreach ($rows->chunk(500) as $chunk) {
                        $valueGroups = [];
                        foreach ($chunk as $row) {
                            $values = [];
                            foreach ($columns as $col) {
                                $values[] = $this->quoteSqlValue($pdo, $row->{$col});
                            }
                            $valueGroups[] = '('.implode(', ', $values).')';
                        }
                        $lines[] = "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES ".implode(', ', $valueGroups).';';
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

                    foreach ($rows->chunk(500) as $chunk) {
                        $valueGroups = [];
                        foreach ($chunk as $row) {
                            $values = [];
                            foreach ($columns as $col) {
                                $values[] = $this->quoteSqlValue($pdo, $row->{$col});
                            }
                            $valueGroups[] = '('.implode(', ', $values).')';
                        }
                        $lines[] = "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES ".implode(', ', $valueGroups).';';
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
        $this->prepareLongRunningOperation();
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
     * Deteksi dialek file backup .sql tanpa membaca seluruh isi file.
     */
    public function detectFileDialect(string $path): string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return SqlDialectConverter::DIALECT_UNKNOWN;
        }

        $head = (string) fread($handle, 8192);
        fclose($handle);

        return $this->converter->detectDialect($head);
    }

    /**
     * Konversi dump SQLite (string) menjadi dump MySQL.
     *
     * @return array{sql: string, report: array{tables: array<int, array<string, mixed>>, warnings: array<int, string>, errors: array<int, string>}}
     */
    public function convertSqlToMysql(string $sql): array
    {
        $this->prepareLongRunningOperation();

        $dialect = $this->converter->detectDialect($sql);

        if ($dialect === SqlDialectConverter::DIALECT_MYSQL) {
            throw new RuntimeException('File SQL sudah berformat MySQL, tidak perlu dikonversi.');
        }

        if ($dialect === SqlDialectConverter::DIALECT_UNKNOWN) {
            throw new RuntimeException('Dialek file SQL tidak dikenali. Konversi hanya mendukung dump SQLite.');
        }

        $targetSchema = [];
        if (DB::connection()->getDriverName() === 'mysql') {
            $targetSchema = $this->converter->buildTargetSchema(DB::connection()->getPdo());
        }

        $result = $this->converter->convertSqliteToMysql($sql, $targetSchema);

        if ($result['report']['errors'] !== []) {
            throw new RuntimeException("Konversi SQLite ke MySQL gagal:\n- ".implode("\n- ", $result['report']['errors']));
        }

        if ($result['sql'] === '') {
            throw new RuntimeException('Konversi SQLite ke MySQL tidak menghasilkan pernyataan SQL apa pun.');
        }

        return $result;
    }

    /**
     * Konversi salah satu file backup di server menjadi file *-mysql.sql.
     *
     * @return array{entry: array<string, mixed>, report: array{tables: array<int, array<string, mixed>>, warnings: array<int, string>, errors: array<int, string>}}
     */
    public function convertBackupFileToMysql(string $filename): array
    {
        $path = $this->resolveBackupPath($filename);
        $sql = File::get($path);

        $result = $this->convertSqlToMysql($sql);

        $base = preg_replace('/\.sql$/i', '', basename($path)) ?: 'backup-k3';
        $outputName = $base.'-mysql.sql';
        $outputPath = $this->backupDir.DIRECTORY_SEPARATOR.$outputName;

        $counter = 1;
        while (File::exists($outputPath)) {
            $outputName = $base.'-mysql-'.$counter++.'.sql';
            $outputPath = $this->backupDir.DIRECTORY_SEPARATOR.$outputName;
        }

        File::put($outputPath, $result['sql']);

        return [
            'entry' => $this->formatFileEntry($outputPath),
            'report' => $result['report'],
        ];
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
     *
     * @param  bool  $convertSqlite  Konversi otomatis dump SQLite ke MySQL bila database aktif MySQL.
     */
    public function restoreFromSql(string $sql, bool $convertSqlite = false): array
    {
        $this->prepareLongRunningOperation();

        $trimmed = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $trimmed = trim($trimmed);
        if ($trimmed === '' || (! preg_match('/\b(CREATE\s+TABLE|INSERT\s+INTO)\b/i', $trimmed))) {
            throw new RuntimeException('File SQL tidak valid atau tidak berisi perintah CREATE TABLE / INSERT INTO.');
        }

        $driver = DB::connection()->getDriverName();
        $pdo = DB::connection()->getPdo();
        $expectedDialect = $driver === 'sqlite' ? SqlDialectConverter::DIALECT_SQLITE : SqlDialectConverter::DIALECT_MYSQL;
        $sourceDialect = $this->converter->detectDialect($trimmed);

        if ($sourceDialect !== SqlDialectConverter::DIALECT_UNKNOWN && $sourceDialect !== $expectedDialect) {
            if ($convertSqlite
                && $sourceDialect === SqlDialectConverter::DIALECT_SQLITE
                && $driver === 'mysql') {
                $trimmed = $this->convertSqlToMysql($trimmed)['sql'];
            } else {
                throw new RuntimeException($this->dialectMismatchMessage($sourceDialect, $driver));
            }
        }

        $sourceDialect = $this->converter->detectDialect($trimmed);
        if ($sourceDialect !== SqlDialectConverter::DIALECT_UNKNOWN && $sourceDialect !== $expectedDialect) {
            throw new RuntimeException($this->dialectMismatchMessage($sourceDialect, $driver));
        }

        // Buat backup pengaman otomatis sebelum restore
        $safetySnapshot = $this->createBackupFile('auto-pre-restore');
        $safetyPath = $this->resolveBackupPath($safetySnapshot['filename']);

        try {
            $this->executeSqlForDriver($trimmed, $driver, $pdo);

            Cache::flush();

            return [
                'safety_snapshot' => $safetySnapshot['filename'],
            ];
        } catch (Throwable $e) {
            $recoveryNote = $this->recoverFromSnapshot($safetyPath, $driver, $pdo);

            throw new RuntimeException('Gagal merestore database SQL: '.$e->getMessage().$recoveryNote, 0, $e);
        }
    }

    /**
     * Eksekusi kumpulan pernyataan SQL sesuai driver koneksi aktif.
     */
    protected function executeSqlForDriver(string $sql, string $driver, PDO $pdo): void
    {
        if ($driver === 'sqlite') {
            // Pastikan tidak ada transaksi menggantung sebelum menjalankan dump
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $pdo->exec('PRAGMA foreign_keys = OFF;');

            try {
                $pdo->exec($sql);
            } finally {
                $pdo->exec('PRAGMA foreign_keys = ON;');
            }

            return;
        }

        // MySQL / MariaDB: jalankan per statement dengan pemisah aman.
        // DDL MySQL meng-commit otomatis, sehingga START TRANSACTION hanya membantu
        // untuk pernyataan DML; pemulihan penuh tetap mengandalkan snapshot.
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
        $pdo->exec('SET UNIQUE_CHECKS = 0;');
        $pdo->exec('START TRANSACTION;');

        try {
            foreach ($this->batchInsertStatements($this->splitSqlStatements($sql)) as $statement) {
                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }
            $pdo->exec('COMMIT;');
        } catch (Throwable $e) {
            try {
                $pdo->exec('ROLLBACK;');
            } catch (Throwable) {
                // Abaikan; transaksi mungkin sudah ter-commit oleh DDL.
            }

            throw $e;
        } finally {
            try {
                $pdo->exec('SET UNIQUE_CHECKS = 1;');
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
            } catch (Throwable) {
                // Abaikan kegagalan reset session variable.
            }
        }
    }

    /**
     * Pulihkan database dari snapshot pengaman bila restore gagal.
     *
     * @return string Catatan tambahan untuk pesan error.
     */
    protected function recoverFromSnapshot(string $safetyPath, string $driver, PDO $pdo): string
    {
        try {
            $rollbackSql = File::get($safetyPath);
            $this->executeSqlForDriver($rollbackSql, $driver, $pdo);

            return ' Database telah dipulihkan otomatis dari snapshot '.basename($safetyPath).'.';
        } catch (Throwable $recoveryError) {
            return ' PERINGATAN: pemulihan otomatis dari snapshot '.basename($safetyPath).' juga gagal ('.$recoveryError->getMessage().'). Silakan restore manual snapshot tersebut.';
        }
    }

    protected function dialectMismatchMessage(string $sourceDialect, string $driver): string
    {
        $sourceLabel = match ($sourceDialect) {
            SqlDialectConverter::DIALECT_SQLITE => 'SQLite',
            SqlDialectConverter::DIALECT_MYSQL => 'MySQL/MariaDB',
            default => strtoupper($sourceDialect),
        };

        $targetLabel = $driver === 'sqlite'
            ? 'SQLite'
            : ($driver === 'mysql' ? 'MySQL/MariaDB' : strtoupper($driver));

        $message = "File SQL ini adalah dump {$sourceLabel}, sedangkan database aktif memakai {$targetLabel}.";

        if ($sourceDialect === SqlDialectConverter::DIALECT_SQLITE && $driver === 'mysql') {
            $message .= ' Centang opsi "Konversi otomatis SQLite → MySQL" saat restore, atau klik tombol "Konversi ke MySQL" pada daftar arsip (CLI: php artisan db:convert-sqlite-dump <file>).';
        } else {
            $message .= ' Gunakan file dump yang sesuai dengan database aktif.';
        }

        return $message;
    }

    /**
     * Operasi backup/restore bisa memakan waktu lebih dari batas eksekusi PHP (30 detik).
     */
    protected function prepareLongRunningOperation(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }
    }

    /**
     * Gabungkan INSERT berurutan dengan tabel & kolom yang sama menjadi multi-row INSERT
     * agar restore jauh lebih cepat (mengurangi round-trip ke server database).
     *
     * @param  array<int, string>  $statements
     * @return array<int, string>
     */
    protected function batchInsertStatements(array $statements, int $maxRows = 500, int $maxBytes = 1048576): array
    {
        $result = [];
        $prefix = null;
        $valueParts = [];
        $bytes = 0;

        $flush = function () use (&$result, &$prefix, &$valueParts, &$bytes): void {
            if ($prefix !== null && $valueParts !== []) {
                $result[] = $prefix.implode(', ', $valueParts).';';
            }
            $prefix = null;
            $valueParts = [];
            $bytes = 0;
        };

        foreach ($statements as $statement) {
            if (preg_match('/^(INSERT\s+(?:IGNORE\s+)?INTO\s+`(?:[^`]|``)+`\s*\([^)]*\)\s+VALUES\s+)(.+)$/is', $statement, $matches)) {
                $statementPrefix = $matches[1];
                $values = trim($matches[2]);

                if ($prefix !== null
                    && ($prefix !== $statementPrefix
                        || count($valueParts) >= $maxRows
                        || $bytes + strlen($values) > $maxBytes)) {
                    $flush();
                }

                $prefix = $statementPrefix;
                $valueParts[] = $values;
                $bytes += strlen($values);

                continue;
            }

            $flush();
            $result[] = $statement;
        }

        $flush();

        return $result;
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
            'is_converted' => str_contains(basename($path), '-mysql'),
            'dialect' => $this->detectFileDialect($path),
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

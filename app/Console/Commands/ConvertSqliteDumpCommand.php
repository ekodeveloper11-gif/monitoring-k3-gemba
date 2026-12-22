<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class ConvertSqliteDumpCommand extends Command
{
    protected $signature = 'db:convert-sqlite-dump
                            {file : Path file dump SQLite (.sql), boleh relatif terhadap storage/app/backups}
                            {--output= : Path file hasil konversi (default: storage/app/backups/{nama}-mysql.sql)}
                            {--force : Timpa file output bila sudah ada}';

    protected $description = 'Konversi file dump SQLite (.sql) menjadi dump MySQL/MariaDB yang siap di-restore.';

    public function handle(DatabaseBackupService $service): int
    {
        $input = (string) $this->argument('file');
        $path = $this->resolveInputPath($input);

        if ($path === null) {
            $this->error("File tidak ditemukan: {$input}");

            return self::FAILURE;
        }

        $sql = File::get($path);

        try {
            $result = $service->convertSqlToMysql($sql);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $outputOption = $this->option('output');
        $outputPath = $outputOption
            ? $this->resolveOutputPath((string) $outputOption)
            : storage_path('app/backups/'.(preg_replace('/\.sql$/i', '', basename($path)) ?: 'dump').'-mysql.sql');

        if (File::exists($outputPath) && ! $this->option('force')) {
            $this->error("File output sudah ada: {$outputPath}. Gunakan --force untuk menimpa.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, $result['sql']);

        $this->info('Konversi SQLite -> MySQL selesai.');
        $this->line('Output : '.$outputPath);

        $rows = array_map(fn (array $table) => [
            $table['table'],
            $table['columns'],
            $table['inserts'],
        ], $result['report']['tables']);

        if ($rows !== []) {
            $this->table(['Tabel', 'Kolom', 'Baris (INSERT)'], $rows);
        }

        foreach ($result['report']['warnings'] as $warning) {
            $this->warn('Peringatan: '.$warning);
        }

        $this->newLine();
        $this->line('Langkah berikutnya: restore file hasil konversi melalui menu Backup & Restore atau CLI/phpMyAdmin.');

        return self::SUCCESS;
    }

    protected function resolveInputPath(string $input): ?string
    {
        $candidates = [];

        if ($this->isAbsolutePath($input)) {
            $candidates[] = $input;
        } else {
            $candidates[] = base_path($input);
            $candidates[] = storage_path('app/backups/'.$input);
        }

        foreach ($candidates as $candidate) {
            if (File::isFile($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function resolveOutputPath(string $output): string
    {
        if ($this->isAbsolutePath($output)) {
            return $output;
        }

        if (str_starts_with($output, 'storage'.DIRECTORY_SEPARATOR) || str_starts_with($output, 'storage/')) {
            return base_path($output);
        }

        return storage_path('app/backups/'.basename($output));
    }

    protected function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, DIRECTORY_SEPARATOR)
            || str_starts_with($path, '/')
            || (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }
}

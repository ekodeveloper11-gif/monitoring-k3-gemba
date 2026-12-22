<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    protected array $createdBackupFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            DepartmentSeeder::class,
            SafetyStatusSeeder::class,
            UserSeeder::class,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdBackupFiles as $file) {
            $path = storage_path('app/backups/'.$file);
            if (File::exists($path)) {
                File::delete($path);
            }
        }
        parent::tearDown();
    }

    public function test_only_admin_can_access_database_backup_and_restore(): void
    {
        $pic = User::where('email', 'pic.pd@bevananda.co.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@bevananda.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        $this->actingAs($pic)->get(route('database-backup.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('database-backup.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('database-backup.index'))
            ->assertOk()
            ->assertSee('Backup &amp; Restore Database (SQL)', false)
            ->assertSee('Backup &amp; Restore DB', false);
    }

    public function test_admin_can_create_download_restore_and_delete_sql_backup(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $service = app(DatabaseBackupService::class);

        $beforeFiles = collect($service->listBackups())->pluck('filename')->all();

        // 1. Buat snapshot backup SQL
        $this->actingAs($admin)
            ->post(route('database-backup.create'))
            ->assertRedirect(route('database-backup.index'))
            ->assertSessionHas('success');

        $afterFiles = collect($service->listBackups())->pluck('filename')->all();
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));
        $this->assertNotEmpty($newFiles);
        $backupFilename = $newFiles[0];
        $this->createdBackupFiles[] = $backupFilename;

        $sqlPath = $service->resolveBackupPath($backupFilename);
        $sqlContent = File::get($sqlPath);
        $this->assertStringContainsString('CREATE TABLE', $sqlContent);
        $this->assertStringContainsString('INSERT INTO', $sqlContent);

        // 2. Download file .sql
        $this->actingAs($admin)
            ->get(route('database-backup.download', $backupFilename))
            ->assertOk();

        // 3. Tambah departemen dummy baru setelah backup dibuat
        Department::create([
            'code' => 'ZZZ',
            'name' => 'Departemen Sementara',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('departments', ['code' => 'ZZZ']);

        // 4. Restore via upload file .sql -> departemen ZZZ harus hilang (kembali ke state backup)
        $beforeRestoreFiles = collect($service->listBackups())->pluck('filename')->all();
        $upload = UploadedFile::fake()->createWithContent('restore-test.sql', $sqlContent);

        $this->actingAs($admin)
            ->post(route('database-backup.restore'), [
                'backup_file' => $upload,
                'confirm_restore' => '1',
            ])
            ->assertRedirect(route('database-backup.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('departments', ['code' => 'ZZZ']);

        // Pastikan auto-pre-restore snapshot otomatis terbuat dan kita bersihkan di tearDown
        $afterRestoreFiles = collect($service->listBackups())->pluck('filename')->all();
        foreach (array_diff($afterRestoreFiles, $beforeRestoreFiles) as $autoFile) {
            $this->assertStringStartsWith('auto-pre-restore-', $autoFile);
            $this->createdBackupFiles[] = $autoFile;
        }

        // 5. Hapus file backup
        $this->actingAs($admin)
            ->delete(route('database-backup.destroy', $backupFilename))
            ->assertRedirect(route('database-backup.index'))
            ->assertSessionHas('success');

        $this->assertFalse(File::exists($sqlPath));
    }

    public function test_restore_rejects_dump_with_wrong_dialect_before_touching_data(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $service = app(DatabaseBackupService::class);

        $filename = 'mysql-dialect-fixture.sql';
        $this->createdBackupFiles[] = $filename;
        File::put(
            storage_path('app/backups/'.$filename),
            "SET FOREIGN_KEY_CHECKS = 0;\nCREATE TABLE `departments` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) ENGINE=InnoDB;\n"
        );

        $beforeFiles = collect($service->listBackups())->pluck('filename')->all();

        $this->actingAs($admin)
            ->post(route('database-backup.restore'), [
                'server_filename' => $filename,
                'confirm_restore' => '1',
            ])
            ->assertRedirect(route('database-backup.index'))
            ->assertSessionHas('error');

        $this->assertStringContainsString('dump MySQL/MariaDB', (string) session('error'));
        $this->assertStringContainsString('database aktif memakai SQLite', (string) session('error'));

        // Tidak boleh ada snapshot baru karena restore ditolak sebelum eksekusi
        $afterFiles = collect($service->listBackups())->pluck('filename')->all();
        $this->assertSame($beforeFiles, $afterFiles);

        // Data lama tetap utuh
        $this->assertDatabaseHas('departments', ['code' => 'AI']);
    }

    public function test_admin_can_convert_stored_sqlite_backup_to_mysql_file(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        $filename = 'sqlite-fixture-source.sql';
        $this->createdBackupFiles[] = $filename;
        $this->createdBackupFiles[] = 'sqlite-fixture-source-mysql.sql';

        File::put(storage_path('app/backups/'.$filename), <<<'SQL'
PRAGMA foreign_keys = OFF;
BEGIN TRANSACTION;
CREATE TABLE "departments" ("id" integer not null primary key autoincrement, "code" varchar not null, "name" varchar not null);
INSERT INTO "departments" ("id", "code", "name") VALUES (1, 'K3', 'Keselamatan');
COMMIT;
PRAGMA foreign_keys = ON;
SQL);

        $this->actingAs($admin)
            ->post(route('database-backup.convert', $filename))
            ->assertRedirect(route('database-backup.index'))
            ->assertSessionHas('success');

        $outputPath = storage_path('app/backups/sqlite-fixture-source-mysql.sql');
        $this->assertTrue(File::exists($outputPath));

        $converted = File::get($outputPath);
        $this->assertStringContainsString('CREATE TABLE `departments`', $converted);
        $this->assertStringContainsString('ENGINE=InnoDB', $converted);
        $this->assertStringNotContainsString('PRAGMA', $converted);
    }

    public function test_batches_consecutive_insert_statements_for_mysql_restore(): void
    {
        $service = app(DatabaseBackupService::class);
        $method = new \ReflectionMethod($service, 'batchInsertStatements');
        $method->setAccessible(true);

        $result = $method->invoke($service, [
            "INSERT INTO `t` (`a`, `b`) VALUES (1, 'x')",
            "INSERT INTO `t` (`a`, `b`) VALUES (2, 'y')",
            'COMMIT',
            "INSERT INTO `t` (`a`, `b`) VALUES (3, 'z')",
        ]);

        $this->assertCount(3, $result);
        $this->assertSame("INSERT INTO `t` (`a`, `b`) VALUES (1, 'x'), (2, 'y');", $result[0]);
        $this->assertSame('COMMIT', $result[1]);
        $this->assertSame("INSERT INTO `t` (`a`, `b`) VALUES (3, 'z');", $result[2]);
    }
}

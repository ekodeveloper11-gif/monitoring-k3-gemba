<?php

namespace Tests\Unit;

use App\Services\SqlDialectConverter;
use Tests\TestCase;

class SqlDialectConverterTest extends TestCase
{
    protected function sqliteDump(): string
    {
        return <<<'SQL'
-- ============================================================================
-- BACKUP DATABASE: Safety & Environmental Cross Calendar
-- Driver : sqlite
-- ============================================================================

PRAGMA foreign_keys = OFF;
BEGIN TRANSACTION;

-- Struktur & Data tabel: departments
DROP TABLE IF EXISTS "departments";
CREATE TABLE "departments" ("id" integer not null primary key autoincrement, "code" varchar not null, "name" varchar not null, "description" text, "is_active" tinyint(1) not null default '1', "created_at" datetime, "updated_at" datetime);

INSERT INTO "departments" ("id", "code", "name", "description", "is_active", "created_at", "updated_at") VALUES (1, 'K3', 'Keselamatan & Kesehatan Kerja', 'Departemen "K3" dengan backslash C:\data', 1, '2026-01-01 08:00:00', NULL);

-- Struktur & Data tabel: sqlite_sequence
DROP TABLE IF EXISTS "sqlite_sequence";
CREATE TABLE sqlite_sequence(name,seq);
INSERT INTO sqlite_sequence VALUES('departments',1);

CREATE UNIQUE INDEX "departments_code_unique" ON "departments" ("code");

COMMIT;
PRAGMA foreign_keys = ON;
SQL;
    }

    public function test_detects_dialect_from_dump_content(): void
    {
        $converter = new SqlDialectConverter();

        $this->assertSame(SqlDialectConverter::DIALECT_SQLITE, $converter->detectDialect($this->sqliteDump()));
        $this->assertSame(SqlDialectConverter::DIALECT_MYSQL, $converter->detectDialect(<<<'SQL'
SET FOREIGN_KEY_CHECKS = 0;
CREATE TABLE `users` (`id` bigint unsigned NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) ENGINE=InnoDB;
SQL));
        $this->assertSame(SqlDialectConverter::DIALECT_UNKNOWN, $converter->detectDialect('SELECT 1;'));
    }

    public function test_converts_sqlite_dump_to_mysql_syntax(): void
    {
        $converter = new SqlDialectConverter();
        $result = $converter->convertSqliteToMysql($this->sqliteDump());

        $sql = $result['sql'];

        $this->assertSame([], $result['report']['errors']);
        $this->assertStringNotContainsString('PRAGMA', $sql);
        $this->assertStringNotContainsString('AUTOINCREMENT', $sql);
        $this->assertStringNotContainsString('sqlite_sequence', $sql);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS = 0;', $sql);
        $this->assertStringContainsString('CREATE TABLE `departments`', $sql);
        $this->assertStringContainsString('`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', $sql);
        $this->assertStringContainsString('`name` VARCHAR(255) NOT NULL', $sql);
        $this->assertStringContainsString('`description` LONGTEXT', $sql);
        $this->assertStringContainsString('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', $sql);
        $this->assertStringContainsString('CREATE UNIQUE INDEX `departments_code_unique` ON `departments` (`code`)', $sql);
        $this->assertStringContainsString('INSERT INTO `departments` (`id`, `code`, `name`, `description`, `is_active`, `created_at`, `updated_at`)', $sql);

        // Backslash pada data SQLite harus digandakan agar dibaca literal oleh MySQL
        $this->assertStringContainsString('C:\\\\data', $sql);
        // Kutip ganda di dalam nilai string tidak boleh berubah menjadi backtick
        $this->assertStringContainsString('Departemen "K3"', $sql);
    }

    public function test_uses_target_schema_ddl_when_table_exists_in_mysql(): void
    {
        $converter = new SqlDialectConverter();

        $result = $converter->convertSqliteToMysql($this->sqliteDump(), [
            'departments' => [
                'ddl' => "CREATE TABLE `departments` (\n  `id` bigint unsigned NOT NULL AUTO_INCREMENT,\n  `code` varchar(50) NOT NULL,\n  `name` varchar(255) NOT NULL,\n  `description` longtext,\n  `is_active` tinyint(1) NOT NULL DEFAULT '1',\n  `created_at` datetime DEFAULT NULL,\n  `updated_at` datetime DEFAULT NULL,\n  PRIMARY KEY (`id`),\n  UNIQUE KEY `departments_code_unique` (`code`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                'columns' => ['id', 'code', 'name', 'description', 'is_active', 'created_at', 'updated_at'],
            ],
        ]);

        $this->assertSame([], $result['report']['errors']);
        $this->assertStringContainsString("`code` varchar(50) NOT NULL", $result['sql']);
        $this->assertStringNotContainsString('`name` VARCHAR(255) NOT NULL', $result['sql']);
        $this->assertStringContainsString('INSERT INTO `departments`', $result['sql']);
        // Index yang sudah ada di DDL tabel target tidak boleh dibuat ulang (mencegah error 1061 Duplicate key name)
        $this->assertStringNotContainsString('CREATE UNIQUE INDEX', $result['sql']);
    }

    public function test_reports_unknown_columns_instead_of_losing_data(): void
    {
        $converter = new SqlDialectConverter();

        $result = $converter->convertSqliteToMysql($this->sqliteDump(), [
            'departments' => [
                'ddl' => 'CREATE TABLE `departments` (`id` bigint unsigned NOT NULL) ENGINE=InnoDB',
                'columns' => ['id', 'code', 'name', 'description', 'is_active', 'created_at'],
            ],
        ]);

        $this->assertSame('', $result['sql']);
        $this->assertNotEmpty($result['report']['errors']);
        $this->assertStringContainsString('`updated_at`', $result['report']['errors'][0]);
    }
}

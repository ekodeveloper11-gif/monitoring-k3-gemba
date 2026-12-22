<?php

namespace App\Services;

use PDO;
use RuntimeException;

/**
 * Mendeteksi dialek file dump SQL dan mengonversi dump SQLite menjadi dump MySQL/MariaDB.
 *
 * Strategi konversi:
 * - Bila tabel sudah ada pada database MySQL target, DDL diambil dari skema target
 *   (SHOW CREATE TABLE) agar tipe kolom, index, dan foreign key konsisten.
 * - Bila tabel belum ada, DDL SQLite diterjemahkan secara tekstual ke tipe MySQL.
 */
class SqlDialectConverter
{
    public const DIALECT_SQLITE = 'sqlite';

    public const DIALECT_MYSQL = 'mysql';

    public const DIALECT_UNKNOWN = 'unknown';

    /** @var array<string, string> */
    protected array $warnings = [];

    /** @var array<string, string> */
    protected array $errors = [];

    /** @var array<int, array<string, mixed>> */
    protected array $tableStats = [];

    /**
     * Deteksi dialek SQL dari isi file.
     */
    public function detectDialect(string $sql): string
    {
        if (preg_match('/\bPRAGMA\s+foreign_keys\b/i', $sql)
            || preg_match('/\bsqlite_(master|sequence|autoindex)\b/i', $sql)
            || preg_match('/\bAUTOINCREMENT\b/i', $sql)
            || preg_match('/\bWITHOUT\s+ROWID\b/i', $sql)) {
            return self::DIALECT_SQLITE;
        }

        if (preg_match('/\bSET\s+FOREIGN_KEY_CHECKS\b/i', $sql)
            || preg_match('/\bAUTO_INCREMENT\b/i', $sql)
            || preg_match('/\bENGINE\s*=\s*[A-Za-z]+/i', $sql)) {
            return self::DIALECT_MYSQL;
        }

        return self::DIALECT_UNKNOWN;
    }

    /**
     * Bangun peta skema database target: nama tabel => DDL + daftar kolom.
     *
     * @return array<string, array{ddl: string, columns: array<int, string>}>
     */
    public function buildTargetSchema(PDO $pdo): array
    {
        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            return $this->buildMysqlTargetSchema($pdo);
        }

        if ($driver === 'sqlite') {
            return $this->buildSqliteTargetSchema($pdo);
        }

        return [];
    }

    /**
     * Konversi dump SQLite menjadi dump MySQL.
     *
     * @param  array<string, array{ddl: string, columns: array<int, string>}>  $targetSchema
     * @return array{sql: string, report: array{tables: array<int, array<string, mixed>>, warnings: array<int, string>, errors: array<int, string>}}
     */
    public function convertSqliteToMysql(string $sql, array $targetSchema = []): array
    {
        $this->warnings = [];
        $this->errors = [];
        $this->tableStats = [];

        $sql = (string) preg_replace('/^\xEF\xBB\xBF/', '', $sql);

        $statements = $this->splitStatements($sql);

        /** @var array<int, string> $tableOrder */
        $tableOrder = [];
        /** @var array<string, string> $tableDdl */
        $tableDdl = [];
        /** @var array<string, array<int, string>> $tableColumns */
        $tableColumns = [];
        /** @var array<string, array<int, string>> $inserts */
        $inserts = [];
        /** @var array<int, string> $indexStatements */
        $indexStatements = [];
        /** @var array<string, bool> $seenIndexes */
        $seenIndexes = [];
        /** @var array<int, string> $otherStatements */
        $otherStatements = [];

        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }

            $upper = strtoupper($statement);

            if (preg_match('/^PRAGMA\b/', $upper)
                || preg_match('/^BEGIN(\s+(DEFERRED|IMMEDIATE|EXCLUSIVE))?(\s+TRANSACTION)?$/', $upper)
                || preg_match('/^(COMMIT|END)(\s+TRANSACTION)?$/', $upper)
                || preg_match('/^SAVEPOINT\b/', $upper)
                || preg_match('/^RELEASE\b/', $upper)
                || preg_match('/^ROLLBACK\b/', $upper)) {
                continue;
            }

            if (preg_match('/^CREATE\s+(?:UNIQUE\s+)?TABLE\b/i', $statement)) {
                $parsed = $this->parseCreateTable($statement);
                if ($parsed === null) {
                    $this->errors[] = 'Gagal membaca pernyataan CREATE TABLE: '.$this->shorten($statement);

                    continue;
                }

                [$table, $body] = $parsed;

                if (strcasecmp($table, 'sqlite_sequence') === 0) {
                    continue;
                }

                $tableOrder[] = $table;
                $tableDdl[$table] = isset($targetSchema[$table])
                    ? rtrim($targetSchema[$table]['ddl'], "; \t\n\r")
                    : $this->convertCreateTable($table, $body);
                $tableColumns[$table] = isset($targetSchema[$table])
                    ? array_values(array_map('strval', $targetSchema[$table]['columns']))
                    : $this->columnNamesFromBody($body);

                if (! isset($targetSchema[$table])) {
                    $this->warn($table, 'Tabel belum ada di database target; struktur (DDL) diterjemahkan otomatis dari SQLite. Periksa tipe/index setelah restore.');
                }

                $this->tableStats[] = [
                    'table' => $table,
                    'columns' => count($tableColumns[$table]),
                    'inserts' => 0,
                ];

                continue;
            }

            if (preg_match('/^INSERT\s+(?:OR\s+[A-Z]+\s+)?INTO\b/i', $statement)) {
                $parsed = $this->parseInsert($statement);
                if ($parsed === null) {
                    $this->errors[] = 'Gagal membaca pernyataan INSERT: '.$this->shorten($statement);

                    continue;
                }

                [$table, $columns, $values] = $parsed;

                if (strcasecmp($table, 'sqlite_sequence') === 0) {
                    continue;
                }

                if (! isset($tableColumns[$table])) {
                    if (isset($targetSchema[$table])) {
                        $tableColumns[$table] = array_values(array_map('strval', $targetSchema[$table]['columns']));
                        $tableDdl[$table] = rtrim($targetSchema[$table]['ddl'], "; \t\n\r");
                        $tableOrder[] = $table;
                    } else {
                        $this->errors[] = "INSERT untuk tabel `{$table}` ditemukan sebelum CREATE TABLE dan tabel tidak ada di database target.";

                        continue;
                    }
                }

                if ($columns === []) {
                    $columns = $tableColumns[$table];
                }

                $unknown = array_values(array_diff($columns, $tableColumns[$table]));
                if ($unknown !== []) {
                    $this->errors[] = "Tabel `{$table}`: kolom [`".implode('`, `', $unknown).'`] tidak ada pada skema database target. Restore dibatalkan agar data tidak hilang.';

                    continue;
                }

                $quotedColumns = implode(', ', array_map(fn ($c) => $this->quoteIdentifier($c), $columns));
                $inserts[$table][] = "INSERT INTO {$this->quoteIdentifier($table)} ({$quotedColumns}) VALUES ".$this->escapeBackslashesInLiterals($values).';';

                $this->bumpStat($table, 'inserts');

                continue;
            }

            if (preg_match('/^CREATE\s+(?:UNIQUE\s+)?INDEX\b/i', $statement)) {
                $indexInfo = $this->parseCreateIndex($statement);

                if ($indexInfo !== null) {
                    [$indexName, $indexTable] = $indexInfo;
                    $indexKey = strtolower($indexName);

                    // Index sudah tercakup pada DDL tabel (mis. skema MySQL target / constraint UNIQUE)
                    if (isset($tableDdl[$indexTable]) && stripos($tableDdl[$indexTable], '`'.$indexName.'`') !== false) {
                        continue;
                    }

                    if (isset($seenIndexes[$indexKey])) {
                        $this->warnings[] = "Index `{$indexName}` duplikat dilewati.";

                        continue;
                    }

                    $seenIndexes[$indexKey] = true;
                }

                $indexStatements[] = $this->convertIdentifiers($statement).';';

                continue;
            }

            if (preg_match('/^CREATE\s+(TRIGGER|VIEW)\b/i', $statement, $matches)) {
                $this->warnings[] = 'Pernyataan CREATE '.strtoupper($matches[1]).' dilewati karena sintaks SQLite tidak kompatibel dengan MySQL: '.$this->shorten($statement);

                continue;
            }

            if (preg_match('/^(DROP\s+TABLE\s+IF\s+EXISTS|CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS)\b/i', $statement)) {
                continue;
            }

            if (preg_match('/^(DELETE|UPDATE|ALTER|REPLACE)\b/i', $statement)) {
                $otherStatements[] = $this->convertIdentifiers($statement).';';

                continue;
            }

            $this->warnings[] = 'Pernyataan tidak dikenal dilewati: '.$this->shorten($statement);
        }

        if ($this->errors !== []) {
            return [
                'sql' => '',
                'report' => [
                    'tables' => $this->tableStats,
                    'warnings' => $this->warnings,
                    'errors' => $this->errors,
                ],
            ];
        }

        $lines = [
            '-- ============================================================================',
            '-- HASIL KONVERSI DUMP SQLITE -> MYSQL',
            '-- Dibuat : '.now()->format('Y-m-d H:i:s').' WIB',
            '-- Sumber : dump SQLite',
            '-- ============================================================================',
            '',
            'SET FOREIGN_KEY_CHECKS = 0;',
            'SET UNIQUE_CHECKS = 0;',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
            '',
        ];

        foreach (array_unique($tableOrder) as $table) {
            $lines[] = "-- Struktur & Data tabel: {$table}";
            $lines[] = 'DROP TABLE IF EXISTS '.$this->quoteIdentifier($table).';';
            $lines[] = $tableDdl[$table].';';

            foreach ($inserts[$table] ?? [] as $insert) {
                $lines[] = $insert;
            }

            $lines[] = '';
        }

        if ($indexStatements !== []) {
            $lines[] = '-- Indeks Tabel';
            foreach (array_unique($indexStatements) as $index) {
                $lines[] = $index;
            }
            $lines[] = '';
        }

        if ($otherStatements !== []) {
            $lines[] = '-- Pernyataan tambahan';
            foreach ($otherStatements as $other) {
                $lines[] = $other;
            }
            $lines[] = '';
        }

        $lines[] = 'SET UNIQUE_CHECKS = 1;';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';

        return [
            'sql' => implode("\n", $lines)."\n",
            'report' => [
                'tables' => $this->tableStats,
                'warnings' => $this->warnings,
                'errors' => $this->errors,
            ],
        ];
    }

    /**
     * @return array<string, array{ddl: string, columns: array<int, string>}>
     */
    protected function buildMysqlTargetSchema(PDO $pdo): array
    {
        $schema = [];

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
        foreach ($tables as $row) {
            $table = (string) ($row[0] ?? '');
            if ($table === '') {
                continue;
            }

            $quoted = $this->quoteIdentifier($table);

            try {
                $create = $pdo->query("SHOW CREATE TABLE {$quoted}")->fetch(PDO::FETCH_ASSOC);
                $ddl = is_array($create) ? (string) end($create) : '';

                $columns = [];
                foreach ($pdo->query("SHOW COLUMNS FROM {$quoted}")->fetchAll(PDO::FETCH_ASSOC) as $column) {
                    $columns[] = (string) ($column['Field'] ?? '');
                }

                if ($ddl !== '') {
                    $schema[$table] = [
                        'ddl' => $ddl,
                        'columns' => array_values(array_filter($columns, fn ($c) => $c !== '')),
                    ];
                }
            } catch (RuntimeException) {
                // Abaikan tabel yang tidak dapat dibaca skemanya.
            }
        }

        return $schema;
    }

    /**
     * @return array<string, array{ddl: string, columns: array<int, string>}>
     */
    protected function buildSqliteTargetSchema(PDO $pdo): array
    {
        $schema = [];

        $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tables as $table) {
            $name = (string) ($table['name'] ?? '');
            $ddl = (string) ($table['sql'] ?? '');
            if ($name === '' || $ddl === '') {
                continue;
            }

            $columns = [];
            $quoted = '"'.str_replace('"', '""', $name).'"';
            foreach ($pdo->query("PRAGMA table_info({$quoted})")->fetchAll(PDO::FETCH_ASSOC) as $column) {
                $columns[] = (string) ($column['name'] ?? '');
            }

            $schema[$name] = [
                'ddl' => $ddl,
                'columns' => array_values(array_filter($columns, fn ($c) => $c !== '')),
            ];
        }

        return $schema;
    }

    /**
     * @return array{0: string, 1: string}|null [nama index, nama tabel]
     */
    protected function parseCreateIndex(string $statement): ?array
    {
        $identifier = $this->identifierPattern();
        $pattern = '/^CREATE\s+(?:UNIQUE\s+)?INDEX\s+(?:IF\s+NOT\s+EXISTS\s+)?('.$identifier.')\s+ON\s+('.$identifier.')/is';

        if (! preg_match($pattern, $statement, $matches)) {
            return null;
        }

        return [$this->unquoteIdentifier($matches[1]), $this->unquoteIdentifier($matches[2])];
    }

    /**
     * @return array{0: string, 1: string}|null [nama tabel, isi definisi kolom]
     */
    protected function parseCreateTable(string $statement): ?array
    {
        $identifier = '(?:"(?:[^"]|"")*"|`[^`]*`|\[[^\]]*\]|\S+)';
        $pattern = '/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?('.$identifier.')\s*\((.*)\)\s*(?:WITHOUT\s+ROWID\s*)?;?\s*$/is';

        if (! preg_match($pattern, $statement, $matches)) {
            return null;
        }

        return [$this->unquoteIdentifier($matches[1]), $matches[2]];
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: string}|null
     */
    protected function parseInsert(string $statement): ?array
    {
        $identifier = '(?:"(?:[^"]|"")*"|`[^`]*`|\[[^\]]*\]|[A-Za-z0-9_$]+)';
        $pattern = '/^INSERT\s+(?:OR\s+[A-Z]+\s+)?INTO\s+('.$identifier.')\s*(?:\(([^)]*)\))?\s*VALUES\s*(.+?)\s*;?\s*$/is';

        if (! preg_match($pattern, $statement, $matches)) {
            return null;
        }

        $columns = [];
        if (isset($matches[2]) && trim($matches[2]) !== '') {
            foreach ($this->splitTopLevel($matches[2], ',') as $column) {
                $column = trim($column);
                if ($column !== '') {
                    $columns[] = $this->unquoteIdentifier($column);
                }
            }
        }

        return [$this->unquoteIdentifier($matches[1]), $columns, trim($matches[3])];
    }

    protected function convertCreateTable(string $table, string $body): string
    {
        $definitions = $this->splitTopLevel($body, ',');
        $lines = [];

        foreach ($definitions as $definition) {
            $definition = trim($definition);
            if ($definition === '') {
                continue;
            }

            if (preg_match('/^(?:CONSTRAINT\s+'.$this->identifierPattern().'\s+)?(PRIMARY\s+KEY|UNIQUE|CHECK|FOREIGN\s+KEY)\b/i', $definition, $matches)) {
                $kind = strtoupper(preg_replace('/\s+/', ' ', $matches[1]));

                if ($kind === 'CHECK') {
                    $this->warn($table, 'Constraint CHECK dilewati (tidak selalu kompatibel dengan MySQL): '.$this->shorten($definition));

                    continue;
                }

                $lines[] = $this->convertIdentifiers($definition);

                continue;
            }

            $lines[] = $this->convertColumnDefinition($definition, $table);
        }

        if ($lines === []) {
            $this->errors[] = "Tabel `{$table}` tidak memiliki definisi kolom yang valid.";
            $lines[] = '`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        }

        return "CREATE TABLE ".$this->quoteIdentifier($table)." (\n  ".implode(",\n  ", $lines)."\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }

    protected function convertColumnDefinition(string $definition, string $table): string
    {
        $pattern = '/^('.$this->identifierPattern().')\s*(.*)$/s';
        if (! preg_match($pattern, $definition, $matches)) {
            $this->warn($table, 'Definisi kolom tidak dikenali, dipakai apa adanya: '.$this->shorten($definition));

            return $this->convertIdentifiers($definition);
        }

        $name = $this->unquoteIdentifier($matches[1]);
        $rest = trim($matches[2]);
        $autoIncrement = (bool) preg_match('/\bAUTOINCREMENT\b/i', $rest);
        $rest = trim(preg_replace('/\bAUTOINCREMENT\b/i', '', $rest));

        [$columnType, $suffix, $hasLength] = $this->extractType($rest);

        if ($autoIncrement || ($columnType === 'BIGINT' && preg_match('/\bPRIMARY\s+KEY\b/i', $suffix))) {
            $suffix = trim(preg_replace('/\bPRIMARY\s+KEY\b/i', '', $suffix));
            $suffix = trim(preg_replace('/\bNOT\s+NULL\b/i', '', $suffix));
            $suffix = trim(preg_replace('/\bAUTO_INCREMENT\b/i', '', $suffix));

            $column = "`{$name}` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY";
            if ($suffix !== '') {
                $column .= ' '.$suffix;
            }

            return $column;
        }

        if ($columnType === 'VARCHAR' && ! $hasLength) {
            $columnType = 'VARCHAR(255)';
        }

        $column = $this->quoteIdentifier($name).' '.$columnType;

        if ($suffix !== '') {
            $suffix = preg_replace('/\bCOLLATE\s+\w+/i', '', $suffix);
            $suffix = preg_replace('/\bDEFAULT\s*\((.*?)\)/is', 'DEFAULT $1', (string) $suffix);
            $suffix = trim((string) $suffix);

            if (in_array($columnType, ['LONGTEXT', 'LONGBLOB', 'TEXT', 'BLOB'], true)
                && preg_match('/\bDEFAULT\b/i', $suffix)) {
                $this->warn($table, "Kolom `{$name}` bertipe {$columnType}; DEFAULT dihapus karena tidak didukung MySQL.");
                $suffix = trim(preg_replace('/\bDEFAULT\s+.+$/is', '', $suffix));
            }

            if ($suffix !== '') {
                $column .= ' '.$suffix;
            }
        }

        return $column;
    }

    /**
     * Pisahkan tipe kolom dan sisa constraint.
     *
     * @return array{0: string, 1: string, 2: bool} [tipe MySQL, suffix constraint, punya panjang]
     */
    protected function extractType(string $rest): array
    {
        if ($rest === '') {
            return ['VARCHAR(255)', '', true];
        }

        if (! preg_match('/^([A-Za-z]+)((?:\s+[A-Za-z]+)*)\s*(\([^)]*\))?/i', $rest, $matches)) {
            return ['VARCHAR(255)', $rest, true];
        }

        $base = strtoupper($matches[1]);
        $modifiers = strtoupper(trim($matches[2] ?? ''));
        $length = $matches[3] ?? '';
        $suffix = trim(substr($rest, strlen($matches[0])));

        $map = [
            'INTEGER' => 'BIGINT',
            'INT' => 'BIGINT',
            'BIGINT' => 'BIGINT',
            'SMALLINT' => 'SMALLINT',
            'TINYINT' => 'TINYINT',
            'MEDIUMINT' => 'MEDIUMINT',
            'VARCHAR' => 'VARCHAR',
            'NVARCHAR' => 'VARCHAR',
            'CHAR' => 'CHAR',
            'CHARACTER' => 'CHAR',
            'NCHAR' => 'CHAR',
            'TEXT' => 'LONGTEXT',
            'CLOB' => 'LONGTEXT',
            'REAL' => 'DOUBLE',
            'DOUBLE' => 'DOUBLE',
            'FLOAT' => 'FLOAT',
            'NUMERIC' => 'DECIMAL',
            'DECIMAL' => 'DECIMAL',
            'BLOB' => 'LONGBLOB',
            'BOOLEAN' => 'TINYINT(1)',
            'BOOL' => 'TINYINT(1)',
            'DATE' => 'DATE',
            'DATETIME' => 'DATETIME',
            'TIMESTAMP' => 'TIMESTAMP',
            'TIME' => 'TIME',
            'JSON' => 'JSON',
        ];

        $type = $map[$base] ?? 'VARCHAR';
        $hasLength = $length !== '' || in_array($type, ['TINYINT(1)'], true);

        if (in_array($type, ['VARCHAR', 'CHAR', 'DECIMAL', 'FLOAT', 'DOUBLE'], true) && $length !== '') {
            $type .= $length;
        }

        if ($base === 'UNSIGNED' && str_starts_with($modifiers, 'BIG')) {
            $type = 'BIGINT';
        }

        if ($modifiers !== '' && $modifiers !== 'PRECISION') {
            $suffix = trim($modifiers.' '.$suffix);
        }

        return [$type, $suffix, $hasLength];
    }

    /**
     * @return array<int, string>
     */
    protected function columnNamesFromBody(string $body): array
    {
        $columns = [];

        foreach ($this->splitTopLevel($body, ',') as $definition) {
            $definition = trim($definition);
            if ($definition === '') {
                continue;
            }

            if (preg_match('/^(?:CONSTRAINT\s+'.$this->identifierPattern().'\s+)?(PRIMARY\s+KEY|UNIQUE|CHECK|FOREIGN\s+KEY)\b/i', $definition)) {
                continue;
            }

            if (preg_match('/^('.$this->identifierPattern().')\s+/', $definition, $matches)) {
                $columns[] = $this->unquoteIdentifier($matches[1]);
            }
        }

        return $columns;
    }

    /**
     * Ubah identifier berkutip ganda/kurung siku menjadi backtick MySQL.
     */
    protected function convertIdentifiers(string $sql): string
    {
        $output = '';
        $length = strlen($sql);
        $inSingle = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];

            if ($ch === "'") {
                $inSingle = ! $inSingle;
                $output .= $ch;

                continue;
            }

            if (! $inSingle && $ch === '"') {
                $identifier = '';
                $i++;
                while ($i < $length) {
                    if ($sql[$i] === '"' && ($i + 1 < $length && $sql[$i + 1] === '"')) {
                        $identifier .= '"';
                        $i += 2;

                        continue;
                    }
                    if ($sql[$i] === '"') {
                        break;
                    }
                    $identifier .= $sql[$i];
                    $i++;
                }
                $output .= $this->quoteIdentifier($identifier);

                continue;
            }

            if (! $inSingle && $ch === '[') {
                $closing = strpos($sql, ']', $i + 1);
                if ($closing !== false) {
                    $output .= $this->quoteIdentifier(substr($sql, $i + 1, $closing - $i - 1));
                    $i = $closing;

                    continue;
                }
            }

            $output .= $ch;
        }

        return $output;
    }

    /**
     * Gandakan backslash di dalam literal string agar dibaca literal oleh MySQL.
     */
    protected function escapeBackslashesInLiterals(string $values): string
    {
        $output = '';
        $length = strlen($values);
        $inSingle = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $values[$i];

            if ($ch === "'") {
                if ($inSingle && $i + 1 < $length && $values[$i + 1] === "'") {
                    $output .= "''";
                    $i++;

                    continue;
                }

                $inSingle = ! $inSingle;
                $output .= $ch;

                continue;
            }

            if ($inSingle && $ch === '\\') {
                $output .= '\\\\';

                continue;
            }

            $output .= $ch;
        }

        return $output;
    }

    protected function bumpStat(string $table, string $key): void
    {
        $index = null;
        foreach ($this->tableStats as $i => $stat) {
            if ($stat['table'] === $table) {
                $index = $i;
                break;
            }
        }

        if ($index === null) {
            $this->tableStats[] = ['table' => $table, 'inserts' => 0, 'columns' => 0];
            $index = array_key_last($this->tableStats);
        }

        $this->tableStats[$index][$key] = ($this->tableStats[$index][$key] ?? 0) + 1;
    }

    protected function warn(string $table, string $message): void
    {
        $this->warnings[] = ($table !== '' ? "[{$table}] " : '').$message;
    }

    protected function identifierPattern(): string
    {
        return '(?:"(?:[^"]|"")*"|`[^`]*`|\[[^\]]*\]|[A-Za-z0-9_$]+)';
    }

    protected function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    protected function unquoteIdentifier(string $identifier): string
    {
        $identifier = trim($identifier);

        if (str_starts_with($identifier, '"') && str_ends_with($identifier, '"') && strlen($identifier) >= 2) {
            return str_replace('""', '"', substr($identifier, 1, -1));
        }
        if (str_starts_with($identifier, '`') && str_ends_with($identifier, '`') && strlen($identifier) >= 2) {
            return str_replace('``', '`', substr($identifier, 1, -1));
        }
        if (str_starts_with($identifier, '[') && str_ends_with($identifier, ']')) {
            return substr($identifier, 1, -1);
        }

        return $identifier;
    }

    /**
     * Pecah daftar pada level teratas (menghormati tanda kutip dan tanda kurung).
     *
     * @return array<int, string>
     */
    protected function splitTopLevel(string $input, string $delimiter): array
    {
        $parts = [];
        $buffer = '';
        $depth = 0;
        $length = strlen($input);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $input[$i];

            if ($inSingle) {
                if ($ch === "'" && $i + 1 < $length && $input[$i + 1] === "'") {
                    $buffer .= "''";
                    $i++;

                    continue;
                }
                if ($ch === "'") {
                    $inSingle = false;
                }
                $buffer .= $ch;

                continue;
            }

            if ($inDouble) {
                if ($ch === '"' && $i + 1 < $length && $input[$i + 1] === '"') {
                    $buffer .= '""';
                    $i++;

                    continue;
                }
                if ($ch === '"') {
                    $inDouble = false;
                }
                $buffer .= $ch;

                continue;
            }

            if ($inBacktick) {
                if ($ch === '`') {
                    $inBacktick = false;
                }
                $buffer .= $ch;

                continue;
            }

            $isDelimiter = $depth === 0 && $ch === $delimiter;

            if ($isDelimiter) {
                $parts[] = $buffer;
                $buffer = '';

                continue;
            }

            if ($ch === "'") {
                $inSingle = true;
            } elseif ($ch === '"') {
                $inDouble = true;
            } elseif ($ch === '`') {
                $inBacktick = true;
            } elseif ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth = max(0, $depth - 1);
            }

            $buffer .= $ch;
        }

        if (trim($buffer) !== '' || $parts !== []) {
            $parts[] = $buffer;
        }

        return $parts;
    }

    /**
     * Pecah dump SQL menjadi pernyataan tanpa merusak isi tanda kutip/komentar.
     *
     * @return array<int, string>
     */
    protected function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $inSingle = false;
        $inDouble = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if (! $inSingle && ! $inDouble && $ch === '-' && $next === '-') {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if (! $inSingle && ! $inDouble && $ch === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $length : $end + 1;

                continue;
            }

            if ($ch === "'" && ! $inDouble) {
                if ($inSingle && $next === "'") {
                    $buffer .= "''";
                    $i++;

                    continue;
                }

                $inSingle = ! $inSingle;
            } elseif ($ch === '"' && ! $inSingle) {
                if ($inDouble && $next === '"') {
                    $buffer .= '""';
                    $i++;

                    continue;
                }

                $inDouble = ! $inDouble;
            }

            if ($ch === ';' && ! $inSingle && ! $inDouble) {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';

                continue;
            }

            $buffer .= $ch;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return $statements;
    }

    protected function shorten(string $statement): string
    {
        $single = preg_replace('/\s+/', ' ', $statement) ?? $statement;

        return strlen($single) > 120 ? substr($single, 0, 117).'...' : $single;
    }
}

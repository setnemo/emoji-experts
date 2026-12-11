<?php

namespace EmojiExperts\Database;

use PDO;
use RuntimeException;

class Migrator
{
    /** @var PDO */
    private $pdo;

    /** @var string */
    private $migrationsPath;

    /** @var string */
    private $projectPath;

    public function __construct(PDO $pdo, string $migrationsPath, string $projectPath)
    {
        $this->pdo = $pdo;
        $this->migrationsPath = rtrim($migrationsPath, '/');
        $this->projectPath = rtrim($projectPath, '/');
    }

    public function ensureMigrationsTable(): void
    {
        $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT UNSIGNED NOT NULL,
    `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_migrations_migration` (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;
        $this->pdo->exec($sql);
    }

    /**
     * @return string[] Executed migration filenames
     */
    public function migrate(): array
    {
        $this->ensureMigrationsTable();

        $applied = $this->getAppliedMap();
        $files = $this->getMigrationFiles();
        $pending = array_values(array_filter($files, static function (string $file) use ($applied): bool {
            return !isset($applied[$file]);
        }));

        if ($pending === []) {
            return [];
        }

        $batch = $this->getLastBatchNumber() + 1;
        $executed = [];

        foreach ($pending as $file) {
            $this->runUp($file);
            $stmt = $this->pdo->prepare(
                'INSERT INTO `migrations` (`migration`, `batch`) VALUES (:migration, :batch)'
            );
            $stmt->execute([
                ':migration' => $file,
                ':batch' => $batch,
            ]);
            $executed[] = $file;
        }

        return $executed;
    }

    /**
     * @return string[] Rolled-back migration filenames
     */
    public function rollback(int $steps = 1, bool $all = false): array
    {
        $this->ensureMigrationsTable();

        if ($all) {
            $stmt = $this->pdo->query(
                'SELECT `id`, `migration`, `batch` FROM `migrations` ORDER BY `batch` DESC, `id` DESC'
            );
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            if ($steps < 1) {
                return [];
            }
            $lastBatch = $this->getLastBatchNumber();
            if ($lastBatch === 0) {
                return [];
            }
            $minBatch = max(1, $lastBatch - $steps + 1);
            $stmt = $this->pdo->prepare(
                'SELECT `id`, `migration`, `batch` FROM `migrations` WHERE `batch` >= :minBatch ORDER BY `batch` DESC, `id` DESC'
            );
            $stmt->execute([':minBatch' => $minBatch]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $rolledBack = [];
        $deleteStmt = $this->pdo->prepare('DELETE FROM `migrations` WHERE `id` = :id');

        foreach ($rows as $row) {
            $file = $row['migration'];
            $this->runDown($file);
            $deleteStmt->execute([':id' => $row['id']]);
            $rolledBack[] = $file;
        }

        return $rolledBack;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function status(): array
    {
        $this->ensureMigrationsTable();

        $applied = $this->getAppliedMap();
        $files = $this->getMigrationFiles();
        $allNames = array_values(array_unique(array_merge($files, array_keys($applied))));
        sort($allNames);

        $result = [];
        foreach ($allNames as $name) {
            if (isset($applied[$name])) {
                $result[] = [
                    'migration' => $name,
                    'status' => 'applied',
                    'batch' => (int) $applied[$name]['batch'],
                    'executed_at' => $applied[$name]['executed_at'],
                ];
            } else {
                $result[] = [
                    'migration' => $name,
                    'status' => 'pending',
                    'batch' => null,
                    'executed_at' => null,
                ];
            }
        }

        return $result;
    }

    public function seed(string $lang = 'all', ?string $customFile = null): int
    {
        $seederPath = $this->projectPath . '/database/seeders/EmojiSeeder.php';
        if (!is_file($seederPath)) {
            throw new RuntimeException("Seeder not found: {$seederPath}");
        }

        $seeder = require $seederPath;
        if (!is_callable($seeder)) {
            throw new RuntimeException("Seeder {$seederPath} must return a callable.");
        }

        return (int) $seeder($this->pdo, $this->projectPath, $lang, $customFile);
    }

    public function executeSql(string $sql): void
    {
        $statements = self::splitSqlStatements($sql);
        foreach ($statements as $statement) {
            $this->pdo->exec($statement);
        }
    }

    /**
     * Split SQL script into individual statements, respecting quotes and comments.
     *
     * @return string[]
     */
    public static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $hasExecutable = false;
        $length = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;
        $inConditionalComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = ($i + 1 < $length) ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                    $buffer .= $char;
                }
                continue;
            }

            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    if ($inConditionalComment) {
                        $buffer .= '*/';
                    }
                    $inBlockComment = false;
                    $inConditionalComment = false;
                    $i++;
                    continue;
                }
                if ($inConditionalComment) {
                    $buffer .= $char;
                }
                continue;
            }

            if ($inSingle) {
                $buffer .= $char;
                if ($char === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                    continue;
                }
                if ($char === "'") {
                    if ($next === "'") {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inSingle = false;
                    }
                }
                continue;
            }

            if ($inDouble) {
                $buffer .= $char;
                if ($char === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                    continue;
                }
                if ($char === '"') {
                    if ($next === '"') {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inDouble = false;
                    }
                }
                continue;
            }

            if ($inBacktick) {
                $buffer .= $char;
                if ($char === '`') {
                    if ($next === '`') {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inBacktick = false;
                    }
                }
                continue;
            }

            if ($char === '#') {
                $inLineComment = true;
                continue;
            }

            if ($char === '-' && $next === '-') {
                $third = ($i + 2 < $length) ? $sql[$i + 2] : '';
                if ($third === ' ' || $third === "\t" || $third === "\r" || $third === "\n" || $third === '') {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
            }

            if ($char === '/' && $next === '*') {
                $third = ($i + 2 < $length) ? $sql[$i + 2] : '';
                $inBlockComment = true;
                $inConditionalComment = ($third === '!');
                if ($inConditionalComment) {
                    $buffer .= '/*!';
                    $hasExecutable = true;
                    $i += 2;
                } else {
                    $i++;
                }
                continue;
            }

            if ($char === "'") {
                $inSingle = true;
                $hasExecutable = true;
                $buffer .= $char;
                continue;
            }

            if ($char === '"') {
                $inDouble = true;
                $hasExecutable = true;
                $buffer .= $char;
                continue;
            }

            if ($char === '`') {
                $inBacktick = true;
                $hasExecutable = true;
                $buffer .= $char;
                continue;
            }

            if ($char === ';') {
                $trimmed = trim($buffer);
                if ($hasExecutable && $trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                $hasExecutable = false;
                continue;
            }

            if (!ctype_space($char)) {
                $hasExecutable = true;
            }
            $buffer .= $char;
        }

        $trimmed = trim($buffer);
        if ($hasExecutable && $trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }

    /**
     * @return string[]
     */
    private function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }

        $entries = scandir($this->migrationsPath);
        if ($entries === false) {
            return [];
        }

        $files = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $fullPath = $this->migrationsPath . '/' . $entry;
            if (!is_file($fullPath)) {
                continue;
            }
            $ext = pathinfo($entry, PATHINFO_EXTENSION);
            if ($ext === 'sql' || $ext === 'php') {
                $files[] = $entry;
            }
        }

        sort($files, SORT_STRING);
        return $files;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getAppliedMap(): array
    {
        $stmt = $this->pdo->query(
            'SELECT `id`, `migration`, `batch`, `executed_at` FROM `migrations` ORDER BY `id` ASC'
        );
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[$row['migration']] = $row;
        }
        return $map;
    }

    private function getLastBatchNumber(): int
    {
        $stmt = $this->pdo->query('SELECT COALESCE(MAX(`batch`), 0) FROM `migrations`');
        return (int) $stmt->fetchColumn();
    }

    private function runUp(string $file): void
    {
        $path = $this->migrationsPath . '/' . $file;
        if (!is_file($path)) {
            throw new RuntimeException("Migration file not found: {$path}");
        }

        $ext = pathinfo($file, PATHINFO_EXTENSION);
        if ($ext === 'sql') {
            $sql = file_get_contents($path);
            if ($sql === false) {
                throw new RuntimeException("Failed to read {$path}");
            }
            $this->executeSql($sql);
            return;
        }

        $migration = require $path;
        if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
            throw new RuntimeException("Migration {$file} must return an array with a callable 'up' key.");
        }

        $migration['up']($this->pdo, function (string $sql): void {
            $this->executeSql($sql);
        });
    }

    private function runDown(string $file): void
    {
        $ext = pathinfo($file, PATHINFO_EXTENSION);
        if ($ext === 'sql') {
            $downPath = $this->migrationsPath . '/down/' . $file;
            if (!is_file($downPath)) {
                throw new RuntimeException("Rollback SQL file not found: {$downPath}");
            }
            $sql = file_get_contents($downPath);
            if ($sql === false) {
                throw new RuntimeException("Failed to read {$downPath}");
            }
            $this->executeSql($sql);
            return;
        }

        $path = $this->migrationsPath . '/' . $file;
        if (!is_file($path)) {
            throw new RuntimeException("Migration file not found: {$path}");
        }

        $migration = require $path;
        if (!is_array($migration) || !isset($migration['down']) || !is_callable($migration['down'])) {
            throw new RuntimeException("Migration {$file} must return an array with a callable 'down' key.");
        }

        $migration['down']($this->pdo, function (string $sql): void {
            $this->executeSql($sql);
        });
    }
}

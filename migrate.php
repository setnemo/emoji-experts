<?php

use Dotenv\Dotenv;
use EmojiExperts\Core\Connection;
use EmojiExperts\Database\Migrator;

$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoloadPath)) {
    fwrite(STDERR, "vendor/autoload.php not found. Run 'composer install' first.\n");
    exit(1);
}

require $autoloadPath;

if (is_file(__DIR__ . '/.env')) {
    Dotenv::createImmutable(__DIR__)->load();
}

$args = array_slice($argv, 1);
$command = 'up';
$seedAfter = false;
$steps = 1;
$all = false;

foreach ($args as $arg) {
    if ($arg === '--seed') {
        $seedAfter = true;
    } elseif ($arg === '--all') {
        $all = true;
    } elseif (strpos($arg, '--steps=') === 0) {
        $steps = max(1, (int) substr($arg, 8));
    } elseif ($arg === '--help' || $arg === '-h') {
        echo <<<'TEXT'
Usage:
  php migrate.php [up] [--seed]             Run pending migrations (optionally seed emoji data)
  php migrate.php rollback [--steps=N|--all] Rollback the last migration batch (or N batches / all)
  php migrate.php status                    Show applied and pending migrations
  php migrate.php seed                      Seed emoji_fix table from emoji.json

TEXT;
        exit(0);
    } elseif (substr($arg, 0, 1) !== '-') {
        $command = $arg;
    }
}

try {
    $pdo = Connection::getInstance();
    $migrator = new Migrator($pdo, __DIR__ . '/database/migrations', __DIR__);

    switch ($command) {
        case 'up':
        case 'migrate':
            $executed = $migrator->migrate();
            if ($executed === []) {
                echo "Nothing to migrate.\n";
            } else {
                foreach ($executed as $migration) {
                    echo "Migrated: {$migration}\n";
                }
            }
            if ($seedAfter) {
                $count = $migrator->seed();
                echo "Seeded emoji_fix: {$count} records processed.\n";
            }
            break;

        case 'rollback':
        case 'down':
            $rolledBack = $migrator->rollback($steps, $all);
            if ($rolledBack === []) {
                echo "Nothing to rollback.\n";
            } else {
                foreach ($rolledBack as $migration) {
                    echo "Rolled back: {$migration}\n";
                }
            }
            break;

        case 'status':
            $rows = $migrator->status();
            if ($rows === []) {
                echo "No migrations found.\n";
            } else {
                foreach ($rows as $row) {
                    $batch = $row['batch'] !== null ? "batch {$row['batch']}" : '-';
                    $time = $row['executed_at'] ?? '-';
                    echo sprintf("%-42s %-10s %-10s %s\n", $row['migration'], $row['status'], $batch, $time);
                }
            }
            break;

        case 'seed':
            $count = $migrator->seed();
            echo "Seeded emoji_fix: {$count} records processed.\n";
            break;

        default:
            fwrite(STDERR, "Unknown command '{$command}'. Run 'php migrate.php --help' for usage.\n");
            exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Migration error: {$e->getMessage()}\n");
    exit(1);
}

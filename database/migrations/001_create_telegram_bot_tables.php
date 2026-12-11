<?php

return [
    'up' => function (PDO $pdo, callable $executeSql): void {
        $structurePath = dirname(__DIR__, 2) . '/vendor/longman/telegram-bot/structure.sql';
        if (!is_file($structurePath)) {
            throw new RuntimeException(
                "Missing {$structurePath}. Run 'composer install' before running migrations."
            );
        }

        $sql = file_get_contents($structurePath);
        if ($sql === false) {
            throw new RuntimeException("Failed to read {$structurePath}.");
        }

        $executeSql($sql);
    },

    'down' => function (PDO $pdo): void {
        $structurePath = dirname(__DIR__, 2) . '/vendor/longman/telegram-bot/structure.sql';
        if (!is_file($structurePath)) {
            throw new RuntimeException(
                "Missing {$structurePath}. Run 'composer install' before rolling back this migration."
            );
        }

        $sql = file_get_contents($structurePath);
        if ($sql === false) {
            throw new RuntimeException("Failed to read {$structurePath}.");
        }

        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-zA-Z0-9_]+)`?/i', $sql, $matches);
        $tables = array_reverse(array_unique($matches[1] ?? []));

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $table) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    },
];

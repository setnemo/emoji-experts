<?php

return function (PDO $pdo, string $projectPath, string $lang = 'all', ?string $customFile = null): int {
    $sources = [
        'en' => $projectPath . '/emoji.json',
        'uk' => $projectPath . '/emoji_uk.json',
    ];

    if ($lang === 'all') {
        $targets = $sources;
    } elseif (isset($sources[$lang])) {
        $filePath = $customFile !== null
            ? ((substr($customFile, 0, 1) === '/') ? $customFile : $projectPath . '/' . ltrim($customFile, '/'))
            : $sources[$lang];
        $targets = [$lang => $filePath];
    } else {
        throw new InvalidArgumentException("Unsupported language '{$lang}'. Expected 'all', 'en', or 'uk'.");
    }

    $sql = <<<'SQL'
INSERT INTO `emoji_fix` (`lang`, `emoji`, `codes`, `name`, `category`, `subcategory`)
VALUES (:lang, :emoji, :codes, :name, :category, :subcategory)
ON DUPLICATE KEY UPDATE
    `emoji` = VALUES(`emoji`),
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `subcategory` = VALUES(`subcategory`)
SQL;

    $stmt = $pdo->prepare($sql);
    $existingStmt = $pdo->prepare('SELECT `codes` FROM `emoji_fix` WHERE `lang` = :lang');
    $totalCount = 0;

    $pdo->beginTransaction();
    try {
        foreach ($targets as $targetLang => $jsonPath) {
            if (!is_file($jsonPath)) {
                throw new RuntimeException("Missing {$jsonPath}.");
            }

            $raw = file_get_contents($jsonPath);
            if ($raw === false) {
                throw new RuntimeException("Failed to read {$jsonPath}.");
            }

            $items = json_decode($raw, true);
            if (!is_array($items)) {
                throw new RuntimeException("Invalid JSON in {$jsonPath}.");
            }

            $activeCodes = [];
            foreach ($items as $item) {
                $cat = explode('(', $item['category'] ?? '');
                $category = trim($cat[0] ?? '');
                $subcategory = isset($cat[1]) ? trim(explode(')', $cat[1])[0]) : '';

                $stmt->execute([
                    ':lang' => $targetLang,
                    ':emoji' => $item['char'],
                    ':codes' => $item['codes'],
                    ':name' => $item['name'],
                    ':category' => $category,
                    ':subcategory' => $subcategory,
                ]);
                $activeCodes[$item['codes']] = true;
                ++$totalCount;
            }

            $existingStmt->execute([':lang' => $targetLang]);
            $existingCodes = $existingStmt->fetchAll(PDO::FETCH_COLUMN);
            $staleCodes = array_values(array_diff($existingCodes, array_keys($activeCodes)));

            if ($staleCodes !== []) {
                foreach (array_chunk($staleCodes, 500) as $chunk) {
                    $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
                    $deleteStmt = $pdo->prepare(
                        "DELETE FROM `emoji_fix` WHERE `lang` = ? AND `codes` IN ({$placeholders})"
                    );
                    $deleteStmt->execute(array_merge([$targetLang], $chunk));
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $totalCount;
};

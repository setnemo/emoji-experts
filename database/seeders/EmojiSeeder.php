<?php

return function (PDO $pdo, string $projectPath): int {
    $jsonPath = $projectPath . '/emoji.json';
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

    $sql = <<<'SQL'
INSERT INTO `emoji_fix` (`emoji`, `codes`, `name`, `category`, `subcategory`)
VALUES (:emoji, :codes, :name, :category, :subcategory)
ON DUPLICATE KEY UPDATE
    `emoji` = VALUES(`emoji`),
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `subcategory` = VALUES(`subcategory`)
SQL;

    $stmt = $pdo->prepare($sql);
    $count = 0;

    $pdo->beginTransaction();
    try {
        foreach ($items as $item) {
            $cat = explode('(', $item['category'] ?? '');
            $category = trim($cat[0] ?? '');
            $subcategory = isset($cat[1]) ? trim(explode(')', $cat[1])[0]) : '';

            $stmt->execute([
                ':emoji' => $item['char'],
                ':codes' => $item['codes'],
                ':name' => $item['name'],
                ':category' => $category,
                ':subcategory' => $subcategory,
            ]);
            ++$count;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return $count;
};

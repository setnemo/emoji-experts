CREATE TABLE IF NOT EXISTS `emoji_fix` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `emoji` VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    `codes` VARCHAR(128) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `subcategory` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_emoji_fix_codes` (`codes`),
    KEY `idx_emoji_fix_category_subcategory` (`category`, `subcategory`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

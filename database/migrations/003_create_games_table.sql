CREATE TABLE IF NOT EXISTS `games` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `game_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `user_id` BIGINT NOT NULL,
    `mode` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = yes/no, 1 = riddle',
    `score` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0 = game over, 1 = in progress',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_games_user_id_score` (`user_id`, `score`),
    KEY `idx_games_game_id_created_at` (`game_id`, `created_at`),
    CONSTRAINT `fk_games_user_id` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `games`
    ADD COLUMN `lang` VARCHAR(8) NOT NULL DEFAULT 'en' AFTER `user_id`,
    DROP INDEX `idx_games_user_id_score`,
    ADD KEY `idx_games_lang_user_id_score` (`lang`, `user_id`, `score`);

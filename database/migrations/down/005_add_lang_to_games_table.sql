ALTER TABLE `games`
    DROP INDEX `idx_games_lang_user_id_score`,
    DROP COLUMN `lang`,
    ADD KEY `idx_games_user_id_score` (`user_id`, `score`);

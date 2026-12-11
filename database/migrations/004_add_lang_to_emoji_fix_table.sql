ALTER TABLE `emoji_fix`
    ADD COLUMN `lang` VARCHAR(8) NOT NULL DEFAULT 'en' AFTER `id`,
    DROP INDEX `uniq_emoji_fix_codes`,
    DROP INDEX `idx_emoji_fix_category_subcategory`,
    ADD UNIQUE KEY `uniq_emoji_fix_codes_lang` (`codes`, `lang`),
    ADD KEY `idx_emoji_fix_lang_category_subcategory` (`lang`, `category`, `subcategory`);

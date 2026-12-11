DELETE FROM `emoji_fix` WHERE `lang` <> 'en';

ALTER TABLE `emoji_fix`
    DROP INDEX `uniq_emoji_fix_codes_lang`,
    DROP INDEX `idx_emoji_fix_lang_category_subcategory`,
    DROP COLUMN `lang`,
    ADD UNIQUE KEY `uniq_emoji_fix_codes` (`codes`),
    ADD KEY `idx_emoji_fix_category_subcategory` (`category`, `subcategory`);

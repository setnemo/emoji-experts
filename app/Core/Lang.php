<?php

namespace EmojiExperts\Core;

class Lang
{
    public const EN = 'en';
    public const UK = 'uk';

    public const SUPPORTED = [self::UK, self::EN];

    public const BTN_LANG_UK = '🇺🇦 Українська';
    public const BTN_LANG_EN = '🇬🇧 English';

    private const TEXTS = [
        self::EN => [
            'lang_label' => '🇬🇧 English (EN)',
            'lang_tag' => 'EN',
            'btn_main' => 'Main',
            'btn_board' => 'Top results',
            'btn_riddle' => 'Riddle',
            'btn_stop' => 'Stop',
            'btn_yes' => 'Yes',
            'btn_no' => 'No',
            'btn_dont_know' => "Don't know",
            'start_welcome' => "Hi✋ Language: <b>🇬🇧 English</b>\nPress <b>Riddle</b> button to start↘️",
            'lang_updated' => "✅ Language saved: <b>🇬🇧 English</b>\nPress <b>Riddle</b> button to start↘️",
            'question_prompt' => 'Does this emoji mean <code>%s</code>?',
            'answer_correct' => "✅ Awesome! You guessed!✅\nYour score: %d",
            'answer_skip' => "That was <code>%s</code>\nYour score: %d",
            'answer_wrong' => "❌ Incorrect!❌\nYour score: %d",
            'true_word' => 'true',
            'false_word' => 'not true',
            'game_over' => "⛔️GAME OVER⛔️\n⛔️SCORE: %d⛔️",
            'game_not_found' => 'Sorry, game not found in cache. Press <code>Riddle</code> button to start new game↘',
            'game_stopped' => "✅ Awesome! Game stopped!\nYour score: %d\nPress <b>Riddle</b> button to start new game↘",
            'board_title' => '🏆 <b>Top results</b>',
            'board_empty' => 'No results yet. Press <b>Riddle</b> to play!',
            'board_no_lang_results' => 'No results yet',
            'board_answers' => 'correct answers',
        ],
        self::UK => [
            'lang_label' => '🇺🇦 Українська (UK)',
            'lang_tag' => 'UK',
            'btn_main' => 'Головне меню',
            'btn_board' => 'Топ результатів',
            'btn_riddle' => 'Грати',
            'btn_stop' => 'Стоп',
            'btn_yes' => 'Так',
            'btn_no' => 'Ні',
            'btn_dont_know' => 'Не знаю',
            'start_welcome' => "Привіт✋ Мова: <b>🇺🇦 Українська</b>\nНатисни кнопку <b>Грати</b>, щоб почати↘️",
            'lang_updated' => "✅ Мову збережено: <b>🇺🇦 Українська</b>\nНатисни кнопку <b>Грати</b>, щоб почати↘️",
            'question_prompt' => 'Чи означає це емодзі <code>%s</code>?',
            'answer_correct' => "✅ Чудово! Ти вгадав!✅\nТвій рахунок: %d",
            'answer_skip' => "Правильна відповідь: <code>%s</code>\nТвій рахунок: %d",
            'answer_wrong' => "❌ Неправильно!❌\nТвій рахунок: %d",
            'true_word' => 'так',
            'false_word' => 'ні',
            'game_over' => "⛔️ГРУ ЗАКІНЧЕНО⛔️\n⛔️РАХУНОК: %d⛔️",
            'game_not_found' => 'Гру не знайдено в кеші. Натисни кнопку <code>Грати</code>, щоб почати нову гру↘',
            'game_stopped' => "✅ Гру зупинено!\nТвій рахунок: %d\nНатисни кнопку <b>Грати</b>, щоб почати нову гру↘",
            'board_title' => '🏆 <b>Топ результатів</b>',
            'board_empty' => 'Результатів поки що немає. Натисни <b>Грати</b>, щоб почати!',
            'board_no_lang_results' => 'Поки немає результатів',
            'board_answers' => 'правильних відповідей',
        ],
    ];

    public static function normalize(?string $lang): string
    {
        return ($lang === self::UK) ? self::UK : self::EN;
    }

    public static function get(string $lang, string $key): string
    {
        $lang = self::normalize($lang);
        return self::TEXTS[$lang][$key] ?? self::TEXTS[self::EN][$key] ?? $key;
    }

    /**
     * Resolve user message text to a canonical action or language selection.
     */
    public static function resolveAction(string $text): ?string
    {
        switch ($text) {
            case self::BTN_LANG_UK:
                return 'lang_uk';
            case self::BTN_LANG_EN:
                return 'lang_en';
            case 'Main':
            case 'Головне меню':
                return 'main';
            case 'Top results':
            case 'Топ результатів':
                return 'board';
            case 'Riddle':
            case 'Грати':
                return 'riddle';
            case 'Stop':
            case 'Стоп':
                return 'stop';
            case 'Yes':
            case 'Так':
                return 'yes';
            case 'No':
            case 'Ні':
                return 'no';
            case "Don't know":
            case 'Не знаю':
                return 'dont_know';
            default:
                return null;
        }
    }

    /**
     * @return array<int, string[]>
     */
    public static function mainMenuKeyboardRows(string $lang): array
    {
        $lang = self::normalize($lang);
        return [
            [self::get($lang, 'btn_board'), self::get($lang, 'btn_riddle')],
            [self::BTN_LANG_UK, self::BTN_LANG_EN],
        ];
    }

    /**
     * @return array<int, string[]>
     */
    public static function postGameKeyboardRows(string $lang): array
    {
        $lang = self::normalize($lang);
        return [
            [self::get($lang, 'btn_board'), self::get($lang, 'btn_main'), self::get($lang, 'btn_riddle')],
        ];
    }

    /**
     * @return array<int, string[]>
     */
    public static function gameKeyboardRows(string $lang, bool $randomizeYesNo = false): array
    {
        $lang = self::normalize($lang);
        $top = [self::get($lang, 'btn_board'), self::get($lang, 'btn_stop')];
        $yes = self::get($lang, 'btn_yes');
        $no = self::get($lang, 'btn_no');
        $dontKnow = self::get($lang, 'btn_dont_know');

        $answers = ($randomizeYesNo && mt_rand(0, 9) < 5)
            ? [$yes, $dontKnow, $no]
            : [$no, $dontKnow, $yes];

        return [$top, $answers];
    }
}

<?php

namespace Longman\TelegramBot\Commands\SystemCommands;

use EmojiExperts\Core\App;
use EmojiExperts\Core\DbRepository;
use EmojiExperts\Core\Lang;
use EmojiExperts\Traits\Cacheable;
use Longman\TelegramBot\Commands\SystemCommand;
use Longman\TelegramBot\Entities\Keyboard;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Exception\TelegramException;
use Longman\TelegramBot\Request;

/**
 * Board command
 */
class BoardCommand extends SystemCommand
{
    use Cacheable;
    /**
     * @var string
     */
    protected $name = 'board';
    /**
     * @var string
     */
    protected $description = 'Board command';
    /**
     * @var string
     */
    protected $usage = '/board';
    /**
     * @var string
     */
    protected $version = '1.2.0';
    /**
     * @var bool
     */
    protected $private_only = true;

    /**
     * Command execute method
     *
     * @return ServerResponse
     * @throws TelegramException
     */
    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        $chat_id = $message->getChat()->getId();
        $userId = $message->getFrom()->getId();

        /** @var DbRepository $repo */
        $repo = App::get('repo');
        $userLang = $repo->getUserLang($userId);
        $groupedLeaders = $repo->getLeadersGroupedByLang(20);

        $text = self::formatLeadersBoard($groupedLeaders, $userLang);

        $true = json_decode($this->cache()->get("game_yes_no_{$userId}"), true);
        if ($true !== null) {
            $activeLang = Lang::normalize($true['lang'] ?? $userLang);
            $keyboard = new Keyboard(...Lang::gameKeyboardRows($activeLang, false));
        } else {
            $keyboard = new Keyboard(...Lang::postGameKeyboardRows($userLang));
        }

        $keyboard->setResizeKeyboard(true);
        $data = [
            'chat_id' => $chat_id,
            'text' => $text,
            'parse_mode' => 'html',
            'disable_web_page_preview' => true,
            'reply_markup' => $keyboard,
        ];
        return Request::sendMessage($data);
    }

    /**
     * Format leaderboard grouped by game language.
     *
     * @param array<string, array<int, array<string, mixed>>> $groupedLeaders
     */
    public static function formatLeadersBoard(array $groupedLeaders, string $userLang): string
    {
        $hasAny = false;
        foreach ($groupedLeaders as $players) {
            if ($players !== []) {
                $hasAny = true;
                break;
            }
        }

        if (!$hasAny) {
            return Lang::get($userLang, 'board_empty');
        }

        $lines = [Lang::get($userLang, 'board_title')];
        $answersLabel = Lang::get($userLang, 'board_answers');

        foreach ($groupedLeaders as $lang => $players) {
            $langLabel = Lang::get($lang, 'lang_label');
            $langTag = Lang::get($lang, 'lang_tag');
            $lines[] = '';
            $lines[] = "<b>{$langLabel}:</b>";

            if ($players === []) {
                $lines[] = Lang::get($userLang, 'board_no_lang_results');
                continue;
            }

            foreach ($players as $index => $player) {
                $rawName = !empty($player['username'])
                    ? '@' . $player['username']
                    : trim(($player['first_name'] ?? '') . ' ' . ($player['last_name'] ?? ''));
                $playerName = htmlspecialchars($rawName !== '' ? $rawName : 'Player', ENT_QUOTES, 'UTF-8');
                $score = (int) ($player['score'] ?? 0);
                $place = $index + 1;
                $lines[] = "{$place}. {$playerName} — {$score} {$answersLabel} [{$langTag}]";
            }
        }

        return implode("\n", $lines);
    }
}

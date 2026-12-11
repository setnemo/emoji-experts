<?php

namespace Longman\TelegramBot\Commands\SystemCommands;

use EmojiExperts\Core\App;
use EmojiExperts\Core\DbRepository;
use EmojiExperts\Core\Lang;
use EmojiExperts\Game\YesNoGame;
use EmojiExperts\Traits\Cacheable;
use Longman\TelegramBot\Commands\SystemCommand;
use Longman\TelegramBot\Entities\Keyboard;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Exception\TelegramException;
use Longman\TelegramBot\Request;

/**
 * YesNo answer command
 */
class YesNoAnswerCommand extends SystemCommand
{
    use Cacheable;
    /**
     * @var string
     */
    protected $name = 'yesnoanswer';
    /**
     * @var string
     */
    protected $description = 'YesNo Answer command';
    /**
     * @var string
     */
    protected $usage = '/yesnoanswer';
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

        $true = json_decode($this->cache()->get("game_yes_no_{$userId}"), true);
        $lang = Lang::normalize($true['lang'] ?? $repo->getUserLang($userId));

        if ($true !== null) {
            $gameId = (int) $true['gameId'];
            $game = $repo->getGameById($gameId);

            $action = Lang::resolveAction(trim($message->getText()));
            $normalizedInput = ($action === 'yes') ? 'Yes' : (($action === 'no') ? 'No' : null);
            $score = intval($game['score'] ?? 0);

            if ($normalizedInput !== null && $true['true'] === $normalizedInput) {
                ++$score;
                $text = sprintf(Lang::get($lang, 'answer_correct'), $score);
                $repo->updateGame($userId, $gameId, $score, DbRepository::YES_NO_GAME_MODE, $lang);
            } elseif ($action === 'dont_know') {
                $thatWas = $true['true'] === 'Yes'
                    ? Lang::get($lang, 'true_word')
                    : Lang::get($lang, 'false_word');
                $text = sprintf(Lang::get($lang, 'answer_skip'), $thatWas, $score);
            } else {
                $this->cache()->incr("game_yes_no_errors_{$userId}");
                $text = sprintf(Lang::get($lang, 'answer_wrong'), $score);
            }

            $errors = (int) $this->cache()->get("game_yes_no_errors_{$userId}");
            if ($errors >= 3) {
                $this->clearCache($userId);
                $text = sprintf(Lang::get($lang, 'game_over'), $score);
                $keyboard = new Keyboard(...Lang::postGameKeyboardRows($lang));
            } else {
                $em = (new YesNoGame($userId, $gameId, $lang))->getEmojiForYesNo($userId, $gameId, $lang);

                $emoji = trim($em['emoji']);
                $name = htmlspecialchars($em['name'], ENT_QUOTES, 'UTF-8');
                $prompt = sprintf(Lang::get($lang, 'question_prompt'), $name);
                $text .= "\n\n{$emoji}{$emoji}{$emoji}\n\n{$prompt}";
                $keyboard = new Keyboard(...Lang::gameKeyboardRows($lang, true));
            }
        } else {
            $this->clearCache($userId);
            $text = Lang::get($lang, 'game_not_found');
            $keyboard = new Keyboard(...Lang::postGameKeyboardRows($lang));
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
     * @param int $userId
     * @throws \Exception
     */
    private function clearCache(int $userId): void
    {
        $this->cache()->del(["game_yes_no_errors_{$userId}"]);
        $this->cache()->del(["game_yes_no_{$userId}"]);
    }
}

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
 * Stop game command
 */
class StopCommand extends SystemCommand
{
    use Cacheable;
    /**
     * @var string
     */
    protected $name = 'stopgame';
    /**
     * @var string
     */
    protected $description = 'Stop game command';
    /**
     * @var string
     */
    protected $usage = '/stopgame';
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
        $score = 0;

        if ($true !== null) {
            $gameId = (int) $true['gameId'];
            $game = $repo->getGameById($gameId);

            $score = intval($game['score'] ?? 0);
            $this->cache()->del(["game_yes_no_errors_{$userId}"]);
            $this->cache()->del(["game_yes_no_{$userId}"]);
        }

        $text = sprintf(Lang::get($lang, 'game_stopped'), $score);
        $keyboard = new Keyboard(...Lang::postGameKeyboardRows($lang));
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
}

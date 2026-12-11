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
 * Riddle (Yes/No) start command
 */
class RiddleCommand extends SystemCommand
{
    use Cacheable;
    /**
     * @var string
     */
    protected $name = 'yesno';
    /**
     * @var string
     */
    protected $description = 'YesNo command';
    /**
     * @var string
     */
    protected $usage = '/yesno';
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
        $lang = $repo->getUserLang($userId);

        $game = $repo->startNewGame($userId, DbRepository::YES_NO_GAME_MODE, $lang);
        $gameId = (int) $game['id'];
        $em = (new YesNoGame($userId, $gameId, $lang))->getEmojiForYesNo($userId, $gameId, $lang);
        $this->cache()->set("game_yes_no_errors_{$userId}", 0, 'EX', 300);
        $emoji = trim($em['emoji']);
        $name = htmlspecialchars($em['name'], ENT_QUOTES, 'UTF-8');
        $prompt = sprintf(Lang::get($lang, 'question_prompt'), $name);
        $text = "{$emoji}{$emoji}{$emoji}\n\n{$prompt}";

        $keyboard = new Keyboard(...Lang::gameKeyboardRows($lang, false));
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

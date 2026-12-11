<?php

namespace Longman\TelegramBot\Commands\SystemCommands;

use EmojiExperts\Core\App;
use EmojiExperts\Core\DbRepository;
use EmojiExperts\Core\Lang;
use EmojiExperts\Traits\Cacheable;
use Longman\TelegramBot\Commands\SystemCommand;
use Longman\TelegramBot\Conversation;
use Longman\TelegramBot\Entities\Keyboard;
use Longman\TelegramBot\Entities\ServerResponse;
use Longman\TelegramBot\Request;

class GenericmessageCommand extends SystemCommand
{
    use Cacheable;

    protected $name = 'genericmessage';
    protected $description = 'Handle generic message';
    protected $version = '1.1.0';

    public function execute(): ServerResponse
    {
        $message = $this->getMessage();
        $text = trim($message->getText(true));
        $userId = $message->getFrom()->getId();
        $chatId = $message->getChat()->getId();

        $conversation = new Conversation(
            $userId,
            $chatId,
            $this->getName()
        );

        $action = Lang::resolveAction($text);

        if ($action === 'lang_uk' || $action === 'lang_en') {
            $newLang = ($action === 'lang_uk') ? Lang::UK : Lang::EN;
            /** @var DbRepository $repo */
            $repo = App::get('repo');
            $repo->setUserLang($userId, $newLang);

            $this->cache()->del(["game_yes_no_errors_{$userId}"]);
            $this->cache()->del(["game_yes_no_{$userId}"]);

            $keyboard = new Keyboard(...Lang::mainMenuKeyboardRows($newLang));
            $keyboard->setResizeKeyboard(true);

            return Request::sendMessage([
                'chat_id' => $chatId,
                'text' => Lang::get($newLang, 'lang_updated'),
                'parse_mode' => 'html',
                'disable_web_page_preview' => true,
                'reply_markup' => $keyboard,
            ]);
        }

        if ($action === 'main') {
            return $this->telegram->executeCommand('Start');
        }
        if ($action === 'board') {
            return $this->telegram->executeCommand('Board');
        }
        if ($action === 'riddle') {
            return $this->telegram->executeCommand('Riddle');
        }
        if ($action === 'stop') {
            return $this->telegram->executeCommand('Stop');
        }
        if ($action === 'yes' || $action === 'no' || $action === 'dont_know') {
            return $this->telegram->executeCommand('YesNoAnswer');
        }

        $conversation->stop();
        return Request::emptyResponse();
    }
}

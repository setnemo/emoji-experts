<?php

namespace EmojiExperts\Game;

use EmojiExperts\Core\App;
use EmojiExperts\Core\DbRepository;
use EmojiExperts\Core\Lang;
use EmojiExperts\Traits\Cacheable;

class YesNoGame
{
    use Cacheable;

    protected $userId;
    protected $gameId;
    protected $lang;

    public function __construct(int $userId, int $gameId, string $lang = Lang::EN)
    {
        $this->userId = $userId;
        $this->gameId = $gameId;
        $this->lang = Lang::normalize($lang);
    }

    public function getEmojiForYesNo(int $userId, int $gameId, ?string $lang = null): array
    {
        $lang = Lang::normalize($lang ?? $this->lang);
        /** @var DbRepository $repo */
        $repo = App::get('repo');
        $categories = $repo->getCategories($lang);
        if ($categories === []) {
            throw new \RuntimeException("No emoji categories found for language '{$lang}'.");
        }
        shuffle($categories);
        $choice = $categories[0];

        $emojies = $repo->getEmoji($choice['category'], $choice['subcategory'], $lang);
        if ($emojies === []) {
            throw new \RuntimeException("No emojis found in {$choice['category']} ({$choice['subcategory']}) for '{$lang}'.");
        }
        shuffle($emojies);
        $item['emoji'] = $emojies[0]['emoji'];
        $isTrue = 'Yes';
        if (count($emojies) > 1 && mt_rand(0, 9) < 5) {
            $emojies[0] = null;
            $isTrue = 'No';
            $emojies = array_values(array_filter($emojies));
            shuffle($emojies);
        }
        $item['name'] = $emojies[0]['name'] ?? 'emoji';
        $save = json_encode(['true' => $isTrue, 'gameId' => $gameId, 'lang' => $lang]);
        $this->cache()->set("game_yes_no_{$userId}", $save, 'EX', 300);
        return $item;
    }
}

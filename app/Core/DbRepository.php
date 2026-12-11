<?php

namespace EmojiExperts\Core;

use Carbon\Carbon;
use PDO;
use Slim\PDO\Database;

/**
 * Class DbRepository
 * @package EmojiExperts\Core
 */
class DbRepository
{
    const YES_NO_GAME_MODE = 0;

    const RIDDLE_GAME_MODE = 1;

    const STATUS_GAME_OVER = 0;

    const STATUS_IN_PROGRESS = 1;

    /**
     * @var Database
     */
    private $connection;

    public function __construct(Database $database)
    {
        $this->connection = $database;
    }

    public function getUserLang(int $userId): string
    {
        $stmt = $this->connection->prepare('SELECT `lang` FROM `user_settings` WHERE `user_id` = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $lang = $stmt->fetchColumn();

        return Lang::normalize($lang === false ? null : (string) $lang);
    }

    public function setUserLang(int $userId, string $lang): string
    {
        $normalized = Lang::normalize($lang);
        $stmt = $this->connection->prepare(
            'INSERT INTO `user_settings` (`user_id`, `lang`) VALUES (:user_id, :lang) '
            . 'ON DUPLICATE KEY UPDATE `lang` = VALUES(`lang`)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':lang' => $normalized,
        ]);

        return $normalized;
    }

    /**
     * @param string $category
     * @param string $subcategory
     * @param string $lang
     * @return array
     */
    public function getEmoji(string $category, string $subcategory, string $lang = Lang::EN): array
    {
        $lang = Lang::normalize($lang);
        $selectStatement = $this->connection->select([
            'emoji',
            'name',
        ])
            ->from('emoji_fix')
            ->where('lang', '=', $lang)
            ->where('category', '=', $category)
            ->where('subcategory', '=', $subcategory)
        ;
        $stmt = $selectStatement->execute();
        $fetch = $stmt->fetchAll();

        return $fetch ?? [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLeaders(): array
    {
        $sql = <<<'SQL'
SELECT
    u.id AS user_id,
    u.username,
    u.first_name,
    u.last_name,
    g.lang,
    MAX(g.score) AS score,
    MAX(g.created_at) AS last_played
FROM `games` g
INNER JOIN `user` u ON u.id = g.user_id
GROUP BY u.id, g.lang
ORDER BY g.lang ASC, score DESC, last_played DESC
SQL;
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function getLeadersGroupedByLang(int $limitPerLang = 20): array
    {
        $grouped = [];
        foreach (Lang::SUPPORTED as $lang) {
            $grouped[$lang] = [];
        }

        foreach ($this->getLeaders() as $row) {
            $lang = Lang::normalize($row['lang'] ?? Lang::EN);
            if (!isset($grouped[$lang])) {
                $grouped[$lang] = [];
            }
            if (count($grouped[$lang]) < $limitPerLang) {
                $grouped[$lang][] = $row;
            }
        }

        return $grouped;
    }

    /**
     * @param string $emoji
     * @param string $codes
     * @param string $name
     * @param string $category
     * @param string $subcategory
     * @param string $lang
     * @return array
     */
    public function insertEmoji(
        string $emoji,
        string $codes,
        string $name,
        string $category,
        string $subcategory,
        string $lang = Lang::EN
    ): array {
        $lang = Lang::normalize($lang);
        $result = [
            $lang,
            $emoji,
            $codes,
            $name,
            $category,
            $subcategory,
        ];
        $insertStatement = $this->connection->insert([
            'lang',
            'emoji',
            'codes',
            'name',
            'category',
            'subcategory',
        ])
            ->into('emoji_fix')
            ->values($result);
        $insertStatement->execute(false);

        return [$result];
    }

    public function getCategories(string $lang = Lang::EN): array
    {
        $lang = Lang::normalize($lang);
        $selectStatement = $this->connection->select([
            'category', 'subcategory',
        ])
            ->from('emoji_fix')
            ->distinct()
            ->where('lang', '=', $lang)
            ->whereNotLike('category', 'Flags')
            ->whereNotLike('category', 'Symbols')
        ;
        $stmt = $selectStatement->execute();
        $fetch = $stmt->fetchAll();

        return $fetch ?? [];
    }

    public function startNewGame(int $id, int $mode, string $lang = Lang::EN): array
    {
        $lang = Lang::normalize($lang);
        $insertStatement = $this->connection->insert([
            'user_id',
            'mode',
            'lang',
        ])
            ->into('games')
            ->values([
                $id,
                $mode,
                $lang,
            ]);
        $newId = $insertStatement->execute();

        $updateStatement = $this->connection->update([
            'updated_at' => Carbon::now(),
            'game_id' => $newId,
        ])
            ->table('games')
            ->where('id', '=', $newId)
        ;
        $updateStatement->execute();

        return ['id' => $newId, 'score' => 0, 'lang' => $lang];
    }

    public function updateGame(int $userId, int $gameId, int $score, int $mode, string $lang = Lang::EN): void
    {
        $lang = Lang::normalize($lang);
        $updateStatement = $this->connection->insert([
            'game_id' => $gameId,
            'user_id' => $userId,
            'score' => $score,
            'mode' => $mode,
            'lang' => $lang,
            'updated_at' => Carbon::now(),
        ])
            ->into('games')
        ;
        $updateStatement->execute();
    }

    public function getGameById($gameId): array
    {
        $selectStatement = $this->connection->select([
            'id',
            'score',
            'lang',
            'created_at',
            'updated_at',
        ])
            ->from('games')
            ->where('game_id', '=', $gameId)
            ->orderBy('created_at', 'DESC')
            ->limit(1)
        ;
        $stmt = $selectStatement->execute();
        $fetch = $stmt->fetchAll();

        return $fetch[0] ?? [];
    }
}

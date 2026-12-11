<?php

namespace EmojiExperts\Core;

use Slim\PDO\Database;
use EmojiExperts\Core\DbRepository;

class Connection
{
    private static $connection = null;
    private static $repository = null;

    private function __construct()
    {
        //
    }

    /**
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (static::$connection === null) {
            $dbhost = getenv('DB_HOST');
            $dbport = getenv('DB_PORT');
            $dbname = getenv('DB_NAME');
            $portPart = ($dbport !== false && $dbport !== '') ? ";port={$dbport}" : '';
            $dsn = "mysql:host={$dbhost}{$portPart};dbname={$dbname};charset=utf8mb4";
            $usr = getenv('DB_USERNAME');
            $pwd = getenv('DB_PASSWORD');
            self::$connection = new Database($dsn, $usr, $pwd);
        }
        return static::$connection;
    }

    public static function getRepository(): DbRepository
    {
        if (static::$repository === null) {
            return new DbRepository(static::getInstance());
        }
        return static::$repository;
    }

    private function __clone()
    {
        //
    }

    private function __wakeup()
    {
        //
    }
}
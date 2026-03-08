<?php


namespace BuildServerToolsPM\db;


use BuildServerToolsPM\Main;
use mysqli;

class MySQL
{

    /**
     * @return mysqli
     */
    public static function getDb(): mysqli
    {
        $config = Main::getInstance()->getConfig()->get("database");
        $db = $config["mysql"];
        return new mysqli($db['host'], $db['username'], $db['password'], $db['schema']);
    }

    /**
     * @param mysqli $db
     */
    public static function closeDb(mysqli $db): void
    {
        $db->close();
    }

}
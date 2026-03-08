<?php

namespace BuildServerToolsPM;

use pocketmine\utils\Config;

final class Configs {

    /** @var Configs */
    private static Configs $instance;

    /** @var Main */
    private Main $plugin;

    /** @var string */
    private static string $dataFolder;

    /** @var int */
    public static int $rtime = 0;

    /** @var bool */
    public static bool $isLocal = false;

    /** @var bool */
    public static bool $isWhitelisted = false;

    /** @var Config */
    public static Config $opConfig;

    /** @var Config */
    public static Config $internalConfig;

    /** @var array */
    public static array $ops = [];

    /** @var array */
    public static array $newWorldWait = [];

    /**
     * @return Configs
     */
    public static function getInstance() : Configs {
        return self::$instance;
    }

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin) {
        self::$dataFolder = $plugin->getDataFolder();

        self::saveConfigs();
        self::loadConfigs();

        self::$instance = $this;
        $this->plugin = $plugin;
    }

    public static function saveConfigs() : void {
        Main::getInstance()->saveDefaultConfig();
        Main::getInstance()->saveResource("internal.yml", true);
        Main::getInstance()->saveResource("workers.json");
    }

    public static function loadConfigs() : void {
        self::$isLocal = Main::getInstance()->getConfig()->get("local");
        self::$isWhitelisted = Main::getInstance()->getConfig()->get("whitelist");

        self::$internalConfig = $internalConfig = new Config(self::$dataFolder . "internal.yml", Config::YAML);
        self::$rtime = $internalConfig->get("restart-time") * 60;

        self::$opConfig = $opConfig = new Config(self::$dataFolder . "workers.json", Config::JSON);
        self::$ops = $opConfig->getAll();
    }

    /**
     * @return void
     */
    public static function saveConfigsOnRestart() : void {
    }

    /**
     * @param string $name
     * @return bool
     */
    public static function isTrusted(string $name) : bool {
        return in_array(strtolower($name), ["infern101", "joshy3282", "dr derpwhiskers"], true);
    }

}
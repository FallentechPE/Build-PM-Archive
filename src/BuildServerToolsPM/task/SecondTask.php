<?php


namespace BuildServerToolsPM\task;


use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\util\Values;
use pocketmine\scheduler\Task;
use pocketmine\utils\TextFormat;

class SecondTask extends Task
{

    /** @var Main */
    private Main $plugin;

    /**
     * SecondTask constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    public function onRun(): void
    {
        $rtime = Configs::$rtime;
        if ($rtime <= 10 && $rtime > 0) {
            $extra = ($rtime !== 1) ? "s" : "";
            $this->plugin->getServer()->broadcastMessage(Values::FT_PREFIX . TextFormat::GREEN . "Server restarting in " . TextFormat::RED . "$rtime " . TextFormat::GREEN . "second" . $extra . "...");
        } elseif ($rtime === 60) {
            $this->plugin->getServer()->broadcastMessage(Values::FT_PREFIX . TextFormat::RED . "Server is going to restart in 1 minute...!");
        } elseif ($rtime <= 0) {
            $this->plugin->getServer()->shutdown();
        }

        --Configs::$rtime;
    }

}
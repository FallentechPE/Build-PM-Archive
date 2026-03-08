<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;

class RTime extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "rtime", "Time left for a auto restart");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if (isset($args[0])) {
            $this->sendFTMessage($sender, "§6Usage: /rtime");
        } else {
            $this->sendFTMessage($sender, "§a" . gmdate("H:i:s", Configs::$rtime) . " §6till restart!");
        }
    }

}
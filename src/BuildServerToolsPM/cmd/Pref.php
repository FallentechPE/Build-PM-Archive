<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Pref extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "pref", "Set your Server Preferences", "/pref");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if (!$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, "§6Usage: /pref");
            return;
        }
        $this->plugin->getFormFunctions()->sendPrefMenu($sender);
    }

}
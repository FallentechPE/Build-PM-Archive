<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Tag extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "tag", "Set your tag", "", ["tags"]);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if (!$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        $this->plugin->getFormFunctions()->sendTagMenu($sender);
    }

}
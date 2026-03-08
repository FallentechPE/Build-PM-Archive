<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Spawn extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'spawn', 'Warp to spawn', '', ['hub', 'lobby']);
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
        $this->sendMessage($sender, "Teleporting to `Spawn`...");
        Functions::teleportToSpawn($sender);
        $this->sendMessage($sender, "Teleported to `Spawn`");
    }

}
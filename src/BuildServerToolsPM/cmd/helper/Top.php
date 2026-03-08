<?php

namespace BuildServerToolsPM\cmd\helper;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class Top extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "top", "Teleport to the top block");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if (isset($args[0]) or !$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if ($this->plugin->getWorldManager()->getWorldByName($sender->getWorld()->getDisplayName()) === null){
            $this->sendMessage($sender, "§4[Error]§c You can only use this command in a MW!");
            return;
        }
        $this->sendMessage($sender, TextFormat::YELLOW . "Teleporting to top...");
        $sender->teleport($sender->getPosition()->add(0, $sender->getWorld()->getHighestBlockAt($sender->getPosition()->getX(), $sender->getPosition()->getZ()) + 1, 0));
    }

}
<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Defaultify extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "defaultify", "Make MW default world");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if($sender instanceof Player){
            $sender->sendMessage("§4[Error]§c Only for Consoles!");
            return;
        }
        Functions::changeWorldNameNBT("world");
    }

}
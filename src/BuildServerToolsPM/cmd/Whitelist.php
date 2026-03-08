<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;

class Whitelist extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "twl", "Toggle Server Whitelist");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if(Functions::isManager($sender)) {
            Configs::$isWhitelisted = !Configs::$isWhitelisted;
            $sender->sendMessage("§aServer Whitelist is now " . (Configs::$isWhitelisted ? "enabled! Anyone can join." : "disabled. Only Staff and Whitelisted players can join."));
        } else $sender->sendMessage("§cYou need to be Manager to use this command!");
    }

}
<?php

namespace BuildServerToolsPM\cmd\home;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Home extends BaseCommand
{

    /**
     * Home constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "home", "Teleport to your home", "<home name>");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /home <home name>");
            return;
        }
        $homename = $args[0];
        $user = $this->plugin->getUserManager()->getOnlineUser($sender->getName());
        if (!$user->hasHome($homename)) {
            $this->sendMessage($sender, "§4[Error]§c You haven't set that home! Use /sethome to set homes!");
            return;
        }
        if(!$user->teleportToHome($sender, $homename)){
            $user->removeHome($homename);
            $this->sendMessage($sender, "§4[Error]§c Cannot find that World on server anymore, deleting the home!");
            return;
        }
        $this->sendMessage($sender, "Teleporting to home `$homename`...!");
    }

}
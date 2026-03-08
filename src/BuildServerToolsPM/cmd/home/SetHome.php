<?php

namespace BuildServerToolsPM\cmd\home;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class SetHome extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "sethome", "Set a home", "<home name>");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /sethome <home name>");
            return;
        }
        if (($world = $this->plugin->getWorldManager()->getWorldByName($sender->getWorld()->getDisplayName())) === null) {
            $this->sendMessage($sender, "§4[Error]§c You can only create homes in a many world!");
            return;
        }
        $homename = $args[0];
        if (!ctype_alnum($homename)) {
            $this->sendMessage($sender, "§4[Error] §cHome names can only include letters or numbers. No spaces.");
            return;
        }
        $len = strlen($homename);
        if ($len < 2 or $len > 15) {
            $this->sendMessage($sender, "§4[Error] §cName needs to be longer than 1 and smaller than 16 characters!");
            return;
        }
        $user = $this->plugin->getUserManager()->getOnlineUser($sender->getName());
        $status = ($user->hasHome($homename)) ? "§6updated" : "§ecreated";
        $this->sendMessage($sender, "§eHome §a$homename $status §eat §7X: §b{$sender->getPosition()->getFloorX()} §7Y: §b{$sender->getPosition()->getFloorY()} §7Z: §b{$sender->getPosition()->getFloorZ()} §7World: §b`{$sender->getWorld()->getDisplayName()}`");
        $user->updateHome($homename, $world->getId(), $sender->getLocation());
    }

}
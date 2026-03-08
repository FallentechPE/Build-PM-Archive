<?php

namespace BuildServerToolsPM\cmd\home;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class HomeInfo extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "homeinfo", "Home Info", "<home name>");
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
            $this->sendMessage($sender, "§cUsage: /homeinfo <home name>");
            return;
        }
        $homename = $args[0];
        $user = $this->plugin->getUserManager()->getOnlineUser($sender->getDisplayName());
        if (!$user->hasHome($homename)) {
            $this->sendMessage($sender, "§4[Error]§c You haven't set that home! Use /sethome to set homes!");
            return;
        }
        $home = $user->getHome($homename);
        $this->sendMessage($sender, "§eHome §a`$homename`§e info -\n" . TextFormat::GREEN . "Coords: " . TextFormat::YELLOW . "X: " . TextFormat::AQUA . $home['x'] . TextFormat::GREEN .
            ", " . TextFormat::YELLOW . "Y: " . TextFormat::AQUA . $home['y'] . TextFormat::GREEN . ", " . TextFormat::YELLOW . "Z: " . TextFormat::AQUA . $home['z'] . TextFormat::YELLOW . " World: " . TextFormat::AQUA . "`" . Functions::getWorldNameFromID($home['wid']) . "`");

    }
}
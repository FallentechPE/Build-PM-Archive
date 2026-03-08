<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Helpme extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "helpme", "Help cmd", "<page>");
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
        if (!isset($args[0])) $args[0] = 1;
        if (!is_numeric($args[0]) or $args[0] < 1) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        $commands = [
            "mw" => "Many World Commands.",
            "pref" => "Your Server Preferences.",
            "rtime" => "Time left for restart.",
            "profile" => "View User Profile.",
            "sethome" => "Set a home in nether.",
            "delhome" => "Delete a home.",
            "spawn" => "Teleport to spawn.",
            "home" => "Teleport to home.",
            "thru" => "Teleport thru an invis wall.",
            "top" => "Teleport to top of the world.",
            "homes" => "Check your homes.",
            "homeinfo" => "Get home info.",
            "tag" => "Tag Menu.",
            "ping" => "Check your ping.",
            "state" => "See current server state.",
            "timings" => "Timings help.",
            "clearinv" => "Clear your Inventory.",
            "twl" => "Toggle Server Whitelist.",
        ];
        Functions::sendCommandsHelp($sender, $commands, "Commands", $args[0]);
    }

}
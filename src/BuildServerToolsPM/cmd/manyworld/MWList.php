<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\world\World;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class MWList extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = false;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "list", "Lists all Worlds", ['wlist', 'mwlist']);
    }

    /**
     * @param CommandSender $sender
     * @param array $args
     * @return void
     */
    public function thirdRun(CommandSender $sender, array $args): void
    {
        if($sender instanceof Player) {
            $this->form->sendMWListMenu($sender);
            return;
        }

        if (isset($args[2])) {
            $this->sendMessage($sender, "§4Usage: /mw list <page>");
            return;
        }
        if (!isset($args[1])) {
            $args[1] = 1;
        }
        if (!is_numeric($args[1]) or $args[1] < 1) {
            $this->sendMessage($sender, "§4[Error]§c Please enter a valid page number!");
            return;
        }
        $worlds = array_reverse($this->wm->getWorlds());
        $total = count($worlds);
        $limit = 8;
        $pages = ceil($total / $limit);
        $page = $args[1];
        if ($pages < $page) {
            $this->sendMessage($sender, "§4[Error]§c That page cannot be found.\nLast page = $pages");
            return;
        }
        $startnum = ($page * $limit) - $limit;
        /** @var World[] $worlds */
        $worlds = array_splice($worlds, $startnum, $limit);
        $str = TextFormat::DARK_GREEN . "-----------" . TextFormat::AQUA . " [" . TextFormat::GREEN . "Worlds List" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------\n";
        foreach ($worlds as $world) {
            $str .= TextFormat::YELLOW . $world->getName() . TextFormat::RESET . TextFormat::GRAY . " | " . TextFormat::YELLOW . "Owner - " . Functions::getUsernameFromUUID($world->getOwner()) . "\n";
        }
        $sender->sendMessage($str . TextFormat::DARK_GREEN . "-----------------" . TextFormat::AQUA . " [" . TextFormat::GREEN . "$page/$pages" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------------");
    }

}
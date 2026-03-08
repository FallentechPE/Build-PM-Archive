<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;

class Teleport extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = true;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "tp", "Teleport to the world", ["teleport"]);
    }

    /**
     * @param Player $sender
     * @param User $user
     * @param array $args
     * @return void
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {
        if (isset($args[2])) {
            $this->sendMessage($sender, "§4Usage: /mw tp <world>");
            return;
        }
        if(!isset($args[1])){
            $this->form->sendMWTeleportMenu($sender);
            return;
        }
        if(!Functions::isBuilder($sender)){
            $this->sendMessage($sender, "§4[Error] §cPlease use /mw tp");
            return;
        }
        $worldName = $args[1];
        if($this->wm->getWorldByName($worldName) === null){
            $this->sendMessage($sender, "§4[Error] §cWorld not found! Please use /mw list to view existing worlds.");
            return;
        }
        $this->sendMessage($sender, "Teleporting to `$worldName`...");
        $this->plugin->getServer()->getWorldManager()->loadWorld($worldName, true);
        $sender->teleport($this->plugin->getServer()->getWorldManager()->getWorldByName($worldName)->getSpawnLocation());
    }

}
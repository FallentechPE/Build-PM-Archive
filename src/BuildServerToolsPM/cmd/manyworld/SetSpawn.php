<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;
use pocketmine\world\Position;

class SetSpawn extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = true;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "setspawn", "Set World Spawn");
    }

    /**
     * @param Player $sender
     * @param User $user
     * @param array $args
     * @return void
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {
        $worldName = $sender->getWorld()->getDisplayName();
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendMessage($sender, "§4[Error] §cCannot set spawn here as this is not a Manyworld!");
            return;
        }
        if(!$world->isOwner($sender)){
            $this->sendMessage($sender, "§4[Error] §cYou need to be Owner of the world to set spawn!");
            return;
        }
        $level = $sender->getWorld();
        $pos = $sender->getPosition();
        $level->setSpawnLocation(new Position((double)$pos->x, (double)$pos->y, (double)$pos->z, $level));
        $this->sendMessage($sender, "§eWorld's spawn point changed successfully!");
    }

}
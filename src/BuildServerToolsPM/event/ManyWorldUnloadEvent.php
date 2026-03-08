<?php

namespace BuildServerToolsPM\event;

use pocketmine\player\Player;

class ManyWorldUnloadEvent extends ManyWorldEvent
{

    private Player $player;

    public function __construct(Player $player, string $name)
    {
        $this->player = $player;
        parent::__construct($name);
    }

    /**
     * @return Player
     */
    public function getPlayer(): Player
    {
        return $this->player;
    }

}
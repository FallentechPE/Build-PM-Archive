<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;

class Motd extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = true;

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "motd", "Set MOTD of World");
    }

    /**
     * @param Player $sender
     * @param User $user
     * @param array $args
     * @return void
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {
        $this->form->sendWorldSelectMenu($sender, 'sendMWMotdMenu');
    }

}
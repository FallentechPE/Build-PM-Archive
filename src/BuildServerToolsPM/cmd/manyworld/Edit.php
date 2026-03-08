<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;

class Edit extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = true;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "edit", "Toggle Edit for a World");
    }

    /**
     * @param Player $sender
     * @param User $user
     * @param array $args
     * @return void
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {
        $this->form->sendWorldSelectMenu($sender, "sendMWEditMenu");
    }

}
<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;

class Duplicate extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = true;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "dupe", "Duplicate a World", ["duplicate"]);
    }

    /**
     * @param Player $sender
     * @param User $user
     * @param array $args
     * @return void
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {
        if(!Functions::isBuilder($sender)){
            $this->sendMessage($sender, "§4[Error] §cNo Perms!");
            return;
        }
        $this->form->sendWorldSelectMenu($sender, "sendMWDuplicateMenu", [], true);
    }

}
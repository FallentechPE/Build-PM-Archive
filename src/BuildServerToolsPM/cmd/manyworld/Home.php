<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;

class Home extends BaseManyWorld
{

    /** @var bool */
    protected bool $requiresPlayer = true;

    /** @var array|string[] */
    public static array $args = ["set" => "sendMWHomeSetMenu", "delete" => "sendMWHomeRemoveMenu", "teleport" => "sendMWHomeTeleportMenu"];

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "home", "Edit World Homes", ["sethome"]);
    }

    /**
     * @param Player $sender
     * @param User $user
     * @param array $args
     * @return void
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {
        if(($world = $this->wm->getWorldByName($sender->getWorld()->getDisplayName())) === null) {
            $this->sendMessage($sender, "§4[Error] §cYou need to be on a ManyWorld for this command!");
            return;
        }
        $this->form->sendArgMenu($sender, $world->getName(), self::$args);
    }

}
<?php

namespace BuildServerToolsPM\cmd\manyworld;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;

class Whitelist extends BaseManyWorld
{

    /** @var array|string[] */
    public static array $args = ["set" => "sendMWWhitelistSetMenu", "add" => "sendMWWhitelistAddMenu", "remove" => "sendMWWhitelistDelMenu"];

    /** @var bool */
    protected bool $requiresPlayer = true;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "whitelist", "Edit World Whitelist", ["wl"]);
    }

    public function secondRun(Player $sender, User $user, array $args): void
    {
        if(!Functions::isBuilder($sender)){
            $this->sendMessage($sender, "§4[Error] §cNo Perms!");
            return;
        }
        $this->form->sendWorldSelectMenu($sender, "sendArgMenu", [self::$args]);
    }

}
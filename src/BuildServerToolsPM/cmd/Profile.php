<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Profile extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "profile", "View Builder Profile");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if(isset($args[0])){
            if(!Player::isValidUserName($args[0]) or ($user = $this->plugin->getUserManager()->getUser($args[0])) === null){
                $this->sendMessage($sender, "§4[Error]§c Username `$args[0]` not found on server!");
                return;
            }
            if($sender instanceof Player){
                $this->plugin->getFormFunctions()->sendProfileView($sender, $user);
            }else{
                $this->sendMessage($sender, "Profile View -\n" . Functions::getProfileView($user));
            }
            return;
        }
        if($sender instanceof Player) $this->plugin->getFormFunctions()->sendProfileMenu($sender);
        else $this->sendMessage($sender, "§6Usage: /profile <username>");
    }

}
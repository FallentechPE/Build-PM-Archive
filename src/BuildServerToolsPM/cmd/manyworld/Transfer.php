<?php
//
//namespace BuildServerToolsPM\cmd\manyworld;
//
//use BuildServerToolsPM\cmd\Functions;
//use BuildServerToolsPM\Configs;
//use BuildServerToolsPM\Main;
//use BuildServerToolsPM\user\User;
//use pocketmine\player\Player;
//
//class Transfer extends BaseManyWorld {
//
//    /**
//     * @param Main $plugin
//     */
//    public function __construct(Main $plugin)
//    {
//        parent::__construct($plugin, "transfer", "Transfer World to Nukkit");
//    }
//
//    /**
//     * @param Player $sender
//     * @param User $user
//     * @param array $args
//     * @return void
//     */
//    public function secondRun(Player $sender, User $user, array $args) : void
//    {
//        if(Configs::$isLocal) return;
//        if(!Configs::isTrusted($sender->getDisplayName()) && !Functions::isBuilder($sender)){
//            $this->sendMessage($sender, "§4[Error] §cYou need to be Builder to run this command!");
//            return;
//        }
//        $this->form->sendMWTransferMenu($sender);
//    }
//
//}
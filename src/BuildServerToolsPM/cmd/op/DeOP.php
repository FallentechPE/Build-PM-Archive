<?php

namespace BuildServerToolsPM\cmd\op;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use JsonException;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class DeOP extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "deop", "Deop player");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     * @throws JsonException
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!Functions::hasOp($sender)) {
            $this->sendMessage($sender, "§4[Error]§c No permission");
            return;
        }
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§6Usage: /deop <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        if (!Player::isValidUserName($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
            return;
        }
        $player = $sender->getServer()->getOfflinePlayer($playerName);
        if (!Functions::isInOpList($player->getName())) {
            $this->sendMessage($sender, "§a$playerName §cis not opped!");
            return;
        }
        if ($player instanceof Player) {
            $player->sendMessage("§7You are no longer op!");
        }
        Functions::setOp($player->getName(), false);
        $this->sendMessage($sender, "§a$playerName §cdeopped successfully!");
    }

}
<?php

namespace BuildServerToolsPM\cmd\op;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use JsonException;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class GiveOP extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "giveop", "Give op");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @throws JsonException
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if ($sender instanceof Player && !Configs::isTrusted($sender->getName())) {
            $this->sendMessage($sender, "§4[Error]§c No permission");
            return;
        }
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /giveop <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        if (!Player::isValidUserName($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
            return;
        }
        $player = $this->plugin->getServer()->getOfflinePlayer($playerName);
        if (Functions::isInOpList($player->getName())) {
            $this->sendMessage($sender, "§a$playerName §cis already opped!");
            return;
        }
        $this->sendMessage($sender, "§a$playerName §eis now op!");
        if ($player instanceof Player) {
            $player->sendMessage("§7You are now op!");
        }
        Functions::setOp($player->getName(), true);
    }


}
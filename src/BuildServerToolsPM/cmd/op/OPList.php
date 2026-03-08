<?php

namespace BuildServerToolsPM\cmd\op;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;

class OPList extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "oplist", "List of OPs");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!Functions::hasOp($sender)) {
            $this->sendMessage($sender, "§4[Error]§c No perms!");
            return;
        }
        if (count(Configs::$ops) > 0) $this->sendMessage($sender, "§a§lOP List:\n- §r§f" . implode(", ", Configs::$ops));
        else    $this->sendMessage($sender, "§cNo OP Found on server!");
    }

}
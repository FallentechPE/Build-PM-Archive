<?php

namespace BuildServerToolsPM\cmd\helper;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\Main;
use pocketmine\block\BlockLegacyIds;
use pocketmine\command\CommandSender;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use pocketmine\world\Position;

class Thru extends BaseCommand
{

    public const MAX_DISTANCE = 25;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "thru", "Get past invis bedrock");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if (isset($args[0]) or !$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if ($this->plugin->getWorldManager()->getWorldByName($sender->getWorld()->getDisplayName()) === null){
            $this->sendMessage($sender, "§4[Error]§c You can only use this command in a MW!");
            return;
        }
        $block = $sender->getTargetBlock(self::MAX_DISTANCE, [BlockLegacyIds::AIR]);
        if ($block === null or $block->getId() !== BlockLegacyIds::INVISIBLE_BEDROCK) {
            $this->sendMessage($sender, "§4[Error] §cYou are not looking at a wall! Look at the barrier wall you wanna pass thru and run this command!");
            return;
        }

        $add = true;
        if($block->getPosition()->getX() !== $sender->getPosition()->getX()){
            $line = "X";
            if ($block->getPosition()->getX() < $sender->getPosition()->getX()) $add = false;
        } else if ($block->getPosition()->getY() !== $sender->getPosition()->getY()){
            $line = "Y";
            if ($block->getPosition()->getY() < $sender->getPosition()->getY()) $add = false;
        } else  {
            $line = "Z";
            if ($block->getPosition()->getZ() < $sender->getPosition()->getZ()) $add = false;
        }

        for ($i = 1; $i <= self::MAX_DISTANCE; $i++){
            if (!$add) $i = -$i;
            $addedPos = self::getAddedPos($block->getPosition(), $i, $line);
            $block = $sender->getWorld()->getBlockAt($addedPos->getX(), $addedPos->getY(), $addedPos->getZ());
            if ($block->getId() === BlockLegacyIds::AIR){
                $sender->teleport($addedPos);
                $this->sendMessage($sender, TextFormat::YELLOW . "Teleported thru the wall...!");
                return;
            }
        }
        $this->sendMessage($sender, "§4[Error]§c Wall is too thick to pass thru. Max Distance allowed is " . self::MAX_DISTANCE . " blocks!");

    }

    /**
     * @param Position $pos
     * @param int $toChange
     * @param string $line
     * @return Vector3
     */
    public static function getAddedPos(Position $pos, int $toChange, string $line) : Vector3{
        return match ($line) {
            "X" => $pos->add($toChange, 0, 0),
            "Y" => $pos->add(0, $toChange, 0),
            "Z" => $pos->add(0, 0, $toChange),
            default => $pos,
        };
    }

}
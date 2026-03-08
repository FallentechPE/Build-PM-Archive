<?php

namespace BuildServerToolsPM\task;

use BuildServerToolsPM\Main;
use pocketmine\scheduler\Task;
use pocketmine\world\biome\BiomeRegistry;

class HUDTask extends Task
{

    /** @var Main */
    private Main $plugin;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    public function onRun(): void
    {
        foreach ($this->plugin->getServer()->getOnlinePlayers() as $player) {
            if ($this->plugin->getWorldManager()->getWorldByName($player->getWorld()->getDisplayName()) === null or
                ($user = $this->plugin->getUserManager()->getUserByPlayer($player)) === null or
                !$user->getPref()->hud_enabled) continue;
            $position = $player->getPosition()->floor();
            $str = "§fPos: [§7" . $position->getFloorX() . ", " . $position->getFloorY() . ", " . $position->getFloorZ() . "§f] Item: [§7" . $player->getInventory()->getItemInHand()->getId() . ":" . $player->getInventory()->getItemInHand()->getMeta() . "§f]";
            $chunkX = $position->getFloorX() >> 4;
            $chunkZ = $position->getFloorZ() >> 4;
            $str .= "\n§fChunk: §7" . $chunkX . "," . $chunkZ;
            $chunk = $player->getPosition()->getWorld()->getChunk($chunkX, $chunkZ);
            $x = $position->getFloorX() & 0xf;
            $z = $position->getFloorZ() & 0xf;
            $id = $chunk?->getBiomeId($x, $z) ?? 0;
            $biome = BiomeRegistry::getInstance()->getBiome($id);
            $str .= " §fBiome: [§7{$id}§f] §7{$biome->getName()}";
            $player->sendTip($str);
        }
    }

}
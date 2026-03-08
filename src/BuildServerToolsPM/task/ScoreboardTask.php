<?php


namespace BuildServerToolsPM\task;


use BuildServerToolsPM\api\Scoreboard;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use BuildServerToolsPM\util\Util;
use BuildServerToolsPM\util\Values;
use PermsX\PermsX;
use pocketmine\scheduler\Task;

class ScoreboardTask extends Task
{

    /** @var int */
    public const UPD_TIME = 5;

    /** @var Main */
    private Main $plugin;

    /** @var User */
    private User $user;

    /** @var Scoreboard */
    private Scoreboard $scoreboard;

    /** @var int */
    private int $i = 14;

    /**
     * @param Main $plugin
     * @param User $user
     */
    public function __construct(Main $plugin, User $user)
    {
        $this->plugin = $plugin;
        $this->user = $user;
        $this->setHandler($this->plugin->getScheduler()->scheduleRepeatingTask($this, self::UPD_TIME * 20));
    }

    /**
     * @param int $ping
     * @return string
     */
    public function getPingColor(int $ping): string
    {
        $map = ["b", "a", "e", "6", "c", "4", "8"];

        return $map[(int) (($ping / 100) - 1)] ?? $map[count($map) - 1];
    }

    public function onRun(): void
    {
        $p = $this->user->getPlayer();
        if ($p === null) {
            $this->getHandler()->cancel();
            return;
        }

        $this->scoreboard = $this->user->getScoreboard();
        if (!$this->user->getPref()->scoreboard_enabled) {
            if ($this->scoreboard->hasScoreboard()) $this->scoreboard->remove();
            return;
        }

        if (!$this->scoreboard->hasScoreboard()) $this->scoreboard->new(Values::SCOREBOARD_TITLE);
        $this->updateLines();
        $this->checkLines();
        $this->i = 14;
    }

    private function updateLines() : void {
        $p = $this->user->getPlayer();

        $this->setLine("§3 ✪ §aYour Stats");
        $this->setLine("§3 ✪ §eName: §f" . $p->getDisplayName());
        $this->setLine("§3 ✪ §ePing: §" . $this->getPingColor($p->getNetworkSession()->getPing()) . $p->getNetworkSession()->getPing() . "ms");
        $this->setLine("§3 ✪ §eRank: §f" . PermsX::getInstance()->getApi()->getUserGroup($p->getName())?->getName());
        $this->setLine("§3 ✪ §ePlayers: §f" . count($this->plugin->getServer()->getOnlinePlayers()));
        $this->setLine("§3 ✪ §ePlayed: §f" . Util::getTimePlayed($this->user->getTotalOnlineTime(), false));
        $this->setLine("§3 ✪ §eOnline: §f" . Util::getDetailedTimePlayed($this->user->getOnlineTime()));

        if(($world = $this->plugin->getWorldManager()->getWorldByName($p->getWorld()->getDisplayName())) !== null) {
            $this->setLine("§3 ✪ §aWorld Stats");
            $this->setLine("§3 ✪ §eName: §f" . $world->getName());
            $this->setLine("§3 ✪ §eOwner: §f" . Functions::getUsernameFromUUID($world->getOwner()));
            $this->setLine("§3 ✪ §eStatus: §f" . $world->getWorldStatusByPlayer($p, false));
            $this->setLine("§3 ✪ §ePlayed: §f" . Util::getTimePlayed($world->getTotalOnlineTime(), false));
            $this->setLine("§3 ✪ §eOnline: §f" . Util::getDetailedTimePlayed($world->getOnlineTime()));
        }

        $this->setLine("§3 ✪ §6Do /pref for config");
    }

    private function checkLines() : void {
        if ($this->i !== -1) {
            while ($this->i > -1) $this->setLine();
        }
    }

    /**
     * @param string $line
     */
    public function setLine(string $line = ""): void
    {
        $this->scoreboard->setLine($this->i--, $line);
    }

}
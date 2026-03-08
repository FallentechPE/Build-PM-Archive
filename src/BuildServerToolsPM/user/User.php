<?php

namespace BuildServerToolsPM\user;

use BuildServerToolsPM\api\Scoreboard;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\event\UsernameChangeEvent;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\task\ScoreboardTask;
use BuildServerToolsPM\util\data_object\PrefData;
use BuildServerToolsPM\world\World;
use pocketmine\entity\Location;
use pocketmine\player\Player;
use pocketmine\Server;

class User {

    /** @var string */
    private string $uuid, $username;

    /** @var ?string */
    private ?string $seltag = null;

    /** @var int */
    private int $joins = 1, $onlinetime = 0, $lastonline = -1, $creation, $seshStartTime;

    /** @var int|null */
    private ?int $lastloadtime = null;

    /** @var bool */
    private bool $online = false;

    /** @var array */
    private array $homes = [], $worlds = [], $tags = [];

    /** @var ?PrefData */
    private ?PrefData $preferences = null;

    /** @var Scoreboard */
    public Scoreboard $scoreboard;

    /** @var ScoreboardTask */
    public ScoreboardTask $scoretask;

    /**
     * User constructor.
     * @param string $uuid
     * @param string $username
     */
    public function __construct(string $uuid, string $username)
    {
        $this->uuid = $uuid;
        $this->username = $username;
    }

    /**
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * @param array $data
     */
    public function setData(array $data): void
    {
        $this->homes = (array)json_decode($data["homes"] ?? "", true);
        $this->preferences = new PrefData($data['pref'] ?? "");
        $this->joins = $data["joins"];
        $this->creation = $data["creation"];
        $this->onlinetime = $data["onlinetime"];
        $this->lastonline = $data["lastonline"];
    }

    public function setCreation(): void
    {
        $this->creation = time();
        $this->lastloadtime = time();
        $this->seshStartTime = time();
        $this->updateLastOnline();
    }

    public function setOnline(Player $player): void
    {
        $this->online = true;
        $this->incrJoins();
        $this->lastloadtime = time();
        $this->seshStartTime = time();
        $this->checkUsername($player->getDisplayName());
        $this->setScoreboard($player);
    }

    public function incrJoins(): void
    {
        ++$this->joins;
    }

    /**
     * @param string $username
     */
    public function checkUsername(string $username): void
    {
        if ($this->username !== $username) {
            $ev = new UsernameChangeEvent($this, $username);
            $ev->call();
            $this->username = $username;
            $this->update();
        }
    }

    /**
     * @return array
     */
    public function getData(): array
    {
        return [
            "uuid" => $this->uuid,
            "username" => $this->username,
            "pref" => json_encode($this->preferences),
            "homes" => json_encode($this->homes),
            "joins" => $this->joins,
            "onlinetime" => $this->getTotalOnlineTime(),
            "lastonline" => $this->lastonline
        ];
    }

    /**
     * @param ?string $seltag
     */
    public function setSeltag(?string $seltag): void
    {
        $this->seltag = $seltag;
    }

    /**
     * @return ?string
     */
    public function getSeltag(): ?string
    {
        return $this->seltag;
    }

    /**
     * @return string
     */
    public function getSetTag(): string
    {
        if (!$this->hasSetTag()) return '';
        if(($tagName = Functions::getTagNameFromUUID($this->getSeltag())) === null) {
            $this->removeTag($this->getSeltag());
            $this->seltag = null;
            return '';
        }
        return '§l§b[§r' . $tagName . '§r§l§b]§r';
    }

    /**
     * @return bool
     */
    public function hasSetTag() : bool
    {
        return $this->seltag !== null;
    }

    /**
     * @return array
     */
    public function getWorlds() : array {
        return $this->worlds;
    }

    /**
     * @return int
     */
    public function getCreation(): int
    {
        return $this->creation;
    }

    /**
     * @return int
     */
    public function getJoins(): int
    {
        return $this->joins;
    }

    /**
     * @return array
     */
    public function getWorldsWithName() : array {
        $worlds = [];
        foreach ($this->worlds as $wid => $otype) {
            $worlds[Functions::getWorldNameFromID($wid)] = $otype;
        }
        return $worlds;
    }

    /**
     * @return array
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @return array
     */
    public function getWorldsOwned() : array {
        $oworlds = [];
        foreach ($this->worlds as $worldName => $otype) {
            if ($otype === World::OWNER) $oworlds[] = Functions::getWorldNameFromID($worldName);
        }
        return $oworlds;
    }

    /**
     * @return array
     */
    public function getWorldsHelped() : array {
        $hworlds = [];
        foreach ($this->worlds as $worldName => $otype) {
            if ($otype === World::HELPER) $hworlds[] = Functions::getWorldNameFromID($worldName);
        }
        return $hworlds;
    }

    /**
     * @param string $world
     * @param int $memberType
     * @return void
     */
    public function addWorld(string $world, int $memberType) : void {
        $this->worlds[$world] = $memberType;
    }

    /**
     * @param string $world
     * @return void
     */
    public function delWorld(string $world) : void{
        unset($this->worlds[$world]);
    }

    /**
     * @return int
     */
    public function getTotalOnlineTime(): int
    {
        $micro = time();
        if ($this->lastloadtime !== null and ($add = $micro - $this->lastloadtime) > 0) {
            $this->onlinetime += $add;
            $this->lastloadtime = $micro;
            return $this->onlinetime;
        } else return $this->onlinetime;
    }

    /**
     * @return string
     */
    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * @param string $id
     * @return void
     */
    public function addTag(string $id) : void {
        $this->tags[] = $id;
    }

    /**
     * @param string $id
     * @return void
     */
    public function removeTag(string $id) : void {
        if(($key = array_search($id, $this->tags)) !== false) unset($this->tags[$key]);
    }

    /**
     * @return int
     */
    public function getOnlineTime(): int
    {
        return time() - $this->seshStartTime;
    }

    public function setOffline(): void
    {
        $this->online = false;
        $this->updateLastOnline();
        if (!$this->scoretask->getHandler()->isCancelled()) $this->scoretask->getHandler()->cancel();
        $this->update();
    }

    public function update(): void
    {
        Main::getInstance()->getDataConnector()->executeChange("build.builder.update", $this->getData());
    }

    /**
     * @param Player $player
     * @return void
     */
    public function setScoreboard(Player $player): void
    {
        $this->scoreboard = new Scoreboard($player);
        $this->scoretask = new ScoreboardTask(Main::getInstance(), $this);
    }

    /**
     * @return Player|null
     */
    public function getPlayer(): ?Player
    {
        return Server::getInstance()->getPlayerExact($this->username);
    }

    /**
     * @return Scoreboard
     */
    public function getScoreboard(): Scoreboard
    {
        return $this->scoreboard;
    }

    public function updateLastOnline(): void
    {
        $this->lastonline = time();
    }

    /**
     * @return PrefData
     */
    public function getPref(): PrefData
    {
        return $this->preferences ?? new PrefData();
    }

    /**
     * @return bool
     */
    public function isOnline() : bool {
        return $this->online;
    }

    /**
     * @param Player $player
     * @param string $home
     * @return bool
     */
    public function teleportToHome(Player $player, string $home): bool
    {
        $arr = $this->homes[strtolower($home)];
        if(($worldName = Functions::getWorldNameFromID($arr['wid'])) === null) return false;
        Server::getInstance()->getWorldManager()->loadWorld($worldName);
        $pos = new Location($arr['x'], $arr['y'], $arr['z'], Server::getInstance()->getWorldManager()->getWorldByName($worldName), $arr['yaw'], $arr['pitch']);
        $pos->getWorld()->loadChunk($pos->getFloorX() >> 4, $pos->getFloorZ() >> 4);
        $player->teleport($pos);
        return true;
    }

    /**
     * @return string
     */
    public function getHomesString(): string
    {
        $home = array_keys($this->homes);
        return implode(", ", $home);
    }

    /**
     * @param string $home
     * @return bool
     */
    public function hasHome(string $home): bool
    {
        return isset($this->homes[strtolower($home)]);
    }

    /**
     * @param string $home
     * @return array
     */
    public function getHome(string $home): array
    {
        return $this->homes[strtolower($home)];
    }

    /**
     * @return bool
     */
    public function hasHomes(): bool
    {
        return count($this->homes) > 0;
    }

    /**
     * @param string $home
     * @param string $wid
     * @param Location $pos
     * @return void
     */
    public function updateHome(string $home, string $wid, Location $pos): void
    {
        $home = strtolower($home);
        $this->homes[$home]['x'] = $pos->getFloorX();
        $this->homes[$home]['y'] = $pos->getFloorY();
        $this->homes[$home]['z'] = $pos->getFloorZ();
        $this->homes[$home]['wid'] = $wid;
        $this->homes[$home]['yaw'] = $pos->getYaw();
        $this->homes[$home]['pitch'] = $pos->getPitch();
    }

    /**
     * @param string $home
     * @return void
     */
    public function removeHome(string $home): void
    {
        unset($this->homes[strtolower($home)]);
    }

}
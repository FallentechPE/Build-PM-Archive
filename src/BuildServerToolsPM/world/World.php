<?php

namespace BuildServerToolsPM\world;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\util\data_object\WhitelistData;
use pocketmine\entity\Location;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;

class World
{

    /** @var int */
    const OWNER = 1, HELPER = 2;

    /** @var string */
    private string $id, $name, $creator, $owner, $desc = "", $motd = "";

    /** @var int */
    private int $creation = 0, $onlinetime = 0, $lastonline = -1, $seshStartTime = 0;

    /** @var int|null */
    private ?int $lastloadtime = null;

    /** @var array */
    private array $homes = [], $banned = [];

    private bool $online = false;

    /** @var ?WhitelistData */
    private ?WhitelistData $whitelistData = null;

    /**
     * @param string $id
     * @param string $name
     * @param string $creator
     * @param string $owner
     */
    public function __construct(string $id, string $name, string $creator, string $owner)
    {
        $this->id = $id;
        $this->name = $name;
        $this->creator = $creator;
        $this->owner = $owner;
    }

    /**
     * @param array $data
     */
    public function setData(array $data): void
    {
        $this->creation = $data["creation_time"];
        $this->desc = $data["description"] ?? "";
        $this->motd = $data["motd"] ?? "";
        $this->homes = (array)json_decode($data['homes'] ?? "", true) ?? [];
        $this->banned = (array)json_decode($data["banned"] ?? "", true) ?? [];
        $this->whitelistData = new WhitelistData($data['whitelistData'] ?? "");
        $this->onlinetime = $data["onlinetime"];
        $this->lastonline = $data["lastonline"];
        $this->setLinkedUserData();
    }

    private function setLinkedUserData() : void {
        if(($owner = Main::getInstance()->getUserManager()->getUserByUuid($this->owner)) !== null)
            $owner->addWorld($this->id, self::OWNER);
        foreach ($this->getWhitelistData()->whitelist as $whitelisted){
            if(($helper = Main::getInstance()->getUserManager()->getUserByUuid($whitelisted)) !== null)
                $helper->addWorld($this->id, self::HELPER);
        }
    }

    /**
     * @return array
     */
    public function getData(): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "owner" => $this->owner,
            "description" => $this->desc,
            "motd" => $this->motd,
            "whitelistData" => json_encode($this->getWhitelistData()),
            "homes" => json_encode($this->homes),
            "banned" => json_encode($this->banned),
            "onlinetime" => $this->onlinetime,
            "lastonline" => $this->lastonline
        ];
    }

    /**
     * @param Player $player
     * @param bool $colored
     * @return string
     */
    public function getWorldStatusByPlayer(Player $player, bool $colored = true) : string {
        if($this->isOwner($player)) $str = ($colored ? "§eOwner" : "Owner");
        else if($this->isBanned($player)) $str = ($colored ? "§4Banned" : "Banned");
        else if($this->isWhitelisted($player)) $str = ($colored ? "§6Helper" : "Helper");
        else if($this->isWorldWhitelisted()) $str = ($colored ? "§cWhitelisted" : "Whitelisted");
        else $str = ($colored ? "§aOpen" : "Open");
        return $str;
    }

    /**
     * @return string
     */
    public function getOwner(): string
    {
        return $this->owner;
    }

    /**
     * @param Player $player
     * @return string
     */
    public function isOwner(Player $player) : string {
        return $this->owner === $player->getUniqueId()->toString();
    }

    /**
     * @param string $owner
     */
    public function setOwner(string $owner): void{
        $this->owner = $owner;
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function isBanned(Player $player) : bool {
        return in_array($player->getUniqueId()->toString(), $this->banned, true);
    }

    /**
     * @param string $name
     * @return Location
     */
    public function getHomeLocation(string $name): Location
    {
        $name = strtolower($name);
        return new Location($this->homes[$name]['x'], $this->homes[$name]['y'], $this->homes[$name]['z'], $this->getWorld(), $this->homes[$name]['yaw'], $this->homes[$name]['pitch']);
    }

    /**
     * @param string $name
     * @param Location $loc
     * @return void
     */
    public function setHome(string $name, Location $loc) : void {
        $name = strtolower($name);
        $this->homes[$name]['x'] = $loc->getFloorX();
        $this->homes[$name]['y'] = $loc->getFloorY();
        $this->homes[$name]['z'] = $loc->getFloorZ();
        $this->homes[$name]['yaw'] = $loc->getYaw();
        $this->homes[$name]['pitch'] = $loc->getPitch();
    }

    /**
     * @param string $name
     */
    public function removeHome(string $name): void
    {
        unset($this->homes[strtolower($name)]);
    }

    /**
     * @param string $home
     * @return bool
     */
    public function hasHome(string $home) : bool {
        return isset($this->homes[$home]);
    }

    /**
     * @return array
     */
    public function getHomes(): array
    {
        return $this->homes;
    }

    /**
     * @param array $banned
     */
    public function setBanned(array $banned): void
    {
        $this->banned = $banned;
    }

    /**
     * @param string $uuid
     * @return bool
     */
    public function isBannedByUuid(string $uuid) : bool {
        return in_array($uuid, $this->banned, true);
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function isAllowedToTeleport(Player $player) : bool {
        if (Configs::isTrusted($player->getDisplayName()) or $this->isOwner($player) or Functions::isManager($player)) return true;
        if ($this->isBanned($player)) return false;
        if ($this->isWorldWhitelisted() && !$this->isWhitelisted($player)) return false;
        return true;
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function isAllowedToEdit(Player $player) : bool {
        if (Configs::isTrusted($player->getDisplayName()) or $this->isOwner($player) or Functions::isManager($player)) return true;
        if ($this->isBanned($player) or !$this->isEditable()) return false;
        if ($this->isWorldWhitelisted() && !$this->isWhitelisted($player)) return false;
        return true;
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
    public function getTotalOnlineTime(): int
    {
        $micro = time();
        if ($this->lastloadtime !== null and ($add = $micro - $this->lastloadtime) > 0) {
            $this->onlinetime += $add;
            $this->lastloadtime = $micro;
            return $this->onlinetime;
        } else return $this->onlinetime;
    }

    public function setOnline(): void
    {
        $this->online = true;
        $this->lastloadtime = time();
        $this->seshStartTime = time();
    }

    public function setOffline(): void
    {
        $this->online = false;
        $this->updateLastOnline();
        $this->update();
    }

    public function updateLastOnline(): void
    {
        $this->lastonline = time();
    }

    /**
     * @return bool
     */
    public function isOnline(): bool{
        return $this->online;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getCreator(): string
    {
        return $this->creator;
    }

    /**
     * @return string
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @param string $name
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @param string $uuid
     * @return bool
     */
    public function isWhitelistedByUuid(string $uuid) : bool {
        return in_array($uuid, $this->getWhitelistData()->whitelist, true);
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function isWhitelisted(Player $player) : bool {
        return in_array($player->getUniqueId()->toString(), $this->getWhitelistData()->whitelist, true);
    }

    /**
     * @return bool
     */
    public function isEditable() : bool {
        return $this->getWhitelistData()->edit;
    }

    /**
     * @return bool
     */
    public function isWorldWhitelisted() : bool {
        return $this->getWhitelistData()->isWhitelisted;
    }

    /**
     * @return string
     */
    public function getDesc(): string
    {
        return $this->desc;
    }

    /**
     * @param string $desc
     */
    public function setDesc(string $desc): void
    {
        $this->desc = $desc;
    }

    /**
     * @return int
     */
    public function getOnlineTime(): int
    {
        return time() - $this->seshStartTime;
    }

    /**
     * @param bool $whitelist
     * @param array $helpers
     * @return void
     */
    public function setWhitelistData(bool $whitelist, array $helpers) : void {
        $this->getWhitelistData()->isWhitelisted = $whitelist;
        $this->getWhitelistData()->whitelist = $helpers;
    }

    /**
     * @return array
     */
    public function getHelpers() : array {
        return array_map(function (string $uuid) : string {
            return Functions::getUsernameFromUUID($uuid);
        }, $this->getWhitelistData()->whitelist);
    }

    /**
     * @return array
     */
    public function getBans() : array {
        return array_map(function (string $uuid) : string {
            return Functions::getUsernameFromUUID($uuid);
        }, $this->banned);
    }

    /**
     * @return array
     */
    public function getBanned(): array
    {
        return $this->banned;
    }

    /**
     * @return string
     */
    public function getMotd(): string
    {
        return $this->motd;
    }

    /**
     * @return bool
     */
    public function hasMotd() : bool {
        return $this->motd !== "";
    }

    /**
     * @return bool
     */
    public function hasDescription() : bool {
        return $this->desc !== "";
    }

    /**
     * @param string $motd
     */
    public function setMotd(string $motd): void
    {
        $this->motd = TextFormat::clean($motd);
    }

    /**
     * @param bool $enabled
     * @return void
     */
    public function setEdit(bool $enabled) : void {
        $this->getWhitelistData()->edit = $enabled;
    }

    public function getWorld() : ?\pocketmine\world\World {
        return Server::getInstance()->getWorldManager()->getWorldByName($this->name);
    }

    /**
     * @return WhitelistData
     */
    public function getWhitelistData(): WhitelistData
    {
        return $this->whitelistData ?? new WhitelistData();
    }

    public function update(): void
    {
        Main::getInstance()->getDataConnector()->executeChange("build.world.update", $this->getData());
    }

}
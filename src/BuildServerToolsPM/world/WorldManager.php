<?php

namespace BuildServerToolsPM\world;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Configs;
use BuildServerToolsPM\event\ManyWorldLoadEvent;
use BuildServerToolsPM\event\ManyWorldUnloadEvent;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;

class WorldManager
{

    /** @var Main */
    private Main $plugin;
    /** @var World[] */
    private array $worlds = [];
    /** @var array */
    private array $pointer = [];

    /**
     * WorldManager constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    public function init(): void
    {
        $this->plugin->getDataConnector()->executeSelect("build.world.load", [], function (array $rows): void {
            $count = 0;
            foreach ($rows as $row) {
                $this->setPointer($row["name"], $row["id"]);
                $world = $this->worlds[$row["id"]] = new World($row["id"], $row["name"], $row['creator'], $row['owner']);
                $world->setData($row);
                ++$count;
            }
            $this->plugin->getLogger()->info("Loaded " . $count . " Worlds!");
        });
        $this->plugin->getDataConnector()->waitAll();
    }

    /**
     * @return World[]
     */
    public function getWorlds(): array {
        return $this->worlds;
    }

    /**
     * @param string $id
     * @param string $oldname
     * @param string $newname
     * @return void
     */
    public function rename(string $id, string $oldname, string $newname) : void {
        unset($this->pointer[$oldname]);
        $this->setPointer($newname, $id);
    }

    /**
     * @param string $name
     * @param string $id
     */
    public function setPointer(string $name, string $id): void
    {
        $this->pointer[$name] = $id;
    }

    /**
     * @param string $name
     * @return World|null
     */
    public function getWorldByName(string $name): ?World
    {
        if (isset($this->pointer[$name])) {
            return $this->getWorld($this->pointer[$name]);
        }
        return null;
    }

    /**
     * @param string $id
     * @return World|null
     */
    public function getWorld(string $id): ?World
    {
        return $this->worlds[$id] ?? null;
    }

    /**
     * @return string
     */
    public function getUniqueId() : string {
        $id = Uuid::uuid4()->toString();
        while (isset($this->worlds[$id])) $id = Uuid::uuid4()->toString();
        return $id;
    }

    /**
     * @param string $name
     * @param User $creator
     * @return void
     */
    public function createWorld(string $name, User $creator): void
    {
        $player = $creator->getPlayer();
        $uuid = $player->getUniqueId()->toString();
        $id = $this->getUniqueId();
        $world = $this->worlds[$id] = new World($id, $name, $uuid, $uuid);
        $this->setPointer($name, $id);
        $creator->addWorld($world->getId(), World::OWNER);
        $this->plugin->getDataConnector()->executeInsert("build.world.create", ["id" => $id, "name" => $name, "creator" => $uuid, "owner" => $uuid]);
        if(!Functions::isBuilder($player)) $world->setWhitelistData(false, []);
        else $world->setWhitelistData(true, []);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return bool
     */
    public function loadByPlayer(Player $player, string $worldName): bool
    {
        if (($world = $this->getWorldByName($worldName)) === null){
            // default worlds
            Functions::giveBuilderToolsPerms($player, Configs::isTrusted($player->getName()));
            return true;
        }
        if(!$world->isAllowedToTeleport($player)) {
            if(!$world->isOnline()) Functions::lazyUnload($worldName);
            Main::sendMessage($player, "§4[Error] §cYou are not allowed to teleport to `$worldName` world.");
            return false;
        }
        Main::sendMessage($player, "Teleported to `$worldName`");
        if($world->hasMotd()) $player->sendTitle("§a§l§oWorld MOTD", $world->getMotd());
        if($world->hasDescription()) Main::sendMessage($player, "World Description - \n" . $world->getDesc());
        Functions::giveBuilderToolsPerms($player, $world->isAllowedToEdit($player));
        if ($world->isOnline()) return true;

        $ev = new ManyWorldLoadEvent($player, $worldName);
        $ev->call();

        $world->setOnline();
        return true;
    }

    /**
     * @param Player $player
     * @param string $worldName
     */
    public function unloadByPlayer(Player $player, string $worldName): void
    {
        if (($world = $this->getWorldByName($worldName)) === null or ($level = $world->getWorld()) === null) return;
        if (!$world->isOnline() or count($level->getPlayers()) > 1) return;
        $ev = new ManyWorldUnloadEvent($player, $worldName);
        $ev->call();
        $world->setOffline();
        Functions::lazyUnload($worldName);
    }

    /**
     * @param string $id
     */
    public function deleteWorld(string $id): void
    {
        $world = $this->getWorld($id);
        $name = $world->getName();
        unset($this->worlds[$id]);
        unset($this->pointer[$name]);
        $this->plugin->getDataConnector()->executeGeneric("build.world.delete", ["id" => $id]);
    }

}
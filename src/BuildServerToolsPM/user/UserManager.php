<?php

namespace BuildServerToolsPM\user;

use BuildServerToolsPM\Main;
use BuildServerToolsPM\util\Values;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class UserManager
{

    /** @var Main */
    private Main $plugin;
    /** @var User[] */
    private array $users = [];
    /** @var array */
    private array $pointer = [];

    /**
     * UserManager constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
        $this->init();
    }

    public function init(): void {
        $this->plugin->getDataConnector()->executeSelect("build.builder.load", [], function (array $rows): void {
            $count = 0;
            foreach ($rows as $row) {
                $this->setPointer($row["uuid"], $row["username"]);
                $user = $this->users[$row["uuid"]] = new User($row["uuid"], $row["username"]);
                $user->setData($row);
                ++$count;
            }
            $this->plugin->getLogger()->info("Loaded " . $count . " Builders 🔨!");
        });
        $this->plugin->getDataConnector()->waitAll();
    }

    /**
     * @param string $uuid
     * @param string $username
     */
    public function setPointer(string $uuid, string $username): void
    {
        $this->pointer[strtolower($username)] = $uuid;
    }

    /**
     * @return User[]
     */
    public function getUsers(): array
    {
        return $this->users;
    }

    /**
     * @param Player $player
     */
    public function setUserOnline(Player $player): void
    {
        if (($user = $this->getUserByPlayer($player)) === null) {
            $this->plugin->getLogger()->info(TextFormat::YELLOW . "Account of `{$player->getDisplayName()}` not found! Creating new Builder 🔨 account...");
            $user = $this->createPlayer($player);
        } else {
            if ($user->isOnline()) {
                $user->getPlayer()->kick(Values::FT_PREFIX . "`{$player->getDisplayName()}` logged in with same UUID!", false);
            }
        }
        $user->setOnline($player);
        $this->setPointer($player->getUniqueId()->toString(), $player->getDisplayName());
    }

    /**
     * Returns if User is set (online or offline both)
     * @param string $name
     * @return User|null
     */
    public function getUser(string $name): ?User
    {
        if (($uuid = $this->getUserUuid($name)) !== null) {
            return $this->users[$uuid] ?? null;
        }
        return null;
    }

    /**
     * @param string $username
     * @return string|null
     */
    public function getUserUuid(string $username): ?string
    {
        return $this->pointer[strtolower($username)] ?? null;
    }

    /**
     * @param Player $player
     * @return User
     */
    public function createPlayer(Player $player): User
    {
        $uuid = $player->getUniqueId()->toString();
        $this->plugin->getDataConnector()->executeInsert("build.builder.create", [
            "uuid" => $uuid,
            "username" => $player->getDisplayName()
        ]);
        $user = $this->users[$uuid] = new User($uuid, $player->getDisplayName());
        $user->setCreation();
        return $user;
    }

    /**
     * @param Player $player
     */
    public function setUserOffline(Player $player): void
    {
        if (($user = $this->getOnlineUserByUuid($player->getUniqueId()->toString())) !== null) {
            $user->setOffline();
        }
    }

    /**
     * Returns User if online or null
     * @param string $name
     * @return User|null
     */
    public function getOnlineUser(string $name): ?User
    {
        if (($uuid = $this->getUserUuid($name)) !== null) {
            if (isset($this->users[$uuid]) && $this->users[$uuid]->isOnline()) {
                return $this->users[$uuid];
            }
        }
        return null;
    }

    /**
     * Returns User if online or null by UUID
     * @param string $uuid
     * @return User|null
     */
    public function getOnlineUserByUuid(string $uuid): ?User
    {
        if (isset($this->users[$uuid]) && $this->users[$uuid]->isOnline()) {
            return $this->users[$uuid];
        }
        return null;
    }

    /**
     * @param string $uuid
     * @return User|null
     */
    public function getUserByUuid(string $uuid): ?User
    {
        return $this->users[$uuid] ?? null;
    }

    /**
     * @param Player $player
     * @return User|null
     */
    public function getUserByPlayer(Player $player): ?User
    {
        return $this->getUserByUuid($player->getUniqueId()->toString());
    }

}
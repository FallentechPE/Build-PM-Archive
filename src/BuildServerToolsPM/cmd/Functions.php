<?php

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Configs;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\task\SendDiscordFile;
use BuildServerToolsPM\user\User;
use BuildServerToolsPM\util\Util;
use BuildServerToolsPM\util\Values;
use FilesystemIterator;
use JsonException;
use LogicException;
use PermsX\PermsX;
use pocketmine\entity\effect\Effect;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\Permissible;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use pocketmine\world\format\io\data\BaseNbtWorldData;
use pocketmine\world\World;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class Functions {

    /** @var Main */
    private Main $plugin;

    /**
     * Functions constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    /**
     * @param string $string
     * @return bool
     */
    public static function isStringValid(string $string): bool
    {
        $allowedchr = str_split(Values::ALLOWED);
        $messagearray = str_split($string);
        foreach ($messagearray as $word) {
            if (!in_array($word, $allowedchr, true)) return false;
        }
        return true;
    }

    /**
     * @param Player $player
     * @param Effect $effect
     * @param bool $enable
     * @return void
     */
    public static function setForeverEffect(Player $player, Effect $effect, bool $enable) : void {
        if(!$enable) {
            $player->getEffects()->remove($effect);
        } else {
            if (!$player->getEffects()->has($effect))
                $player->getEffects()->add(new EffectInstance($effect, 200 * 60 * 20, 3, false));
        }
    }

    /**
     * @param Player $sender
     * @param array $commands
     * @param string $type
     * @param int $page
     * @return bool
     */
    public static function sendCommandsHelp(Player $sender, array $commands, string $type, int $page = 1): bool
    {
        $total = count($commands);
        $pages = ceil($total / 8);
        if ($pages < $page) {
            Main::sendMessage($sender, "§4[Error]§e That page cannot be found.\nLast page = $pages");
            return false;
        }
        $endnum = $page * 8;
        $startnum = $endnum - 7;
        $i = 1;
        $str = TextFormat::DARK_GREEN . "-----------" . TextFormat::AQUA . " [" . TextFormat::GREEN . "$type Help" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------\n";
        foreach ($commands as $command => $description) {
            if ($i >= $startnum and $i <= $endnum)
                $str .= TextFormat::AQUA . "§e/" . TextFormat::GREEN . "§e$command: " . TextFormat::RESET . TextFormat::GRAY . $description . "\n";
            $i++;
        }
        $sender->sendMessage($str . TextFormat::DARK_GREEN . "-----------------" . TextFormat::AQUA . " [" . TextFormat::GREEN . "$page/$pages" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------------");
        return true;
    }

    /**
     * @param User $user
     * @return void
     */
    public static function setNameTag(User $user) : void {
        $player = $user->getPlayer();
        $player->setNameTag("§b<§6<§b< ".self::getRole($player)." §r§a{$player->getDisplayName()}{$user->getSetTag()} §r§b>§6>§b>");
    }

    /**
     * @param User $user
     * @return string
     */
    public static function getProfileView(User $user) : string {
        $str = "Username - " . $user->getUsername();
        $str .= "\nStatus - " . ($user->isOnline() ? "[ONLINE]" : "[OFFLINE]");
        if($user->isOnline())   $str .= "\nOnline - " . Util::getTimePlayed($user->getOnlineTime());
        $str .= "\nWorlds - " . implode(", ", $user->getWorldsOwned());
        $str .= "\nJoins - " . $user->getJoins();
        $str .= "\nCreated - " . Util::readTimestamp($user->getCreation());
        $str .= "\nPlayed - " . Util::getTimePlayed($user->getTotalOnlineTime());
        $str .= "\nHelped - " . implode(", ", $user->getWorldsHelped());
        return $str;
    }

    public static function reportIfServerCrash() : void {
        if (Configs::$isLocal) return;

        $folder = Server::getInstance()->getDataPath() . "crashdumps/";
        if (($files = glob($folder . "*.log")) === false) return;
        $files = array_combine($files, array_map("filemtime", $files));
        arsort($files);
        $latest_file = key($files);
        if (!is_string($latest_file)) return;

        if (($diff = time() - $files[$latest_file]) >= 0 && $diff <= 4)  # crash detection workaround. pm is very annoying
            self::sendDiscordFile($latest_file, Values::CRASH_REPORT_WEBHOOK, "<@&843904884943880193> :loudspeaker:", true);
    }

    /**
     * @param string $file_path
     * @param string $webhook
     * @param string $content
     * @param bool $addServer
     * @return void
     */
    public static function sendDiscordFile(string $file_path, string $webhook, string $content = "", bool $addServer = false) : void
    {
        if (Configs::$isLocal) return;
        if ($addServer) $content .= "\nServer - Build-PM";
        $curlopts = [
            "content" => $content
        ];
        Server::getInstance()->getAsyncPool()->submitTask(new SendDiscordFile($webhook, serialize($curlopts), $file_path));
    }

    /**
     * @param array $result
     * @return void
     */
    public static function backFromDiscord(array $result) : void {
        $success = $result["success"] ?? null;
        if (is_null($success) or !$success) Server::getInstance()->getLogger()->error("§cSending to Discord failed!\n§cDiscord Error Dump - " . print_r($result, true));
    }

    /**
     * @param User $user
     * @return string
     */
    public static function getChatFormat(User $user) : string {
        $player = $user->getPlayer();
        return "§l§f➼ §r§7[".self::getRole($player)."§7] §a{$player->getDisplayName()}{$user->getSetTag()} §f»§r§a ";
    }

    /**
     * @param Player $player
     * @param bool $give
     * @return void
     */
    public static function giveBuilderToolsPerms(Player $player, bool $give) : void {
        $perms = array_merge(Values::BUILDER_TOOLS_PERMS, Values::BLOCK_SNIPER_PERMS);
        if($give) {
            PermsX::getInstance()->getApi()->setMultiplePermissions($player->getName(), $perms, true);
        } else {
            PermsX::getInstance()->getApi()->unsetMultiplePermissions($player->getName(), $perms, true);
        }
    }

    /**
     * @param Player $player
     * @return string
     */
    public static function getRole(Player $player) : string {
        if (Configs::isTrusted($player->getName())) $role = "§b§lManager";
        else if (Functions::isBuilder($player)) $role = "§e§lBuilder";
        else $role = "§f§lGuest";
        return $role;
    }

    /**
     * @param Player $player
     * @return void
     */
    public static function teleportToSpawn(Player $player) : void {
        $warp = Server::getInstance()->getWorldManager()->getDefaultWorld()->getSpawnLocation();
        $warp->getWorld()->loadChunk($warp->getFloorX() >> 4, $warp->getFloorZ() >> 4);
        $pos = $warp->getWorld()->getSafeSpawn($warp);
        $pos->add(0, 1, 0); // add 1 block above
        $player->teleport($pos);
        $player->setSpawn($pos);
    }

    /**
     * @param Permissible $player
     * @return bool
     */
    public static function isBuilder(Permissible $player): bool
    {
        return $player->hasPermission(Values::BUILDER_PERM);
    }

    /**
     * @param Permissible $player
     * @return bool
     */
    public static function isManager(Permissible $player): bool
    {
        return $player->hasPermission(Values::MANAGER_PERM);
    }

    /**
     * @param Permissible $player
     * @return bool
     */
    public static function hasOp(Permissible $player): bool
    {
        return $player->hasPermission(DefaultPermissions::ROOT_OPERATOR);
    }

    /**
     * @param string $playerName
     * @param bool $give
     * @throws JsonException
     */
    public static function setOp(string $playerName, bool $give): void
    {
        if (($player = Server::getInstance()->getPlayerExact($playerName)) !== null) self::giveOp($player, $give);

        if ($give) Configs::$ops[] = strtolower($playerName);
        else unset(Configs::$ops[array_search(strtolower($playerName), Configs::$ops, true)]);

        Configs::$opConfig->setAll(Configs::$ops);
        Configs::$opConfig->save();
    }

    /**
     * @param Player $player
     * @param bool $give
     */
    public static function giveOp(Player $player, bool $give): void
    {
        $player->addAttachment(Main::getInstance(), DefaultPermissions::ROOT_OPERATOR, $give);
    }

    /**
     * @param string $playerName
     * @return bool
     */
    public static function isInOpList(string $playerName): bool
    {
        return (in_array(strtolower($playerName), Configs::$ops, true));
    }

    /**
     * @param string $uuid
     * @return string|null
     */
    public static function getTagNameFromUUID(string $uuid) : ?string {
        if(($tag = Main::getInstance()->getTagManager()->getTag($uuid)) === null) return null;
        return $tag->getName();
    }

    /**
     * @param string $uuid
     * @return string|null
     */
    public static function getUsernameFromUUID(string $uuid) : ?string {
        if(($user = Main::getInstance()->getUserManager()->getUserByUuid($uuid)) === null) return null;
        return $user->getUsername();
    }

    /**
     * @param string $wid
     * @return string|null
     */
    public static function getWorldNameFromID(string $wid) : ?string {
        if(($world = Main::getInstance()->getWorldManager()->getWorld($wid)) === null) return null;
        return $world->getName();
    }

    /**
     * @param string $worldName
     * @return void
     */
    public static function lazyUnload(string $worldName) : void {
        $worldManager = Server::getInstance()->getWorldManager();
        if ($worldManager->isWorldLoaded($worldName)) {
            try {
                $worldManager->unloadWorld($worldManager->getWorldByName($worldName), true);
            } catch (LogicException) {}
        }
    }

    /**
     * @param string $oldname
     * @param string $newname
     * @return bool
     */
    public static function renameWorldFolder(string $oldname, string $newname) : bool {
        Server::getInstance()->getLogger()->info("Renaming $oldname world to $newname...!");
        self::lazyUnload($oldname);

        $from = Server::getInstance()->getDataPath() . "worlds/" . $oldname;
        $to = Server::getInstance()->getDataPath() . "worlds/" . $newname;
        rename($from, $to);

        return self::changeWorldNameNBT($newname);
    }

    /**
     * @param string $folderName
     * @return bool
     */
    public static function changeWorldNameNBT(string $folderName) : bool {
        $worldManager = Server::getInstance()->getWorldManager();
        $worldManager->loadWorld($folderName, true);
        if(!($newWorld = $worldManager->getWorldByName($folderName)) instanceof World
            or !($worldData = $newWorld->getProvider()->getWorldData()) instanceof BaseNbtWorldData) return false;

        $worldData->getCompoundTag()->setString("LevelName", $folderName);
        self::lazyUnload($folderName);
        return true;
    }

    /**
     * @param string $worldName
     * @return void
     */
    public static function deleteWorldFolder(string $worldName) : void {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($worldPath = Server::getInstance()->getDataPath() . "worlds/$worldName", FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        /** @var SplFileInfo $fileInfo */
        foreach($files as $fileInfo) {
            if($filePath = $fileInfo->getRealPath()) {
                if($fileInfo->isFile()) {
                    unlink($filePath);
                } else {
                    rmdir($filePath);
                }
            }
        }
        rmdir($worldPath);
    }

    /**
     * @param Player $player
     * @return void
     */
    public static function giveBuilderIfEligible(Player $player) : void {
        if(Functions::isBuilder($player)) return; // already has builder

        $rank = null;
        if (Configs::isTrusted($player->getName())) $rank = "Manager";
        else if(\Staff\Main::getInstance()->getApi()->isSoftStaff($player->getName()) or \Staff\Main::getInstance()->getApi()->isBuilder($player->getName())) $rank = "Builder";
        if($rank !== null) {
            PermsX::getInstance()->getApi()->setRank($player->getName(), $rank);
            Main::sendMessage($player, "You have been auto-assigned as $rank");
        }
    }

    /**
     * @param string $worldName
     * @param string $duplicateName
     * @return bool
     */
    public static function copyWorld(string $worldName, string $duplicateName) : bool {
        $worldManager = Server::getInstance()->getWorldManager();
        if($worldManager->isWorldLoaded($worldName)) $worldManager->getWorldByName($worldName)->save();

        mkdir(Server::getInstance()->getDataPath() . "worlds/" . $duplicateName);

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(Server::getInstance()->getDataPath() . "worlds/$worldName", FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        /** @var SplFileInfo $fileInfo */
        foreach($files as $fileInfo) {
            if($filePath = $fileInfo->getRealPath()) {
                if($fileInfo->isFile()) {
                    @copy($filePath, str_replace($worldName, $duplicateName, $filePath));
                } else {
                    mkdir(str_replace($worldName, $duplicateName, $filePath));
                }
            }
        }

        return self::changeWorldNameNBT($duplicateName);
    }

    /**
     * @param array $worlds
     * @return void
     */
    public static function setDayForever(array $worlds) : void {
        foreach ($worlds as $worldName) {
            if (($world = Server::getInstance()->getWorldManager()->getWorldByName($worldName)) !== null) {
                $world->setTime(1000);
                $world->stopTime();
                $world->setDifficulty(World::DIFFICULTY_HARD);
            }
        }
    }

    /**
     * @param string $worldName
     * @param string $newName
     * @return void
     */
    public static function pasteNukkitWorld(string $worldName, string $newName) : void {
        mkdir(Values::NUKKIT_WORLD_PATH . $newName);
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(Server::getInstance()->getDataPath() . "worlds/" . $worldName, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        /** @var SplFileInfo $fileInfo */
        foreach($files as $fileInfo) {
            if($filePath = $fileInfo->getRealPath()) {
                if($fileInfo->isFile()) {
                    @copy($filePath, str_replace("build_pm", "build", str_replace($worldName, $newName, $filePath)));
                } else {
                    mkdir(str_replace("build_pm", "build", str_replace($worldName, $newName, $filePath)));
                }
            }
        }
    }

    /**
     * @param string $worldName
     * @return void
     */
    public static function copyNukkitWorld(string $worldName) : void {
        mkdir(Server::getInstance()->getDataPath() . "worlds/" . $worldName);
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(Values::NUKKIT_WORLD_PATH . $worldName, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        /** @var SplFileInfo $fileInfo */
        foreach($files as $fileInfo) {
            if($filePath = $fileInfo->getRealPath()) {
                if($fileInfo->isFile()) {
                    @copy($filePath, str_replace("build", "build_pm", $filePath));
                } else {
                    mkdir(str_replace("build", "build_pm", $filePath));
                }
            }
        }
    }

}
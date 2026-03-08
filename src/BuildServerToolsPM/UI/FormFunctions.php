<?php

namespace BuildServerToolsPM\UI;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\cmd\manyworld\Ban;
use BuildServerToolsPM\cmd\manyworld\Home;
use BuildServerToolsPM\cmd\manyworld\Whitelist;
use BuildServerToolsPM\Configs;
use BuildServerToolsPM\event\ManyWorldCreateEvent;
use BuildServerToolsPM\event\ManyWorldDeleteEvent;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use BuildServerToolsPM\util\Util;
use BuildServerToolsPM\util\Values;
use BuildServerToolsPM\world\World;
use jojoe77777\FormAPI\CustomForm;
use jojoe77777\FormAPI\ModalForm;
use jojoe77777\FormAPI\SimpleForm;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use pocketmine\world\generator\GeneratorManager;
use pocketmine\world\WorldCreationOptions;

final class FormFunctions {

    /** @var Main */
    private Main $plugin;

    /**
     * FormFunctions constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    /**
     * @param Player $player
     * @param string $title
     * @param string $content
     * @param array $buttons
     * @param callable|null $func
     * @param bool $ucfirst
     */
    public function sendSimpleForm(Player $player, string $title, string $content, array $buttons, ?callable $func, bool $ucfirst = false) : void{
        $form = new SimpleForm($func);
        $form->setTitle($title);
        $form->setContent($content);
        foreach ($buttons as $btn) $form->addButton(($ucfirst) ? ucfirst($btn) : $btn);
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $msg
     * @param string $funcName
     * @param array $args
     * @return void
     */
    public function sendResultForm(Player $player, string $msg, string $funcName, array $args = []) : void{
        $this->sendModalForm($player, "§6Result", $msg, ["§2Go back", "§cExit"], function (Player $player, ?bool $data) use ($funcName, $args) {
            if ($data) {
                assert(method_exists($this, $funcName));
                array_unshift($args, $player);
                call_user_func_array(array($this, $funcName), $args);
            }
        });
    }

    /**
     * @param Player $player
     * @param string $title
     * @param string $content
     * @param array $buttons
     * @param callable|null $func
     */
    public function sendModalForm(Player $player, string $title, string $content, array $buttons, ?callable $func) : void {
        $form = new ModalForm($func);
        $form->setTitle($title);
        $form->setContent($content);
        $form->setButton1($buttons[0]);
        $form->setButton2($buttons[1]);
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendPrefMenu(Player $player) : void {
        $form = new CustomForm(null);
        $form->setTitle("Preferences");
        $user = $this->plugin->getUserManager()->getUserByPlayer($player);
        $pref = $user->getPref();

        $form->addToggle("Enable Scoreboard", $pref->scoreboard_enabled);
        $form->addToggle("Enable HUD", $pref->hud_enabled);
        $form->addToggle("Enable NightVision Mode", $pref->nv_enabled);
        $form->addToggle("Enable AutoSprint Mode", $pref->as_enabled);

        $form->setCallable(function (Player $player, ?array $data) use ($user): void {
            if ($data === null) return;

            $user->getPref()->scoreboard_enabled = $data[0];
            $user->getPref()->hud_enabled = $data[1];
            $user->getPref()->nv_enabled = $data[2];
            $user->getPref()->as_enabled = $data[3];
            $user->update();

            $player->setSprinting($user->getPref()->as_enabled);
            Functions::setForeverEffect($player, VanillaEffects::NIGHT_VISION(), $user->getPref()->nv_enabled);

            $player->sendMessage(TextFormat::GREEN . "Server Preferences saved!");
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendTagMenu(Player $player) : void {
        $tags = $buttons = ["Create", "Reset", "Delete"];
        $latesttags = array_reverse($this->plugin->getTagManager()->getTags());
        foreach ($latesttags as $id => $tag){
            $tags[] = $id;
            $buttons[] = '§l§b[§r' . $tag->getName() . '§r§l§b]§r' . "\n§7" . Functions::getUsernameFromUUID($tag->getCreator());
        }

        $this->sendSimpleForm($player, "Tags", "", $buttons, function (Player $player, ?int $data) use ($tags) : void {
            if($data === null) return;

            $user = $this->plugin->getUserManager()->getOnlineUser($player->getName());
            if($data === 0) {
                $this->sendTagCreateMenu($player);
            } else if ($data === 1) {
                if(($tag = $this->plugin->getTagManager()->getTag($user->getSeltag())) !== null) $tag->removeEquippedBy($user->getUuid());
                $user->setSeltag(null);
                $this->sendResultForm($player, "You have successfully reset your tag!", "sendTagMenu");
            } else if ($data === 2) {
                $this->sendTagDeleteMenu($player);
            } else {
                $tagKey = $tags[$data];
                $tag = $this->plugin->getTagManager()->getTag($tagKey);
                $user->setSeltag($tagKey);
                $tag->addEquippedBy($user->getUuid());
                $this->sendResultForm($player, "You have successfully equipped Tag - {$tag->getName()}", "sendTagMenu");
            }
            Functions::setNameTag($user);
        });
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendProfileMenu(Player $player) : void {
        $users = $buttons = ["Enter Username", "View your profile"];
        foreach ($this->plugin->getUserManager()->getUsers() as $uuid => $user) {
            $str = $user->getUsername();
            $str .= $user->isOnline() ? "§a[ON]" : "§c[OFF]";
            $buttons[] = $str;
            $users[] = $uuid;
        }
        $this->sendSimpleForm($player, "Profile", "", $buttons, function (Player $player, ?int $data) use ($users): void {
            if($data === null) return;

            if($data === 0){
                $this->sendProfileUsernameMenu($player);
                return;
            }
            if($data === 1){
                $this->sendProfileView($player, $this->plugin->getUserManager()->getUserByPlayer($player));
                return;
            }

            $user = $this->plugin->getUserManager()->getUserByUuid($users[$data]);
            $this->sendProfileView($player, $user);
        });
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendProfileUsernameMenu(Player $player) : void {
        $form = new CustomForm(null);
        $form->setTitle("Profile Username");
        $form->addInput("Enter Username", "Username");
        $form->setCallable(function (Player $player, ?array $data) : void {
            if ($data === null or !isset($data[0])) return;

            $username = $data[0];
            if(!Player::isValidUserName($username) or ($user = $this->plugin->getUserManager()->getUser($username)) === null){
                $this->sendResultForm($player, "Username not found!", "sendProfileUsernameMenu");
                return;
            }

            $this->sendProfileView($player, $user);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param User $user
     * @return void
     */
    public function sendProfileView(Player $player, User $user) : void {
        $form = new CustomForm(null);
        $form->setTitle("Profile View");
        $form->addLabel(Functions::getProfileView($user));
        $form->setCallable(function (Player $player, ?array $data) : void {
            if ($data === null) return;

            $this->sendProfileMenu($player);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendTagCreateMenu(Player $player) : void {
        $form = new CustomForm(null);
        $form->setTitle("Tag Create");
        $form->addInput("Enter Tag", "§eGOD");
        $form->setCallable(function (Player $player, ?array $data) : void {
           if ($data === null or !isset($data[0])) return;

            $user = $this->plugin->getUserManager()->getUserByPlayer($player);
            if((count($user->getWorldsOwned()) * Values::MAX_TAGS_PER_WORLD) <= count($user->getTags())){
                $this->sendResultForm($player, "You need to create more builds to unlock more Tag slots.", "sendTagMenu");
                return;
            }
            $tag = $data[0];
            if (!Functions::isStringValid($tag)) {
                $this->sendResultForm($player, "§4[Error]§c Tag not valid, Please do not use special characters!", "sendTagCreateMenu");
                return;
            }
            if (str_contains($tag, "'") or str_contains($tag, '"')) {
                $this->sendResultForm($player, "§4[Error] §cTag cannot contain quotes!", "sendTagCreateMenu");
                return;
            }
            $len = strlen($tag);
            if ($len < 2 or $len > 25) {
                $this->sendResultForm($player, "§4[Error] §cTag needs to be longer than 1 and smaller than 25 characters!", "sendTagCreateMenu");
                return;
            }
            $this->plugin->getTagManager()->createTag($tag, $user);
            $this->sendResultForm($player, "Tag `$tag` §r§fcreated successfully.\n§7Please do not create vulgar/offensive/slur Tags or else you might lose your perms here.", "sendTagMenu");
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendTagDeleteMenu(Player $player) : void {
        $tags = $buttons = [];
        $user = $this->plugin->getUserManager()->getUserByPlayer($player);
        foreach ($user->getTags() as $tagKey) {
            $tag = $this->plugin->getTagManager()->getTag($tagKey);
            $buttons[] = '§l§b[§r' . $tag->getName() . '§r§l§b]§r';
            $tags[] = $tagKey;
        }
        $this->sendSimpleForm($player, "Tag Delete", "", $buttons, function (Player $player, ?int $data) use ($tags) : void {
            if ($data === null) return;

            $user = $this->plugin->getUserManager()->getUserByPlayer($player);
            $tagId = $tags[$data];
            $tag = $this->plugin->getTagManager()->getTag($tagId);
            $this->plugin->getTagManager()->deleteTag($tagId, $user);
            $this->sendResultForm($player, "Tag `{$tag->getName()}` §r§fdeleted successfully.", "sendTagMenu");
        });
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendMWHelpMenu(Player $player) : void{
        $commands = $this->plugin->getManyWorldFactory()->getManyWorldCommands();
        $buttons = [];
        $cmds = [];
        foreach ($commands as $command => $description) {
            $buttons[] = TextFormat::AQUA . "§e/" . TextFormat::GREEN . "§emw $command\n" . TextFormat::RESET . TextFormat::GRAY . $description;
            $cmds[] = $command;
        }
        $this->sendSimpleForm($player, "ManyWorld Help", "", $buttons, function (Player $player, ?int $data) use ($cmds): void {
            if ($data === null or !isset($cmds[$data])) return;
            $this->plugin->getServer()->dispatchCommand($player, "mw $cmds[$data]");
        });
    }

    /**
     * @param Player $player
     * @param string $funcName
     * @param array $args
     * @param bool $allAllowedWorlds
     * @return void
     */
    public function sendWorldSelectMenu(Player $player, string $funcName, array $args = [], bool $allAllowedWorlds = false) : void {
        if(!$allAllowedWorlds)
            $worlds = $this->plugin->getUserManager()->getUserByPlayer($player)->getWorldsOwned();
         else {
            $worlds = [];
            $allworlds = $this->plugin->getWorldManager()->getWorlds();
            foreach ($allworlds as $world) {
                if($world->isAllowedToTeleport($player)) $worlds[] = $world->getName();
            }
        }
        if(empty($worlds)){
            Main::sendMessage($player, "§4[Error]§c You do not own any Worlds to perform this!");
            return;
        }
        $this->sendSimpleForm($player, "ManyWorld Select", "Choose a World -", $worlds, function (Player $player, ?int $data) use ($worlds, $funcName, $args) : void {
            if ($data === null or !isset($worlds[$data])) return;

            assert(method_exists($this, $funcName));
            array_unshift($args, $player, $worlds[$data]);
            call_user_func_array(array($this, $funcName), $args);
        });
    }

    /**
     * @param Player $player
     * @param string|null $worldName
     * @param array $buttonWithFunc
     * @return void
     */
    public function sendArgMenu(Player $player, ?string $worldName, array $buttonWithFunc = []) : void {
        $buttons = array_keys($buttonWithFunc);
        $this->sendSimpleForm($player, "ManyWorld Option", "Choose an Option -", $buttons, function (Player $player, ?int $data) use ($buttons, $buttonWithFunc, $worldName) : void {
            if ($data === null or !isset($buttons[$data])) return;
            $funcName = $buttonWithFunc[$buttons[$data]];

            assert(method_exists($this, $funcName));
            $args = [$player];
            if($worldName !== null) $args[] = $worldName;
            call_user_func_array(array($this, $funcName), $args);
        }, true);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWDescriptionMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Description");
        $form->addLabel("Current Description - \n" . $world->getDesc());
        $form->addInput("New Description -", "Description");
        $form->setCallable(function (Player $player, ?array $data) use ($worldName): void {
            if ($data === null) return;
            $newdesc = $data[1];
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
                return;
            }
            if($newdesc === ""){
                $world->setDesc("");
                $this->sendResultForm($player, "Cleared `$worldName`'s Description!", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
                return;
            }
            if (!Functions::isStringValid($newdesc)) {
                $this->sendResultForm($player, "§4[Error]§c Description not valid, Please do not use special characters!", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
                return;
            }
            if (str_contains($newdesc, "'") or str_contains($newdesc, '"')) {
                $this->sendResultForm($player, "§4[Error] §cDescription cannot contain quotes!", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
                return;
            }
            $world->setDesc($newdesc);
            $this->sendResultForm($player, "Changed `$worldName`'s Description to - `$newdesc`", "sendWorldSelectMenu", ["sendMWDescriptionMenu"]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWEditMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendWorldSelectMenu", ["sendMWEditMenu"]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Edit");
        $form->addToggle("Edit - [If set, only you can edit the world]" . $world->isEditable());
        $form->setCallable(function (Player $player, ?array $data) use ($worldName): void {
            if ($data === null or !isset($data[0])) return;
            $newedit = $data[0];

            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendWorldSelectMenu", ["sendMWEditMenu"]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendWorldSelectMenu", ["sendMWEditMenu"]);
                return;
            }
            $msg = ($data[0] ? "Enabled" : "Disabled") . " `$worldName` world's edit mode.";
            $world->setEdit($newedit);
            $this->sendResultForm($player, $msg, "sendWorldSelectMenu", ["sendMWEditMenu"]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWMotdMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Motd");
        $form->addLabel("Current Motd - \n" . $world->getMotd());
        $form->addInput("New Motd -", "Message of the day");
        $form->setCallable(function (Player $player, ?array $data) use ($worldName): void {
            if ($data === null) return;
            $newmotd = $data[1];
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
                return;
            }
            if($newmotd === ""){
                $world->setMotd("");
                $this->sendResultForm($player, "Cleared `$worldName`'s MOTD!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
                return;
            }
            if (!Functions::isStringValid($newmotd)) {
                $this->sendResultForm($player, "§4[Error]§c MOTD not valid, Please do not use special characters!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
                return;
            }
            if (str_contains($newmotd, "'") or str_contains($newmotd, '"')) {
                $this->sendResultForm($player, "§4[Error] §cMOTD cannot contain quotes!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
                return;
            }
            if (strlen($newmotd) > 20) {
                $this->sendResultForm($player, "§4[Error] §cMOTD can only have 20 letters or numbers!", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
                return;
            }
            $world->setMotd($newmotd);
            $this->sendResultForm($player, "Changed `$worldName`'s MOTD to - `$newmotd`", "sendWorldSelectMenu", ["sendMWMotdMenu"]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWRenameMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Rename");
        $form->addLabel("World - `$worldName`");
        $form->addInput("Rename World", "New Name");
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null or !isset($data[1])) return;
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
                return;
            }

            $newName = $data[1];
            $aValid = array('_', '-');
            if ($newName === "" or !ctype_alnum(str_replace($aValid, '', $newName))) {
                $this->sendResultForm($player, "§4[Error] §cNames can only include letters or numbers. No spaces or special characters. Use underscore or hyphen instead of a space!", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
                return;
            }
            $len = strlen($newName);
            if ($len < 3 or $len > 25) {
                $this->sendResultForm($player, "§4[Error] §cName needs to be longer than 2 and smaller than 25 characters!", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
                return;
            }
            if ($this->plugin->getWorldManager()->getWorldByName($newName) !== null or strtolower($this->plugin->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName()) === strtolower($newName)) {
                $this->sendResultForm($player, "§4[Error] §cWorld with that name already exists!", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
                return;
            }
            if(!Functions::renameWorldFolder($worldName, $newName)){
                $this->sendResultForm($player, "§4[Error] §cThere was some issue renaming that world! Cancelled.", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
                return;
            }
            $world->setName($newName);
            $this->plugin->getWorldManager()->rename($world->getId(), $worldName, $newName);
            $this->sendResultForm($player, "`$worldName` world was successfully renamed to `$newName`. No data was lost!", "sendWorldSelectMenu", ["sendMWRenameMenu"]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWDuplicateMenu(Player $player, string $worldName) : void {
        if($this->plugin->getWorldManager()->getWorldByName($worldName) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
            return;
        }
        if($worldName === $player->getWorld()->getDisplayName()) {
            $this->sendResultForm($player, "§4[Error] §cYou can't be in the same world you wanna duplicate!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Duplicate");
        $form->addLabel("World - `$worldName`");
        $form->addInput("Duplicate World", "New Name");
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null or !isset($data[1])) return;
            if($this->plugin->getWorldManager()->getWorldByName($worldName) === null) {
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
                return;
            }
            if($worldName === $player->getWorld()->getDisplayName()) {
                $this->sendResultForm($player, "§4[Error] §cYou can't be in the same world you wanna duplicate!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
                return;
            }

            $newName = $data[1];
            $aValid = array('_', '-');
            if ($newName === "" or !ctype_alnum(str_replace($aValid, '', $newName))) {
                $this->sendResultForm($player, "§4[Error] §cNames can only include letters or numbers. No spaces or special characters. Use underscore or hyphen instead of a space!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
                return;
            }

            $len = strlen($newName);
            if ($len < 3 or $len > 25) {
                $this->sendResultForm($player, "§4[Error] §cName needs to be longer than 2 and smaller than 25 characters!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
                return;
            }
            if ($this->plugin->getWorldManager()->getWorldByName($newName) !== null or strtolower($this->plugin->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName()) === strtolower($newName)) {
                $this->sendResultForm($player, "§4[Error] §cWorld with that name already exists!", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
                return;
            }

            $ev = new ManyWorldCreateEvent($newName, $player->getUniqueId()->toString());
            $ev->call();
            if ($ev->isCancelled()) return;

            if(!Functions::copyWorld($worldName, $newName)){
                $this->sendResultForm($player, "§4[Error] §cThere was some issue duplicating that world! Cancelled.", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
                return;
            }

            $this->plugin->getWorldManager()->createWorld($newName, $this->plugin->getUserManager()->getUserByPlayer($player));
            if(!Configs::isTrusted($player->getDisplayName())) Configs::$newWorldWait[$player->getDisplayName()] = time() + Values::MAX_WAIT_NEW_WORLD;

            $this->sendResultForm($player, "`$worldName` world was successfully copied to a new world `$newName` with you as Owner.", "sendWorldSelectMenu", ["sendMWDuplicateMenu", [], true]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWSetOwnerMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendWorldSelectMenu", ["sendMWSetOwnerMenu"]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld SetOwner");
        $form->addLabel("World - `$worldName`");
        $form->addInput("New Owner", "Username");
        $form->setCallable(function (Player $player, ?array $data) use($worldName) : void {
            if($data === null or !isset($data[1])) return;

            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)) {
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendWorldSelectMenu", ["sendMWSetOwnerMenu"]);
                return;
            }
            $newowner = $data[1];
            if(($newuser = $this->plugin->getUserManager()->getUser($newowner)) === null){
                $this->sendResultForm($player, "§4[Error] §cNew Owner mentioned was not found on this server!", "sendWorldSelectMenu", ["sendMWSetOwnerMenu"]);
                return;
            }
            if($newuser->getUuid() === $player->getUniqueId()->toString()){
                $this->sendResultForm($player, "§4[Error] §cYou are already the Owner of that World!", "sendWorldSelectMenu", ["sendMWSetOwnerMenu"]);
                return;
            }
            if(!Functions::isBuilder(Server::getInstance()->getOfflinePlayer($newowner))){
                $this->sendResultForm($player, "§4[Error] §c`$newowner` is not a Builder here to get Ownership!", "sendWorldSelectMenu", ["sendMWSetOwnerMenu"]);
                return;
            }

            $user = $this->plugin->getUserManager()->getUserByPlayer($player);
            $user->addWorld($world->getId(), World::HELPER);
            $newuser->addWorld($world->getId(), World::OWNER);
            if($newuser->isOnline()) Main::sendMessage($newuser->getPlayer(), "You have been made Owner of the World `$worldName`. `{$player->getDisplayName()}` has stepped down!");
            $world->setOwner($newuser->getUuid());
            $this->sendResultForm($player, "Gave Ownership of the World `$worldName` to `{$newuser->getUsername()}`", "sendWorldSelectMenu", ["sendMWSetOwnerMenu"]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWInfoMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld!", "sendWorldSelectMenu", ["sendMWInfoMenu", [], true]);
            return;
        }
        $form = new CustomForm(null);
        $ostatus = $world->isOnline() ? "[ONLINE]" : "[OFFLINE]";
        $form->setTitle("ManyWorld Info");
        $form->addLabel("World - `$worldName` $ostatus");
        if($world->isOnline())   $form->addLabel("Online - " . Util::getTimePlayed($world->getOnlineTime()));
        $form->addLabel("Creator - " . Functions::getUsernameFromUUID($world->getCreator()));
        $form->addLabel("Created - " . Util::readTimestamp($world->getCreation()));
        $form->addLabel("Owner - " . Functions::getUsernameFromUUID($world->getOwner()));
        $form->addLabel($world->isEditable() ? "Edit Mode - Yes" : "Edit Mode - No");
        $form->addLabel("Description - '" . $world->getDesc() . "'");
        $form->addLabel("MOTD - '" . $world->getMotd() . "'");
        $form->addLabel("Status - " . $world->getWorldStatusByPlayer($player));
        $form->addLabel("Homes - " . implode(", ", array_keys($world->getHomes())));
        $form->addLabel("Played - " . Util::getTimePlayed($world->getTotalOnlineTime()));
        $form->addLabel("Helpers - " . implode(", ", $world->getHelpers()));
        $form->setCallable(function (Player $player, ?array $data) : void {
            if ($data === null) return;
            $this->sendWorldSelectMenu($player, "sendMWInfoMenu", [], true);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWDeleteMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendWorldSelectMenu", ["sendMWDeleteMenu"]);
            return;
        }
        $this->sendModalForm($player, "ManyWorld Delete", "Are you sure you want to delete world `$worldName`?", ["Yes", "No"], function (Player $player, ?bool $data) use ($worldName): void {
            if ($data === null or $data === false) return;

            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)) {
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendWorldSelectMenu", ["sendMWDeleteMenu"]);
                return;
            }
            Functions::lazyUnload($worldName);

            $ev = new ManyWorldDeleteEvent($worldName);
            $ev->call();
            if ($ev->isCancelled()) return;

            $user = $this->plugin->getUserManager()->getUserByPlayer($player);
            $user->delWorld($world->getId());
            foreach ($world->getWhitelistData()->whitelist as $helperuuid) {
                if(($helperuser = $this->plugin->getUserManager()->getUserByUuid($helperuuid)) === null) continue;
                $helperuser->delWorld($worldName);
                if($helperuser->isOnline())
                    Main::sendMessage($helperuser->getPlayer(), "World `$worldName` was just deleted by `{$player->getDisplayName()}`!");
            }
            Functions::deleteWorldFolder($worldName);
            $this->plugin->getWorldManager()->deleteWorld($world->getId());
            $this->sendResultForm($player, "Deleted `$worldName` world successfully!", "sendWorldSelectMenu", ["sendMWDeleteMenu"]);
        });
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWHomeSetMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Home");
        $form->addLabel("World - `$worldName`");
        $form->addInput("Add Home", "New or Existing Home Name");
        $form->addLabel("Current Home List - " . implode(", ", array_keys($world->getHomes())));
        $form->setCallable(function (Player $player, ?array $data) : void{
            if ($data === null or !isset($data[1])) return;
            if(($world = $this->plugin->getWorldManager()->getWorldByName($player->getWorld()->getDisplayName())) === null or !$world->isOwner($player)) {
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            $homeName = $data[1];
            if ($homeName === "" or !(ctype_alnum($homeName))) {
                $this->sendResultForm($player, "§4[Error] §cHome names can only include letters or numbers", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            if (strlen($homeName) <= 2 || strlen($homeName) > 8) {
                $this->sendResultForm($player, "§4[Error] §cName needs to be longer than 2 characters and smaller than 8 characters!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            $status = ($world->hasHome($homeName)) ? "updated" : "created";
            $this->sendResultForm($player, "Home `$homeName` $status on world `{$world->getName()}`", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
            $world->setHome($homeName, $player->getLocation());
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWHomeRemoveMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null or !$world->isOwner($player)){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Home");
        $form->addLabel("World - `$worldName`");
        $form->addInput("Delete Home", "Existing Home Name");
        $form->addLabel("Current Home List - " . implode(", ", array_keys($world->getHomes())));
        $form->setCallable(function (Player $player, ?array $data) : void{
            if ($data === null or !isset($data[1])) return;
            if(($world = $this->plugin->getWorldManager()->getWorldByName($player->getWorld()->getDisplayName())) === null or !$world->isOwner($player)) {
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld that you own for this command!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            $homeName = $data[1];
            if(!$world->hasHome($homeName)){
                $this->sendResultForm($player, "§4[Error] §cHome `$homeName` not found on world `{$world->getName()}`", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            $world->removeHome($homeName);
            $this->sendResultForm($player, "Home `$homeName` deleted on world `{$world->getName()}`", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
            $world->setHome($homeName, $player->getLocation());
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWHomeTeleportMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld for this command!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
            return;
        }
        $buttons = array_keys($world->getHomes());
        $this->sendSimpleForm($player, "ManyWorld Home", "`$worldName`'s Homes -", $buttons, function (Player $player, ?int $data) use ($buttons) : void {
            if($data === null or !isset($buttons[$data])) return;

            if(($world = $this->plugin->getWorldManager()->getWorldByName($player->getWorld()->getDisplayName())) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld needs to be a ManyWorld for this command!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            $homeName = $buttons[$data];
            if(!$world->hasHome($homeName)){
                $this->sendResultForm($player, "§4[Error] §cHome `$homeName` not found on world `{$world->getName()}`!", "sendArgMenu", [$player->getWorld()->getDisplayName(), Home::$args]);
                return;
            }
            $home = $world->getHomeLocation($homeName);
            $home->getWorld()->loadChunk($home->getFloorX() >> 4, $home->getFloorZ() >> 4);
            $player->teleport($home, $home->getYaw(), $home->getPitch());
            Main::sendMessage($player, "Teleporting to `$homeName` home...");
        });
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWBanAddMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Ban::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Ban");
        $form->addInput("Add Ban", "Username 1");
        $form->addInput("Add Ban", "Username 2");
        $form->addInput("Add Ban", "Username 3");
        $form->addLabel("Current Ban List - " . implode(", ", $world->getBans()));
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null) return;
            if(!Functions::isBuilder($player)){
                Main::sendMessage($player, "§4[Error] §cYou dont have Builder anymore!");
                return;
            }
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Ban::$args]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendArgMenu", [$worldName, Ban::$args]);
                return;
            }
            $ndata = array_splice($data, 0, array_key_last($data) - 1);
            $banned = $world->getBanned();
            $nmsg = "Output - ";
            foreach ($ndata as $ndatum) {
                if ($ndatum === "") continue;
                if (($user = $this->plugin->getUserManager()->getUser($ndatum)) === null){
                    $nmsg .= "\nCouldn't find `$ndatum` on server.";
                    continue;
                }
                if($user->getUuid() === $player->getUniqueId()->toString()){
                    $nmsg .= "\nCannot ban yourself.";
                    continue;
                }
                if(Configs::isTrusted($ndatum)){
                    $nmsg .= "\nCannot ban `$ndatum` on any world.";
                    continue;
                }
                if($world->isWhitelistedByUuid($user->getUuid())){
                    $nmsg .= "\nCannot ban `$ndatum` since they are helper. Please remove them from Helper first.";
                    continue;
                }
                if($world->isBannedByUuid($user->getUuid())){
                    $nmsg .= "\nCannot ban `$ndatum` as they are already banned.";
                    continue;
                }
                if($user->isOnline()){
                    $player = $user->getPlayer();
                    Main::sendMessage($player, "§6You were banned on World §a`$worldName`");
                    if($player->getWorld()->getDisplayName() === $worldName)    Functions::teleportToSpawn($player);
                }
                $nmsg .= "\nBanned `$ndatum` from world `$worldName`.";
                $banned[] = $user->getUuid();
            }
            $world->setBanned($banned);
            $this->sendResultForm($player, $nmsg, "sendArgMenu", [$worldName, Ban::$args]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWBanRemoveMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Ban::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Ban");
        $form->addInput("Remove Ban", "Username 1");
        $form->addInput("Remove Ban", "Username 2");
        $form->addInput("Remove Ban", "Username 3");
        $form->addLabel("Current Ban List - " . implode(", ", $world->getBans()));
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null) return;
            if(!Functions::isBuilder($player)){
                Main::sendMessage($player, "§4[Error] §cYou dont have Builder anymore!");
                return;
            }
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Ban::$args]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendArgMenu", [$worldName, Ban::$args]);
                return;
            }
            $ndata = array_splice($data, 0, array_key_last($data) - 1);
            $banned = $world->getBanned();
            $nmsg = "Output - ";
            foreach ($ndata as $ndatum) {
                if ($ndatum === "") continue;
                if (($user = $this->plugin->getUserManager()->getUser($ndatum)) === null){
                    $nmsg .= "\nCouldn't find `$ndatum` on server.";
                    continue;
                }
                if($user->getUuid() === $player->getUniqueId()->toString()){
                    $nmsg .= "\nYou are not banned.";
                    continue;
                }
                if(!$world->isBannedByUuid($user->getUuid())){
                    $nmsg .= "\nCannot unban `$ndatum` as they are not banned.";
                    continue;
                }
                if($user->isOnline()){
                    $player = $user->getPlayer();
                    Main::sendMessage($player, "§6You were unbanned on World §a`$worldName`");
                }
                $nmsg .= "\nUnbanned `$ndatum` from world `$worldName`.";
                if (($key = array_search($user->getUuid(), $banned, true)) !== false) unset($banned[$key]);
            }
            $world->setBanned($banned);
            $this->sendResultForm($player, $nmsg, "sendArgMenu", [$worldName, Ban::$args]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWWhitelistSetMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Whitelist");
        $form->addToggle("Toggle Whitelist", $world->isWorldWhitelisted());
        $form->addLabel("Current Helpers - " . implode(", ", $world->getHelpers()));
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null or !isset($data[0])) return;
            if(!Functions::isBuilder($player)){
                Main::sendMessage($player, "§4[Error] §cYou dont have Builder anymore!");
                return;
            }
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
                return;
            }
            $whitelist = $data[0];
            $msg = ($data[0] ? "Enabled" : "Disabled") . " `$worldName` world's whitelist.";
            $world->setWhitelistData($whitelist, $world->getWhitelistData()->whitelist);
            $this->sendResultForm($player, $msg, "sendArgMenu", [$worldName, Whitelist::$args]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWWhitelistAddMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Whitelist");
        $form->addInput("Add Helper", "Username 1");
        $form->addInput("Add Helper", "Username 2");
        $form->addInput("Add Helper", "Username 3");
        $form->addLabel("Current Helpers - " . implode(", ", $world->getHelpers()));
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null) return;
            if(!Functions::isBuilder($player)){
                Main::sendMessage($player, "§4[Error] §cYou dont have Builder anymore!");
                return;
            }
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
                return;
            }
            $ndata = array_splice($data, 0, array_key_last($data) - 1);
            $helpers = $world->getWhitelistData()->whitelist;
            $nmsg = "Output - ";
            foreach ($ndata as $ndatum) {
                if ($ndatum === "") continue;
                if (($user = $this->plugin->getUserManager()->getUser($ndatum)) === null){
                    $nmsg .= "\nCouldn't find `$ndatum` on server.";
                    continue;
                }
                if($user->getUuid() === $player->getUniqueId()->toString()){
                    $nmsg .= "\nCannot add yourself as helper.";
                    continue;
                }
                if($world->isBannedByUuid($user->getUuid())){
                    $nmsg .= "\nCannot add banned player `$ndatum` as helper.";
                    continue;
                }
                if($world->isWhitelistedByUuid($user->getUuid())){
                    $nmsg .= "\nCannot add `$ndatum` as helper as they are already helper.";
                    continue;
                }
                if($user->isOnline()){
                    Main::sendMessage($user->getPlayer(), "§6You were added as Helper on World §a`$worldName`");
                }
                $nmsg .= "\nAdded `$ndatum` as helper.";
                $helpers[] = $user->getUuid();
            }
            $world->setWhitelistData($world->isWorldWhitelisted(), $helpers);
            $this->sendResultForm($player, $nmsg, "sendArgMenu", [$worldName, Whitelist::$args]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $worldName
     * @return void
     */
    public function sendMWWhitelistDelMenu(Player $player, string $worldName) : void {
        if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
            $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
            return;
        }
        $form = new CustomForm(null);
        $form->setTitle("ManyWorld Whitelist");
        $form->addInput("Remove Helper", "Username 1");
        $form->addInput("Remove Helper", "Username 2");
        $form->addInput("Remove Helper", "Username 3");
        $form->addLabel("Current Helpers - " . implode(", ", $world->getHelpers()));
        $form->setCallable(function (Player $player, ?array $data) use ($worldName) : void {
            if ($data === null) return;
            if(!Functions::isBuilder($player)){
                Main::sendMessage($player, "§4[Error] §cYou dont have Builder anymore!");
                return;
            }
            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found on server anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
                return;
            }
            if(!$world->isOwner($player)){
                $this->sendResultForm($player, "§4[Error] §cYou dont own the World anymore!", "sendArgMenu", [$worldName, Whitelist::$args]);
                return;
            }
            $ndata = array_splice($data, 0, array_key_last($data) - 1);
            $helpers = $world->getWhitelistData()->whitelist;
            $nmsg = "Output - ";
            foreach ($ndata as $ndatum) {
                if ($ndatum === "") continue;
                if (($user = $this->plugin->getUserManager()->getUser($ndatum)) === null){
                    $nmsg .= "\nCouldn't find `$ndatum` on server.";
                    continue;
                }
                if($user->getUuid() === $player->getUniqueId()->toString()){
                    $nmsg .= "\nCannot remove yourself from helper.";
                    continue;
                }
                if(!$world->isWhitelistedByUuid($user->getUuid())){
                    $nmsg .= "\nCannot remove `$ndatum` as they are not helper.";
                    continue;
                }
                if($user->isOnline()){
                    $player = $user->getPlayer();
                    Main::sendMessage($player, "§6You were removed as Helper on World §a`$worldName`");
                    if($player->getWorld()->getDisplayName() === $worldName)    Functions::teleportToSpawn($player);
                }
                $nmsg .= "\nRemoved `$ndatum` as helper.";
                if (($key = array_search($user->getUuid(), $helpers, true)) !== false) unset($helpers[$key]);
            }
            $world->setWhitelistData($world->isWorldWhitelisted(), $helpers);
            $this->sendResultForm($player, $nmsg, "sendArgMenu", [$worldName, Whitelist::$args]);
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendMWListMenu(Player $player) : void {
        $worlds = $buttons = [];
        $allworlds = array_reverse($this->plugin->getWorldManager()->getWorlds());
        foreach ($allworlds as $world) {
            $worlds[] = $world->getId();
            $buttons[] = "§9{$world->getName()}\n" . $world->getWorldStatusByPlayer($player);
        }
        $this->sendSimpleForm($player, "ManyWorld List", "", $buttons, function (Player $player, ?int $data) use ($worlds) : void {
            if ($data === null) return;
            if (!isset($worlds[$data])) return;

            $worldId = $worlds[$data];
            if(($world = $this->plugin->getWorldManager()->getWorld($worldId)) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found anymore!", "sendMWListMenu");
                return;
            }
            Main::sendMessage($player, "Teleporting to `{$world->getName()}`...");
            Server::getInstance()->getWorldManager()->loadWorld($world->getName(), true);
            $player->teleport($this->plugin->getServer()->getWorldManager()->getWorldByName($world->getName())->getSpawnLocation());
        });
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendMWTeleportMenu(Player $player) : void {
        $buttons = [];
        $worlds = [];
        $user = $this->plugin->getUserManager()->getUserByPlayer($player);
        foreach ($user->getWorldsWithName() as $worldName => $otype) {
            $str = "§9$worldName\n";
            if($otype === World::OWNER) $str .= "§eOwner";
            else if($otype === World::HELPER) $str .= "§6Helper";
            $buttons[] = $str;
            $worlds[] = $worldName;
        }
        $this->sendSimpleForm($player, "ManyWorld Teleport", "", $buttons, function (Player $player, ?int $data) use ($worlds) : void {
            if ($data === null) return;
            if (!isset($worlds[$data])) return;
            $worldName = $worlds[$data];
            if($this->plugin->getWorldManager()->getWorldByName($worldName) === null){
                $this->sendResultForm($player, "§4[Error] §cWorld not found anymore! Please use /mw list to view existing worlds.", "sendMWTeleportMenu");
                return;
            }
            Main::sendMessage($player, "Teleporting to `$worldName`...");
            Server::getInstance()->getWorldManager()->loadWorld($worldName, true);
            $player->teleport($this->plugin->getServer()->getWorldManager()->getWorldByName($worldName)->getSpawnLocation());
        });
    }

//    /**
//     * @param Player $player
//     * @return void
//     */
//    public function sendMWTransferMenu(Player $player) : void {
//        $form = new CustomForm(null);
//        $form->setTitle("Transfer World");
//        $user = $this->plugin->getUserManager()->getUserByPlayer($player);
//        $worlds = $user->getWorldsOwned();
//        $form->addDropdown("Owned World Name -", $worlds);
//        $form->addInput("New Nukkit World -", "Name");
//        $form->setCallable(function (Player $player, ?array $data) use ($worlds) : void {
//            if($data === null or !isset($data[0]) or !isset($data[1])) return;
//
//            $worldName = $worlds[$data[0]];
//            $newName = $data[1];
//
//            if(($world = $this->plugin->getWorldManager()->getWorldByName($worldName)) === null){
//                $this->sendResultForm($player, "§4[Error] §cWorld not found on server!", "sendMWTransferMenu");
//                return;
//            }
//            if(!$world->isOwner($player)){
//                $this->sendResultForm($player, "§4[Error] §cYou dont own the World!", "sendMWTransferMenu");
//                return;
//            }
//            if (is_dir(Values::NUKKIT_WORLD_PATH . $newName)) {
//                $this->sendResultForm($player, "§4[Error] §cWorld `$newName` already exists on the Build-Nukkit server! Please provide a different new name.", "sendMWTransferMenu");
//                return;
//            }
//            Functions::pasteNukkitWorld($worldName, $newName);
//
//            Main::sendMessage($player, "§eYou successfully transfered `$worldName` world to Build-Nukkit server with new name as `$newName`!");
//        });
//        $player->sendForm($form);
//    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendMWFetchMenu(Player $player) : void {
        $form = new CustomForm(null);
        $form->setTitle("Fetch World");
        $form->addInput("Nukkit World Name -", "Name");
        $form->setCallable(function (Player $player, ?array $data) : void {
            if($data === null or !isset($data[0])) return;

            if (isset(Configs::$newWorldWait[$player->getDisplayName()]) && ($time = Configs::$newWorldWait[$player->getDisplayName()]) > time()) {
                $left = $time - time();
                $this->sendResultForm($player, "§4[Error] §cPlease wait §4" . $left . " secs §cto create a new World again!", "sendMWFetchMenu");
                return;
            }
            $user = $this->plugin->getUserManager()->getUserByPlayer($player);
            $name = $data[0];
            $aValid = array('_', '-');
            if ($name === "" or !ctype_alnum(str_replace($aValid, '', $name))) {
                $this->sendResultForm($player, "§4[Error] §cNames can only include letters or numbers. No spaces or special characters. Use underscore or hyphen instead of a space!", "sendMWFetchMenu");
                return;
            }
            $len = strlen($name);
            if ($len < 3 or $len > 25) {
                $this->sendResultForm($player, "§4[Error] §cName needs to be longer than 2 and smaller than 25 characters!", "sendMWFetchMenu");
                return;
            }
            if ($this->plugin->getWorldManager()->getWorldByName($name) !== null or $this->plugin->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName() === $name) {
                $this->sendResultForm($player, "§4[Error] §cWorld with that name already exists!", "sendMWFetchMenu");
                return;
            }
            if (!is_dir(Values::NUKKIT_WORLD_PATH . $name)) {
                $this->sendResultForm($player, "§4[Error] §cWorld `$name` not found on the Build-Nukkit server!", "sendMWFetchMenu");
                return;
            }
            Functions::copyNukkitWorld($name);
            if(!$this->plugin->getServer()->getWorldManager()->loadWorld($name, true)){
                Functions::deleteWorldFolder($name);
                $this->sendResultForm($player, "§4[Error] §cNukkit World `$name` is corrupted and couldnt be loaded!", "sendMWFetchMenu");
                return;
            }

            $ev = new ManyWorldCreateEvent($name, $player->getUniqueId()->toString());
            $ev->call();
            if ($ev->isCancelled()) return;

            $this->plugin->getWorldManager()->createWorld($name, $user);
            if(!Configs::isTrusted($player->getDisplayName())) Configs::$newWorldWait[$player->getDisplayName()] = time() + Values::MAX_WAIT_NEW_WORLD;
            Main::sendMessage($player, "§eYou successfully fetched a Nukkit World named §b`$name`\n§7Use /mw tp to teleport to the world!");
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @return void
     */
    public function sendMWCreateMenu(Player $player) : void {
        $form = new CustomForm(null);
        $form->setTitle("Create World");
        $form->addInput("World Name -", "Name");
        $form->addInput("Seed [Optional[Int]] -", "", mt_rand());
        $generators = GeneratorManager::getInstance()->getGeneratorList();
        $form->addDropdown("Generator -", $generators);
        $form->setCallable(function (Player $player, ?array $data) use ($generators) : void {
            if($data === null or !isset($data[0])) return;
            if (isset(Configs::$newWorldWait[$player->getDisplayName()]) && ($time = Configs::$newWorldWait[$player->getDisplayName()]) > time()) {
                $left = $time - time();
                $this->sendResultForm($player, "§4[Error] §cPlease wait §4" . $left . " secs §cto create a new World again!", "sendMWCreateMenu");
                return;
            }
            $user = $this->plugin->getUserManager()->getUserByPlayer($player);
            if(!Functions::isBuilder($player) && count($user->getWorldsOwned()) >= Values::MAX_WORLDS_WITHOUT_BUILDER){
                $this->sendResultForm($player, "§4[Error] §cYou can only own " . Values::MAX_WORLDS_WITHOUT_BUILDER . " worlds without Builder!", "sendMWCreateMenu");
                return;
            }
            $name = $data[0];
            $aValid = array('_', '-');
            if ($name === "" or !ctype_alnum(str_replace($aValid, '', $name))) {
                $this->sendResultForm($player, "§4[Error] §cNames can only include letters or numbers. No spaces or special characters. Use underscore or hyphen instead of a space!", "sendMWCreateMenu");
                return;
            }
            $len = strlen($name);
            if ($len < 3 or $len > 25) {
                $this->sendResultForm($player, "§4[Error] §cName needs to be longer than 2 and smaller than 25 characters!", "sendMWCreateMenu");
                return;
            }
            if ($this->plugin->getWorldManager()->getWorldByName($name) !== null or $this->plugin->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName() === $name) {
                $this->sendResultForm($player, "§4[Error] §cWorld with that name already exists!", "sendMWCreateMenu");
                return;
            }
            $seed = $data[1] ?? mt_rand();
            if (!is_numeric($seed)) {
                $this->sendResultForm($player, "§4[Error] §cSeed needs to be numeric!", "sendMWCreateMenu");
                return;
            }
            $generatorName = $generators[$data[2] ?? 0];
            $generator = GeneratorManager::getInstance()->getGenerator($generatorName);
            if($generator === null){
                $this->sendResultForm($player, "§4[Error] §cGenerator selected was not found on server!", "sendMWCreateMenu");
                return;
            }

            $ev = new ManyWorldCreateEvent($name, $player->getUniqueId()->toString());
            $ev->call();
            if ($ev->isCancelled()) return;

            $worldOptions = WorldCreationOptions::create()->setSeed($seed)->setGeneratorClass($generator->getGeneratorClass());
            if(!Server::getInstance()->getWorldManager()->generateWorld($name, $worldOptions)){
                $this->sendResultForm($player, "§4[Error] §cWorld creation failed!", "sendMWCreateMenu");
                return;
            }
            $this->plugin->getWorldManager()->createWorld($name, $user);
            if(!Configs::isTrusted($player->getDisplayName())) Configs::$newWorldWait[$player->getDisplayName()] = time() + Values::MAX_WAIT_NEW_WORLD;
            Main::sendMessage($player, "§eYou successfully created a World named §b`$name`§e using generator §9$generatorName\n§7Use /mw tp to teleport to the world!");
        });
        $player->sendForm($form);
    }

}
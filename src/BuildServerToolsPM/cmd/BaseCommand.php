<?php

declare(strict_types=1);

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\Main;
use BuildServerToolsPM\util\Values;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\player\IPlayer;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use pocketmine\utils\TextFormat;

abstract class BaseCommand extends Command implements PluginOwned
{

    /** @var Main */
    protected Main $plugin;

    /**
     * BaseCommand constructor.
     * @param Main $plugin
     * @param string $name
     * @param string $description
     * @param string $usageMessage
     * @param array $aliases
     * @param string $permission
     */
    public function __construct(Main $plugin, string $name, string $description = "", string $usageMessage = "", array $aliases = [], string $permission = "")
    {
        parent::__construct($name, $description, $usageMessage, $aliases);
        $this->plugin = $plugin;
        if ($permission === "") $permission = "core.hide";
        if (PermissionManager::getInstance()->getPermission($permission) === null) PermissionManager::getInstance()->addPermission(new Permission($permission));
        $this->setPermission($permission);
    }

    /**
     * @param CommandSender $sender
     * @param string $message
     */
    public function sendMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(Values::BUILD_PREFIX . TextFormat::RESET . TextFormat::GOLD . $message);
    }

    /**
     * @param CommandSender $sender
     * @param string $message
     */
    public function sendFTMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(Values::FT_PREFIX . TextFormat::RESET . TextFormat::GOLD . $message);
    }

    /**
     * @param CommandSender $sender
     * @param array $args
     * @param int $max
     * @return bool
     */
    public function checkUsage(CommandSender $sender, array $args, int $max): bool
    {
        if (!isset($args[$max - 1]) or isset($args[$max])) {
            $this->sendMessage($sender, "§6Usage: " . $this->getUsage());
            return false;
        }
        return true;
    }

    /**
     * @return string
     */
    public function getUsage(): string
    {
        return "/" . parent::getName() . " " . parent::getUsage();
    }

    /**
     * @param $userName
     * @return IPlayer
     */
    public function getPlayer($userName): IPlayer
    {
        return ($player = $this->plugin->getServer()->getPlayerExact($userName)) instanceof Player ? $player : $this->plugin->getServer()->getOfflinePlayer($userName);
    }

    public function getOwningPlugin(): Plugin
    {
        return $this->plugin;
    }

    /**
     * @return Plugin
     */
    public function getPlugin(): Plugin
    {
        return $this->plugin;
    }

    /**
     * @param CommandSender $sender
     * @param string $alias
     * @param bool $isConsole
     */
    public function sendUsage(CommandSender $sender, string $alias, bool $isConsole = false): void
    {
        $message = TextFormat::GOLD . "Usage: " . TextFormat::GRAY . "/$alias ";
        $message .= parent::getUsage();
        $this->sendMessage($sender, $message);
    }

}
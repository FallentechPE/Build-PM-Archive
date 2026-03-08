<?php


namespace BuildServerToolsPM\cmd\manyworld;


use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\UI\FormFunctions;
use BuildServerToolsPM\user\User;
use BuildServerToolsPM\user\UserManager;
use BuildServerToolsPM\util\Values;
use BuildServerToolsPM\world\WorldManager;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

abstract class BaseManyWorld
{

    /** @var array */
    public array $list = [], $alias = [];
    /** @var Main */
    public Main $plugin;
    /** @var WorldManager */
    public WorldManager $wm;
    /** @var UserManager */
    public UserManager $um;
    /** @var FormFunctions */
    public FormFunctions $form;
    /** @var Functions */
    public Functions $func;
    /** @var string */
    public string $command = "", $info = "";
    /** @var bool */
    protected bool $requiresPlayer = true;

    /**
     * @param Main $plugin
     * @param string $command
     * @param string $info
     * @param array $alias
     */
    public function __construct(Main $plugin, string $command, string $info = "", array $alias = [])
    {
        $this->plugin = $plugin;
        $this->wm = $this->plugin->getWorldManager();
        $this->um = $this->plugin->getUserManager();
        $this->form = $this->plugin->getFormFunctions();
        $this->func = $this->plugin->getFunctions();
        $this->command = $command;
        $this->info = $info;
        $this->alias = $alias;
    }

    /**
     * @return string
     */
    public function getCommand(): string
    {
        return $this->command;
    }

    /**
     * @return array
     */
    public function getAlias(): array
    {
        return $this->alias;
    }

    /**
     * @param CommandSender $sender
     * @param string $message
     */
    public function sendMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(Values::BUILD_PREFIX . $message);
    }

    /**
     * Basic checks here
     * @param CommandSender $sender
     * @param array $args
     */
    public function firstRun(CommandSender $sender, array $args): void
    {
        if (!$sender instanceof Player && $this->requiresPlayer) {
            $this->sendMessage($sender, "§cRun command in game!");
            return;
        }
        $member = $sender instanceof Player ? $this->um->getUserByPlayer($sender) : null;
        if ($this->requiresPlayer && $sender instanceof Player) {
            $this->secondRun($sender, $member, $args); // player
        } else {
            $this->thirdRun($sender, $args); // console + player + rcon
        }
    }

    /**
     * For only player
     * @param Player $sender
     * @param User $user
     * @param array $args
     */
    public function secondRun(Player $sender, User $user, array $args): void
    {

    }

    /**
     * For console + player + rcon
     * @param CommandSender $sender
     * @param array $args
     */
    public function thirdRun(CommandSender $sender, array $args): void
    {

    }

}
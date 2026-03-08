<?php


namespace BuildServerToolsPM\cmd\manyworld;


use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;

final class ManyWorldFactory
{

    /** @var array */
    public const CMD_CLASSES = [ // set in order for /mw help
        Help::class,
        Create::class,
        Teleport::class,
        Description::class,
        Motd::class,
        Info::class,
        Edit::class,
        SetSpawn::class,
        Home::class,
        SetOwner::class,
        Rename::class,
        MWList::class,
        Whitelist::class,
        Ban::class,
        Duplicate::class,
        Delete::class,
        Fetch::class,
        //Transfer::class,
    ];

    /** @var array */
    public array $commands;

    /** @var Main */
    private Main $plugin;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    /**
     * @return array
     */
    public function getManyWorldCommands(): array
    {
        $arr = [];
        foreach ($this->commands as $cmd => $data) {
            if (($info = $data["instance"]->info) !== "") $arr[$cmd] = $info;
        }
        return $arr;
    }

    public function init() : void
    {
        foreach (self::CMD_CLASSES as $commandClass) {
            /** @var BaseManyWorld $inst */
            $inst = new $commandClass($this->plugin);
            $this->commands[$inst->getCommand()] = ["instance" => $inst, "alias" => $inst->getAlias()];
        }
    }

    /**
     * @param CommandSender $sender
     * @param array $args
     * @return bool
     */
    public function execute(CommandSender $sender, array $args): bool
    {
        $args[0] = strtolower($args[0]);
        if (($inst = $this->commandExists($args[0])) === null) {  // cmd not found
            $args[0] = "help";
            $inst = $this->commandExists($args[0]);
        }
        $inst->firstRun($sender, $args);
        return true;
    }

    /**
     * @param string $command
     * @return BaseManyWorld|null
     */
    public function commandExists(string $command): ?BaseManyWorld
    {
        foreach ($this->commands as $cmd => $data) {
            if ($command == $cmd or in_array($command, $data["alias"], true)) return $data["instance"];
        }
        return null;
    }

}
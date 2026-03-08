<?php

declare(strict_types=1);

namespace BuildServerToolsPM\cmd;

use BuildServerToolsPM\cmd\helper\ClearInv;
use BuildServerToolsPM\cmd\helper\State;
use BuildServerToolsPM\cmd\helper\Thru;
use BuildServerToolsPM\cmd\helper\Timings;
use BuildServerToolsPM\cmd\helper\Top;
use BuildServerToolsPM\cmd\home\DelHome;
use BuildServerToolsPM\cmd\home\Home;
use BuildServerToolsPM\cmd\home\HomeInfo;
use BuildServerToolsPM\cmd\home\Homes;
use BuildServerToolsPM\cmd\home\SetHome;
use BuildServerToolsPM\cmd\op\DeOP;
use BuildServerToolsPM\cmd\op\GiveOP;
use BuildServerToolsPM\cmd\op\OPList;
use BuildServerToolsPM\Main;

final class CommandFactory
{

    /** @var string[] */
    public const COMMAND_CLASSES = [
        ManyWorld::class,
        RTime::class,
        GiveOP::class,
        DeOP::class,
        OPList::class,
        Pref::class,
        DelHome::class,
        Home::class,
        HomeInfo::class,
        Homes::class,
        SetHome::class,
        Tag::class,
        Profile::class,
        Helpme::class,
        Top::class,
        Ping::class,
        State::class,
        Timings::class,
        ClearInv::class,
        Spawn::class,
        Whitelist::class,
        Thru::class,
        Defaultify::class,
    ];

    /** @var Main $plugin */
    private Main $plugin;

    /**
     * CommandFactory constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    public function init(): void
    {
        $commands = [];
        foreach (self::COMMAND_CLASSES as $commandClass) {
            $commands[] = new $commandClass($this->plugin);
        }
        $this->plugin->getServer()->getCommandMap()->registerAll('BuildServerToolsPM', $commands);
    }

}
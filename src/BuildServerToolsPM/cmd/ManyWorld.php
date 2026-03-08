<?php


namespace BuildServerToolsPM\cmd;


use BuildServerToolsPM\cmd\manyworld\ManyWorldFactory;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;

class ManyWorld extends BaseCommand
{

    /**
     * ManyWorld constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'manyworld', 'Many World Command', 'help', ['mw']);
        $this->plugin->setManyWorldFactory(new ManyWorldFactory($plugin));
        $this->plugin->getManyWorldFactory()->init();
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (isset($args[0])) {
            $this->plugin->getManyWorldFactory()->execute($sender, $args);
        } else {
            $this->sendUsage($sender, $commandLabel);
        }
    }

}
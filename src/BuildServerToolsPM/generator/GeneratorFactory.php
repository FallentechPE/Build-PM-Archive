<?php

namespace BuildServerToolsPM\generator;

use BuildServerToolsPM\generator\ender\EnderGenerator;
use BuildServerToolsPM\generator\skyblock\SkyBlockGenerator;
use BuildServerToolsPM\generator\void\VoidGenerator;
use BuildServerToolsPM\Main;
use pocketmine\utils\TextFormat;
use pocketmine\world\generator\GeneratorManager;

final class GeneratorFactory {

    /** @var string[] */
    public const GENERATOR_CLASSES = [
        "ender" => EnderGenerator::class,
        "void" => VoidGenerator::class,
        "emptyworld" => VoidGenerator::class,
        "skyblock" => SkyBlockGenerator::class
    ];

    /** @var Main $plugin */
    private Main $plugin;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin){
        $this->plugin = $plugin;
        $this->init();
    }

    private function init() : void {
        foreach(self::GENERATOR_CLASSES as $name => $class) {
            GeneratorManager::getInstance()->addGenerator($class, $name, fn() => null, true);
        }
        $this->plugin->getServer()->getLogger()->info(TextFormat::DARK_AQUA . "Loaded " . count(self::GENERATOR_CLASSES) . " Custom World Generators!");
    }

}
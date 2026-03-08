<?php

declare(strict_types=1);

namespace BuildServerToolsPM;

use BuildServerToolsPM\cmd\CommandFactory;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\cmd\manyworld\ManyWorldFactory;
use BuildServerToolsPM\db\Connector;
use BuildServerToolsPM\generator\GeneratorFactory;
use BuildServerToolsPM\tag\TagManager;
use BuildServerToolsPM\task\HUDTask;
use BuildServerToolsPM\task\SecondTask;
use BuildServerToolsPM\UI\FormFunctions;
use BuildServerToolsPM\user\UserManager;
use BuildServerToolsPM\util\Values;
use BuildServerToolsPM\world\WorldManager;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\TextFormat;
use poggit\libasynql\DataConnector;

class Main extends PluginBase {

    /** @var Main */
    private static Main $instance;

    /** @var DataConnector */
    private DataConnector $dc;

    /** @var Connector */
    private Connector $connector;

    /** @var WorldManager */
    private WorldManager $worldManager;

    /** @var UserManager */
    private UserManager $userManager;

    /** @var TagManager */
    private TagManager $tagManager;

    /** @var Functions */
    private Functions $functions;

    /** @var FormFunctions */
    private FormFunctions $formFunctions;

    /** @var ManyWorldFactory */
    private ManyWorldFactory $manyWorldFactory;

    /** @var GeneratorFactory */
    private GeneratorFactory $generatorFactory;

    /** @var Configs */
    private Configs $configs;

    /** @var Backup */
    private Backup $backup;

    /**
     * @return Main
     */
    public static function getInstance(): Main {
        return self::$instance;
    }

    /**
     * @return void
     */
    public function onLoad(): void
    {
        $cmds = ["me", "title", "kill", "op", "deop", "state", "timings"];
        foreach($cmds as $c){
            if($cm = $this->getServer()->getCommandMap()->getCommand($c)) $this->getServer()->getCommandMap()->unregister($cm);
        }
        self::$instance = $this;
        $this->setGeneratorFactory(new GeneratorFactory($this));
    }

    public function onEnable(): void
    {
        $this->getServer()->getWorldManager()->setAutoSave(true);
        $this->setConfig();
        $this->setBackup();
        $this->setClasses();
        $this->startTasks();
        $this->getLogger()->info(TextFormat::AQUA . "BuildServerTools-PM has been Enabled!");
    }

    public function onDisable(): void
    {
        Functions::reportIfServerCrash();
        $this->getConnector()->close();
        Configs::saveConfigsOnRestart();
        $this->getLogger()->info(TextFormat::WHITE . "BuildServerTools-PM has been Disabled!");
    }

    private function setConfig() : void {
        $this->configs = new Configs($this);
    }

    private function setBackup() : void {
        $this->backup = new Backup($this, $this->getConfig()->get('database')['mysql']);
        Backup::check();
    }

    private function startTasks() : void {
        $this->getScheduler()->scheduleRepeatingTask(new HUDTask($this), 10);
        $this->getScheduler()->scheduleRepeatingTask(new SecondTask($this), 20);
    }

    private function setClasses(): void
    {
        $this->setConnector(new Connector($this));
        $this->setFunctions(new Functions($this));
        $this->setFormFunctions(new FormFunctions($this));
        $this->setUserManager(new UserManager($this));
        $this->setWorldManager(new WorldManager($this));
        $this->setTagManager(new TagManager($this));
        new EventListener($this);
        new CommandFactory($this);
        Functions::setDayForever([$this->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName()]);
    }

    /**
     * @return Configs
     */
    public function getConfigs(): Configs
    {
        return $this->configs;
    }

    /**
     * @return GeneratorFactory
     */
    public function getGeneratorFactory(): GeneratorFactory
    {
        return $this->generatorFactory;
    }

    /**
     * @param GeneratorFactory $generatorFactory
     */
    public function setGeneratorFactory(GeneratorFactory $generatorFactory): void
    {
        $this->generatorFactory = $generatorFactory;
    }

    /**
     * @return ManyWorldFactory
     */
    public function getManyWorldFactory(): ManyWorldFactory
    {
        return $this->manyWorldFactory;
    }

    /**
     * @param ManyWorldFactory $manyWorldFactory
     */
    public function setManyWorldFactory(ManyWorldFactory $manyWorldFactory): void
    {
        $this->manyWorldFactory = $manyWorldFactory;
    }

    /**
     * @param $sender
     * @param string $message
     * @return void
     */
    public static function sendMessage($sender, string $message): void
    {
        $sender->sendMessage(Values::BUILD_PREFIX . $message);
    }

    /**
     * @return FormFunctions
     */
    public function getFormFunctions(): FormFunctions
    {
        return $this->formFunctions;
    }

    /**
     * @param FormFunctions $formFunctions
     */
    public function setFormFunctions(FormFunctions $formFunctions): void
    {
        $this->formFunctions = $formFunctions;
    }

    /**
     * @return Functions
     */
    public function getFunctions(): Functions
    {
        return $this->functions;
    }

    /**
     * @param Functions $functions
     */
    public function setFunctions(Functions $functions): void
    {
        $this->functions = $functions;
    }

    /**
     * @return WorldManager
     */
    public function getWorldManager(): WorldManager
    {
        return $this->worldManager;
    }

    /**
     * @param WorldManager $worldManager
     */
    public function setWorldManager(WorldManager $worldManager): void
    {
        $this->worldManager = $worldManager;
    }

    /**
     * @return UserManager
     */
    public function getUserManager(): UserManager
    {
        return $this->userManager;
    }

    /**
     * @return TagManager
     */
    public function getTagManager(): TagManager
    {
        return $this->tagManager;
    }

    /**
     * @param TagManager $tagManager
     */
    public function setTagManager(TagManager $tagManager): void
    {
        $this->tagManager = $tagManager;
    }

    /**
     * @param UserManager $userManager
     */
    public function setUserManager(UserManager $userManager): void
    {
        $this->userManager = $userManager;
    }

    /**
     * @return Connector
     */
    public function getConnector(): Connector
    {
        return $this->connector;
    }

    /**
     * @return DataConnector
     */
    public function getDataConnector(): DataConnector
    {
        return $this->dc;
    }

    /**
     * @param Connector $connector
     */
    public function setConnector(Connector $connector): void
    {
        $this->connector = $connector;
        $this->dc = $connector->getConnector();
    }

}
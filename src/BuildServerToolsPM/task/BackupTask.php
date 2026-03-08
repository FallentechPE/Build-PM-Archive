<?php

namespace BuildServerToolsPM\task;

use BuildServerToolsPM\Backup;
use Closure;
use pocketmine\scheduler\AsyncTask;

class BackupTask extends AsyncTask
{

    /** @var array */
    private array $backupFolders, $dbConfig;

    /** @var string */
    private string $backupFolder, $serverFolder;

    /** @var int */
    private int $backupMax;

    /**
     * @param array $backupFolders
     * @param array $dbConfig
     * @param string $backupFolder
     * @param string $serverFolder
     * @param int $backupMax
     * @param Closure $onComplete
     */
    public function __construct(array $backupFolders, array $dbConfig, string $backupFolder, string $serverFolder, int $backupMax, Closure $onComplete)
    {
        $this->backupFolders = $backupFolders;
        $this->dbConfig = $dbConfig;
        $this->backupFolder = $backupFolder;
        $this->serverFolder = $serverFolder;
        $this->backupMax = $backupMax;
        $this->storeLocal("onComplete", $onComplete);
    }

    public function onRun(): void
    {
       Backup::backup($this->backupFolders, $this->dbConfig, $this->backupFolder, $this->serverFolder);
       Backup::clean($this->backupFolder, $this->serverFolder, $this->backupMax);
    }

    public function onCompletion(): void
    {
        $this->fetchLocal("onComplete")();
    }

}
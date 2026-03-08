<?php

namespace BuildServerToolsPM;

use BuildServerToolsPM\task\BackupTask;
use DateTime;
use FilesystemIterator;
use PharData;
use pocketmine\Server;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class Backup {

    /** @var Main */
    private Main $plugin;

    /** @var string */
    private static string $backupFolder, $serverFolder;

    /** @var array */
    private static array $dbConfig = [];

    /** @var array|string[]  */
    private static array $backup_folders_and_files = ["players", "worlds", "plugins", "plugin_data", "resource_packs", "pocketmine.yml", "server.properties", "white-list.txt", "db_backup.sql"];

    /** @var int */
    private const BACKUP_MAX_FILES = 10, BACKUP_EVERY_X_DAY = 1;

    /** @var string */
    private const TAR_FILE_EXTENSION = '.tar.gz';

    /**
     * @param Main $plugin
     * @param array $dbConfig
     */
    public function __construct(Main $plugin, array $dbConfig) {
        $this->plugin = $plugin;

        self::$dbConfig = $dbConfig;
        $this->setFolders();
    }

    public function setFolders() : void {
        self::$serverFolder = $this->plugin->getServer()->getDataPath();
        self::$backupFolder = $this->plugin->getServer()->getDataPath() . "server_backups" . DIRECTORY_SEPARATOR;
        if (!file_exists(self::$backupFolder))
            mkdir(self::$backupFolder, 0777, true);
    }

    public static function check() : void {
        Server::getInstance()->getLogger()->info("Checking for backups...");
        if(self::qualifyForBackup()) {
            Server::getInstance()->getLogger()->info("Qualified. Backing up now...");
            Server::getInstance()->getAsyncPool()->submitTask(new BackupTask(self::$backup_folders_and_files, self::$dbConfig, self::$backupFolder,  self::$serverFolder, self::BACKUP_MAX_FILES, function () : void {
                Server::getInstance()->getLogger()->info("Backup completed.");
            }));
        }
    }

    /**
     * @return bool
     */
    public static function qualifyForBackup() : bool {
        if (Configs::$isLocal) return false;

        $files = glob(self::$backupFolder . '*' . self::TAR_FILE_EXTENSION); // returns in alphabetical order
        if(empty($files)) return true;

        // get the latest file
        $filename = basename($files[array_key_last($files)], self::TAR_FILE_EXTENSION);

        // check if file is older than x days
        if(($date_object = DateTime::createFromFormat('Y-m-d', $filename)) === false) return true;
        $diff = date_diff(date_create(), $date_object);
        return $diff->days >= self::BACKUP_EVERY_X_DAY;
    }

    /**
     * @param $backupFolders
     * @param $dbConfig
     * @param string $backupFolder
     * @param string $serverFolder
     * @return void
     */
    public static function backup($backupFolders, $dbConfig, string $backupFolder, string $serverFolder) : void {
        // mysql database backup
        $return_var = $output = null;
        $command = "/usr/bin/mysqldump --column-statistics=0 -u ".$dbConfig['username']." -h ".$dbConfig['host']." -p".$dbConfig['password']." ".$dbConfig['schema']." > ".$serverFolder."db_backup.sql";
        exec($command, $output, $return_var);
        if($return_var) Server::getInstance()->getLogger()->error("Error while dumping database: Code - $return_var. Output - " . print_r($output, true));

        self::backupDirectories($backupFolders, $backupFolder);
    }

    private static function backupDirectories($backupFolders, string $backupFolder) : void {
        $phar = new PharData($backupFolder . date('Y-m-d') . ".tar.gz");
        foreach ($backupFolders as $loc) {
            if (is_dir($loc)) self::customBuildFromDirectory($phar, $loc);
            else  $phar->addFile($loc);
        }
    }

    /**
     * @param PharData $phar
     * @param string $loc
     * @return void
     */
    private static function customBuildFromDirectory(PharData $phar, string $loc): void
    {
        $phar->startBuffering();
        $dirIterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($loc, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $progress = 0;
        $total_files = iterator_count($dirIterator);
        foreach ($dirIterator as $path) {
            if ($path->isDir()) $phar->addEmptyDir($path);
            else    $phar->addFile($path);
            $progress++;
            $percent_complete = round($progress / $total_files * 100);
            $metadata = array('progress' => $percent_complete);
            $phar->setMetadata($metadata);
            if ((int)$percent_complete % 10 === 0)
                echo "Progress: $percent_complete%\n";
        }
        $phar->stopBuffering();
    }

    public static function clean(string $backupFolder, string $serverFolder, int $max) : void {
        $files = glob($backupFolder . '*' . ".tar.gz");
        if(count($files) <= $max) return;

        // delete the oldest files to make room for new ones
        $del_files = array_slice($files, 0, count($files) - $max);
        foreach ($del_files as $file) unlink($file);
        // delete db_backup.sql
        unlink($serverFolder."db_backup.sql");
    }

}
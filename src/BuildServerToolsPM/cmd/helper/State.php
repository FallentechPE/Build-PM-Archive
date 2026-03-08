<?php


namespace BuildServerToolsPM\cmd\helper;


use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use pocketmine\command\CommandSender;
use pocketmine\utils\Process;

class State extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "state", "See server current status");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void
    {
        if(!Functions::isBuilder($sender)){
            $this->sendMessage($sender, "§4[Error] §cNo Perms!");
            return;
        }
        $server = $this->plugin->getServer();
        $str = "§cServer status -" . "\n";
        $rUsage = Process::getRealMemoryUsage();
        $mUsage = Process::getAdvancedMemoryUsage();
        $str .= "§fPlayers: §6" . count($server->getOnlinePlayers()) . "\n";
        $str .= "§fCurrent TPS: §6{$server->getTicksPerSecond()}§7/§620" . "\n";
        $str .= "§fAverage TPS: §6{$server->getTicksPerSecondAverage()}§7/§620" . "\n";
        $str .= "§fCPU Load: §6{$server->getTickUsage()}%" . "\n";
        $tracker = $server->getNetwork()->getBandwidthTracker();
        $str .= "§fNetwork Upload: §6" . round($tracker->getSend()->getAverageBytes() / 1024, 2) . " §7kB/s" . "\n";
        $str .= "§fNetwork Download: §6" . round($tracker->getReceive()->getAverageBytes() / 1024, 2) . " §7kB/s" . "\n";
        $str .= "§fThread Count: §6" . Process::getThreadCount() . "\n";
        $str .= "§fMain thread memory: §6" . number_format(round(($mUsage[0] / 1024) / 1024, 2), 2) . " §7MB\n";
        $str .= "§fHeap memory: §6" . number_format(round(($rUsage[0] / 1024) / 1024, 2), 2) . " §7MB\n";
        $str .= "§fTotal memory: §6" . number_format(round(($mUsage[1] / 1024) / 1024, 2), 2) . " §7MB\n";
        $str .= "§fMaximum memory: §6" . number_format(round(($mUsage[2] / 1024) / 1024, 2), 2) . " §7MB\n";

        $this->sendFTMessage($sender, $str);

    }

}
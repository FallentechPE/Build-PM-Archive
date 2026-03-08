<?php

namespace BuildServerToolsPM\cmd\helper;

use BuildServerToolsPM\cmd\BaseCommand;
use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\player\Player;
use pocketmine\scheduler\BulkCurlTask;
use pocketmine\scheduler\BulkCurlTaskOperation;
use pocketmine\timings\TimingsHandler;
use pocketmine\utils\InternetException;
use pocketmine\utils\InternetRequestResult;
use pocketmine\utils\Utils;
use Webmozart\PathUtil\Path;

class Timings extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "timings", "Timings log");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if(!Functions::hasOp($sender)){
            $this->sendMessage($sender, "§4[Error] §cNo Perms!");
            return;
        }

        if (count($args) !== 1) {
            throw new InvalidCommandSyntaxException();
        }

        $mode = strtolower($args[0]);

        if ($mode === "on") {
            if (TimingsHandler::isEnabled()) {
                $sender->sendMessage(KnownTranslationFactory::pocketmine_command_timings_alreadyEnabled());
                return;
            }
            TimingsHandler::setEnabled();
            Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_enable());

            return;
        } elseif ($mode === "off") {
            TimingsHandler::setEnabled(false);
            Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_disable());
            return;
        }

        if (!TimingsHandler::isEnabled()) {
            $sender->sendMessage(KnownTranslationFactory::pocketmine_command_timings_timingsDisabled());

            return;
        }

        $paste = $mode === "paste";

        if ($mode === "reset") {
            TimingsHandler::reload();
            Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_reset());
        } elseif ($mode === "merged" || $mode === "report" || $paste) {
            $timings = "";
            if ($paste) {
                $fileTimings = Utils::assumeNotFalse(fopen("php://temp", "r+b"), "Opening php://temp should never fail");
            } else {
                $index = 0;
                $timingFolder = Path::join($sender->getServer()->getDataPath(), "timings");

                if (!file_exists($timingFolder)) {
                    mkdir($timingFolder, 0777);
                }
                $timings = Path::join($timingFolder, "timings.txt");
                while (file_exists($timings)) {
                    $timings = Path::join($timingFolder, "timings" . (++$index) . ".txt");
                }

                $fileTimings = fopen($timings, "a+b");
            }
            $lines = TimingsHandler::printTimings();
            foreach ($lines as $line) {
                fwrite($fileTimings, $line . PHP_EOL);
            }

            if ($paste) {
                fseek($fileTimings, 0);
                $data = [
                    "browser" => $agent = $sender->getServer()->getName() . " " . $sender->getServer()->getPocketMineVersion(),
                    "data" => $content = stream_get_contents($fileTimings)
                ];
                fclose($fileTimings);

                $host = "play.fallentech.io/timings"; # changed host

                $sender->getServer()->getAsyncPool()->submitTask(new BulkCurlTask(
                    [new BulkCurlTaskOperation(
                        "http://$host/?upload=true",
                        100,
                        [],
                        [
                            CURLOPT_HTTPHEADER => [
                                "User-Agent: $agent",
                                "Content-Type: application/x-www-form-urlencoded"
                            ],
                            CURLOPT_POST => 1,
                            CURLOPT_POSTFIELDS => http_build_query($data),
                            CURLOPT_AUTOREFERER => false,
                            CURLOPT_FOLLOWLOCATION => true
                        ]
                    )],
                    function (array $results) use ($sender, $host): void {
                        /** @phpstan-var array<InternetRequestResult|InternetException> $results */
                        if ($sender instanceof Player && !$sender->isOnline()) { // TODO replace with a more generic API method for checking availability of CommandSender
                            return;
                        }
                        $result = $results[0];
                        if ($result instanceof InternetException) {
                            $sender->getServer()->getLogger()->logException($result);
                            return;
                        }
                        $response = json_decode($result->getBody(), true);
                        if (is_array($response) && isset($response["id"])) {
                            Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_timingsRead(
                                "http://" . $host . "/?id=" . $response["id"]));
                        } else {
                            Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_pasteError());
                        }
                    }
                ));
            } else {
                fclose($fileTimings);
                Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_timingsWrite($timings));
            }
        } else {
            throw new InvalidCommandSyntaxException();
        }
    }

}
<?php

namespace BuildServerToolsPM;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\user\UserManager;
use BuildServerToolsPM\world\WorldManager;
use PermsX\event\RankChangeEvent;
use pocketmine\block\BlockLegacyIds;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\object\ExperienceOrb;
use pocketmine\entity\object\FallingBlock;
use pocketmine\entity\object\ItemEntity;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockGrowEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityExplodeEvent;
use pocketmine\event\entity\EntityMotionEvent;
use pocketmine\event\entity\EntitySpawnEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerLoginEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;

class EventListener implements Listener
{

    /** @var Main */
    private Main $plugin;
    /** @var UserManager */
    private UserManager $um;
    /** @var WorldManager */
    private WorldManager $wm;

    /**
     * EventListener constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->um = $plugin->getUserManager();
        $this->wm = $plugin->getWorldManager();
        $plugin->getServer()->getPluginManager()->registerEvents($this, $plugin);
    }

    /**
     * @param EntityTeleportEvent $event
     * @return void
     * @priority MONITOR
     */
    public function onTeleport(EntityTeleportEvent $event) : void{
        $entity = $event->getEntity();
        if(!$entity instanceof Player) return;
        if($event->getFrom()->getWorld()->getDisplayName() === $event->getTo()->getWorld()->getDisplayName()) return;
        // Player World change event
        $player = $entity;
        if(!$this->wm->loadByPlayer($player, $event->getTo()->getWorld()->getDisplayName())){
            $event->cancel();
            return;
        }
        if(!$event->isCancelled()) $this->wm->unloadByPlayer($player, $event->getFrom()->getWorld()->getDisplayName());
    }

    /**
     * @param PlayerJoinEvent $event
     * @return void
     */
    public function onJoin(PlayerJoinEvent $event) : void {
        $player = $event->getPlayer();
        $event->setJoinMessage("");
        $player->sendMessage("§r§f⟾ §6Welcome to the §bFallenTech Build Server§f-§b§lPM §r§f⟽");
        $player->sendMessage("§r§f⟾ §9If you're new, please contact Head-Builder for instructions! §r§f⟽");
        $player->sendMessage("§r§f⟾ §7Use /mw h for ManyWorld Help! §r§f⟽");

        $msg = "➼§7[§a+§7] §a{$player->getDisplayName()} §ejoined the game!";
        Server::getInstance()->broadcastMessage($msg);

        $this->um->setUserOnline($player);

        $user = $this->plugin->getUserManager()->getUserByPlayer($player);
        Functions::setNametag($user);
        Functions::teleportToSpawn($player);
        Functions::setForeverEffect($player, VanillaEffects::NIGHT_VISION(), $user->getPref()->nv_enabled);
        Functions::giveOp($player, Functions::isInOpList($player->getName()));
        $player->setGamemode(GameMode::CREATIVE());
    }

    /**
     * @param RankChangeEvent $event
     * @return void
     */
    public function onUserDataLoad(RankChangeEvent $event) : void {
        $player = $event->getPlayer();
        if ($event->getNewGroup() or !$player instanceof Player) return;
        Functions::giveBuilderIfEligible($player);
    }

    /**
     * @param PlayerRespawnEvent $event
     */
    public function onRespawn(PlayerRespawnEvent $event) : void {
        $player = $event->getPlayer();
        $user = $this->um->getUserByPlayer($player);
        Functions::setForeverEffect($player, VanillaEffects::NIGHT_VISION(), $user->getPref()->nv_enabled);
    }

    /**
     * @param PlayerLoginEvent $event
     * @return void
     */
    public function onLogin(PlayerLoginEvent $event) : void {
        $playerName = $event->getPlayer()->getName();
        if(Configs::$isWhitelisted and !$this->plugin->getServer()->getWhitelisted()->exists($playerName, true) and !\Staff\Main::getInstance()->getApi()->isSoftStaff($playerName)) {
            $event->setKickMessage("§cYou are not whitelisted on this server!");
            $event->cancel();
        }
    }

    /**
     * @param PlayerMoveEvent $event
     */
    public function onMove(PlayerMoveEvent $event) : void {
        if($this->um->getUserByPlayer($event->getPlayer())?->getPref()->as_enabled
            and ($event->getTo()->getFloorX() !== $event->getFrom()->getFloorX() || $event->getTo()->getFloorZ() !== $event->getFrom()->getFloorZ())) $event->getPlayer()->setSprinting();
    }

    /**
     * @param PlayerCreationEvent $event
     */
    public function onPlayerCreation(PlayerCreationEvent $event): void
    {
        $event->setPlayerClass(Builder::class);
    }

    /**
     * @param PlayerMoveEvent $event
     * @return void
     */
    public function onMoveSponge(PlayerMoveEvent $event) : void {
        $player = $event->getPlayer();
        if($this->plugin->getServer()->getWorldManager()->getDefaultWorld()->getDisplayName() !== $player->getWorld()->getDisplayName()) return;
        $from = $event->getFrom();
        $to = $event->getTo();
        if ($from->getWorld()->getBlockAt($from->getFloorX(), $from->getFloorY() - 1, $from->getFloorZ())->getId() === BlockLegacyIds::SPONGE) {
            $player->setMotion((new Vector3($to->getFloorX() - $from->getFloorX(), $to->getFloorY() - $from->getFloorY(), $to->getFloorZ() - $from->getFloorZ()))->multiply(3));
        }
    }

    /**
     * @param PlayerChatEvent $event
     */
    public function onChat(PlayerChatEvent $event) : void {
        if ($event->isCancelled()) return;

        $player = $event->getPlayer();
        $user = $this->plugin->getUserManager()->getUserByPlayer($player);

        $message = TextFormat::clean($event->getMessage());
        if (str_replace(' ', '', $message) === "") {
            $event->cancel();
            return;
        }

        $message = ucfirst($message);
        $event->setFormat(Functions::getChatFormat($user) . $message);
    }

    /**
     * @param EntitySpawnEvent $event
     */
    public function onSpawn(EntitySpawnEvent $event): void
    {
        $entity = $event->getEntity();
        if ($entity instanceof FallingBlock || $entity instanceof ExperienceOrb || $entity instanceof ItemEntity) $entity->flagForDespawn(); // lag fix
    }

    /**
     * @param EntityExplodeEvent $event
     */
    public function onExplode(EntityExplodeEvent $event): void
    {
        $event->cancel();
    }

    /**
     * @param EntityMotionEvent $ev
     */
    public function onEntityMotion(EntityMotionEvent $ev): void
    {
        $entity = $ev->getEntity();
        if ($entity instanceof Living && !$entity instanceof Human) {
            $ev->cancel();
        }
    }

    /**
     * @param EntityDamageEvent $event
     */
    public function onDamage(EntityDamageEvent $event): void
    {
        $player = $event->getEntity();
        if ($player instanceof Player) {
            Functions::setNameTag($this->um->getUserByPlayer($player));
            $event->cancel();
        }
    }

    /**
     * @param PlayerExhaustEvent $event
     */
    public function onExhaust(PlayerExhaustEvent $event): void
    {
        $event->cancel();
    }

    /**
     * @param PlayerQuitEvent $event
     */
    public function onQuit(PlayerQuitEvent $event) : void {
        $player = $event->getPlayer();
        $event->setQuitMessage("");
        $msg = "➼§7[§c-§7] §a{$player->getDisplayName()} §cleft the game!";
        Server::getInstance()->broadcastMessage($msg);
        $this->um->setUserOffline($player);
        $this->wm->unloadByPlayer($player, $player->getWorld()->getDisplayName());
    }

    /**
     * @param BlockGrowEvent $event
     * @return void
     */
    public function onBlockGrow(BlockGrowEvent $event) : void {
        $event->cancel();
    }

    /**
     * @param PlayerInteractEvent $event
     * @return void
     */
    public function onInteract(PlayerInteractEvent $event) : void {
        $player = $event->getPlayer();
        $world = $this->wm->getWorldByName($player->getWorld()->getDisplayName());
        if(!Configs::isTrusted($player->getDisplayName()) && ($world === null or !$world->isAllowedToEdit($player))) $event->cancel();
    }

    /**
     * @param BlockBreakEvent $event
     * @return void
     */
    public function onBlockBreak(BlockBreakEvent $event) : void {
        $player = $event->getPlayer();
        $world = $this->wm->getWorldByName($player->getWorld()->getDisplayName());
        if(!Configs::isTrusted($player->getDisplayName()) && ($world === null or !$world->isAllowedToEdit($player))) $event->cancel();
    }

    /**
     * @param BlockPlaceEvent $event
     * @return void
     */
    public function onBlockPlace(BlockPlaceEvent $event) : void {
        $player = $event->getPlayer();
        $world = $this->wm->getWorldByName($player->getWorld()->getDisplayName());
        if(!Configs::isTrusted($player->getDisplayName()) && ($world === null or !$world->isAllowedToEdit($player))) $event->cancel();
    }

}
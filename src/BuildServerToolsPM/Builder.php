<?php

namespace BuildServerToolsPM;

use pocketmine\entity\animation\ArmSwingAnimation;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\item\Durable;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\sound\ItemBreakSound;

class Builder extends Player
{

    private const MAX_REACH_DISTANCE_CREATIVE = 13;
    private const MAX_REACH_DISTANCE_SURVIVAL = 7;

    /**
     * @param Vector3 $pos
     * @return bool
     */
    public function breakBlock(Vector3 $pos): bool
    {
        $this->removeCurrentWindow();

        if ($this->canInteract($pos->add(0.5, 0.5, 0.5), $this->isCreative() ? self::MAX_REACH_DISTANCE_CREATIVE : self::MAX_REACH_DISTANCE_SURVIVAL)) {
            $this->broadcastAnimation(new ArmSwingAnimation($this), $this->getViewers());
            $this->stopBreakBlock($pos);
            $item = $this->inventory->getItemInHand();
            $oldItem = clone $item;
            if ($this->getWorld()->useBreakOn($pos, $item, $this, false)) { // added to remove particles
                if ($this->hasFiniteResources() && !$item->equalsExact($oldItem) && $oldItem->equalsExact($this->inventory->getItemInHand())) {
                    if ($item instanceof Durable && $item->isBroken()) {
                        $this->broadcastSound(new ItemBreakSound());
                    }
                    $this->inventory->setItemInHand($item);
                }
                $this->hungerManager->exhaust(0.025, PlayerExhaustEvent::CAUSE_MINING);
                return true;
            }
        } else {
            $this->logger->debug("Cancelled block break at $pos due to not currently being interactable");
        }

        return false;
    }

}
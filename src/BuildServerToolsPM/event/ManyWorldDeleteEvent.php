<?php

namespace BuildServerToolsPM\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;

class ManyWorldDeleteEvent extends ManyWorldEvent implements Cancellable
{
    use CancellableTrait;
}
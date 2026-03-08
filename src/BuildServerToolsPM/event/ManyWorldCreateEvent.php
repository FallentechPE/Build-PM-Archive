<?php

namespace BuildServerToolsPM\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;

class ManyWorldCreateEvent extends ManyWorldEvent implements Cancellable
{
    use CancellableTrait;

    /** @var string */
    private string $creator;

    /**
     * @param string $name
     * @param string $creator
     */
    public function __construct(string $name, string $creator)
    {
        $this->creator = $creator;
        parent::__construct($name);
    }

    /**
     * @return string
     */
    public function getCreator(): string
    {
        return $this->creator;
    }

}
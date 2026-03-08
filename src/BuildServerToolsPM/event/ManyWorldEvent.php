<?php

namespace BuildServerToolsPM\event;

use pocketmine\event\Event;

class ManyWorldEvent extends Event
{

    /** @var string */
    private string $name;

    /**
     * @param string $name
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

}
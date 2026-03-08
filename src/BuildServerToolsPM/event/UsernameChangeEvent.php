<?php


namespace BuildServerToolsPM\event;


use BuildServerToolsPM\user\User;
use pocketmine\event\Event;

class UsernameChangeEvent extends Event
{

    /** @var string */
    private string $newname;
    /** @var User */
    private User $user;

    public function __construct(User $user, string $newname)
    {
        $this->user = $user;
        $this->newname = $newname;
    }

    /**
     * @return string
     */
    public function getNewname(): string
    {
        return $this->newname;
    }

    /**
     * @return User
     */
    public function getUser(): User
    {
        return $this->user;
    }

}
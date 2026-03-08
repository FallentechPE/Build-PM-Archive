<?php

namespace BuildServerToolsPM\tag;

use BuildServerToolsPM\Main;

class Tag
{

    /** @var string */
    private string $id, $name, $creator;

    /** @var int */
    private int $creation;

    private array $equipped_by = [];

    /**
     * @param string $id
     * @param string $name
     * @param string $creator
     */
    public function __construct(string $id, string $name, string $creator)
    {
        $this->id = $id;
        $this->name = $name;
        $this->creator = $creator;
    }

    /**
     * @return int
     */
    public function getCreation(): int
    {
        return $this->creation;
    }

    /**
     * @return string
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function addEquippedBy(string $uuid) : void {
        $this->equipped_by[] = $uuid;
        $this->update();
    }

    /**
     * @param string $uuid
     * @return void
     */
    public function removeEquippedBy(string $uuid) : void {
        if(($key = array_search($uuid, $this->equipped_by)) !== false) unset($this->equipped_by[$key]);
        $this->update();
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getCreator(): string
    {
        return $this->creator;
    }

    /**
     * @param array $data
     */
    public function setData(array $data): void
    {
        $this->creation = $data["creation_time"];
        $this->equipped_by = (array)json_decode($data['equipped_by'], true) ?? [];
        $this->setLinkedUserData();
    }

    private function setLinkedUserData() : void {
        if(($creator = Main::getInstance()->getUserManager()->getUserByUuid($this->creator)) !== null)
            $creator->addTag($this->id);
        foreach ($this->equipped_by as $user){
            if(($users = Main::getInstance()->getUserManager()->getUserByUuid($user)) !== null)
                $users->setSeltag($this->id);
        }
    }

    /**
     * @return array
     */
    public function getData(): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "creator" => $this->creator,
            "equipped_by" => json_encode($this->equipped_by),
        ];
    }

    public function update(): void
    {
        Main::getInstance()->getDataConnector()->executeChange("build.tag.update", $this->getData());
    }

}
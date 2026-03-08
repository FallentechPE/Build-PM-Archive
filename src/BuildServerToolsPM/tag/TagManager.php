<?php

namespace BuildServerToolsPM\tag;

use BuildServerToolsPM\cmd\Functions;
use BuildServerToolsPM\Main;
use BuildServerToolsPM\user\User;
use BuildServerToolsPM\world\World;
use Ramsey\Uuid\Uuid;

class TagManager
{

    /** @var Main */
    private Main $plugin;
    /** @var Tag[] */
    private array $tags = [];

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    public function init(): void
    {
        $this->plugin->getDataConnector()->executeSelect("build.tag.load", [], function (array $rows): void {
            $count = 0;
            foreach ($rows as $row) {
                $tag = $this->tags[$row["id"]] = new Tag($row["id"], $row["name"], $row['creator']);
                $tag->setData($row);
                ++$count;
            }
            $this->plugin->getLogger()->info("Loaded " . $count . " Tags!");
        });
        $this->plugin->getDataConnector()->waitAll();
    }

    /**
     * @return string
     */
    public function getUniqueId() : string {
        $id = Uuid::uuid4()->toString();
        while (isset($this->tags[$id])) $id = Uuid::uuid4()->toString();
        return $id;
    }

    /**
     * @param string $name
     * @param User $creator
     * @return void
     */
    public function createTag(string $name, User $creator): void
    {
        $player = $creator->getPlayer();
        $uuid = $player->getUniqueId()->toString();
        $id = $this->getUniqueId();
        $this->tags[$id] = new Tag($id, $name, $uuid);
        $creator->addTag($id);
        $this->plugin->getDataConnector()->executeInsert("build.tag.create", ["id" => $id, "name" => $name, "creator" => $uuid]);
    }

    /**
     * @param string $id
     * @param User $creator
     * @return void
     */
    public function deleteTag(string $id, User $creator): void
    {
        unset($this->tags[$id]);
        $creator->removeTag($id);
        $this->plugin->getDataConnector()->executeGeneric("build.tag.delete", ["id" => $id]);
    }

    /**
     * @param string $id
     * @return Tag|null
     */
    public function getTag(string $id): ?Tag
    {
        return $this->tags[$id] ?? null;
    }

    /**
     * @return Tag[]
     */
    public function getTags(): array {
        return $this->tags;
    }

}
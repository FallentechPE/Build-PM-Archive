<?php

namespace BuildServerToolsPM\db;

use BuildServerToolsPM\Main;
use poggit\libasynql\DataConnector;
use poggit\libasynql\libasynql;

class Connector
{

    /** @var Main */
    private Main $plugin;
    /** @var DataConnector */
    private DataConnector $connector;

    /**
     * Connector constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->setConnector();
    }

    /**
     * @return DataConnector
     */
    public function getConnector(): DataConnector
    {
        return $this->connector;
    }

    public function setConnector(): void
    {
        $this->connector = $connector = libasynql::create($this->plugin, $this->plugin->getConfig()->get('database'), ['mysql' => 'mysql.sql']);

        $connector->executeGeneric("build.world.init");
        $connector->executeGeneric("build.builder.init");
        $connector->executeGeneric("build.tag.init");
        $connector->waitAll();
    }

    public function close(): void
    {
        $this->connector->waitAll();
        $this->connector->close();
    }

}
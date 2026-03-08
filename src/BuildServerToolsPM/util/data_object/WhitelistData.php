<?php

namespace BuildServerToolsPM\util\data_object;

class WhitelistData extends JsonObject
{

    /** @var bool */
    public bool $isWhitelisted = true;

    /** @var array */
    public array $whitelist = [];

    /** @var bool */
    public bool $edit = true;

}
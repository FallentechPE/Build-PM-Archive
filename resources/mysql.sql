-- #!mysql
-- #{build

-- # { world

-- # { init
CREATE TABLE IF NOT EXISTS world
(
    id            VARCHAR(50) PRIMARY KEY,
    name          VARCHAR(50),
    creator       VARCHAR(50),
    owner         VARCHAR(50),
    creation_time BIGINT,
    description   TEXT,
    motd          TEXT,
    whitelistData JSON,
    homes         JSON,
    banned        JSON,
    onlinetime    BIGINT DEFAULT 0,
    lastonline    BIGINT
);
-- # }

-- # { load
SELECT *
FROM world;
-- # }

-- # { create
-- #    :id string
-- #    :name string
-- #    :creator string
-- #    :owner string
INSERT INTO world (id, name, creator, owner, creation_time, lastonline)
VALUES (:id, :name, :creator, :owner, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
-- # }

-- # { delete
-- #    :id string
DELETE
FROM world
WHERE id = :id;
-- # }

-- # { update
-- #    :id string
-- #    :name string
-- #    :owner string
-- #    :description ?string
-- #    :motd ?string
-- #    :whitelistData string
-- #    :homes string
-- #    :banned string
-- #    :onlinetime int
-- #    :lastonline int
UPDATE world
SET name=:name,
    owner=:owner,
    description=:description,
    motd=:motd,
    whitelistData=:whitelistData,
    homes=:homes,
    banned=:banned,
    onlinetime=:onlinetime,
    lastonline=:lastonline
WHERE id = :id;
-- # }

-- # }

-- # { builder

-- # { init
CREATE TABLE IF NOT EXISTS builder
(
    uuid VARCHAR(50) PRIMARY KEY,
    username VARCHAR(50),
    pref JSON,
    homes JSON,
    joins BIGINT DEFAULT 1,
    creation    BIGINT,
    onlinetime  BIGINT DEFAULT 0,
    lastonline  BIGINT
);
-- # }

-- # { load
SELECT *
FROM builder;
-- # }

-- # { create
-- #    :uuid string
-- #    :username string
INSERT INTO builder (uuid, username, creation, lastonline)
VALUES (:uuid, :username, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
-- # }

-- # { update
-- #    :uuid string
-- #    :username string
-- #    :pref string
-- #    :homes string
-- #    :joins int
-- #    :onlinetime int
-- #    :lastonline int
UPDATE builder
SET username=:username,
    pref=:pref,
    homes=:homes,
    joins=:joins,
    onlinetime=:onlinetime,
    lastonline=:lastonline
WHERE uuid = :uuid;
-- # }
-- # }

-- # { tag

-- # { init
CREATE TABLE IF NOT EXISTS tag
(
    id            VARCHAR(50) PRIMARY KEY,
    name          VARCHAR(50),
    creator       VARCHAR(50),
    equipped_by      JSON,
    creation_time BIGINT
);
-- # }

-- # { load
SELECT *
FROM tag;
-- # }

-- # { create
-- #    :id string
-- #    :name string
-- #    :creator string
INSERT INTO tag (id, name, creator, creation_time)
VALUES (:id, :name, :creator, UNIX_TIMESTAMP());
-- # }

-- # { delete
-- #    :id string
DELETE
FROM tag
WHERE id = :id;
-- # }

-- # { update
-- #    :id string
-- #    :name string
-- #    :creator string
-- #    :equipped_by string
UPDATE tag
SET name=:name,
    creator=:creator,
    equipped_by=:equipped_by
WHERE id = :id;
-- # }

-- # }

-- # }
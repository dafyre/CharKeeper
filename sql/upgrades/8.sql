-- Version 8: campaigns with GM mode and a map.

-- A story with its own copies of the characters in it: see characters.campaign_id.
-- scene is for everyone, gm_notes only for GM mode. round is 0 when no fight is on, and
-- turn says whose turn it is: 'c' and a character's id, or 'm' and a creature's id.
CREATE TABLE IF NOT EXISTS campaigns (
    id          INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)       NOT NULL,
    description VARCHAR(500)      NOT NULL DEFAULT '',
    scene       TEXT              NOT NULL,
    gm_notes    TEXT              NOT NULL,
    round       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    turn        VARCHAR(12)       NOT NULL DEFAULT '',
    created_at  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- campaign_id is set on the copy of a character that plays in a campaign. It's a full sheet of its own.
-- is_gm, initiative (when in a fight) and the place on the map (0 to 10000 across and down) are for campaigns only.
ALTER TABLE characters
    ADD COLUMN campaign_id INT UNSIGNED      NULL AFTER user_id,
    ADD COLUMN is_gm       TINYINT UNSIGNED  NOT NULL DEFAULT 0 AFTER campaign_id,
    ADD COLUMN initiative  SMALLINT          NULL AFTER is_gm,
    ADD COLUMN map_x       SMALLINT UNSIGNED NULL AFTER initiative,
    ADD COLUMN map_y       SMALLINT UNSIGNED NULL AFTER map_x,
    ADD FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE SET NULL;

-- Who plays in a campaign. joined is 0 until they accept the invitation. gm_mode lets them open
-- GM mode. Anyone who plays a GM character (characters.is_gm) can open it too.
CREATE TABLE IF NOT EXISTS campaign_members (
    campaign_id INT UNSIGNED     NOT NULL,
    user_id     INT UNSIGNED     NOT NULL,
    joined      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    gm_mode     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (campaign_id, user_id),
    KEY (user_id),
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Monsters and other characters the GM plays. Hidden ones only show in GM mode.
CREATE TABLE IF NOT EXISTS campaign_creatures (
    id               INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id      INT UNSIGNED      NOT NULL,
    name             VARCHAR(80)       NOT NULL,
    armor_class      TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    max_hp           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    current_hp       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    temp_hp          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    initiative_bonus TINYINT           NOT NULL DEFAULT 0,
    notes            VARCHAR(500)      NOT NULL DEFAULT '',
    hidden           TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    initiative       SMALLINT          NULL,
    map_x            SMALLINT UNSIGNED NULL,
    map_y            SMALLINT UNSIGNED NULL,
    KEY (campaign_id, id),
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Each campaign has at most one map. A new picture gets a new id. icon_size is a percentage of its longer side.
CREATE TABLE IF NOT EXISTS campaign_maps (
    id          INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED      NOT NULL UNIQUE,
    mime_type   VARCHAR(20)       NOT NULL,
    image       MEDIUMBLOB        NOT NULL,
    width       SMALLINT UNSIGNED NOT NULL,
    height      SMALLINT UNSIGNED NOT NULL,
    icon_size   TINYINT UNSIGNED  NOT NULL DEFAULT 6,
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages, dice and what happened. user_id is empty for things CharKeeper noted itself.
CREATE TABLE IF NOT EXISTS campaign_log (
    id          INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED     NOT NULL,
    user_id     INT UNSIGNED     NULL,
    body        VARCHAR(700)     NOT NULL,
    gm_only     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (campaign_id, id),
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

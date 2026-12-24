-- CharKeeper database tables. public/install.php loads this for you.
-- To do it by hand, load it into an empty database:
--   mysql -u charkeeper -p charkeeper < sql/schema.sql

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_admin      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
    id_hash    CHAR(64)     NOT NULL PRIMARY KEY,
    data       TEXT         NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    KEY (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(32)  NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (username, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A story with its own copies of the characters in it: see characters.campaign_id.
-- scene is for everyone, gm_notes only for GM mode. round is 0 when no fight is on, and
-- turn says whose turn it is: 'c' and a character's id, or 'm' and a creature's id.
CREATE TABLE campaigns (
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
CREATE TABLE characters (
    id               INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED      NOT NULL,
    is_creature      TINYINT UNSIGNED  NOT NULL DEFAULT 0, -- on a GM's own list of creatures, not a player's character
    campaign_id      INT UNSIGNED      NULL,
    is_gm            TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    initiative       SMALLINT          NULL,
    map_id           INT UNSIGNED      NULL, -- which of the campaign's maps they are on
    map_x            SMALLINT UNSIGNED NULL,
    map_y            SMALLINT UNSIGNED NULL,
    name             VARCHAR(80)       NOT NULL,
    species          VARCHAR(60)       NOT NULL DEFAULT '',
    class            VARCHAR(60)       NOT NULL DEFAULT '',
    subclass         VARCHAR(60)       NOT NULL DEFAULT '',
    background       VARCHAR(60)       NOT NULL DEFAULT '',
    alignment        VARCHAR(30)       NOT NULL DEFAULT '',
    portrait         VARCHAR(40)       NOT NULL DEFAULT '', -- see portrait_url() in src/portraits.php
    level            TINYINT UNSIGNED  NOT NULL DEFAULT 1,
    xp               INT UNSIGNED      NOT NULL DEFAULT 0,

    score_str        TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    score_dex        TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    score_con        TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    score_int        TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    score_wis        TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    score_cha        TINYINT UNSIGNED  NOT NULL DEFAULT 10,

    armor_class      TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    speed            SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    initiative_bonus TINYINT           NOT NULL DEFAULT 0,
    spell_ability    CHAR(3)           NULL,

    max_hp           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    current_hp       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    temp_hp          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    hit_die          TINYINT UNSIGNED  NOT NULL DEFAULT 8,
    hit_dice_used    TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    death_successes  TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    death_failures   TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    inspiration      TINYINT UNSIGNED  NOT NULL DEFAULT 0,

    cp               INT UNSIGNED      NOT NULL DEFAULT 0,
    sp               INT UNSIGNED      NOT NULL DEFAULT 0,
    ep               INT UNSIGNED      NOT NULL DEFAULT 0,
    gp               INT UNSIGNED      NOT NULL DEFAULT 0,
    pp               INT UNSIGNED      NOT NULL DEFAULT 0,

    features         TEXT              NOT NULL,
    proficiencies    TEXT              NOT NULL,
    notes            TEXT              NOT NULL,

    created_at       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A row here means the character is proficient in that saving throw.
CREATE TABLE character_saves (
    character_id INT UNSIGNED NOT NULL,
    ability      CHAR(3)      NOT NULL,
    PRIMARY KEY (character_id, ability),
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- rank_value: 1 = proficient, 2 = expertise. No row = not proficient.
CREATE TABLE character_skills (
    character_id INT UNSIGNED     NOT NULL,
    skill        VARCHAR(20)      NOT NULL,
    rank_value   TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (character_id, skill),
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attacks (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    character_id INT UNSIGNED     NOT NULL,
    name         VARCHAR(80)      NOT NULL,
    ability      CHAR(3)          NOT NULL,
    proficient   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    bonus        TINYINT          NOT NULL DEFAULT 0,
    damage       VARCHAR(30)      NOT NULL DEFAULT '',
    notes        VARCHAR(120)     NOT NULL DEFAULT '',
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE items (
    id           INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    character_id INT UNSIGNED      NOT NULL,
    name         VARCHAR(80)       NOT NULL,
    quantity     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    healing      VARCHAR(30)       NOT NULL DEFAULT '', -- dice, for an item that heals when it's used
    notes        VARCHAR(255)      NOT NULL DEFAULT '',
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- level 0 = cantrip. damage has the healing dice when heals is 1, and then attack_roll is 0.
CREATE TABLE spells (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    character_id INT UNSIGNED     NOT NULL,
    name         VARCHAR(80)      NOT NULL,
    level        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    prepared     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    attack_roll  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    heals        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    damage       VARCHAR(30)      NOT NULL DEFAULT '',
    notes        VARCHAR(255)     NOT NULL DEFAULT '',
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE spell_slots (
    character_id INT UNSIGNED     NOT NULL,
    level        TINYINT UNSIGNED NOT NULL,
    total        TINYINT UNSIGNED NOT NULL,
    used         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (character_id, level),
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One recorded d20 roll. outcome: 1 = hit or saved, 0 = missed or failed, NULL = not known yet.
-- damage_dice and damage_bonus are copied from the attack, so later edits don't change history.
CREATE TABLE rolls (
    id           INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    character_id INT UNSIGNED      NOT NULL,
    kind         VARCHAR(10)       NOT NULL,
    label        VARCHAR(80)       NOT NULL,
    mode         VARCHAR(12)       NOT NULL DEFAULT 'normal',
    natural_roll TINYINT UNSIGNED  NOT NULL,
    dropped_roll TINYINT UNSIGNED  NULL,
    modifier     SMALLINT          NOT NULL DEFAULT 0,
    target       TINYINT UNSIGNED  NULL,
    outcome      TINYINT UNSIGNED  NULL,
    damage_dice  VARCHAR(30)       NOT NULL DEFAULT '',
    damage_bonus SMALLINT          NOT NULL DEFAULT 0,
    damage       SMALLINT UNSIGNED NULL,
    created_at   TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (character_id, id),
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- fighters is a JSON copy of both characters from when the encounter started,
-- so nothing that happens in it changes their sheets, and editing a sheet doesn't change it.
-- opponent_id is set when two people play, and then user_id plays name_one and opponent_id plays name_two.
-- waiting_for is the player who has to do something next. undo_by (side 0 or 1) has asked to undo undo_event.
-- A player who removes a finished encounter from their list sets their hidden column.
CREATE TABLE encounters (
    id              INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED     NOT NULL,
    opponent_id     INT UNSIGNED     NULL,
    waiting_for     INT UNSIGNED     NULL,
    undo_by         TINYINT UNSIGNED NULL,
    undo_event      INT UNSIGNED     NULL,
    user_hidden     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    opponent_hidden TINYINT UNSIGNED NOT NULL DEFAULT 0,
    name_one        VARCHAR(80)      NOT NULL,
    name_two        VARCHAR(80)      NOT NULL,
    fighters        MEDIUMTEXT       NOT NULL,
    created_at      TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (user_id, id),
    KEY (opponent_id, id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (opponent_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Everything that happened, in order. state is JSON for how things stood afterwards,
-- so the newest row is the current state and deleting it is an undo.
CREATE TABLE encounter_events (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    encounter_id INT UNSIGNED NOT NULL,
    event        TEXT         NOT NULL,
    state        TEXT         NOT NULL,
    KEY (encounter_id, id),
    FOREIGN KEY (encounter_id) REFERENCES encounters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pictures people uploaded. characters.portrait refers to them as 'upload-ID'.
CREATE TABLE portrait_uploads (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    mime_type  VARCHAR(20)  NOT NULL,
    image      MEDIUMBLOB   NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Challenges that haven't been accepted. Accepting one turns it into an encounter.
CREATE TABLE challenges (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    challenger_id INT UNSIGNED     NOT NULL,
    opponent_id   INT UNSIGNED     NOT NULL,
    character_id  INT UNSIGNED     NOT NULL,
    rested        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    declined      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY (challenger_id, opponent_id),
    FOREIGN KEY (challenger_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (opponent_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (character_id) REFERENCES characters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Links that let one person each create an account while sign-ups are closed.
CREATE TABLE invites (
    token_hash CHAR(64)     NOT NULL PRIMARY KEY,
    expires_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What the two players say to each other. side is 0 or 1, as in the encounter.
CREATE TABLE encounter_messages (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    encounter_id INT UNSIGNED     NOT NULL,
    side         TINYINT UNSIGNED NOT NULL,
    body         VARCHAR(500)     NOT NULL,
    created_at   TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (encounter_id, id),
    FOREIGN KEY (encounter_id) REFERENCES encounters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Who plays in a campaign. joined is 0 until they accept the invitation. gm_mode lets them open
-- GM mode. Anyone who plays a GM character (characters.is_gm) can open it too.
CREATE TABLE campaign_members (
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
-- sheet is a JSON copy of the creature it was made from (characters.is_creature), or empty for a quick one.
CREATE TABLE campaign_creatures (
    id               INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id      INT UNSIGNED      NOT NULL,
    name             VARCHAR(80)       NOT NULL,
    armor_class      TINYINT UNSIGNED  NOT NULL DEFAULT 10,
    max_hp           SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    current_hp       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    temp_hp          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    initiative_bonus TINYINT           NOT NULL DEFAULT 0,
    save_bonus       TINYINT           NOT NULL DEFAULT 0, -- one for every saving throw, on top of the sheet's
    notes            VARCHAR(500)      NOT NULL DEFAULT '',
    portrait         VARCHAR(40)       NOT NULL DEFAULT '',
    sheet            MEDIUMTEXT        NULL,
    hidden           TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    initiative       SMALLINT          NULL,
    map_id           INT UNSIGNED      NULL, -- which of the campaign's maps they are on
    map_x            SMALLINT UNSIGNED NULL,
    map_y            SMALLINT UNSIGNED NULL,
    KEY (campaign_id, id),
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Each campaign has at most one map. A new picture gets a new id. icon_size is a percentage of its longer side.
CREATE TABLE campaign_maps (
    id          INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED      NOT NULL,
    name        VARCHAR(60)       NOT NULL DEFAULT '',
    mime_type   VARCHAR(20)       NOT NULL,
    image       MEDIUMBLOB        NOT NULL,
    width       SMALLINT UNSIGNED NOT NULL,
    height      SMALLINT UNSIGNED NOT NULL,
    icon_size   TINYINT UNSIGNED  NOT NULL DEFAULT 6,
    fog         TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    explored    VARCHAR(2304) CHARACTER SET ascii NOT NULL DEFAULT '', -- 1 for each cell players can see. See src/fog.php.
    fogged_image MEDIUMBLOB       NULL, -- what players see, kept until the fog changes
    KEY campaign_id (campaign_id),
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chests, doors and other things on the map. contents is JSON: coins and items, for the GM only.
CREATE TABLE campaign_objects (
    id          INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED      NOT NULL,
    kind        VARCHAR(20)       NOT NULL,
    name        VARCHAR(70)       NOT NULL,
    notes       VARCHAR(500)      NOT NULL DEFAULT '',
    contents    MEDIUMTEXT        NOT NULL,
    opened      TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    hidden      TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    link_id     INT UNSIGNED      NULL, -- the object at the other end of these stairs, or this door or portal
    map_id      INT UNSIGNED      NULL,
    map_x       SMALLINT UNSIGNED NULL,
    map_y       SMALLINT UNSIGNED NULL,
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Messages, dice and what happened. user_id is empty for things CharKeeper noted itself.
CREATE TABLE campaign_log (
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

-- Which version of these tables this database has. See src/upgrade.php.
CREATE TABLE schema_info (
    version INT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

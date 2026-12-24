-- Version 2: recorded attack rolls and saving throws.

CREATE TABLE IF NOT EXISTS schema_info (
    version INT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One recorded d20 roll. outcome: 1 = hit or saved, 0 = missed or failed, NULL = not known yet.
-- damage_dice and damage_bonus are copied from the attack, so later edits don't change history.
CREATE TABLE IF NOT EXISTS rolls (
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

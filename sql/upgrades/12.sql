-- Version 12: treasure chests and other things on campaign maps.

CREATE TABLE IF NOT EXISTS campaign_objects (
    id          INT UNSIGNED      NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED      NOT NULL,
    kind        VARCHAR(20)       NOT NULL,
    name        VARCHAR(70)       NOT NULL,
    notes       VARCHAR(500)      NOT NULL DEFAULT '',
    contents    MEDIUMTEXT        NOT NULL,
    opened      TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    hidden      TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    map_x       SMALLINT UNSIGNED NULL,
    map_y       SMALLINT UNSIGNED NULL,
    FOREIGN KEY (campaign_id) REFERENCES campaigns (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

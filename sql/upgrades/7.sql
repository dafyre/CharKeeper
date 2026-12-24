-- Version 7: player versus player encounters with chat, and invite links for new players.

-- opponent_id is set when two people play, and then user_id plays name_one and opponent_id plays name_two.
-- waiting_for is the player who has to do something next. undo_by (side 0 or 1) has asked to undo undo_event.
-- A player who removes a finished encounter from their list sets their hidden column.
ALTER TABLE encounters
    ADD COLUMN opponent_id     INT UNSIGNED     NULL AFTER user_id,
    ADD COLUMN waiting_for     INT UNSIGNED     NULL AFTER opponent_id,
    ADD COLUMN undo_by         TINYINT UNSIGNED NULL AFTER waiting_for,
    ADD COLUMN undo_event      INT UNSIGNED     NULL AFTER undo_by,
    ADD COLUMN user_hidden     TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER undo_event,
    ADD COLUMN opponent_hidden TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER user_hidden,
    ADD KEY (opponent_id, id),
    ADD FOREIGN KEY (opponent_id) REFERENCES users (id) ON DELETE CASCADE;

-- Challenges that haven't been accepted. Accepting one turns it into an encounter.
CREATE TABLE IF NOT EXISTS challenges (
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
CREATE TABLE IF NOT EXISTS invites (
    token_hash CHAR(64)     NOT NULL PRIMARY KEY,
    expires_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What the two players say to each other. side is 0 or 1, as in the encounter.
CREATE TABLE IF NOT EXISTS encounter_messages (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT PRIMARY KEY,
    encounter_id INT UNSIGNED     NOT NULL,
    side         TINYINT UNSIGNED NOT NULL,
    body         VARCHAR(500)     NOT NULL,
    created_at   TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (encounter_id, id),
    FOREIGN KEY (encounter_id) REFERENCES encounters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

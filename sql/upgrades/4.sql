-- Version 4: encounters, where two characters fight each other.

-- fighters is a JSON copy of both characters from when the encounter started,
-- so nothing that happens in it changes their sheets, and editing a sheet doesn't change it.
CREATE TABLE IF NOT EXISTS encounters (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    name_one   VARCHAR(80)  NOT NULL,
    name_two   VARCHAR(80)  NOT NULL,
    fighters   MEDIUMTEXT   NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY (user_id, id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Everything that happened, in order. state is JSON for how things stood afterwards,
-- so the newest row is the current state and deleting it is an undo.
CREATE TABLE IF NOT EXISTS encounter_events (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    encounter_id INT UNSIGNED NOT NULL,
    event        TEXT         NOT NULL,
    state        TEXT         NOT NULL,
    KEY (encounter_id, id),
    FOREIGN KEY (encounter_id) REFERENCES encounters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

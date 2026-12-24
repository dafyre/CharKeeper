-- Version 10: creatures with sheets of their own.

ALTER TABLE characters
    ADD COLUMN is_creature TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER user_id;

ALTER TABLE campaign_creatures
    ADD COLUMN portrait VARCHAR(40) NOT NULL DEFAULT '' AFTER notes,
    ADD COLUMN sheet    MEDIUMTEXT  NULL AFTER portrait;

-- Version 13: spells and items that heal.

ALTER TABLE items
    ADD COLUMN healing VARCHAR(30) NOT NULL DEFAULT '' AFTER quantity;

ALTER TABLE spells
    ADD COLUMN heals TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER attack_roll;

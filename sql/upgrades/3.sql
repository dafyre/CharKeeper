-- Version 3: spells can be rolled as attacks. Spells you already have start out
-- listed as attacks; clear "Attack roll" on the ones that don't use one.
ALTER TABLE spells
    ADD COLUMN attack_roll TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER prepared,
    ADD COLUMN damage      VARCHAR(30)      NOT NULL DEFAULT '' AFTER attack_roll;

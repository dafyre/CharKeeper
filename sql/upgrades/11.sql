-- Version 11: fog of war on campaign maps.

ALTER TABLE campaign_maps
    ADD COLUMN fog          TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER icon_size,
    ADD COLUMN explored     VARCHAR(2304) CHARACTER SET ascii NOT NULL DEFAULT '' AFTER fog,
    ADD COLUMN fogged_image MEDIUMBLOB NULL AFTER explored;

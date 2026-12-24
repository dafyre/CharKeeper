-- Version 9: creatures in campaigns make saving throws.

ALTER TABLE campaign_creatures
    ADD COLUMN save_bonus TINYINT NOT NULL DEFAULT 0 AFTER initiative_bonus;

-- Version 14: several maps in a campaign, connected by stairs, doors and portals.

ALTER TABLE campaign_maps
    ADD COLUMN name VARCHAR(60) NOT NULL DEFAULT '' AFTER campaign_id,
    DROP INDEX campaign_id,
    ADD KEY campaign_id (campaign_id);

ALTER TABLE characters
    ADD COLUMN map_id INT UNSIGNED NULL AFTER initiative;

ALTER TABLE campaign_creatures
    ADD COLUMN map_id INT UNSIGNED NULL AFTER initiative;

ALTER TABLE campaign_objects
    ADD COLUMN link_id INT UNSIGNED NULL AFTER hidden,
    ADD COLUMN map_id  INT UNSIGNED NULL AFTER link_id;

-- Everyone who was on a campaign's only map still is.
UPDATE characters p JOIN campaign_maps m ON m.campaign_id = p.campaign_id SET p.map_id = m.id WHERE p.map_x IS NOT NULL AND p.map_id IS NULL;

UPDATE campaign_creatures p JOIN campaign_maps m ON m.campaign_id = p.campaign_id SET p.map_id = m.id WHERE p.map_x IS NOT NULL AND p.map_id IS NULL;

UPDATE campaign_objects p JOIN campaign_maps m ON m.campaign_id = p.campaign_id SET p.map_id = m.id WHERE p.map_x IS NOT NULL AND p.map_id IS NULL;

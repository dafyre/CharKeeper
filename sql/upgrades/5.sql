-- Version 5: character portraits. portrait is a key from src/portraits.php, or empty for none.

ALTER TABLE characters ADD COLUMN portrait VARCHAR(40) NOT NULL DEFAULT '' AFTER alignment;

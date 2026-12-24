-- Version 6: your own pictures as portraits.

-- Pictures people uploaded. characters.portrait refers to them as 'upload-ID'.
CREATE TABLE IF NOT EXISTS portrait_uploads (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    mime_type  VARCHAR(20)  NOT NULL,
    image      MEDIUMBLOB   NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE expertise
    ADD COLUMN IF NOT EXISTS result ENUM('authentic', 'not_authentic') DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS observations VARCHAR(350) DEFAULT NULL;

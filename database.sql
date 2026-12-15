-- Kazi Mtaani: database schema (step 1: fundis)
-- Free hosts usually create the database for you in their control panel.
-- Create it there, open phpMyAdmin, select it, then run this file.

CREATE TABLE IF NOT EXISTS fundis (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name        VARCHAR(100)  NOT NULL,
    phone            VARCHAR(15)   NOT NULL UNIQUE,   -- UNIQUE: one registration per phone number
    service_type     VARCHAR(40)   NOT NULL,
    location         VARCHAR(80)   NOT NULL,
    experience_years TINYINT UNSIGNED NOT NULL,
    availability     VARCHAR(20)   NOT NULL,
    skills           VARCHAR(255)  NOT NULL DEFAULT '',  -- comma-separated list
    bio              TEXT          NOT NULL,
    daily_rate       INT UNSIGNED  NULL,                 -- optional, in KES
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

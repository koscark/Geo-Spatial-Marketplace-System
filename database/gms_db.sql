-- ============================================================
-- GMS System — Database Schema
-- Database: gms_db | Charset: utf8mb4_unicode_ci
-- Import this file ONCE via phpMyAdmin.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Table: categories
-- Created first — listings references it.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `category_id` INT          NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `user_id`        INT           NOT NULL AUTO_INCREMENT,
    `full_name`      VARCHAR(100)  NOT NULL,
    `email`          VARCHAR(150)  NOT NULL,
    `password_hash`  VARCHAR(255)  NOT NULL,
    `phone`          VARCHAR(20)   NOT NULL,
    `role`           ENUM('admin','seller','buyer') NOT NULL,
    `status`         ENUM('active','pending','suspended') NOT NULL DEFAULT 'pending',
    `email_verified` TINYINT(1)    NOT NULL DEFAULT 0,
    `profile_lat`    DECIMAL(10,8) NULL DEFAULT NULL,
    `profile_lon`    DECIMAL(11,8) NULL DEFAULT NULL,
    `location_name`  VARCHAR(150)  NULL DEFAULT NULL,
    `bio`            TEXT          NULL DEFAULT NULL,
    `last_login`     DATETIME      NULL DEFAULT NULL,
    `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: verification_codes
-- Handles both registration verification and password reset.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `verification_codes` (
    `code_id`    INT          NOT NULL AUTO_INCREMENT,
    `email`      VARCHAR(150) NOT NULL,
    `code`       VARCHAR(6)   NOT NULL,
    `purpose`    ENUM('register','reset') NOT NULL,
    `expires_at` DATETIME     NOT NULL,
    `used`       TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`code_id`),
    KEY `idx_email_purpose` (`email`, `purpose`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: listings
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `listings` (
    `listing_id`    INT           NOT NULL AUTO_INCREMENT,
    `seller_id`     INT           NOT NULL,
    `category_id`   INT           NOT NULL,
    `title`         VARCHAR(200)  NOT NULL,
    `price`         DECIMAL(12,2) NOT NULL,
    `description`   TEXT          NOT NULL,
    `location_name` VARCHAR(150)  NOT NULL,
    `listing_lat`   DECIMAL(10,8) NOT NULL,
    `listing_lon`   DECIMAL(11,8) NOT NULL,
    `image_path`    VARCHAR(255)  NOT NULL,
    `views`         INT           NOT NULL DEFAULT 0,
    `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`listing_id`),
    CONSTRAINT `fk_listing_seller`
        FOREIGN KEY (`seller_id`)
        REFERENCES `users` (`user_id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_listing_category`
        FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`category_id`)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Table: search_logs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `search_logs` (
    `log_id`        INT          NOT NULL AUTO_INCREMENT,
    `user_id`       INT          NULL DEFAULT NULL,
    `radius_km`     TINYINT      NOT NULL,
    `keyword`       VARCHAR(200) NULL DEFAULT NULL,
    `category_id`   INT          NULL DEFAULT NULL,
    `results_count` INT          NOT NULL DEFAULT 0,
    `searched_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_id`),
    CONSTRAINT `fk_log_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`user_id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
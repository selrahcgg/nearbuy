-- NearBuy — Secure Registration, Authentication and Monitoring System
-- Schema for XAMPP / MariaDB 10.4+
--
-- Load with:
--   C:\xampp\mysql\bin\mysql.exe -u root < sql/schema.sql
--   C:\xampp\mysql\bin\mysql.exe -u root nearbuy_secure < sql/seed.sql

CREATE DATABASE IF NOT EXISTS nearbuy_secure
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nearbuy_secure;
SET NAMES utf8mb4;
SET time_zone = '+08:00';

DROP TABLE IF EXISTS security_flags;
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS ip_blocks;
DROP TABLE IF EXISTS password_history;
DROP TABLE IF EXISTS otp_sends;
DROP TABLE IF EXISTS otps;
DROP TABLE IF EXISTS auth_answers;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- Accounts
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id_number           CHAR(9)         NOT NULL,
    first_name          VARCHAR(60)     NOT NULL,
    middle_name         VARCHAR(60)     NULL,
    family_name         VARCHAR(60)     NOT NULL,
    name_extension      VARCHAR(10)     NULL,
    birthdate           DATE            NOT NULL,
    age                 TINYINT UNSIGNED NOT NULL,
    purok_street        VARCHAR(50)     NOT NULL,
    barangay            VARCHAR(50)     NOT NULL,
    city_municipality   VARCHAR(50)     NOT NULL,
    province            VARCHAR(50)     NOT NULL,
    country             VARCHAR(50)     NOT NULL,
    zip_code            CHAR(4)         NOT NULL,
    email               VARCHAR(100)    NOT NULL,
    username            VARCHAR(30)     NOT NULL,
    password_hash       VARCHAR(255)    NOT NULL,
    account_type        VARCHAR(20)     NOT NULL,
    mobile_number       VARCHAR(13)     NOT NULL,
    business_name       VARCHAR(60)     NULL,
    business_category   VARCHAR(40)     NULL,
    tin_encrypted       TEXT            NULL,
    role                ENUM('user','admin') NOT NULL DEFAULT 'user',
    is_verified         TINYINT(1)      NOT NULL DEFAULT 0,
    failed_logins       INT UNSIGNED    NOT NULL DEFAULT 0,
    lockout_tier        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until        DATETIME        NULL,
    consent_at          DATETIME        NOT NULL,
    password_changed_at DATETIME        NULL,
    created_at          DATETIME        NOT NULL,
    updated_at          DATETIME        NOT NULL,
    PRIMARY KEY (id_number),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_locked (locked_until),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE auth_answers (
    id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    id_number     CHAR(9)         NOT NULL,
    question_id   TINYINT UNSIGNED NOT NULL,
    question_text VARCHAR(150)    NOT NULL,
    answer_hash   VARCHAR(255)    NOT NULL,
    created_at    DATETIME        NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_answer_user_question (id_number, question_id),
    CONSTRAINT fk_answers_user FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- One-time passwords
-- ---------------------------------------------------------------------
CREATE TABLE otps (
    id          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_number   CHAR(9)          NULL,
    username    VARCHAR(150)     NOT NULL,
    purpose     ENUM('register','login','reset') NOT NULL,
    code_hash   VARCHAR(255)     NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    cancelled   TINYINT(1)       NOT NULL DEFAULT 0,
    used        TINYINT(1)       NOT NULL DEFAULT 0,
    expires_at  DATETIME         NOT NULL,
    ip_address  VARCHAR(45)      NOT NULL,
    created_at  DATETIME         NOT NULL,
    PRIMARY KEY (id),
    KEY idx_otps_lookup (username, purpose, id),
    KEY idx_otps_expiry (expires_at),
    CONSTRAINT fk_otps_user FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE otp_sends (
    id          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    username    VARCHAR(150)     NOT NULL,
    purpose     ENUM('register','login','reset') NOT NULL,
    ip_address  VARCHAR(45)      NOT NULL,
    is_resend   TINYINT(1)       NOT NULL DEFAULT 0,
    sent_at     DATETIME         NOT NULL,
    PRIMARY KEY (id),
    KEY idx_otp_sends_window (username, purpose, sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_history (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_number     CHAR(9)         NOT NULL,
    password_hash VARCHAR(255)    NOT NULL,
    created_at    DATETIME        NOT NULL,
    PRIMARY KEY (id),
    KEY idx_history_user (id_number, id),
    CONSTRAINT fk_history_user FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Blocked IPs (threshold is seeded; window is 10 minutes)
-- ---------------------------------------------------------------------
CREATE TABLE ip_blocks (
    ip_address       VARCHAR(45)  NOT NULL,
    failure_count    INT UNSIGNED NOT NULL DEFAULT 0,
    first_failure_at DATETIME     NULL,
    last_failure_at  DATETIME     NULL,
    blocked_until    DATETIME     NOT NULL,
    created_at       DATETIME     NOT NULL,
    PRIMARY KEY (ip_address),
    KEY idx_ip_blocks_until (blocked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Append-only evidence
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type     VARCHAR(40)     NOT NULL,
    username_typed VARCHAR(150)    NULL,
    user_id        CHAR(9)         NULL,
    ip_address     VARCHAR(45)     NOT NULL,
    user_agent     VARCHAR(500)    NOT NULL,
    details        TEXT            NULL,
    created_at     DATETIME        NOT NULL,
    PRIMARY KEY (id),
    KEY idx_log_event_time (event_type, created_at),
    KEY idx_log_time (created_at),
    KEY idx_log_ip_time (ip_address, created_at),
    KEY idx_log_username_time (username_typed, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE TRIGGER activity_log_no_update
BEFORE UPDATE ON activity_log
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only';
END$$

CREATE TRIGGER activity_log_no_delete
BEFORE DELETE ON activity_log
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only';
END$$
DELIMITER ;

-- Findings written by scripts/monitor.php. One row per pattern + target + day.
CREATE TABLE security_flags (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pattern     VARCHAR(40)     NOT NULL,
    severity    ENUM('LOW','MED','HIGH') NOT NULL,
    target      VARCHAR(150)    NOT NULL,
    details     VARCHAR(500)    NOT NULL,
    flag_date   DATE            NOT NULL,
    created_at  DATETIME        NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_flag_day (pattern, target, flag_date),
    KEY idx_flags_date (flag_date),
    KEY idx_flags_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
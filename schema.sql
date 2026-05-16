CREATE DATABASE IF NOT EXISTS sitewatcher CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_checks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    url VARCHAR(2048) NOT NULL,
    label VARCHAR(255) NULL,
    expected_ref_key CHAR(36) NOT NULL,
    status ENUM('ok','failed') NOT NULL,
    http_code INT NULL,
    error_message TEXT NULL,
    attempts INT NOT NULL DEFAULT 0,
    checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_checked_at (checked_at),
    INDEX idx_url_checked_at (url(255), checked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_alarms (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    url VARCHAR(2048) NOT NULL,
    label VARCHAR(255) NULL,
    expected_ref_key CHAR(36) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    first_failed_at DATETIME NOT NULL,
    last_failed_at DATETIME NOT NULL,
    first_email_sent_at DATETIME NULL,
    second_email_sent_at DATETIME NULL,
    third_email_sent_at DATETIME NULL,
    acknowledged_at DATETIME NULL,
    acknowledged_by VARCHAR(255) NULL,
    last_error_message TEXT NULL,
    last_http_code INT NULL,
    UNIQUE KEY uniq_active_url (url(255), active),
    INDEX idx_active_last_failed (active, last_failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

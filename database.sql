-- Lost & Found System Database
-- Run this in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS lostfound;
USE lostfound;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    type        ENUM('lost','found') NOT NULL,
    title       VARCHAR(200) NOT NULL,
    category    VARCHAR(50) NOT NULL DEFAULT 'Other',
    description TEXT,
    location    VARCHAR(200) NOT NULL,
    contact     VARCHAR(100) NOT NULL,
    status      ENUM('open','resolved') DEFAULT 'open',
    posted_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin table (separate from users — no registration)
CREATE TABLE IF NOT EXISTS admins (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Default admin: username = admin, password = admin123
INSERT INTO admins (username, password)
VALUES ('Jim', '$2y$10$TKh8H1.PfkKHCMisCqKFruRYMsZiGDO5X5gDMGgRBBGwZoJ0Ij/Gy')
ON DUPLICATE KEY UPDATE username = username;
-- Password hash above = 'admin123'
-- To change: generate with password_hash('yourpass', PASSWORD_DEFAULT)

-- ============================================================
--  setup.sql
--  Peak Pulse Gym - Database Setup Script
-- ============================================================
--  Run this once before using the website (via phpMyAdmin's
--  "Import" tab, or the MySQL command line).
-- ============================================================

CREATE DATABASE IF NOT EXISTS peak_pulse_gym
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE peak_pulse_gym;

CREATE TABLE IF NOT EXISTS members (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100)        NOT NULL,
    email       VARCHAR(150)        NOT NULL UNIQUE,
    password    VARCHAR(255)        NOT NULL,
    goal        VARCHAR(150)        DEFAULT NULL,
    created_at  TIMESTAMP           DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

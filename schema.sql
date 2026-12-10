-- =====================================================================
-- Broadway Barbershop - schema.sql
-- Runs top to bottom on an empty MySQL / MariaDB server.
-- Safe to re-run: it drops and recreates the database's tables.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS broadway_barbershop
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE broadway_barbershop;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS barber_schedule;
DROP TABLE IF EXISTS barber_services;
DROP TABLE IF EXISTS barbers;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS business_hours;
DROP TABLE IF EXISTS contact_info;
DROP TABLE IF EXISTS admin_users;
-- tables from an earlier version of this project, if present
DROP TABLE IF EXISTS testimonials;
DROP TABLE IF EXISTS barber_specialties;
DROP TABLE IF EXISTS specialties;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Administrator login (passwords are stored as bcrypt hashes)
-- ---------------------------------------------------------------------
CREATE TABLE admin_users (
    admin_id       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    username       VARCHAR(40)   NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    PRIMARY KEY (admin_id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Business information shown on the site: address, phone, email, ...
-- One row per labelled item, so the owner can add or remove items.
-- ---------------------------------------------------------------------
CREATE TABLE contact_info (
    info_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    label          VARCHAR(40)   NOT NULL,
    value          VARCHAR(255)  NOT NULL,
    display_order  TINYINT UNSIGNED NOT NULL DEFAULT 10,
    PRIMARY KEY (info_id),
    UNIQUE KEY uq_contact_label (label)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Weekly opening hours: one row per day
-- ---------------------------------------------------------------------
CREATE TABLE business_hours (
    hours_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    day_of_week  ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    open_time    TIME NULL,
    close_time   TIME NULL,
    is_closed    TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (hours_id),
    UNIQUE KEY uq_hours_day (day_of_week),
    CONSTRAINT ck_hours_order CHECK (is_closed = 1 OR (open_time IS NOT NULL AND close_time IS NOT NULL AND open_time < close_time))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Service categories (Haircuts, Facial hair, ...)
-- A category that still has services cannot be deleted (RESTRICT).
-- ---------------------------------------------------------------------
CREATE TABLE service_categories (
    category_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(60)  NOT NULL,
    description  VARCHAR(255) NULL,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_category_name (name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Services and their standard ("from") price.
-- base_price is NULL for services the shop does not list a price for.
-- ---------------------------------------------------------------------
CREATE TABLE services (
    service_id   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    category_id  INT UNSIGNED  NOT NULL,
    name         VARCHAR(80)   NOT NULL,
    description  VARCHAR(255)  NULL,
    base_price   DECIMAL(6,2)  NULL,
    PRIMARY KEY (service_id),
    UNIQUE KEY uq_service_name (name),
    KEY ix_service_category (category_id),
    CONSTRAINT ck_service_price CHECK (base_price IS NULL OR base_price >= 0),
    CONSTRAINT fk_service_category FOREIGN KEY (category_id)
        REFERENCES service_categories (category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Barbers. Last name, bio and years of experience are optional because
-- the shop does not publish them for everyone.
-- ---------------------------------------------------------------------
CREATE TABLE barbers (
    barber_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name        VARCHAR(40)  NOT NULL,
    last_name         VARCHAR(40)  NULL,
    role              VARCHAR(40)  NOT NULL DEFAULT 'Barber',
    bio               TEXT         NULL,
    years_experience  TINYINT UNSIGNED NULL,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (barber_id),
    UNIQUE KEY uq_barber_name (first_name, last_name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Barber <-> Service (many-to-many) with the price that barber charges
-- Deleting a barber or a service deliberately removes these listings.
-- ---------------------------------------------------------------------
CREATE TABLE barber_services (
    offering_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    barber_id    INT UNSIGNED NOT NULL,
    service_id   INT UNSIGNED NOT NULL,
    price        DECIMAL(6,2) NOT NULL,
    PRIMARY KEY (offering_id),
    UNIQUE KEY uq_barber_service (barber_id, service_id),
    CONSTRAINT ck_offering_price CHECK (price >= 0),
    CONSTRAINT fk_bs_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (barber_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bs_service FOREIGN KEY (service_id)
        REFERENCES services (service_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Which days each barber works. "note" holds things like
-- "every other week" or "shared Saturdays".
-- Deleting a barber deliberately removes their schedule (CASCADE).
-- ---------------------------------------------------------------------
CREATE TABLE barber_schedule (
    schedule_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    barber_id    INT UNSIGNED NOT NULL,
    day_of_week  ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    note         VARCHAR(40)  NULL,
    PRIMARY KEY (schedule_id),
    UNIQUE KEY uq_barber_day (barber_id, day_of_week),
    CONSTRAINT fk_schedule_barber FOREIGN KEY (barber_id)
        REFERENCES barbers (barber_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

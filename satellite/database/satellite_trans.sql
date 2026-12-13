-- AI assistance ~10% · Student work ~90%. Database schema for the Satellite Trans trucking e-commerce site.
-- Rebuilt from the queries in app/models/*.php so every column the code reads or writes exists.
-- Import:  mysql -u USER -p < database/satellite_trans.sql      (or paste into phpMyAdmin > SQL)
-- Money is stored as integer pesewas (GHS 1.00 = 100). All times are UTC; the app shows Ghana time.
-- There is no default admin account on purpose (a known password on a live site is a risk).
-- To create an admin: register normally on the site, then run the UPDATE at the bottom of this file.

CREATE DATABASE IF NOT EXISTS satellite_trans CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE satellite_trans;

CREATE TABLE IF NOT EXISTS st_users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    phone         VARCHAR(25)  NOT NULL,
    company       VARCHAR(120) NOT NULL DEFAULT '',
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS st_login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip_hash      CHAR(64)  NOT NULL,
    account_hash CHAR(64)  NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_attempts_ip (ip_hash),
    KEY ix_attempts_account (account_hash),
    KEY ix_attempts_time (attempted_at)
) ENGINE=InnoDB;

-- A customer's job: where, what and when. "order_type" tells instant (fixed-price) orders from custom quote requests.
CREATE TABLE IF NOT EXISTS st_quote_requests (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ref           VARCHAR(45)  NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    pickup        VARCHAR(220) NOT NULL,
    destination   VARCHAR(220) NOT NULL,
    cargo         VARCHAR(600) NOT NULL,
    category      VARCHAR(60)  NOT NULL,
    weight        DECIMAL(11,3) NOT NULL,
    unit          ENUM('kg','tonnes') NOT NULL,
    quantity      INT UNSIGNED NULL,
    dimensions    VARCHAR(100) NOT NULL DEFAULT '',
    pickup_date   DATE         NOT NULL,
    contact_name  VARCHAR(100) NOT NULL,
    contact_phone VARCHAR(25)  NOT NULL,
    preference    VARCHAR(100) NOT NULL DEFAULT '',
    instructions  VARCHAR(800) NOT NULL DEFAULT '',
    status        VARCHAR(30)  NOT NULL DEFAULT 'Awaiting review',
    order_type    ENUM('quote','instant') NOT NULL DEFAULT 'quote',
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_requests_ref (ref),
    KEY ix_requests_user (user_id),
    CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES st_users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS st_route_pins (
    request_id      INT UNSIGNED NOT NULL PRIMARY KEY,
    pickup_lat      DECIMAL(9,6) NULL,
    pickup_lng      DECIMAL(9,6) NULL,
    destination_lat DECIMAL(9,6) NULL,
    destination_lng DECIMAL(9,6) NULL,
    CONSTRAINT fk_pins_request FOREIGN KEY (request_id) REFERENCES st_quote_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- staff_id is NULL for fixed-price instant bookings, which the system prices automatically.
CREATE TABLE IF NOT EXISTS st_quotations (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ref          VARCHAR(45)  NOT NULL,
    request_id   INT UNSIGNED NOT NULL,
    staff_id     INT UNSIGNED NULL,
    service      VARCHAR(700) NOT NULL,
    vehicle      VARCHAR(100) NOT NULL,
    amount       INT UNSIGNED NOT NULL,
    notes        VARCHAR(800) NOT NULL DEFAULT '',
    expires_on   DATE         NOT NULL,
    status       VARCHAR(20)  NOT NULL DEFAULT 'Issued',
    responded_at TIMESTAMP    NULL DEFAULT NULL,
    issued_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_quotations_ref (ref),
    KEY ix_quotations_request (request_id),
    CONSTRAINT fk_quotations_request FOREIGN KEY (request_id) REFERENCES st_quote_requests(id),
    CONSTRAINT fk_quotations_staff   FOREIGN KEY (staff_id)   REFERENCES st_users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS st_quote_plans (
    quotation_id  INT UNSIGNED NOT NULL PRIMARY KEY,
    road_km       DECIMAL(8,2) NULL,
    pickup_window VARCHAR(95)  NOT NULL DEFAULT '',
    CONSTRAINT fk_plans_quotation FOREIGN KEY (quotation_id) REFERENCES st_quotations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS st_bookings (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ref            VARCHAR(45) NOT NULL,
    quotation_id   INT UNSIGNED NOT NULL,
    status         VARCHAR(30) NOT NULL DEFAULT 'Awaiting payment',
    payment_status VARCHAR(20) NOT NULL DEFAULT 'Unpaid',
    created_at     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bookings_ref (ref),
    UNIQUE KEY uq_bookings_quotation (quotation_id),
    CONSTRAINT fk_bookings_quotation FOREIGN KEY (quotation_id) REFERENCES st_quotations(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS st_booking_status_history (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    status     VARCHAR(30)  NOT NULL,
    note       VARCHAR(500) NOT NULL DEFAULT '',
    staff_id   INT UNSIGNED NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_history_booking (booking_id),
    CONSTRAINT fk_history_booking FOREIGN KEY (booking_id) REFERENCES st_bookings(id),
    CONSTRAINT fk_history_staff   FOREIGN KEY (staff_id)   REFERENCES st_users(id)
) ENGINE=InnoDB;

-- One row per Paystack checkout attempt. Only the server, after verifying with Paystack, sets status to Verified.
CREATE TABLE IF NOT EXISTS st_payments (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ref          VARCHAR(45)  NOT NULL,
    booking_id   INT UNSIGNED NOT NULL,
    email        VARCHAR(190) NOT NULL,
    mode         VARCHAR(8)   NOT NULL,
    amount       INT UNSIGNED NOT NULL,
    status       VARCHAR(20)  NOT NULL DEFAULT 'Starting',
    checkout_url VARCHAR(255) NULL,
    provider_id  VARCHAR(32)  NULL,
    channel      VARCHAR(48)  NULL,
    paid_at      DATETIME     NULL,
    verified_at  DATETIME     NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_ref (ref),
    KEY ix_payments_booking (booking_id),
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES st_bookings(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS st_request_messages (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    request_id      INT UNSIGNED NOT NULL,
    quotation_id    INT UNSIGNED NULL,
    sender_id       INT UNSIGNED NOT NULL,
    sender_role     VARCHAR(10)  NOT NULL,
    kind            VARCHAR(20)  NOT NULL,
    body            TEXT         NOT NULL,
    proposed_amount INT UNSIGNED NULL,
    read_at         TIMESTAMP    NULL DEFAULT NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_messages_request (request_id, id),
    CONSTRAINT fk_messages_request   FOREIGN KEY (request_id)   REFERENCES st_quote_requests(id),
    CONSTRAINT fk_messages_quotation FOREIGN KEY (quotation_id) REFERENCES st_quotations(id),
    CONSTRAINT fk_messages_sender    FOREIGN KEY (sender_id)    REFERENCES st_users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------------------------
-- HOW TO CREATE AN ADMIN (staff) ACCOUNT
-- 1. Open the site and register an account with the email you want to use as admin.
-- 2. Run the next line with that email, then log in. Staff see the dispatch dashboard.
--
--    UPDATE st_users SET role='admin' WHERE email='you@example.com';
-- ---------------------------------------------------------------------------------------------

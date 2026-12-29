-- ============================================================================
--  SALON BOOKING MANAGEMENT SYSTEM — Complete MySQL Database
--  Engine: InnoDB | Charset: utf8mb4 | Normalized to 3NF
--  Import: phpMyAdmin > Import > choose this file (no Laravel migrations needed)
--
--  Laravel (.env) connection:
--      DB_CONNECTION=mysql
--      DB_HOST=127.0.0.1
--      DB_PORT=3306
--      DB_DATABASE=salon_booking
--      DB_USERNAME=root
--      DB_PASSWORD=
--
--  Naming map (assignment name -> implemented table):
--      USER_TABLE  -> users          STAFF_ROLE  -> staff_roles
--      STAFF_SPEC  -> staff_specs    SERVICES    -> services
--      PRICE_RECORD-> price_records  RESERVATION -> reservations
--      RSVD_SERVICES -> reserved_services
--      PAYMENT     -> payments       STAFF_SCHD  -> staff_schd
--
--  ERD (Mermaid):
--      erDiagram
--          USERS ||--o{ RESERVATIONS : books
--          USERS ||--o{ RESERVATIONS : serves
--          USERS ||--o{ STAFF_SPECS : has
--          USERS ||--o{ STAFF_SCHD : scheduled
--          USERS ||--o{ STAFF_RECURRING_SCHEDULES : recurring
--          STAFF_ROLES ||--o{ STAFF_SPECS : classifies
--          SERVICES ||--o{ PRICE_RECORDS : "price history"
--          SERVICES ||--o{ RESERVED_SERVICES : offered
--          RESERVATIONS ||--o{ RESERVED_SERVICES : contains
--          PAYMENTS ||--o| RESERVATIONS : settles
-- ============================================================================

CREATE DATABASE IF NOT EXISTS salon_booking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE salon_booking;

-- ----------------------------------------------------------------------------
-- Drop existing objects (child tables first) so the file can be re-imported.
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_reservations_before_insert;
DROP TRIGGER IF EXISTS trg_reservations_before_update;
DROP TABLE IF EXISTS reserved_services;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS price_records;
DROP TABLE IF EXISTS staff_schd;
DROP TABLE IF EXISTS staff_recurring_schedules;
DROP TABLE IF EXISTS staff_specs;
DROP TABLE IF EXISTS staff_roles;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS users;

-- ============================================================================
-- 1. users  (USER_TABLE)
--    One table for all three account types (admin / staff / customer).
--    role = account type used by login/auth. is_active supports deactivating
--    accounts instead of deleting them (history stays intact).
-- ============================================================================
CREATE TABLE users (
    id             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    first_name     VARCHAR(100)    NOT NULL,
    middle_initial VARCHAR(1)      NULL,
    last_name      VARCHAR(100)    NOT NULL,
    phone_no       VARCHAR(20)     NULL,
    email          VARCHAR(255)    NOT NULL,
    password       VARCHAR(255)    NOT NULL COMMENT 'bcrypt hash',
    role           ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
    is_active      TINYINT(1)      NOT NULL DEFAULT 1,
    image_path     VARCHAR(255)    NULL COMMENT 'profile photo path',
    created_at     TIMESTAMP       NULL DEFAULT NULL,
    updated_at     TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. staff_roles  (STAFF_ROLE)
--    Catalog of staff specializations (e.g. Hair Specialist, Nail Technician).
--    Kept separate from users.role so the account type and the salon
--    specialization are never confused.
-- ============================================================================
CREATE TABLE staff_roles (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_roles_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. staff_specs  (STAFF_SPEC)
--    Which staff member has which specialization. A staff member can have
--    many; a specialization can belong to many staff (M:N resolved here).
-- ============================================================================
CREATE TABLE staff_specs (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_id INT UNSIGNED NOT NULL,
    role_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_specs (staff_id, role_id),
    CONSTRAINT fk_specs_staff FOREIGN KEY (staff_id) REFERENCES users (id)
        ON DELETE CASCADE  ON UPDATE CASCADE,
    CONSTRAINT fk_specs_role  FOREIGN KEY (role_id)  REFERENCES staff_roles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. services
--    Bookable salon services. is_active = soft deactivation (never shown for
--    new bookings but kept for old reservation history). price is the CURRENT
--    price; past prices live in price_records.
-- ============================================================================
CREATE TABLE services (
    id               INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    service_name     VARCHAR(150)     NOT NULL,
    category         VARCHAR(50)      NULL,
    description      TEXT             NULL,
    price            DECIMAL(10,2)    NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    is_active        TINYINT(1)       NOT NULL DEFAULT 1,
    image_path       VARCHAR(255)     NULL COMMENT 'service photo path',
    created_at       TIMESTAMP        NULL DEFAULT NULL,
    updated_at       TIMESTAMP        NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_name (service_name),
    CONSTRAINT chk_services_price CHECK (price >= 0),
    CONSTRAINT chk_services_duration CHECK (duration_minutes > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. price_records  (PRICE_RECORD)
--    One row per price change: the OLD price is archived here before the
--    admin updates services.price. Gives full price history per service.
-- ============================================================================
CREATE TABLE price_records (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    service_id INT UNSIGNED  NOT NULL,
    old_price  DECIMAL(10,2) NOT NULL,
    updated_at TIMESTAMP     NULL DEFAULT NULL COMMENT 'when the price was changed',
    PRIMARY KEY (id),
    KEY idx_price_records_service (service_id),
    CONSTRAINT fk_price_service FOREIGN KEY (service_id) REFERENCES services (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. payments  (PAYMENT)
--    Payment records kept fully separate from reservations so payment
--    verification never mixes with booking status. payment_img holds the
--    proof-of-payment screenshot for electronic methods (NULL for cash).
-- ============================================================================
CREATE TABLE payments (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_method ENUM('cash','gcash','bank_transfer') NOT NULL,
    payment_img    VARCHAR(255) NULL COMMENT 'proof-of-payment file path',
    payment_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at     TIMESTAMP    NULL DEFAULT NULL,
    updated_at     TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. reservations  (RESERVATION)
--    One booking by one customer with one staff member on one slot.
--    schedule + start_time + end_time define the slot. total is the sum of
--    the reserved services' price_at_booking. payment_id is NULL until a
--    payment exists.
--
--    ON DELETE rules: reservations are business records, so customers/staff
--    are RESTRICTED from deletion while reservations exist — deactivate the
--    account (is_active = 0) instead. Deleting a payment only detaches it.
-- ============================================================================
CREATE TABLE reservations (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL COMMENT 'customer who booked',
    staff_id   INT UNSIGNED NOT NULL COMMENT 'assigned staff member',
    payment_id INT UNSIGNED NULL,
    schedule   DATE         NOT NULL,
    start_time TIME         NOT NULL,
    end_time   TIME         NOT NULL,
    status     ENUM('pending','confirmed','completed','cancelled','rejected')
               NOT NULL DEFAULT 'pending',
    total      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes      VARCHAR(255)  NULL,
    created_at TIMESTAMP     NULL DEFAULT NULL,
    updated_at TIMESTAMP     NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_reservations_staff_date (staff_id, schedule),
    KEY idx_reservations_schedule (schedule),
    CONSTRAINT fk_res_customer FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_res_staff FOREIGN KEY (staff_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_res_payment FOREIGN KEY (payment_id) REFERENCES payments (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_res_times CHECK (end_time > start_time),
    CONSTRAINT chk_res_total CHECK (total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. reserved_services  (RSVD_SERVICES)
--    Line items of a reservation: which services were booked.
--    price_at_booking freezes the service price at booking time so later
--    price changes never alter existing reservations.
-- ============================================================================
CREATE TABLE reserved_services (
    id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    reservation_id   INT UNSIGNED  NOT NULL,
    service_id       INT UNSIGNED  NOT NULL,
    price_at_booking DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reserved_services (reservation_id, service_id),
    CONSTRAINT fk_rs_reservation FOREIGN KEY (reservation_id) REFERENCES reservations (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rs_service FOREIGN KEY (service_id) REFERENCES services (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_rs_price CHECK (price_at_booking >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. staff_schd  (STAFF_SCHD)
--    Specific-date schedules and day-offs. UNIQUE (staff_id, schd_date) means
--    one row per staff per day — which also makes overlapping schedules for
--    the same day impossible at the database level.
--    A row here OVERRIDES the recurring weekly schedule for that date
--    (e.g. an ad-hoc day off, or an extra working Saturday).
-- ============================================================================
CREATE TABLE staff_schd (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_id   INT UNSIGNED NOT NULL,
    schd_date  DATE         NOT NULL,
    start_time TIME         NULL,
    end_time   TIME         NULL,
    is_day_off TINYINT(1)   NOT NULL DEFAULT 0,
    notes      VARCHAR(255) NULL,
    created_at TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_schd_staff_date (staff_id, schd_date),
    KEY idx_schd_date (schd_date),
    CONSTRAINT fk_schd_staff FOREIGN KEY (staff_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_schd_times CHECK (
        (is_day_off = 1 AND start_time IS NULL AND end_time IS NULL)
        OR
        (is_day_off = 0 AND start_time IS NOT NULL AND end_time IS NOT NULL AND end_time > start_time)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. staff_recurring_schedules
--     The standing weekly pattern per staff (e.g. Mon-Fri 9-5). A NULL-time
--     row with is_day_off = 1 marks a recurring weekly day off. Dates with a
--     staff_schd row override this pattern.
-- ============================================================================
CREATE TABLE staff_recurring_schedules (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_id    INT UNSIGNED NOT NULL,
    day_of_week ENUM('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
    start_time  TIME         NULL,
    end_time    TIME         NULL,
    is_day_off  TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recurring_staff_day (staff_id, day_of_week),
    CONSTRAINT fk_recurring_staff FOREIGN KEY (staff_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_recurring_times CHECK (
        (is_day_off = 1 AND start_time IS NULL AND end_time IS NULL)
        OR
        (is_day_off = 0 AND start_time IS NOT NULL AND end_time IS NOT NULL AND end_time > start_time)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TRIGGERS — database-level booking rules
--   * staff must be an active staff account
--   * no bookings on a staff day off (specific-date row wins, then recurring)
--   * no double booking (no overlap with another pending/confirmed/completed
--     reservation for the same staff and date)
--   * cancelled/rejected reservations release their slot (no checks)
-- ============================================================================
DELIMITER $$

CREATE TRIGGER trg_reservations_before_insert
BEFORE INSERT ON reservations
FOR EACH ROW
BEGIN
    DECLARE v_day_name VARCHAR(10);

    IF NOT EXISTS (SELECT 1 FROM users
                   WHERE id = NEW.staff_id AND role = 'staff' AND is_active = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid or inactive staff member.';
    END IF;

    IF NEW.status IN ('pending','confirmed','completed') THEN

        IF EXISTS (SELECT 1 FROM staff_schd s
                   WHERE s.staff_id = NEW.staff_id
                     AND s.schd_date = NEW.schedule
                     AND s.is_day_off = 1) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff is on a day off on this date.';
        END IF;

        IF NOT EXISTS (SELECT 1 FROM staff_schd s
                       WHERE s.staff_id = NEW.staff_id AND s.schd_date = NEW.schedule) THEN
            SET v_day_name = ELT(WEEKDAY(NEW.schedule) + 1,
                'monday','tuesday','wednesday','thursday','friday','saturday','sunday');
            IF EXISTS (SELECT 1 FROM staff_recurring_schedules r
                       WHERE r.staff_id = NEW.staff_id
                         AND r.day_of_week = v_day_name
                         AND r.is_day_off = 1) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff is on a recurring day off on this weekday.';
            END IF;
        END IF;

        IF EXISTS (SELECT 1 FROM reservations r
                   WHERE r.staff_id = NEW.staff_id
                     AND r.schedule = NEW.schedule
                     AND r.status IN ('pending','confirmed','completed')
                     AND NOT (NEW.end_time <= r.start_time OR NEW.start_time >= r.end_time)) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff is already booked for this time slot.';
        END IF;

    END IF;
END$$

CREATE TRIGGER trg_reservations_before_update
BEFORE UPDATE ON reservations
FOR EACH ROW
BEGIN
    DECLARE v_day_name VARCHAR(10);

    IF NOT EXISTS (SELECT 1 FROM users
                   WHERE id = NEW.staff_id AND role = 'staff' AND is_active = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid or inactive staff member.';
    END IF;

    IF NEW.status IN ('pending','confirmed','completed') THEN

        IF EXISTS (SELECT 1 FROM staff_schd s
                   WHERE s.staff_id = NEW.staff_id
                     AND s.schd_date = NEW.schedule
                     AND s.is_day_off = 1) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff is on a day off on this date.';
        END IF;

        IF NOT EXISTS (SELECT 1 FROM staff_schd s
                       WHERE s.staff_id = NEW.staff_id AND s.schd_date = NEW.schedule) THEN
            SET v_day_name = ELT(WEEKDAY(NEW.schedule) + 1,
                'monday','tuesday','wednesday','thursday','friday','saturday','sunday');
            IF EXISTS (SELECT 1 FROM staff_recurring_schedules r
                       WHERE r.staff_id = NEW.staff_id
                         AND r.day_of_week = v_day_name
                         AND r.is_day_off = 1) THEN
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff is on a recurring day off on this weekday.';
            END IF;
        END IF;

        IF EXISTS (SELECT 1 FROM reservations r
                   WHERE r.staff_id = NEW.staff_id
                     AND r.schedule = NEW.schedule
                     AND r.id <> NEW.id
                     AND r.status IN ('pending','confirmed','completed')
                     AND NOT (NEW.end_time <= r.start_time OR NEW.start_time >= r.end_time)) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Staff is already booked for this time slot.';
        END IF;

    END IF;
END$$

DELIMITER ;

-- ============================================================================
-- SAMPLE DATA
--   All account passwords are: password
--   (bcrypt hash used by Laravel's default seeder)
-- ============================================================================
INSERT INTO users (id, first_name, middle_initial, last_name, phone_no, email, password, role, is_active, image_path, created_at, updated_at) VALUES
(1, 'Precy', 'D', 'Dela Cruz', '0917 555 0101', 'admin@precyssalon.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',    1, NULL,                  NOW(), NOW()),
(2, 'Mia',   'S', 'Santos',    '0917 555 0142', 'staff@precyssalon.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff',    1, 'users/mia-santos.jpg', NOW(), NOW()),
(3, 'Liza',  'R', 'Ramos',     '0917 555 0177', 'liza@precyssalon.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff',    1, NULL,                  NOW(), NOW()),
(4, 'Jamie', 'C', 'Rivera',    '0917 555 0198', 'customer@example.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1, NULL,                  NOW(), NOW()),
(5, 'Carlo', 'M', 'Reyes',     '0917 555 0233', 'carlo@example.com',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1, NULL,                  NOW(), NOW());

INSERT INTO staff_roles (id, role_name) VALUES
(1, 'Hair Specialist'),
(2, 'Nail Technician'),
(3, 'Facial & Skin Care'),
(4, 'Massage Therapist'),
(5, 'Colorist');

INSERT INTO staff_specs (id, staff_id, role_id) VALUES
(1, 2, 1),  -- Mia: Hair Specialist
(2, 2, 2),  -- Mia: Nail Technician
(3, 3, 3),  -- Liza: Facial & Skin Care
(4, 3, 1);  -- Liza: Hair Specialist

INSERT INTO services (id, service_name, category, description, price, duration_minutes, is_active, image_path, created_at, updated_at) VALUES
(1, 'Signature Haircut',   'Hair',  'A tailored cut and finish designed just for you.',        650.00,  60, 1, NULL, NOW(), NOW()),
(2, 'Nourishing Hair Spa', 'Hair',  'A restorative treatment for soft, healthy-looking hair.', 1200.00, 90, 1, NULL, NOW(), NOW()),
(3, 'Classic Manicure',    'Nails', 'A little polish, shaping, and care for your hands.',      450.00,  45, 1, NULL, NOW(), NOW()),
(4, 'Glow Facial',         'Skin',  'A gentle facial treatment for a fresh, radiant glow.',    950.00,  60, 1, NULL, NOW(), NOW());

-- Signature Haircut used to cost 600 before it was raised to 650
INSERT INTO price_records (id, service_id, old_price, updated_at) VALUES
(1, 1, 600.00, NOW() - INTERVAL 10 DAY);

INSERT INTO staff_recurring_schedules (id, staff_id, day_of_week, start_time, end_time, is_day_off) VALUES
(1,  2, 'monday',    '09:00:00', '17:00:00', 0),
(2,  2, 'tuesday',   '09:00:00', '17:00:00', 0),
(3,  2, 'wednesday', '09:00:00', '17:00:00', 0),
(4,  2, 'thursday',  '09:00:00', '17:00:00', 0),
(5,  2, 'friday',    '09:00:00', '17:00:00', 0),
(6,  2, 'sunday',    NULL,       NULL,       1),  -- Mia: recurring day off
(7,  3, 'monday',    '10:00:00', '18:00:00', 0),
(8,  3, 'tuesday',   '10:00:00', '18:00:00', 0),
(9,  3, 'wednesday', '10:00:00', '18:00:00', 0),
(10, 3, 'thursday',  '10:00:00', '18:00:00', 0),
(11, 3, 'friday',    '10:00:00', '18:00:00', 0),
(12, 3, 'saturday',  NULL,       NULL,       1),  -- Liza: recurring day off
(13, 3, 'sunday',    NULL,       NULL,       1);  -- Liza: recurring day off

-- Specific-date schedules (override the recurring pattern for that date).
-- Row 1 pins the past date of the completed demo reservation so the trigger
-- checks stay deterministic no matter when this file is imported. The next
-- Monday is used so the pending demo booking always lands on a working day.
INSERT INTO staff_schd (id, staff_id, schd_date, start_time, end_time, is_day_off, notes, created_at) VALUES
(1, 2, CURDATE() - INTERVAL 3 DAY, '09:00:00', '17:00:00', 0, NULL, NOW() - INTERVAL 3 DAY),
(2, 2, CURDATE() + INTERVAL 2 DAY, '09:00:00', '17:00:00', 0, NULL, NOW()),
(3, 2, CURDATE() + INTERVAL 3 DAY, NULL, NULL, 1, 'Family event — ad-hoc day off', NOW()),
(4, 3, CURDATE() + INTERVAL ((7 - WEEKDAY(CURDATE())) % 7) DAY, '10:00:00', '18:00:00', 0, NULL, NOW());

INSERT INTO payments (id, payment_method, payment_img, payment_status, created_at, updated_at) VALUES
(1, 'cash',  NULL,                              'verified', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(2, 'gcash', 'payments/gcash-proof-carlo.jpg',  'pending',  NOW(), NOW());

-- Reservation 1: completed two-service booking. Haircut was priced 600 at
-- booking time (now 650) — price_at_booking preserves the original amount.
-- Reservation 2: pending booking on the next Monday (always a working day).
INSERT INTO reservations (id, user_id, staff_id, payment_id, schedule, start_time, end_time, status, total, notes, created_at, updated_at) VALUES
(1, 4, 2, 1, CURDATE() - INTERVAL 3 DAY, '14:00:00', '15:00:00', 'completed', 1050.00, 'Walk-in regular', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(2, 5, 3, 2, CURDATE() + INTERVAL ((7 - WEEKDAY(CURDATE())) % 7) DAY, '10:30:00', '11:30:00', 'pending', 950.00, NULL, NOW(), NOW());

INSERT INTO reserved_services (id, reservation_id, service_id, price_at_booking) VALUES
(1, 1, 1, 600.00),  -- Signature Haircut at its then-price
(2, 1, 3, 450.00),  -- Classic Manicure
(3, 2, 4, 950.00);  -- Glow Facial

-- ============================================================================
-- SYSTEM QUERIES (copy-paste ready — kept commented so the import stays clean)
-- ============================================================================

-- Q1. Staff availability for a date (specific-date schedule first, then recurring)
-- SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) AS staff_name, s.start_time, s.end_time
-- FROM staff_schd s
-- JOIN users u ON u.id = s.staff_id
-- WHERE s.schd_date = CURDATE() AND s.is_day_off = 0 AND u.is_active = 1
-- UNION ALL
-- SELECT u.id, CONCAT(u.first_name, ' ', u.last_name), r.start_time, r.end_time
-- FROM staff_recurring_schedules r
-- JOIN users u ON u.id = r.staff_id
-- WHERE r.day_of_week = ELT(WEEKDAY(CURDATE()) + 1, 'monday','tuesday','wednesday','thursday','friday','saturday','sunday')
--   AND r.is_day_off = 0 AND u.is_active = 1
--   AND NOT EXISTS (SELECT 1 FROM staff_schd s2
--                   WHERE s2.staff_id = u.id AND s2.schd_date = CURDATE());

-- Q2. Booked time slots for a staff member on a date (double-booking check)
-- SELECT r.start_time, r.end_time, r.status
-- FROM reservations r
-- WHERE r.staff_id = 2 AND r.schedule = CURDATE()
--   AND r.status IN ('pending','confirmed','completed')
-- ORDER BY r.start_time;

-- Q3. Full reservation details — the main JOIN query
-- SELECT r.id AS reservation_no, r.schedule, TIME_FORMAT(r.start_time, '%h:%i %p') AS starts,
--        TIME_FORMAT(r.end_time, '%h:%i %p') AS ends, r.status, r.total,
--        CONCAT(c.first_name, ' ', c.last_name) AS customer, c.phone_no AS customer_phone,
--        CONCAT(s.first_name, ' ', s.last_name) AS staff,
--        p.payment_method, p.payment_status,
--        GROUP_CONCAT(CONCAT(sv.service_name, ' (PHP ', rs.price_at_booking, ')') SEPARATOR ', ') AS services
-- FROM reservations r
-- JOIN users c ON c.id = r.user_id
-- JOIN users s ON s.id = r.staff_id
-- LEFT JOIN payments p ON p.id = r.payment_id
-- JOIN reserved_services rs ON rs.reservation_id = r.id
-- JOIN services sv ON sv.id = rs.service_id
-- GROUP BY r.id, r.schedule, r.start_time, r.end_time, r.status, r.total,
--          c.first_name, c.last_name, c.phone_no,
--          s.first_name, s.last_name, p.payment_method, p.payment_status
-- ORDER BY r.schedule DESC, r.start_time;

-- Q4. Reservation history of one customer
-- SELECT r.id, r.schedule, r.start_time, r.status, r.total, p.payment_method, p.payment_status
-- FROM reservations r
-- LEFT JOIN payments p ON p.id = r.payment_id
-- WHERE r.user_id = 4
-- ORDER BY r.schedule DESC;

-- Q5. Service price history (previous prices)
-- SELECT sv.service_name, sv.price AS current_price, pr.old_price, pr.updated_at AS changed_on
-- FROM price_records pr
-- JOIN services sv ON sv.id = pr.service_id
-- ORDER BY sv.id, pr.updated_at DESC;

-- Q6. Original vs current price per booked service (price preservation proof)
-- SELECT sv.service_name, rs.price_at_booking, sv.price AS current_price,
--        (sv.price - rs.price_at_booking) AS price_increase_since_booking
-- FROM reserved_services rs
-- JOIN services sv ON sv.id = rs.service_id;

-- Q7. Staff specializations
-- SELECT CONCAT(u.first_name, ' ', u.last_name) AS staff,
--        GROUP_CONCAT(sr.role_name SEPARATOR ', ') AS specializations
-- FROM users u
-- JOIN staff_specs ss ON ss.staff_id = u.id
-- JOIN staff_roles sr ON sr.id = ss.role_id
-- GROUP BY u.id, u.first_name, u.last_name;

-- Q8. Revenue per staff member from completed reservations
-- SELECT CONCAT(u.first_name, ' ', u.last_name) AS staff,
--        COUNT(DISTINCT r.id) AS completed_reservations,
--        SUM(rs.price_at_booking) AS revenue
-- FROM reservations r
-- JOIN users u ON u.id = r.staff_id
-- JOIN reserved_services rs ON rs.reservation_id = r.id
-- WHERE r.status = 'completed'
-- GROUP BY u.id, u.first_name, u.last_name
-- ORDER BY revenue DESC;

-- Q9. Today's reservations for the front desk
-- SELECT r.id, TIME_FORMAT(r.start_time, '%h:%i %p') AS starts,
--        CONCAT(c.first_name, ' ', c.last_name) AS customer,
--        CONCAT(s.first_name, ' ', s.last_name) AS staff, r.status
-- FROM reservations r
-- JOIN users c ON c.id = r.user_id
-- JOIN users s ON s.id = r.staff_id
-- WHERE r.schedule = CURDATE() AND r.status NOT IN ('cancelled', 'rejected')
-- ORDER BY r.start_time;

-- Q10. Payment verification queue (proofs waiting for admin review)
-- SELECT p.id AS payment_id, r.id AS reservation_id,
--        CONCAT(c.first_name, ' ', c.last_name) AS customer,
--        p.payment_method, p.payment_img, r.total, p.created_at AS submitted_at
-- FROM payments p
-- JOIN reservations r ON r.payment_id = p.id
-- JOIN users c ON c.id = r.user_id
-- WHERE p.payment_status = 'pending'
-- ORDER BY p.created_at;

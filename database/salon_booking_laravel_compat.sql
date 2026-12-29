-- ============================================================================
-- SALON BOOKING — Laravel compatibility layer (plain SQL, no migrations)
-- Import AFTER salon_booking.sql. Safe to re-run at any time.
--
-- This file lets the Laravel app (which speaks Laravel-shaped schema:
-- users.name/phone, services.name, appointments, sales, staff_schedules,
-- recurring_schedules, sessions, cache, jobs, ...) run against the same
-- salon_booking database the assignment schema lives in — WITHOUT Laravel
-- migrations. It adds, in order:
--
--    1. Compat columns  — users.name/phone/email_verified_at/remember_token,
--                         services.name (synced from the native columns)
--    2. Sync triggers   — Laravel INSERT/UPDATEs only write name/phone, so
--                         BEFORE INSERT/UPDATE triggers derive the NOT NULL
--                         native columns (first_name/last_name/phone_no,
--                         service_name) and pass strict mode. Native writes
--                         are synced back into the Laravel columns too.
--    3. App tables      — appointments, sales, staff_schedules,
--                         recurring_schedules (same shape as the app's tests)
--    4. Framework tables— sessions, password_reset_tokens, cache, cache_locks,
--                         jobs, job_batches, failed_jobs, migrations
--                         (SESSION_DRIVER/CACHE_STORE/QUEUE_CONNECTION are all
--                         "database", so these must exist)
--    5. Seed / Demo data — maps the native sample rows into the app tables
--                         (reservations -> appointments/sales, staff_schd ->
--                         staff_schedules, staff_recurring_schedules ->
--                         recurring_schedules)
--    6. Staff roles & specs — staff_roles catalog + staff_specs M:N junction
--                         + updated appointment_services pivot with per-service
--                         nullable staff_id
--
-- ============================================================================

USE salon_booking;

-- ============================================================================
-- 1. Compat columns on the native tables
-- ============================================================================
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS name VARCHAR(255) NOT NULL DEFAULT '' AFTER email,
    ADD COLUMN IF NOT EXISTS phone VARCHAR(255) NULL AFTER role,
    ADD COLUMN IF NOT EXISTS email_verified_at TIMESTAMP NULL DEFAULT NULL AFTER password,
    ADD COLUMN IF NOT EXISTS remember_token VARCHAR(100) NULL AFTER email_verified_at;

ALTER TABLE services
    ADD COLUMN IF NOT EXISTS name VARCHAR(255) NOT NULL DEFAULT '' AFTER service_name;

-- One-time sync for rows that already exist (the demo data). Later native
-- inserts are covered by the triggers below.
UPDATE users
SET name = CONCAT(TRIM(first_name), ' ', TRIM(last_name))
WHERE TRIM(COALESCE(name, '')) = '';

UPDATE users
SET phone = phone_no
WHERE phone IS NULL AND phone_no IS NOT NULL;

UPDATE services
SET name = service_name
WHERE TRIM(COALESCE(name, '')) = '';

-- ============================================================================
-- 2. Two-way sync triggers
--    Laravel writes  name/phone        -> derived into first_name/last_name/
--                                        phone_no (NOT NULL, strict mode safe)
--    Native writes   first_name/...    -> derived into name/phone
-- ============================================================================
DROP TRIGGER IF EXISTS trg_users_compat_insert;
DROP TRIGGER IF EXISTS trg_users_compat_update;
DROP TRIGGER IF EXISTS trg_services_compat_insert;
DROP TRIGGER IF EXISTS trg_services_compat_update;

DELIMITER $$

CREATE TRIGGER trg_users_compat_insert
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
    IF TRIM(COALESCE(NEW.name, '')) <> '' THEN
        SET NEW.first_name = LEFT(SUBSTRING_INDEX(TRIM(NEW.name), ' ', 1), 100);
        SET NEW.last_name = LEFT(TRIM(SUBSTRING(TRIM(NEW.name),
            CHAR_LENGTH(SUBSTRING_INDEX(TRIM(NEW.name), ' ', 1)) + 1)), 100);
        IF NEW.last_name = '' THEN
            SET NEW.last_name = NEW.first_name;
        END IF;
        IF NEW.phone IS NOT NULL THEN
            SET NEW.phone_no = LEFT(NEW.phone, 20);
        END IF;
    ELSE
        SET NEW.name = CONCAT(TRIM(NEW.first_name), ' ', TRIM(NEW.last_name));
        SET NEW.phone = NEW.phone_no;
    END IF;
END$$

CREATE TRIGGER trg_users_compat_update
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    -- Laravel column changed -> re-derive the native columns
    IF NOT (NEW.name <=> OLD.name) AND TRIM(COALESCE(NEW.name, '')) <> '' THEN
        SET NEW.first_name = LEFT(SUBSTRING_INDEX(TRIM(NEW.name), ' ', 1), 100);
        SET NEW.last_name = LEFT(TRIM(SUBSTRING(TRIM(NEW.name),
            CHAR_LENGTH(SUBSTRING_INDEX(TRIM(NEW.name), ' ', 1)) + 1)), 100);
        IF NEW.last_name = '' THEN
            SET NEW.last_name = NEW.first_name;
        END IF;
    -- Native columns changed -> re-derive the Laravel column
    ELSEIF NOT (NEW.first_name <=> OLD.first_name)
        OR NOT (NEW.last_name <=> OLD.last_name) THEN
        SET NEW.name = CONCAT(TRIM(NEW.first_name), ' ', TRIM(NEW.last_name));
    END IF;

    IF NOT (NEW.phone <=> OLD.phone) THEN
        SET NEW.phone_no = NEW.phone;
    ELSEIF NOT (NEW.phone_no <=> OLD.phone_no) THEN
        SET NEW.phone = NEW.phone_no;
    END IF;
END$$

CREATE TRIGGER trg_services_compat_insert
BEFORE INSERT ON services
FOR EACH ROW
BEGIN
    IF TRIM(COALESCE(NEW.name, '')) <> '' THEN
        SET NEW.service_name = LEFT(TRIM(NEW.name), 150);
    ELSE
        SET NEW.name = NEW.service_name;
    END IF;
END$$

CREATE TRIGGER trg_services_compat_update
BEFORE UPDATE ON services
FOR EACH ROW
BEGIN
    IF NOT (NEW.name <=> OLD.name) AND TRIM(COALESCE(NEW.name, '')) <> '' THEN
        SET NEW.service_name = LEFT(TRIM(NEW.name), 150);
    ELSEIF NOT (NEW.service_name <=> OLD.service_name) THEN
        SET NEW.name = NEW.service_name;
    END IF;
END$$

DELIMITER ;

-- ============================================================================
-- 3. Laravel-shaped app tables
--    INT UNSIGNED ids/columns so the foreign keys can reference the native
--    users.id / services.id (which are INT UNSIGNED).
-- ============================================================================
-- appointment_services pivot for many-to-many service bookings
-- with nullable per-service staff_id (a staff member can be assigned per
-- service, or one staff can cover all selected services)
-- ============================================================================
CREATE TABLE IF NOT EXISTS appointment_services (
    appointment_id INT UNSIGNED NOT NULL,
    service_id     INT UNSIGNED    NOT NULL,
    staff_id       INT UNSIGNED    NULL,
    price_at_booking DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (appointment_id, service_id),
    CONSTRAINT appointment_services_appointment_fk FOREIGN KEY (appointment_id)
        REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT appointment_services_service_fk FOREIGN KEY (service_id)
        REFERENCES services (id) ON DELETE RESTRICT,
    CONSTRAINT appointment_services_staff_fk FOREIGN KEY (staff_id)
        REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    service_id  INT UNSIGNED    NOT NULL,
    customer_id INT UNSIGNED    NOT NULL,
    staff_id    INT UNSIGNED    NOT NULL,
    start_at    DATETIME        NOT NULL,
    status      VARCHAR(255)    NOT NULL DEFAULT 'pending',
    notes       TEXT            NULL,
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY appointments_service_id_index (service_id),
    KEY appointments_customer_id_index (customer_id),
    KEY appointments_staff_id_start_at_index (staff_id, start_at),
    KEY appointments_customer_id_start_at_index (customer_id, start_at),
    CONSTRAINT appointments_service_id_foreign FOREIGN KEY (service_id)
        REFERENCES services (id) ON DELETE RESTRICT,
    CONSTRAINT appointments_customer_id_foreign FOREIGN KEY (customer_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT appointments_staff_id_foreign FOREIGN KEY (staff_id)
        REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    appointment_id INT UNSIGNED NOT NULL,
    staff_id       INT UNSIGNED NOT NULL,
    amount         DECIMAL(8,2) NOT NULL,
    sold_at        DATETIME     NOT NULL,
    created_at     TIMESTAMP    NULL DEFAULT NULL,
    updated_at     TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY sales_appointment_id_unique (appointment_id),
    KEY sales_staff_id_index (staff_id),
    CONSTRAINT sales_appointment_id_foreign FOREIGN KEY (appointment_id)
        REFERENCES appointments (id) ON DELETE CASCADE,
    CONSTRAINT sales_staff_id_foreign FOREIGN KEY (staff_id)
        REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_schedules (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_id        INT UNSIGNED NOT NULL,
    schedule_date   DATE         NOT NULL,
    starts_at       TIME         NULL,
    ends_at         TIME         NULL,
    schedule_status ENUM('working','day_off') NOT NULL DEFAULT 'working',
    break_start     TIME         NULL,
    break_end       TIME         NULL,
    notes           TEXT         NULL,
    created_at      TIMESTAMP    NULL DEFAULT NULL,
    updated_at      TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY staff_schedules_staff_id_schedule_date_index (staff_id, schedule_date),
    CONSTRAINT staff_schedules_staff_id_foreign FOREIGN KEY (staff_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recurring_schedules (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_id        INT UNSIGNED NOT NULL,
    day_of_week     ENUM('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
    starts_at       TIME         NULL,
    ends_at         TIME         NULL,
    break_start     TIME         NULL,
    break_end       TIME         NULL,
    schedule_status ENUM('working','day_off','holiday') NOT NULL DEFAULT 'working',
    notes           TEXT         NULL,
    is_exception    TINYINT(1)   NOT NULL DEFAULT 0,
    exception_date  DATE         NULL,
    created_at      TIMESTAMP    NULL DEFAULT NULL,
    updated_at      TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY recurring_schedules_staff_id_day_of_week_index (staff_id, day_of_week),
    KEY recurring_schedules_staff_id_is_exception_exception_date_index (staff_id, is_exception, exception_date),
    CONSTRAINT recurring_schedules_staff_id_foreign FOREIGN KEY (staff_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NEW: staff_roles catalog and staff_specs M:N junction
--    Maps service categories to role names:
--      Hair category         -> Hair Specialist   (role_id=1)
--      Nails category        -> Nail Technician   (role_id=2)
--      Skin category         -> Facial & Skin Care (role_id=3)
--      Makeup category       -> Nail Technician   (role_id=2, reuse)
--      Massage category      -> Massage Therapist (role_id=4)
--      Colorist category     -> Colorist          (role_id=5)
-- ============================================================================
CREATE TABLE IF NOT EXISTS staff_roles (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_roles_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_specs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    staff_id    INT UNSIGNED NOT NULL,
    role_id     INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_specs (staff_id, role_id),
    CONSTRAINT staff_specs_staff_id_fk FOREIGN KEY (staff_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT staff_specs_role_id_fk FOREIGN KEY (role_id)
        REFERENCES staff_roles (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed the staff_roles catalog (roles 1-5 as referenced in salon_booking.sql)
INSERT IGNORE INTO staff_roles (id, role_name) VALUES
    (1, 'Hair Specialist'),
    (2, 'Nail Technician'),
    (3, 'Facial & Skin Care'),
    (4, 'Massage Therapist'),
    (5, 'Colorist');

-- Seed staff_specs linking staff to their roles (Mia=2 has Hair+Nails; Liza=3 has Skin+Hair)
INSERT IGNORE INTO staff_specs (id, staff_id, role_id) VALUES
    (1, 2, 1),   -- Mia: Hair Specialist
    (2, 2, 2),   -- Mia: Nail Technician
    (3, 3, 3),   -- Liza: Facial & Skin Care
    (4, 3, 1);   -- Liza: Hair Specialist

-- ============================================================================
-- 4. Laravel framework tables
--    (SESSION_DRIVER=database, CACHE_STORE=database, QUEUE_CONNECTION=database)
-- ============================================================================
CREATE TABLE IF NOT EXISTS sessions (
    id            VARCHAR(255)    NOT NULL,
    user_id       BIGINT UNSIGNED NULL,
    ip_address    VARCHAR(45)     NULL,
    user_agent    TEXT            NULL,
    payload       LONGTEXT        NOT NULL,
    last_activity INT             NOT NULL,
    PRIMARY KEY (id),
    KEY sessions_user_id_index (user_id),
    KEY sessions_last_activity_index (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email      VARCHAR(255) NOT NULL,
    token      VARCHAR(255) NOT NULL,
    created_at TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cache (
    `key`       VARCHAR(255) NOT NULL,
    `value`     MEDIUMTEXT   NOT NULL,
    expiration  BIGINT       NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cache_locks (
    `key`       VARCHAR(255) NOT NULL,
    `owner`     VARCHAR(255) NOT NULL,
    expiration  BIGINT       NOT NULL,
    PRIMARY KEY (`key`),
    KEY cache_locks_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jobs (
    id           BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    queue        VARCHAR(255)        NOT NULL,
    payload      LONGTEXT            NOT NULL,
    attempts     SMALLINT UNSIGNED   NOT NULL,
    reserved_at  INT UNSIGNED        NULL,
    available_at INT UNSIGNED        NOT NULL,
    created_at   INT UNSIGNED        NOT NULL,
    PRIMARY KEY (id),
    KEY jobs_queue_index (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_batches (
    id             VARCHAR(255) NOT NULL,
    name           VARCHAR(255) NOT NULL,
    total_jobs     INT          NOT NULL,
    pending_jobs   INT          NOT NULL,
    failed_jobs    INT          NOT NULL,
    failed_job_ids LONGTEXT     NOT NULL,
    cancelled_at   INT          NULL,
    created_at     INT          NOT NULL,
    finished_at    INT          NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS failed_jobs (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid       VARCHAR(255)    NOT NULL,
    connection VARCHAR(255)    NOT NULL,
    queue      VARCHAR(255)    NOT NULL,
    payload    LONGTEXT        NOT NULL,
    exception  LONGTEXT        NOT NULL,
    failed_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY failed_jobs_uuid_unique (uuid),
    KEY failed_jobs_connection_queue_failed_at_index (connection, queue, failed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookkeeping so `php artisan migrate` stays a harmless no-op if ever run
-- against MySQL: all 12 migration files are marked as already applied.
CREATE TABLE IF NOT EXISTS migrations (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    migration VARCHAR(255) NOT NULL,
    batch     INT          NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migrations (migration, batch)
SELECT t.migration, 1
FROM (
    SELECT '0001_01_01_000000_create_users_table' AS migration
    UNION ALL SELECT '0001_01_01_000001_create_cache_table'
    UNION ALL SELECT '0001_01_01_000002_create_jobs_table'
    UNION ALL SELECT '2026_12_09_000000_add_role_and_phone_to_users_table'
    UNION ALL SELECT '2026_12_09_000001_create_salon_tables'
    UNION ALL SELECT '2026_12_09_000002_create_staff_schedules_table'
    UNION ALL SELECT '2026_12_09_025257_add_schedule_status_to_staff_schedules_table'
    UNION ALL SELECT '2026_12_09_030900_add_break_and_notes_to_staff_schedules_table'
    UNION ALL SELECT '2026_12_09_032034_create_recurring_schedules_table'
    UNION ALL SELECT '2026_12_09_035256_add_holiday_to_recurring_schedules_status'
    UNION ALL SELECT '2026_12_09_035845_make_times_nullable_on_recurring_schedules'
    UNION ALL SELECT '2026_12_22_142204_add_image_path_to_services_and_users_tables'
) t
WHERE NOT EXISTS (
    SELECT 1 FROM migrations m WHERE m.migration = t.migration
);

-- ============================================================================
-- 5. Seed the app tables from the native demo rows — only while the target
--    table is still empty, i.e. on first import / full rebuild. Re-running
--    later never touches app-owned rows (the two id sequences are otherwise
--    independent and could collide).
--
--    One appointment per reservation, using its first reserved service; the
--    sale carries the reservation total so a package price (e.g. 1050.00) is
--    preserved. Multi-service bookings get a note pointing at the line items
--    in reserved_services.
--
--    NOTE: appointment_services pivot rows are seeded per-reservation using
--    the first service; if the reservation had multiple services, each gets
--    its own pivot row with price_at_booking and optionally a staff_id
--    if the staff covers that specific service.
-- ============================================================================
SET @seed_appointments := (SELECT NOT EXISTS (SELECT 1 FROM appointments));

INSERT INTO appointments (id, service_id, customer_id, staff_id, start_at, status, notes, created_at, updated_at)
SELECT r.id,
       (SELECT rs.service_id FROM reserved_services rs WHERE rs.reservation_id = r.id ORDER BY rs.id LIMIT 1),
       r.user_id,
       r.staff_id,
       CONCAT(r.schedule, ' ', r.start_time),
       r.status,
       CASE
           WHEN (SELECT COUNT(*) FROM reserved_services rs WHERE rs.reservation_id = r.id) > 1
               THEN CONCAT(COALESCE(r.notes, ''), ' — multi-service booking; all line items are in reserved_services')
           ELSE r.notes
       END,
       r.created_at,
       r.updated_at
FROM reservations r
WHERE @seed_appointments;

INSERT INTO sales (id, appointment_id, staff_id, amount, sold_at, created_at, updated_at)
SELECT r.id, a.id, a.staff_id, r.total, CONCAT(r.schedule, ' ', r.end_time),
       r.updated_at, r.updated_at
FROM reservations r
JOIN appointments a ON a.id = r.id
WHERE r.status = 'completed'
  AND (SELECT NOT EXISTS (SELECT 1 FROM sales));

INSERT INTO staff_schedules (id, staff_id, schedule_date, starts_at, ends_at,
                             schedule_status, notes, created_at, updated_at)
SELECT s.id, s.staff_id, s.schd_date, s.start_time, s.end_time,
       CASE WHEN s.is_day_off = 1 THEN 'day_off' ELSE 'working' END,
       s.notes, s.created_at, COALESCE(s.created_at, NOW())
FROM staff_schd s
WHERE (SELECT NOT EXISTS (SELECT 1 FROM staff_schedules));

INSERT INTO recurring_schedules (id, staff_id, day_of_week, starts_at, ends_at,
                                 schedule_status, is_exception, created_at, updated_at)
SELECT r.id, r.staff_id, r.day_of_week, r.start_time, r.end_time,
       CASE WHEN r.is_day_off = 1 THEN 'day_off' ELSE 'working' END,
       0, NOW(), NOW()
FROM staff_recurring_schedules r
WHERE (SELECT NOT EXISTS (SELECT 1 FROM recurring_schedules));

-- Seed appointment_services pivot rows from reservations' reserved_services
INSERT INTO appointment_services (appointment_id, service_id, staff_id, price_at_booking)
SELECT r.id, rs.service_id,
       (SELECT ss.staff_id FROM staff_specs ss WHERE ss.role_id IN (
           SELECT sr.id FROM staff_roles sr WHERE sr.role_name IN (
               SELECT s2.category FROM services s2 WHERE s2.id = rs.service_id
           )
       ) LIMIT 1),
       (SELECT s2.price FROM services s2 WHERE s2.id = rs.service_id)
FROM reservations r
JOIN reserved_services rs ON rs.reservation_id = r.id
WHERE @seed_appointments
AND rs.service_id IS NOT NULL;
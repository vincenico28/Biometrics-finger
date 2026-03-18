-- ============================================================
-- Biometric Self-Service Kiosk Queue Management System
-- Database: kiosk_system
-- Compatible with XAMPP / phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS kiosk_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kiosk_system;

-- ============================================================
-- TABLE: students
-- ============================================================
CREATE TABLE IF NOT EXISTS students (
    student_id      VARCHAR(20) NOT NULL PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    course          VARCHAR(100) NOT NULL,
    year_level      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    fingerprint_id  VARCHAR(64) NOT NULL UNIQUE,
    face_id         VARCHAR(64) NULL,
    email           VARCHAR(150) NULL,
    photo_url       VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: requests
-- ============================================================
CREATE TABLE IF NOT EXISTS requests (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id      VARCHAR(20) NOT NULL,
    service_type    VARCHAR(100) NOT NULL,
    department      ENUM('Registrar','Cashier') NOT NULL,
    queue_number    VARCHAR(10) NOT NULL,
    status          ENUM('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    notes           TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_requests_student FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index for fast status/department queries
CREATE INDEX idx_requests_status      ON requests(status);
CREATE INDEX idx_requests_department  ON requests(department);
CREATE INDEX idx_requests_created     ON requests(created_at);

-- ============================================================
-- TABLE: queue_counters  (per-department daily counters)
-- ============================================================
CREATE TABLE IF NOT EXISTS queue_counters (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    department      ENUM('Registrar','Cashier') NOT NULL,
    counter_date    DATE NOT NULL,
    last_number     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_dept_date (department, counter_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SAMPLE STUDENT DATA
-- ============================================================
INSERT INTO students (student_id, name, course, year_level, fingerprint_id, face_id, email) VALUES
('2024-0001', 'Juan dela Cruz',        'BS Computer Science',           3, 'FP-A1B2C3D4', 'FACE-001', 'juan.delacruz@school.edu'),
('2024-0002', 'Maria Santos',          'BS Information Technology',     2, 'FP-E5F6G7H8', 'FACE-002', 'maria.santos@school.edu'),
('2024-0003', 'Carlos Reyes',          'BS Accountancy',                4, 'FP-I9J0K1L2', 'FACE-003', 'carlos.reyes@school.edu'),
('2024-0004', 'Ana Liza Mendoza',      'BS Business Administration',    1, 'FP-M3N4O5P6', 'FACE-004', 'ana.mendoza@school.edu'),
('2024-0005', 'Jose Miguel Buenaventura', 'BS Civil Engineering',       3, 'FP-Q7R8S9T0', 'FACE-005', 'jose.buenaventura@school.edu'),
('2024-0006', 'Kristine Joy Villanueva','BS Nursing',                   2, 'FP-U1V2W3X4', 'FACE-006', 'kristine.villanueva@school.edu'),
('2024-0007', 'Rafael Antonio Lim',    'BS Electronics Engineering',    4, 'FP-Y5Z6A7B8', 'FACE-007', 'rafael.lim@school.edu'),
('2024-0008', 'Princess Dianne Torres','BS Psychology',                 1, 'FP-C9D0E1F2', 'FACE-008', 'princess.torres@school.edu'),
('2024-0009', 'John Paul Fernandez',   'BS Architecture',               3, 'FP-G3H4I5J6', 'FACE-009', 'john.fernandez@school.edu'),
('2024-0010', 'Sophia Grace Aquino',   'BS Education',                  2, 'FP-K7L8M9N0', 'FACE-010', 'sophia.aquino@school.edu');

-- Demo: pre-seed some requests for admin dashboard
INSERT INTO queue_counters (department, counter_date, last_number) VALUES
('Registrar', CURDATE(), 3),
('Cashier',   CURDATE(), 2);

INSERT INTO requests (student_id, service_type, department, queue_number, status) VALUES
('2024-0003', 'Request Transcript',      'Registrar', CONCAT('R-', LPAD(1, 3, '0')), 'Completed'),
('2024-0006', 'Enrollment Verification', 'Registrar', CONCAT('R-', LPAD(2, 3, '0')), 'Processing'),
('2024-0009', 'Document Request',        'Registrar', CONCAT('R-', LPAD(3, 3, '0')), 'Pending'),
('2024-0001', 'Payment Inquiry',         'Cashier',   CONCAT('C-', LPAD(1, 3, '0')), 'Processing'),
('2024-0007', 'Payment Inquiry',         'Cashier',   CONCAT('C-', LPAD(2, 3, '0')), 'Pending');

CREATE DATABASE IF NOT EXISTS washngo_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE washngo_db;

--table user
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    matric_no VARCHAR(20) NULL UNIQUE,
    role ENUM('student', 'manager') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

--table machines
CREATE TABLE IF NOT EXISTS machines (
    machine_id INT AUTO_INCREMENT PRIMARY KEY,
    machine_name VARCHAR(50) NOT NULL UNIQUE,
    machine_type ENUM('washer', 'dryer') NOT NULL,
    location VARCHAR(100) NOT NULL,
    price_per_session DECIMAL(6, 2) NOT NULL DEFAULT 3.00,
    status ENUM('available', 'in_use', 'maintenance') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

--table bookings
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    machine_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_machine
        FOREIGN KEY (machine_id) REFERENCES machines(machine_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_machine_slot (machine_id, booking_date, start_time, end_time)
) ENGINE=InnoDB;

--table payments
CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL UNIQUE,
    amount DECIMAL(6, 2) NOT NULL,
    payment_method ENUM('qr_pay', 'online_banking', 'cash') NOT NULL DEFAULT 'qr_pay',
    reference_no VARCHAR(100) NULL,
    payment_status ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    verified_by INT NULL,
    paid_at DATETIME NULL,
    CONSTRAINT fk_payments_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_payments_verifier
        FOREIGN KEY (verified_by) REFERENCES users(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

--reports table
CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    machine_id INT NOT NULL,
    description TEXT NOT NULL,
    report_status ENUM('open', 'in_progress', 'resolved') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reports_machine
        FOREIGN KEY (machine_id) REFERENCES machines(machine_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

--contoh data
INSERT IGNORE INTO machines (machine_name, machine_type, location, price_per_session, status) VALUES
('Washer A1', 'washer', 'Blok A - Aras Bawah', 3.00, 'available'),
('Washer A2', 'washer', 'Blok A - Aras Bawah', 3.00, 'available'),
('Dryer A1', 'dryer', 'Blok A - Aras Bawah', 4.00, 'available'),
('Washer B1', 'washer', 'Blok B - Aras Bawah', 3.00, 'maintenance');
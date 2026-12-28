CREATE DATABASE IF NOT EXISTS washngo_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE washngo_db;

CREATE TABLE IF NOT EXISTS `user` (
    user_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    code VARCHAR(20) NOT NULL,
    role ENUM('Student', 'Laundry Manager') NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `machine` (
    machine_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    machine_code VARCHAR(20) NOT NULL UNIQUE,
    machine_type ENUM('Washer', 'Dryer') NOT NULL,
    status ENUM('Available', 'Booked', 'Under Maintenance') NOT NULL DEFAULT 'Available',
    price DECIMAL(4,2) NOT NULL CHECK (price >= 0),
    reason VARCHAR(500) NULL DEFAULT NULL,
    INDEX idx_machine_status (machine_type, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `booking` (
    booking_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    machine_id INT(11) NOT NULL,
    time_slot VARCHAR(50) NOT NULL,
    start_time DATETIME NOT NULL,
    finish_time DATETIME NOT NULL,
    amount DECIMAL(4,2) NOT NULL CHECK (amount >= 0),
    receipt_file VARCHAR(255) NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled', 'No-Show') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_user
        FOREIGN KEY (user_id) REFERENCES `user`(user_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_booking_machine
        FOREIGN KEY (machine_id) REFERENCES `machine`(machine_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY uq_machine_slot_status (machine_id, time_slot, status),
    INDEX idx_booking_status_date (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `report` (
    report_id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    report_type VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_bookings INT(11) NOT NULL,
    total_revenue DECIMAL(8,2) NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_report_user
        FOREIGN KEY (user_id) REFERENCES `user`(user_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO `machine` (machine_code, machine_type, status, price, reason) VALUES
('W-01', 'Washer', 'Available', 5.00, NULL),
('W-02', 'Washer', 'Available', 5.00, NULL),
('D-01', 'Dryer', 'Available', 5.50, NULL),
('D-02', 'Dryer', 'Under Maintenance', 5.50, 'Door latch repair');
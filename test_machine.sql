-- TEMPORARY: for local testing only. Follows the MACHINE table in SRS 5.4.
-- The official team database file will be built by Izzah.

CREATE DATABASE IF NOT EXISTS washngo_db;
USE washngo_db;

CREATE TABLE IF NOT EXISTS machine (
  machine_id   INT PRIMARY KEY AUTO_INCREMENT,
  machine_code VARCHAR(20) NOT NULL UNIQUE,
  machine_type ENUM('Washer','Dryer') NOT NULL,
  status       ENUM('Available','Booked','Under Maintenance') NOT NULL DEFAULT 'Available',
  price        DECIMAL(4,2) NOT NULL,
  reason       VARCHAR(500) NULL
);

-- Sample data for testing only
INSERT INTO machine (machine_code, machine_type, price) VALUES
  ('W01', 'Washer', 5.00),
  ('W02', 'Washer', 5.00),
  ('D01', 'Dryer', 3.00);
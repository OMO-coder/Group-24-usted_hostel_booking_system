CREATE DATABASE IF NOT EXISTS usted_hostel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE usted_hostel_db;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 student_id VARCHAR(80) NOT NULL UNIQUE,
 phone VARCHAR(30) NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('student','admin') NOT NULL DEFAULT 'student',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hostels (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 location VARCHAR(255) NULL,
 description TEXT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 hostel_id INT UNSIGNED NOT NULL,
 room_number VARCHAR(40) NOT NULL,
 room_type VARCHAR(80) NOT NULL DEFAULT 'Standard',
 booking_mode ENUM('room','bed') NOT NULL DEFAULT 'bed',
 capacity TINYINT UNSIGNED NOT NULL DEFAULT 1,
 price DECIMAL(10,2) NOT NULL DEFAULT 0,
 price_unit ENUM('academic_year','semester','month') NOT NULL DEFAULT 'academic_year',
 description TEXT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_hostel_room (hostel_id, room_number),
 CONSTRAINT fk_rooms_hostel FOREIGN KEY (hostel_id) REFERENCES hostels(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_code VARCHAR(30) NOT NULL UNIQUE,
 user_id INT UNSIGNED NOT NULL,
 room_id INT UNSIGNED NOT NULL,
 bed_number TINYINT UNSIGNED NULL,
 status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 cancelled_at DATETIME NULL,
 INDEX idx_room_status (room_id,status),
 INDEX idx_user_status (user_id,status),
 CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id),
 CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

-- Payments must come after users and bookings because it references both.
CREATE TABLE IF NOT EXISTS payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payment_code VARCHAR(30) NOT NULL UNIQUE,
 booking_id BIGINT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 method ENUM('mtn_momo','telecel_cash','airteltigo_money','bank') NOT NULL,
 reference VARCHAR(80) NOT NULL,
 status ENUM('successful','pending','failed','refunded') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_pay_booking (booking_id,status),
 INDEX idx_pay_user (user_id),
 CONSTRAINT fk_pay_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
 CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 message VARCHAR(500) NOT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Add real USTED hostel and room information only after confirming it from official sources.

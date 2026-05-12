CREATE DATABASE IF NOT EXISTS air_ticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE air_ticket;

CREATE TABLE IF NOT EXISTS airports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    city VARCHAR(100) NOT NULL,
    name VARCHAR(160) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flight_no VARCHAR(20) NOT NULL,
    airline VARCHAR(120) NOT NULL,
    origin_id INT NOT NULL,
    destination_id INT NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    price DECIMAL(12, 2) NOT NULL,
    seats_total INT NOT NULL,
    seats_available INT NOT NULL,
    status ENUM('scheduled', 'delayed', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_flight_time (flight_no, departure_time),
    INDEX idx_route_date (origin_id, destination_id, departure_time),
    CONSTRAINT fk_flights_origin FOREIGN KEY (origin_id) REFERENCES airports(id),
    CONSTRAINT fk_flights_destination FOREIGN KEY (destination_id) REFERENCES airports(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(30) NOT NULL UNIQUE,
    flight_id INT NOT NULL,
    customer_name VARCHAR(160) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    passenger_count INT NOT NULL,
    total_amount DECIMAL(12, 2) NOT NULL,
    status ENUM('pending', 'paid', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_booking_email (email),
    INDEX idx_booking_status (status),
    CONSTRAINT fk_bookings_flight FOREIGN KEY (flight_id) REFERENCES flights(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_passengers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL DEFAULT 'other',
    dob DATE NULL,
    id_number VARCHAR(50) NULL,
    CONSTRAINT fk_passengers_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO airports (code, city, name) VALUES
('HAN', 'Hà Nội', 'Sân bay Quốc tế Nội Bài'),
('SGN', 'TP. Hồ Chí Minh', 'Sân bay Quốc tế Tân Sơn Nhất'),
('DAD', 'Đà Nẵng', 'Sân bay Quốc tế Đà Nẵng'),
('CXR', 'Nha Trang', 'Sân bay Quốc tế Cam Ranh'),
('PQC', 'Phú Quốc', 'Sân bay Quốc tế Phú Quốc'),
('HUI', 'Huế', 'Sân bay Quốc tế Phú Bài');

INSERT IGNORE INTO users (name, email, password_hash, role) VALUES
('Administrator', 'admin@example.com', '$2y$12$r3.56pdPcjTNGL2N5ddMt.hJJED4be3bv/hYwKeq5U90RYUAPegOi', 'admin');

INSERT IGNORE INTO flights
(flight_no, airline, origin_id, destination_id, departure_time, arrival_time, price, seats_total, seats_available, status)
VALUES
('VN101', 'Vietnam Airlines',
 (SELECT id FROM airports WHERE code = 'HAN'), (SELECT id FROM airports WHERE code = 'SGN'),
 DATE_ADD(TIMESTAMP(CURDATE(), '08:15:00'), INTERVAL 2 DAY), DATE_ADD(TIMESTAMP(CURDATE(), '10:20:00'), INTERVAL 2 DAY),
 1690000, 180, 180, 'scheduled'),
('VJ203', 'Vietjet Air',
 (SELECT id FROM airports WHERE code = 'SGN'), (SELECT id FROM airports WHERE code = 'DAD'),
 DATE_ADD(TIMESTAMP(CURDATE(), '12:30:00'), INTERVAL 2 DAY), DATE_ADD(TIMESTAMP(CURDATE(), '13:50:00'), INTERVAL 2 DAY),
 890000, 160, 160, 'scheduled'),
('QH305', 'Bamboo Airways',
 (SELECT id FROM airports WHERE code = 'HAN'), (SELECT id FROM airports WHERE code = 'DAD'),
 DATE_ADD(TIMESTAMP(CURDATE(), '15:00:00'), INTERVAL 3 DAY), DATE_ADD(TIMESTAMP(CURDATE(), '16:20:00'), INTERVAL 3 DAY),
 990000, 150, 150, 'scheduled'),
('VN407', 'Vietnam Airlines',
 (SELECT id FROM airports WHERE code = 'DAD'), (SELECT id FROM airports WHERE code = 'CXR'),
 DATE_ADD(TIMESTAMP(CURDATE(), '09:40:00'), INTERVAL 4 DAY), DATE_ADD(TIMESTAMP(CURDATE(), '10:55:00'), INTERVAL 4 DAY),
 1150000, 120, 120, 'scheduled'),
('VJ509', 'Vietjet Air',
 (SELECT id FROM airports WHERE code = 'SGN'), (SELECT id FROM airports WHERE code = 'PQC'),
 DATE_ADD(TIMESTAMP(CURDATE(), '18:10:00'), INTERVAL 4 DAY), DATE_ADD(TIMESTAMP(CURDATE(), '19:10:00'), INTERVAL 4 DAY),
 790000, 140, 140, 'scheduled'),
('QH611', 'Bamboo Airways',
 (SELECT id FROM airports WHERE code = 'HUI'), (SELECT id FROM airports WHERE code = 'HAN'),
 DATE_ADD(TIMESTAMP(CURDATE(), '07:25:00'), INTERVAL 5 DAY), DATE_ADD(TIMESTAMP(CURDATE(), '08:40:00'), INTERVAL 5 DAY),
 970000, 120, 120, 'scheduled');

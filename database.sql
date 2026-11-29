-- Your tables and sample data.
-- The server imports this file into YOUR database whenever it changes
-- (that resets the tables, so keep your sample data in here).
-- Do NOT add CREATE DATABASE or USE lines; the server picks the database for you.



-- ArkiboLumina - Records Archive Boxes
-- Database tables and sample data

-- 1. USERS TABLE
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('records_officer', 'office_staff') NOT NULL,
    office VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. BOXES TABLE
CREATE TABLE boxes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    box_code VARCHAR(50) NOT NULL UNIQUE,
    shelf_location VARCHAR(150) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. RETENTION PERIODS TABLE
CREATE TABLE retention_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_type VARCHAR(150) NOT NULL,
    retention_years INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. FILES TABLE
CREATE TABLE files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    year YEAR NOT NULL,
    office VARCHAR(100) NOT NULL,
    box_id INT NOT NULL,
    retention_period_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (box_id)
        REFERENCES boxes(id),

    FOREIGN KEY (retention_period_id)
        REFERENCES retention_periods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. RETRIEVAL REQUESTS TABLE
CREATE TABLE retrieval_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    user_id INT NOT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected', 'released')
        NOT NULL DEFAULT 'pending',
    remarks TEXT,

    FOREIGN KEY (file_id)
        REFERENCES files(id),

    FOREIGN KEY (user_id)
        REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

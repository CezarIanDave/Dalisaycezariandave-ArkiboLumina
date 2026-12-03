
-- ============================================
-- ARKIBOLUMINA
-- Records Archive Boxes Management System
-- Developer: Cezar Ian Dave Dalisay (BSIT-3B)
-- ============================================

-- ============================================
-- 1. USERS TABLE
-- Stores authenticated users and their roles
-- ============================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Records Officer', 'Office Staff') NOT NULL,
    office VARCHAR(150) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- 2. RETENTION PERIODS TABLE
-- Stores record retention rules
-- ============================================

CREATE TABLE retention_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_type VARCHAR(150) NOT NULL,
    retention_years INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_record_type (record_type),
    CHECK (retention_years >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- 3. BOXES TABLE
-- Stores archive box information
-- ============================================

CREATE TABLE boxes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    box_code VARCHAR(100) NOT NULL UNIQUE,
    shelf_location VARCHAR(200) NOT NULL,
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- 4. FILES TABLE
-- Stores archived documents
-- ============================================

CREATE TABLE files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    `year` INT NOT NULL,
    office VARCHAR(150) NOT NULL,
    box_id INT NOT NULL,
    retention_period_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_file_title (title),
    INDEX idx_file_year (`year`),
    INDEX idx_file_office (office),
    INDEX idx_file_box (box_id),
    INDEX idx_file_retention (retention_period_id),

    CONSTRAINT fk_files_box
        FOREIGN KEY (box_id)
        REFERENCES boxes(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_files_retention
        FOREIGN KEY (retention_period_id)
        REFERENCES retention_periods(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CHECK (`year` BETWEEN 1900 AND 9999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- 5. RETRIEVAL REQUESTS TABLE
-- Allows Office Staff to request archived files
-- ============================================

CREATE TABLE retrieval_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    file_id INT NOT NULL,
    request_reason TEXT,
    status ENUM(
        'Pending',
        'Approved',
        'Rejected',
        'Released',
        'Returned'
    ) NOT NULL DEFAULT 'Pending',
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_request_user (user_id),
    INDEX idx_request_file (file_id),
    INDEX idx_request_status (status),

    CONSTRAINT fk_requests_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_requests_file
        FOREIGN KEY (file_id)
        REFERENCES files(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================
-- SAMPLE DATA
-- ============================================

-- RETENTION PERIODS

INSERT INTO retention_periods
(record_type, retention_years, description)
VALUES
('Administrative Records', 5, 'General administrative documents'),
('Financial Records', 10, 'Financial and accounting documents'),
('Personnel Records', 15, 'Employee and personnel documents'),
('Legal Records', 20, 'Legal documents and agreements'),
('Permanent Records', 0, 'Records designated for permanent preservation');


-- ARCHIVE BOXES

INSERT INTO boxes
(box_code, shelf_location, description)
VALUES
('BOX-2020-001', 'Shelf A - Rack 1', 'Administrative records for 2020'),
('BOX-2021-001', 'Shelf A - Rack 2', 'Financial records for 2021'),
('BOX-2022-001', 'Shelf B - Rack 1', 'Personnel records for 2022'),
('BOX-2023-001', 'Shelf B - Rack 2', 'Legal documents for 2023'),
('BOX-2024-001', 'Shelf C - Rack 1', 'Administrative records for 2024');


-- ARCHIVED FILES

INSERT INTO files
(title, `year`, office, box_id, retention_period_id)
VALUES
('Annual Administrative Report', 2020, 'Municipal Administration Office', 1, 1),
('Municipal Financial Statemaent', 2021, 'Municipal Treasurer Office', 2, 2),
('Employee Records and Documents', 2022, 'Human Resource Office', 3, 3),
('Municipal Legal Agreements', 2023, 'Legal Office', 4, 4),
('Office Memorandum Records', 2024, 'Municipal Administration Office', 5, 1),
('Annual Budget Report', 2020, 'Municipal Treasurer Office', 2, 2);

INSERT INTO users
(name, username, password, role, office)
VALUES
(
    'Juan Dela Cruz',
    'juan',
    'Juan@123',
    'Office Staff',
    'Municipal Treasury Office'
);

INSERT INTO users
(name, username, password, role, office)
VALUES
(
    'Maria Santos',
    'maria',
    'Maria@123',
    'Office Staff',
    'Municipal Administration Office'
);
-- ============================================
-- END OF DATABASE
-- ============================================


-- ==================================================
-- ARKIBOLUMINA
-- RECORDS ARCHIVE BOXES MANAGEMENT SYSTEM
-- Database: 304it_local
-- Two Official Departments
-- ==================================================


-- ==================================================
-- 1. USERS
-- ==================================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Records Officer', 'Office Staff') NOT NULL,
    office VARCHAR(150) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==================================================
-- 2. RETENTION PERIODS
-- ==================================================

CREATE TABLE IF NOT EXISTS retention_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_type VARCHAR(150) NOT NULL UNIQUE,
    retention_years INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (retention_years >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==================================================
-- 3. ARCHIVE BOXES
-- ==================================================

CREATE TABLE IF NOT EXISTS boxes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    box_code VARCHAR(100) NOT NULL UNIQUE,
    shelf_location VARCHAR(200) NOT NULL,
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==================================================
-- 4. ARCHIVED FILES
-- ==================================================

CREATE TABLE IF NOT EXISTS files (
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


-- ==================================================
-- 5. RETRIEVAL REQUESTS
-- ==================================================

CREATE TABLE IF NOT EXISTS retrieval_requests (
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
        ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==================================================
-- 6. RETENTION PERIOD SAMPLE DATA
-- ==================================================

INSERT IGNORE INTO retention_periods
(record_type, retention_years, description)
VALUES
('Administrative Records', 5,
 'General administrative documents'),

('Financial Records', 10,
 'Financial and accounting documents'),

('Personnel Records', 15,
 'Employee and personnel documents'),

('Legal Records', 20,
 'Legal documents and agreements'),

('Permanent Records', 0,
 'Records designated for permanent preservation');


-- ==================================================
-- 7. ARCHIVE BOX SAMPLE DATA
-- ==================================================

INSERT IGNORE INTO boxes
(box_code, shelf_location, description)
VALUES
('BOX-2020-001', 'Shelf A - Rack 1',
 'Administrative records for 2020'),

('BOX-2021-001', 'Shelf A - Rack 2',
 'Financial records for 2021'),

('BOX-2022-001', 'Shelf B - Rack 1',
 'Personnel records for 2022'),

('BOX-2023-001', 'Shelf B - Rack 2',
 'Legal documents for 2023'),

('BOX-2024-001', 'Shelf C - Rack 1',
 'Administrative records for 2024');


-- ==================================================
-- 8. SAMPLE ARCHIVED FILES
-- Only Two Departments
-- ==================================================

INSERT INTO files
(title, `year`, office, box_id, retention_period_id)

SELECT
    'Annual Administrative Report',
    2020,
    'Municipal Administration Office',
    1,
    1

WHERE NOT EXISTS (
    SELECT 1 FROM files
    WHERE title = 'Annual Administrative Report'
);


INSERT INTO files
(title, `year`, office, box_id, retention_period_id)

SELECT
    'Municipal Financial Statement',
    2021,
    'Municipal Treasurer Office',
    2,
    2

WHERE NOT EXISTS (
    SELECT 1 FROM files
    WHERE title = 'Municipal Financial Statement'
);


INSERT INTO files
(title, `year`, office, box_id, retention_period_id)

SELECT
    'Employee Records and Documents',
    2022,
    'Municipal Administration Office',
    3,
    3

WHERE NOT EXISTS (
    SELECT 1 FROM files
    WHERE title = 'Employee Records and Documents'
);


INSERT INTO files
(title, `year`, office, box_id, retention_period_id)

SELECT
    'Municipal Legal Agreements',
    2023,
    'Municipal Administration Office',
    4,
    4

WHERE NOT EXISTS (
    SELECT 1 FROM files
    WHERE title = 'Municipal Legal Agreements'
);


INSERT INTO files
(title, `year`, office, box_id, retention_period_id)

SELECT
    'Office Memorandum Records',
    2024,
    'Municipal Administration Office',
    5,
    1

WHERE NOT EXISTS (
    SELECT 1 FROM files
    WHERE title = 'Office Memorandum Records'
);


INSERT INTO files
(title, `year`, office, box_id, retention_period_id)

SELECT
    'Annual Budget Report',
    2020,
    'Municipal Treasurer Office',
    2,
    2

WHERE NOT EXISTS (
    SELECT 1 FROM files
    WHERE title = 'Annual Budget Report'
);


-- ==================================================
-- 9. DEMO USER ACCOUNTS
-- Existing passwords are preserved for existing users.
-- ==================================================

INSERT INTO users
(name, username, password, role, office)
VALUES
(
    'Cezar Ian Dave Dalisay',
    'admin',
    '$2y$12$2YBBIHqC1Z78JCz8p27vr.rKRPUt64vYse0jlzIhGRo8XuN4AKJHK',
    'Records Officer',
    NULL
),
(
    'Maria Santos',
    'maria',
    '$2y$12$IJr7P46zCDFPUtN7EUyGpOwJaTmQqrZy0ABQ4wUB.keNSpvtL8Hz2',
    'Office Staff',
    'Municipal Administration Office'
),
(
    'Juan Dela Cruz',
    'juan',
    '$2y$12$AYjv.02c.GUGO6TIYOaXH.t58x3.4uswqhB/kIjl/1wi3WzAt7QOq',
    'Office Staff',
    'Municipal Treasurer Office'
)

ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    role = VALUES(role),
    office = VALUES(office);


-- ==================================================
-- 10. CORRECT USER DEPARTMENTS
-- ==================================================

UPDATE users
SET office = NULL
WHERE username = 'admin';

UPDATE users
SET office = 'Municipal Administration Office'
WHERE username = 'maria';

UPDATE users
SET office = 'Municipal Treasurer Office'
WHERE username = 'juan';


-- ==================================================
-- 11. CLEAN EXISTING FILE DEPARTMENTS
-- ==================================================

UPDATE files
SET office = CASE
    WHEN LOWER(TRIM(office)) IN (
        'municipal treasurer office',
        'municipal treasure office'
    )
    THEN 'Municipal Treasurer Office'

    ELSE 'Municipal Administration Office'
END
WHERE office NOT IN (
    'Municipal Administration Office',
    'Municipal Treasurer Office'
)
OR office IS NULL
OR LOWER(TRIM(office)) = 'municipal treasure office';


-- ==================================================
-- 12. UPDATE EXISTING FILE DELETION RELATIONSHIP
-- File deletion also deletes related requests.
-- ==================================================

ALTER TABLE retrieval_requests
DROP FOREIGN KEY fk_requests_file;

ALTER TABLE retrieval_requests
ADD CONSTRAINT fk_requests_file
FOREIGN KEY (file_id)
REFERENCES files(id)
ON UPDATE CASCADE
ON DELETE CASCADE;


-- ==================================================
-- 13. VERIFY DATABASE
-- ==================================================

SELECT DISTINCT office
FROM files
ORDER BY office;

SELECT username, name, role, office
FROM users
ORDER BY id;

SELECT * FROM retention_periods;

SELECT * FROM boxes;

SELECT * FROM files;

SELECT * FROM retrieval_requests;

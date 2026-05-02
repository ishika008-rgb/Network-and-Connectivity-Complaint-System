-- ============================================================
-- Complaint & Resolution Tracking System
-- Enrollment: 230210107069 | U=69 | Domain: Network & Connectivity
-- Area Model: Zone -> Sector -> Spot | SLA: 5h / 36h
-- Special Rule: Repeated Complaint Flagging (U is Odd)
-- Mandatory Report: Staff Performance Summary (R=3)
-- ============================================================

CREATE DATABASE IF NOT EXISTS complaint_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE complaint_system;

-- ============================================================
-- TABLE: roles
-- ============================================================
CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    role_description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO roles (role_name, role_description) VALUES
('Complainant', 'End user who files complaints'),
('Staff',       'Operator who resolves assigned complaints'),
('Supervisor',  'Admin who manages staff and oversees all complaints');

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15),
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

-- Default password for all: "Password@123"
INSERT INTO users (role_id, full_name, email, phone, password_hash) VALUES
(3, 'Admin Supervisor',  'admin@gec.ac.in',   '9000000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 'Staff Rahul Shah',  'rahul@gec.ac.in',   '9000000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 'Staff Priya Patel', 'priya@gec.ac.in',   '9000000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(1, 'Jay Mehta',         'jay@student.ac.in', '9000000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(1, 'Riya Desai',        'riya@student.ac.in','9000000005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ============================================================
-- TABLE: complaint_categories (Domain D=5: Network & Connectivity)
-- ============================================================
CREATE TABLE complaint_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    category_description VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO complaint_categories (category_name, category_description) VALUES
('WiFi Not Working',        'Complete WiFi outage in the area'),
('Slow Internet Speed',     'Internet speed below acceptable threshold'),
('Router / Switch Fault',   'Hardware fault in network router or switch'),
('LAN Cable Disconnected',  'Physical LAN port or cable issue'),
('Network Login Issue',     'Unable to authenticate on campus network'),
('IP Conflict / DHCP Error','Devices getting incorrect or conflicting IPs'),
('Firewall / Access Block', 'Legitimate sites or services blocked incorrectly'),
('VPN / Remote Access Issue','Issues with VPN connectivity for remote users');

-- ============================================================
-- TABLE: area_master (Model A=1: Zone -> Sector -> Spot)
-- ============================================================
CREATE TABLE area_master (
    area_id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT DEFAULT NULL,
    area_level ENUM('Zone','Sector','Spot') NOT NULL,
    area_name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES area_master(area_id)
) ENGINE=InnoDB;

-- Zones (Level 1)
INSERT INTO area_master (parent_id, area_level, area_name) VALUES
(NULL, 'Zone', 'Academic Zone'),
(NULL, 'Zone', 'Hostel Zone'),
(NULL, 'Zone', 'Administrative Zone'),
(NULL, 'Zone', 'Sports & Recreation Zone');

-- Sectors (Level 2) - children of Zones
INSERT INTO area_master (parent_id, area_level, area_name) VALUES
(1, 'Sector', 'CS & IT Block'),
(1, 'Sector', 'Science & Maths Block'),
(1, 'Sector', 'Central Library'),
(2, 'Sector', 'Boys Hostel A'),
(2, 'Sector', 'Boys Hostel B'),
(2, 'Sector', 'Girls Hostel'),
(3, 'Sector', 'Main Office Wing'),
(3, 'Sector', 'Finance & Accounts'),
(4, 'Sector', 'Indoor Stadium'),
(4, 'Sector', 'Outdoor Ground');

-- Spots (Level 3) - children of Sectors
INSERT INTO area_master (parent_id, area_level, area_name) VALUES
(5,  'Spot', 'CS Lab 1 - Ground Floor'),
(5,  'Spot', 'CS Lab 2 - First Floor'),
(5,  'Spot', 'Server Room - CS Block'),
(6,  'Spot', 'Physics Lab'),
(6,  'Spot', 'Chemistry Lab'),
(7,  'Spot', 'Reading Hall'),
(7,  'Spot', 'Digital Library Corner'),
(8,  'Spot', 'Room Block A1'),
(8,  'Spot', 'Common Room A'),
(9,  'Spot', 'Room Block B1'),
(10, 'Spot', 'Girls Common Room'),
(11, 'Spot', 'Principal Office'),
(11, 'Spot', 'Conference Hall'),
(12, 'Spot', 'Accounts Counter'),
(13, 'Spot', 'Badminton Court'),
(14, 'Spot', 'Cricket Ground');

-- ============================================================
-- TABLE: status_master
-- ============================================================
CREATE TABLE status_master (
    status_id INT AUTO_INCREMENT PRIMARY KEY,
    status_name VARCHAR(50) NOT NULL UNIQUE,
    status_order INT NOT NULL,
    status_color VARCHAR(20) DEFAULT '#6c757d'
) ENGINE=InnoDB;

INSERT INTO status_master (status_name, status_order, status_color) VALUES
('Submitted',   1, '#0d6efd'),
('Verified',    2, '#0dcaf0'),
('Assigned',    3, '#fd7e14'),
('In Progress', 4, '#ffc107'),
('Resolved',    5, '#198754'),
('Closed',      6, '#6c757d'),
('Reopened',    7, '#dc3545'),
('Escalated',   8, '#b02a37');

-- ============================================================
-- TABLE: complaints
-- ============================================================
CREATE TABLE complaints (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_code VARCHAR(20) NOT NULL UNIQUE,
    complainant_id INT NOT NULL,
    category_id INT NOT NULL,
    spot_id INT NOT NULL,
    exact_location VARCHAR(255),
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('Low','Medium','High','Critical') DEFAULT 'Medium',
    status_id INT DEFAULT 1,
    assigned_to INT DEFAULT NULL,
    is_repeated TINYINT(1) DEFAULT 0,
    is_escalated TINYINT(1) DEFAULT 0,
    response_deadline DATETIME,
    resolution_deadline DATETIME,
    first_response_at DATETIME DEFAULT NULL,
    resolved_at DATETIME DEFAULT NULL,
    closed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (complainant_id) REFERENCES users(user_id),
    FOREIGN KEY (category_id)   REFERENCES complaint_categories(category_id),
    FOREIGN KEY (spot_id)       REFERENCES area_master(area_id),
    FOREIGN KEY (status_id)     REFERENCES status_master(status_id),
    FOREIGN KEY (assigned_to)   REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Sample complaints
INSERT INTO complaints (complaint_code, complainant_id, category_id, spot_id, exact_location, title, description, priority, status_id, assigned_to, response_deadline, resolution_deadline, created_at) VALUES
('CMP-2025-0001', 4, 1, 15, 'Near entrance door', 'WiFi completely down in CS Lab 1', 'WiFi has been not working since morning. All students unable to access internet for practicals.', 'High', 4, 2, DATE_ADD(NOW(), INTERVAL -3 HOUR), DATE_ADD(NOW(), INTERVAL 33 HOUR), DATE_ADD(NOW(), INTERVAL -4 HOUR)),
('CMP-2025-0002', 5, 2, 20, 'Reading desks area', 'Very slow internet in Reading Hall', 'Speed is below 1 Mbps. Cannot load any academic resources.', 'Medium', 1, NULL, DATE_ADD(NOW(), INTERVAL 5 HOUR), DATE_ADD(NOW(), INTERVAL 36 HOUR), NOW()),
('CMP-2025-0003', 4, 3, 17, 'Server rack area', 'Router showing red light - Server Room', 'Main router in server room is not responding. Entire CS block affected.', 'Critical', 8, 2, DATE_ADD(NOW(), INTERVAL -10 HOUR), DATE_ADD(NOW(), INTERVAL -5 HOUR), DATE_ADD(NOW(), INTERVAL -15 HOUR));

-- ============================================================
-- TABLE: complaint_attachments
-- ============================================================
CREATE TABLE complaint_attachments (
    attachment_id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255),
    file_type VARCHAR(50),
    file_size INT,
    attachment_purpose ENUM('Complaint Proof','Action Proof') DEFAULT 'Complaint Proof',
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(complaint_id),
    FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: complaint_history (Audit Trail)
-- ============================================================
CREATE TABLE complaint_history (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    changed_by INT NOT NULL,
    old_status_id INT DEFAULT NULL,
    new_status_id INT NOT NULL,
    remark TEXT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id)  REFERENCES complaints(complaint_id),
    FOREIGN KEY (changed_by)    REFERENCES users(user_id),
    FOREIGN KEY (old_status_id) REFERENCES status_master(status_id),
    FOREIGN KEY (new_status_id) REFERENCES status_master(status_id)
) ENGINE=InnoDB;

-- Sample history
INSERT INTO complaint_history (complaint_id, changed_by, old_status_id, new_status_id, remark) VALUES
(1, 3, 1, 2, 'Complaint verified. Legitimate network issue confirmed.'),
(1, 3, 2, 3, 'Assigned to Rahul Shah for resolution.'),
(1, 2, 3, 4, 'Technician dispatched to CS Lab 1. Work in progress.'),
(3, 3, 1, 2, 'Critical issue verified.'),
(3, 3, 2, 3, 'Assigned to Rahul Shah.'),
(3, 2, 3, 8, 'Escalated - SLA breached. Router replacement needed.');

-- ============================================================
-- INDEXES for performance
-- ============================================================
CREATE INDEX idx_complaints_status    ON complaints(status_id);
CREATE INDEX idx_complaints_assigned  ON complaints(assigned_to);
CREATE INDEX idx_complaints_spot      ON complaints(spot_id);
CREATE INDEX idx_complaints_category  ON complaints(category_id);
CREATE INDEX idx_complaints_created   ON complaints(created_at);
CREATE INDEX idx_history_complaint    ON complaint_history(complaint_id);
CREATE INDEX idx_area_parent          ON area_master(parent_id);

-- ============================================================
-- VIEW: v_complaints_full (for easy dashboard queries)
-- ============================================================
CREATE VIEW v_complaints_full AS
SELECT
    c.complaint_id,
    c.complaint_code,
    c.title,
    c.description,
    c.priority,
    c.is_repeated,
    c.is_escalated,
    c.created_at,
    c.response_deadline,
    c.resolution_deadline,
    c.first_response_at,
    c.resolved_at,
    u_comp.full_name   AS complainant_name,
    u_comp.email       AS complainant_email,
    cat.category_name,
    spot.area_name     AS spot_name,
    sector.area_name   AS sector_name,
    zone.area_name     AS zone_name,
    sm.status_name,
    sm.status_color,
    sm.status_order,
    u_staff.full_name  AS assigned_staff_name,
    CASE WHEN c.first_response_at IS NULL AND NOW() > c.response_deadline   THEN 1 ELSE 0 END AS response_sla_breached,
    CASE WHEN c.resolved_at IS NULL       AND NOW() > c.resolution_deadline THEN 1 ELSE 0 END AS resolution_sla_breached
FROM complaints c
JOIN users u_comp              ON c.complainant_id = u_comp.user_id
JOIN complaint_categories cat  ON c.category_id    = cat.category_id
JOIN area_master spot          ON c.spot_id         = spot.area_id
JOIN area_master sector        ON spot.parent_id    = sector.area_id
JOIN area_master zone          ON sector.parent_id  = zone.area_id
JOIN status_master sm          ON c.status_id       = sm.status_id
LEFT JOIN users u_staff        ON c.assigned_to     = u_staff.user_id;


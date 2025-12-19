-- Record Keeping System Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS record_keeping_system;
USE record_keeping_system;

-- Users table with role-based access
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'user') DEFAULT 'user',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Records table
CREATE TABLE IF NOT EXISTS records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    status ENUM('active', 'archived', 'deleted') DEFAULT 'active',
    file_path VARCHAR(500),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Activity logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ancestral Domains table
CREATE TABLE IF NOT EXISTS ancestral_domains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_name VARCHAR(255) NOT NULL,
    cadt_number VARCHAR(100),
    petition_number VARCHAR(100),
    lra_number VARCHAR(100),
    survey_number VARCHAR(100),
    application_status VARCHAR(120),
    ad_owner VARCHAR(255),
    region VARCHAR(100),
    province VARCHAR(100),
    municipality VARCHAR(100),
    district VARCHAR(100),
    barangay VARCHAR(100),
    sitio VARCHAR(100),
    address VARCHAR(255),
    overlapping TINYINT(1) DEFAULT 0,
    ncip_instrument VARCHAR(150),
    land_area_ha DECIMAL(14,2),
    population INT,
    status ENUM('active','archived') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ADSDPP Records (linked to Ancestral Domains)
CREATE TABLE IF NOT EXISTS adsdpp_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_id INT NOT NULL,
    year_formulated INT NULL,
    inclusive_start_year INT NULL,
    inclusive_end_year INT NULL,
    lgu_adoption_year INT NULL,
    enhanced_version_year INT NULL,
    total_projects INT NOT NULL DEFAULT 0,
    completed_projects INT NOT NULL DEFAULT 0,
    ongoing_projects INT NOT NULL DEFAULT 0,
    government_basic_services INT NOT NULL DEFAULT 0,
    large_scale_projects INT NOT NULL DEFAULT 0,
    small_scale_projects INT NOT NULL DEFAULT 0,
    status ENUM('active','archived') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_adsdpp_ad (ad_id),
    KEY idx_adsdpp_years (inclusive_start_year, inclusive_end_year),
    FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fpic_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cp_number VARCHAR(100) NOT NULL,
    cno_number VARCHAR(100) NULL,
    ceb_resolution VARCHAR(100) NULL,
    date_issued DATE NULL,
    project_name VARCHAR(255) NULL,
    project_type VARCHAR(100) NULL,
    project_class VARCHAR(100) NULL,
    project_subclass VARCHAR(100) NULL,
    proponent VARCHAR(255) NULL,
    affected_ad_ids TEXT NULL,
    investment DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    date_from DATE NULL,
    date_to DATE NULL,
    remarks TEXT NULL,
    status ENUM('active','archived') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_fpic_cp (cp_number),
    KEY idx_fpic_proponent (proponent),
    KEY idx_fpic_dates (date_from, date_to),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS crmdp_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fpic_id INT NULL,
    ad_id INT NULL,
    adsdpp_reference ENUM('yes','no') DEFAULT 'no',
    adsdpp_year INT NULL,
    project_title VARCHAR(255) NULL,
    date_formulated DATE NULL,
    document_file VARCHAR(255) NULL,
    status ENUM('active','archived') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_crmdp_fpic (fpic_id),
    KEY idx_crmdp_ad (ad_id),
    FOREIGN KEY (fpic_id) REFERENCES fpic_records(id) ON DELETE SET NULL,
    FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS epr_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fpic_id INT NULL,
    ad_id INT NULL,
    adsdpp_reference VARCHAR(255) NULL,
    adsdpp_year INT NULL,
    project_title VARCHAR(255) NULL,
    date_of_issuance DATE NULL,
    document_file VARCHAR(255) NULL,
    status ENUM('active','archived') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_epr_fpic (fpic_id),
    KEY idx_epr_ad (ad_id),
    FOREIGN KEY (fpic_id) REFERENCES fpic_records(id) ON DELETE SET NULL,
    FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default super admin user (password: admin123)
-- Note: Run setup.php to create the super admin with correct password hash
-- Or manually insert after generating hash with: password_hash('admin123', PASSWORD_DEFAULT)


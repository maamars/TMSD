<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'record_keeping_system');

// Create database connection
function getDBConnection() {
    try {
        // First, connect without database to create it if needed
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        // Create database if it doesn't exist
        $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        // Select the database
        $conn->select_db(DB_NAME);
        
        // Set charset
        $conn->set_charset("utf8mb4");
        
        // Create tables if they don't exist
        createTablesIfNotExist($conn);
        
        return $conn;
    } catch (Exception $e) {
        die("Database connection error: " . $e->getMessage());
    }
}

// Create tables if they don't exist
function createTablesIfNotExist($conn) {
    // Ensure a column exists (safe migration for existing DBs)
    $ensureColumn = function($table, $column, $definition) use ($conn) {
        $db = DB_NAME;
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS c
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
        ");
        $stmt->bind_param("sss", $db, $table, $column);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = (int)$res->fetch_assoc()['c'] > 0;
        $stmt->close();
        if (!$exists) {
            $conn->query("ALTER TABLE `$table` ADD COLUMN $definition");
        }
    };

    // Ensure an index exists (safe migration)
    $ensureIndex = function($table, $indexName, $createSql) use ($conn) {
        $db = DB_NAME;
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS c
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?
        ");
        $stmt->bind_param("sss", $db, $table, $indexName);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = (int)$res->fetch_assoc()['c'] > 0;
        $stmt->close();
        if (!$exists) {
            $conn->query($createSql);
        }
    };

    // Users table
    $conn->query("CREATE TABLE IF NOT EXISTS users (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Records table
    $conn->query("CREATE TABLE IF NOT EXISTS records (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Activity logs table
    $conn->query("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(100) NOT NULL,
        table_name VARCHAR(50),
        record_id INT,
        details TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Ancestral Domains table (AD)
    $conn->query("CREATE TABLE IF NOT EXISTS ancestral_domains (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ad_name VARCHAR(255) NOT NULL,
        cadt_number VARCHAR(100) NULL,
        petition_number VARCHAR(100) NULL,
        lra_number VARCHAR(100) NULL,
        survey_number VARCHAR(100) NULL,
        application_status VARCHAR(120) NULL,
        ad_owner VARCHAR(255) NULL,
        region VARCHAR(100) NULL,
        province VARCHAR(100) NULL,
        municipality VARCHAR(100) NULL,
        district VARCHAR(100) NULL,
        barangay VARCHAR(100) NULL,
        sitio VARCHAR(100) NULL,
        address VARCHAR(255) NULL,
        overlapping TINYINT(1) DEFAULT 0,
        ncip_instrument VARCHAR(150) NULL,
        land_area_ha DECIMAL(14,2) NULL,
        population INT NULL,
        status ENUM('active','archived') DEFAULT 'active',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // AD Covered Areas (One AD can cover many provinces/municipalities/barangays)
    $conn->query("CREATE TABLE IF NOT EXISTS ancestral_domain_coverages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ad_id INT NOT NULL,
        seq INT NOT NULL DEFAULT 1,
        region VARCHAR(100) NULL,
        province VARCHAR(150) NULL,
        municipality VARCHAR(150) NULL,
        district VARCHAR(100) NULL,
        barangay VARCHAR(150) NULL,
        sitio VARCHAR(150) NULL,
        address VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_ad_seq (ad_id, seq),
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ADSDPP Records
    $conn->query("CREATE TABLE IF NOT EXISTS adsdpp_records (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Add new project type fields if they don't exist
    $ensureColumn('adsdpp_records', 'government_basic_services', "`government_basic_services` INT NOT NULL DEFAULT 0");
    $ensureColumn('adsdpp_records', 'large_scale_projects', "`large_scale_projects` INT NOT NULL DEFAULT 0");
    $ensureColumn('adsdpp_records', 'small_scale_projects', "`small_scale_projects` INT NOT NULL DEFAULT 0");

    // FPIC Records
    $conn->query("CREATE TABLE IF NOT EXISTS fpic_records (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // CRMDP Records
    $conn->query("CREATE TABLE IF NOT EXISTS crmdp_records (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // EPR Records
    $conn->query("CREATE TABLE IF NOT EXISTS epr_records (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // IPS Records
    $conn->query("CREATE TABLE IF NOT EXISTS ips_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ad_id INT NOT NULL,
        ad_owner VARCHAR(255) NOT NULL,
        status ENUM('active','archived') DEFAULT 'active',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_ips_ad (ad_id),
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // COC Records
    $conn->query("CREATE TABLE IF NOT EXISTS coc_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ad_id INT NOT NULL,
        coc_number VARCHAR(100) NULL,
        status ENUM('issued','revoked','denied') DEFAULT 'issued',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_coc_ad (ad_id),
        KEY idx_coc_status (status),
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Tribal Barangay Records
    $conn->query("CREATE TABLE IF NOT EXISTS tribal_barangay_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ad_id INT NOT NULL,
        barangay_id INT NULL,
        barangay_name VARCHAR(255) NULL,
        resolution_number VARCHAR(100) NULL,
        date_recognized DATE NULL,
        characterization TEXT NULL,
        status ENUM('active','archived') DEFAULT 'active',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_tb_ad (ad_id),
        KEY idx_tb_brgy (barangay_id),
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (barangay_id) REFERENCES ph_barangays(id) ON DELETE SET NULL,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // IPMR Records
    $conn->query("CREATE TABLE IF NOT EXISTS ipmr_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        level ENUM('Provincial','City','Municipality','Barangay') NOT NULL,
        region_id INT NOT NULL,
        province_id INT NULL,
        lgu_id INT NULL,
        barangay_id INT NULL,
        status ENUM('Seated','Unfilled','Not Seated','Expiring','Ended') DEFAULT 'Seated',
        term_start DATE NULL,
        term_end DATE NULL,
        has_phil_endowment TINYINT(1) DEFAULT 0,
        has_social_settlement TINYINT(1) DEFAULT 0,
        has_philhealth TINYINT(1) DEFAULT 0,
        has_pension TINYINT(1) DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_ipmr_region (region_id),
        KEY idx_ipmr_province (province_id),
        KEY idx_ipmr_lgu (lgu_id),
        KEY idx_ipmr_brgy (barangay_id),
        FOREIGN KEY (region_id) REFERENCES ph_regions(id),
        FOREIGN KEY (province_id) REFERENCES ph_provinces(id),
        FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id),
        FOREIGN KEY (barangay_id) REFERENCES ph_barangays(id),
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // IPO Records
    $conn->query("CREATE TABLE IF NOT EXISTS ipo_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ipo_name VARCHAR(255) NOT NULL,
        description TEXT NULL,
        ipo_type VARCHAR(100) NOT NULL,
        ad_id INT NULL,
        registration_no VARCHAR(100) NULL,
        registration_body VARCHAR(100) NULL,
        date_of_registration DATE NULL,
        date_of_expiration DATE NULL,
        region VARCHAR(100) NULL,
        province VARCHAR(100) NULL,
        municipality VARCHAR(100) NULL,
        district VARCHAR(100) NULL,
        barangay VARCHAR(100) NULL,
        admo_address VARCHAR(255) NULL,
        admo_contact_person VARCHAR(255) NULL,
        contact_number VARCHAR(50) NULL,
        email VARCHAR(255) NULL,
        warm_bodies INT NULL,
        status ENUM('active','archived') DEFAULT 'active',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_ipo_name (ipo_name),
        KEY idx_ipo_type (ipo_type),
        KEY idx_ipo_ad (ad_id),
        KEY idx_ipo_registration (registration_no),
        KEY idx_ipo_dates (date_of_registration, date_of_expiration),
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE SET NULL,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Migrate existing ancestral_domains table to include new fields
    $ensureColumn('ancestral_domains', 'cadt_number', "`cadt_number` VARCHAR(100) NULL");
    $ensureColumn('ancestral_domains', 'petition_number', "`petition_number` VARCHAR(100) NULL");
    $ensureColumn('ancestral_domains', 'lra_number', "`lra_number` VARCHAR(100) NULL");
    $ensureColumn('ancestral_domains', 'survey_number', "`survey_number` VARCHAR(100) NULL");
    $ensureColumn('ancestral_domains', 'application_status', "`application_status` VARCHAR(120) NULL");

    /**
     * Location Module Tables (PH administrative divisions)
     * - Province → LGU (municipality/component city)
     * - Independent cities (HUC/ICC) are not under provinces
     * - Barangays under LGU (not seeded here)
     * - Sitio is free-text (not modeled by default)
     */
    $conn->query("CREATE TABLE IF NOT EXISTS ph_regions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(10) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS ph_provinces (
        id INT AUTO_INCREMENT PRIMARY KEY,
        region_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        capital VARCHAR(150) NULL,
        UNIQUE KEY uq_province_region_name (region_id, name),
        FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS ph_lgus (
        id INT AUTO_INCREMENT PRIMARY KEY,
        region_id INT NOT NULL,
        province_id INT NULL,
        name VARCHAR(150) NOT NULL,
        lgu_type ENUM('municipality','component_city','independent_city') NOT NULL,
        classification ENUM('HUC','ICC','CC','MUNICIPALITY') NULL,
        UNIQUE KEY uq_lgu_scope (region_id, province_id, name),
        KEY idx_lgu_province (province_id),
        FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE,
        FOREIGN KEY (province_id) REFERENCES ph_provinces(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /**
     * Fix: MySQL/MariaDB UNIQUE indexes allow multiple NULLs, so `uq_lgu_scope` does NOT prevent duplicate
     * independent-city rows (province_id = NULL). This caused repeated "Zamboanga City" in the UI.
     *
     * Strategy:
     * - Add a generated, non-NULL column `province_id_nn = IFNULL(province_id, 0)`
     * - Add a unique index on (region_id, province_id_nn, lgu_type, name)
     * - Dedupe existing independent-city duplicates by migrating child rows to the kept ID.
     */
    $ensureColumn('ph_lgus', 'province_id_nn', "`province_id_nn` INT GENERATED ALWAYS AS (IFNULL(`province_id`, 0)) STORED");

    // Dedupe independent cities (e.g., repeated "Zamboanga City")
    $dupRes = $conn->query("
        SELECT region_id, name, GROUP_CONCAT(id ORDER BY id) AS ids, COUNT(*) AS c
        FROM ph_lgus
        WHERE lgu_type = 'independent_city'
        GROUP BY region_id, name
        HAVING c > 1
    ");
    if ($dupRes) {
        while ($row = $dupRes->fetch_assoc()) {
            $idsRaw = (string)($row['ids'] ?? '');
            if ($idsRaw === '') continue;
            $ids = array_values(array_filter(array_map('intval', explode(',', $idsRaw))));
            if (count($ids) <= 1) continue;
            $keepId = array_shift($ids);
            if ($keepId <= 0 || count($ids) === 0) continue;
            $deleteList = implode(',', $ids); // ints only

            // Move child rows to kept LGU
            $conn->query("UPDATE ph_lgu_districts SET lgu_id = {$keepId} WHERE lgu_id IN ({$deleteList})");
            $conn->query("UPDATE ph_barangays SET lgu_id = {$keepId} WHERE lgu_id IN ({$deleteList})");

            // Delete duplicate LGUs
            $conn->query("DELETE FROM ph_lgus WHERE id IN ({$deleteList})");
        }
    }

    // Prevent future duplicates even when province_id is NULL (independent cities)
    $ensureIndex(
        'ph_lgus',
        'uq_lgu_scope_nn',
        "ALTER TABLE ph_lgus ADD UNIQUE KEY uq_lgu_scope_nn (region_id, province_id_nn, lgu_type, name)"
    );

    $conn->query("CREATE TABLE IF NOT EXISTS ph_lgu_districts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lgu_id INT NOT NULL,
        name VARCHAR(60) NOT NULL,
        sort_order INT DEFAULT 0,
        UNIQUE KEY uq_lgu_district (lgu_id, name),
        FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $conn->query("CREATE TABLE IF NOT EXISTS ph_barangays (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lgu_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        UNIQUE KEY uq_barangay_lgu_name (lgu_id, name),
        FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Seed Region IX + LGUs (idempotent / self-healing)
    $regionId = 0;
    $res = $conn->query("SELECT id FROM ph_regions WHERE code='R09' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $regionId = (int)($res->fetch_assoc()['id'] ?? 0);
    } else {
        $conn->query("INSERT INTO ph_regions (code, name) VALUES ('R09', 'Region IX – Zamboanga Peninsula')");
        $regionIdRes = $conn->query("SELECT id FROM ph_regions WHERE code='R09' LIMIT 1");
        $regionId = (int)($regionIdRes->fetch_assoc()['id'] ?? 0);
    }

    if ($regionId > 0) {
        // Seed (idempotent). Also runs when we add new provinces/LGUs (self-healing).
        $provinces = [
            ['name' => 'Zamboanga del Norte', 'capital' => 'Dipolog City'],
            ['name' => 'Zamboanga del Sur', 'capital' => 'Pagadian City'],
            ['name' => 'Zamboanga Sibugay', 'capital' => 'Ipil'],
            ['name' => 'Sulu', 'capital' => 'Jolo'],
        ];

        foreach ($provinces as $p) {
            $stmt = $conn->prepare("INSERT IGNORE INTO ph_provinces (region_id, name, capital) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $regionId, $p['name'], $p['capital']);
            $stmt->execute();
            $stmt->close();
        }

        // Fetch province ids
        $provinceIdByName = [];
        $stmt = $conn->prepare("SELECT id, name FROM ph_provinces WHERE region_id = ?");
        $stmt->bind_param("i", $regionId);
        $stmt->execute();
        $r = $stmt->get_result();
        while ($row = $r->fetch_assoc()) {
            $provinceIdByName[$row['name']] = (int)$row['id'];
        }
        $stmt->close();

        // Seed LGUs (municipalities + component cities)
        $lgusByProvince = [
            'Zamboanga del Norte' => [
                    ['Baliguian','municipality','MUNICIPALITY'],
                    ['Godod','municipality','MUNICIPALITY'],
                    ['Gutalac','municipality','MUNICIPALITY'],
                    ['Jose Dalman','municipality','MUNICIPALITY'],
                    ['Kalawit','municipality','MUNICIPALITY'],
                    ['Katipunan','municipality','MUNICIPALITY'],
                    ['La Libertad','municipality','MUNICIPALITY'],
                    ['Labason','municipality','MUNICIPALITY'],
                    ['Leon B. Postigo','municipality','MUNICIPALITY'],
                    ['Liloy','municipality','MUNICIPALITY'],
                    ['Manukan','municipality','MUNICIPALITY'],
                    ['Mutia','municipality','MUNICIPALITY'],
                    ['Piñan','municipality','MUNICIPALITY'],
                    ['Polanco','municipality','MUNICIPALITY'],
                    ['President Manuel A. Roxas','municipality','MUNICIPALITY'],
                    ['Rizal','municipality','MUNICIPALITY'],
                    ['Salug','municipality','MUNICIPALITY'],
                    ['Sergio Osmeña Sr.','municipality','MUNICIPALITY'],
                    ['Siayan','municipality','MUNICIPALITY'],
                    ['Sibuco','municipality','MUNICIPALITY'],
                    ['Sibutad','municipality','MUNICIPALITY'],
                    ['Sindangan','municipality','MUNICIPALITY'],
                    ['Siocon','municipality','MUNICIPALITY'],
                    ['Sirawai','municipality','MUNICIPALITY'],
                    ['Tampilisan','municipality','MUNICIPALITY'],
                    ['Dapitan City','component_city','CC'],
                    ['Dipolog City','component_city','CC'],
                ],
                'Zamboanga del Sur' => [
                    ['Aurora','municipality','MUNICIPALITY'],
                    ['Bayog','municipality','MUNICIPALITY'],
                    ['Dimataling','municipality','MUNICIPALITY'],
                    ['Dinas','municipality','MUNICIPALITY'],
                    ['Dumalinao','municipality','MUNICIPALITY'],
                    ['Dumingag','municipality','MUNICIPALITY'],
                    ['Guipos','municipality','MUNICIPALITY'],
                    ['Josefina','municipality','MUNICIPALITY'],
                    ['Kumalarang','municipality','MUNICIPALITY'],
                    ['Labangan','municipality','MUNICIPALITY'],
                    ['Lakewood','municipality','MUNICIPALITY'],
                    ['Lapuyan','municipality','MUNICIPALITY'],
                    ['Mahayag','municipality','MUNICIPALITY'],
                    ['Margosatubig','municipality','MUNICIPALITY'],
                    ['Midsalip','municipality','MUNICIPALITY'],
                    ['Molave','municipality','MUNICIPALITY'],
                    ['Pitogo','municipality','MUNICIPALITY'],
                    ['Ramon Magsaysay','municipality','MUNICIPALITY'],
                    ['San Miguel','municipality','MUNICIPALITY'],
                    ['San Pablo','municipality','MUNICIPALITY'],
                    ['Sominot','municipality','MUNICIPALITY'],
                    ['Tabina','municipality','MUNICIPALITY'],
                    ['Tambulig','municipality','MUNICIPALITY'],
                    ['Tigbao','municipality','MUNICIPALITY'],
                    ['Tukuran','municipality','MUNICIPALITY'],
                    ['Vincenzo A. Sagun','municipality','MUNICIPALITY'],
                    ['Pagadian City','component_city','CC'],
                ],
                'Zamboanga Sibugay' => [
                    ['Alicia','municipality','MUNICIPALITY'],
                    ['Buug','municipality','MUNICIPALITY'],
                    ['Diplahan','municipality','MUNICIPALITY'],
                    ['Imelda','municipality','MUNICIPALITY'],
                    ['Ipil','municipality','MUNICIPALITY'],
                    ['Kabasalan','municipality','MUNICIPALITY'],
                    ['Mabuhay','municipality','MUNICIPALITY'],
                    ['Malangas','municipality','MUNICIPALITY'],
                    ['Naga','municipality','MUNICIPALITY'],
                    ['Olutanga','municipality','MUNICIPALITY'],
                    ['Payao','municipality','MUNICIPALITY'],
                    ['Roseller Lim','municipality','MUNICIPALITY'],
                    ['Siay','municipality','MUNICIPALITY'],
                    ['Talusan','municipality','MUNICIPALITY'],
                    ['Titay','municipality','MUNICIPALITY'],
                    ['Tungawan','municipality','MUNICIPALITY'],
                ],
                'Sulu' => [
                    ['Hadji Panglima Tahil','municipality','MUNICIPALITY'],
                    ['Indanan','municipality','MUNICIPALITY'],
                    ['Jolo','municipality','MUNICIPALITY'],
                    ['Kalingalan Caluang','municipality','MUNICIPALITY'],
                    ['Luuk','municipality','MUNICIPALITY'],
                    ['Maimbung','municipality','MUNICIPALITY'],
                    ['Old Panamao','municipality','MUNICIPALITY'],
                    ['Pangutaran','municipality','MUNICIPALITY'],
                    ['Parang','municipality','MUNICIPALITY'],
                    ['Pata','municipality','MUNICIPALITY'],
                    ['Patikul','municipality','MUNICIPALITY'],
                    ['Siasi','municipality','MUNICIPALITY'],
                    ['Talipao','municipality','MUNICIPALITY'],
                    ['Tapul','municipality','MUNICIPALITY'],
                    ['Tongkil','municipality','MUNICIPALITY'],
                    ['Panglima Estino','municipality','MUNICIPALITY'],
                    ['Lugus','municipality','MUNICIPALITY'],
                    ['Pandami','municipality','MUNICIPALITY'],
                    ['Omar','municipality','MUNICIPALITY'],
                ],
        ];

        foreach ($lgusByProvince as $provName => $lgus) {
            $provId = $provinceIdByName[$provName] ?? 0;
            if ($provId <= 0) continue;
            foreach ($lgus as $lgu) {
                [$name, $type, $class] = $lgu;
                $stmt = $conn->prepare("INSERT IGNORE INTO ph_lgus (region_id, province_id, name, lgu_type, classification) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iisss", $regionId, $provId, $name, $type, $class);
                $stmt->execute();
                $stmt->close();
            }
        }

        // Seed independent city: Zamboanga City (HUC)
        // IMPORTANT: MySQL UNIQUE keys allow multiple NULLs; since province_id is NULL for independent cities,
        // INSERT IGNORE would still create duplicates. So we (1) clean duplicates and (2) insert only if missing.
        $conn->query("
            DELETE t1 FROM ph_lgus t1
            JOIN ph_lgus t2
              ON t1.region_id = t2.region_id
             AND t1.lgu_type = t2.lgu_type
             AND t1.name = t2.name
             AND t1.id > t2.id
            WHERE t1.region_id = {$regionId}
              AND t1.lgu_type = 'independent_city'
              AND t1.name = 'Zamboanga City'
        ");

        $existsStmt = $conn->prepare("SELECT id FROM ph_lgus WHERE region_id = ? AND lgu_type='independent_city' AND name='Zamboanga City' LIMIT 1");
        $existsStmt->bind_param("i", $regionId);
        $existsStmt->execute();
        $existsRes = $existsStmt->get_result();
        $exists = ($existsRes && $existsRes->num_rows > 0);
        $existsStmt->close();

        if (!$exists) {
            $stmt = $conn->prepare("INSERT INTO ph_lgus (region_id, province_id, name, lgu_type, classification) VALUES (?, NULL, 'Zamboanga City', 'independent_city', 'HUC')");
            $stmt->bind_param("i", $regionId);
            $stmt->execute();
            $stmt->close();
        }

        // Seed districts for Zamboanga City
        $cityRes = $conn->query("SELECT id FROM ph_lgus WHERE region_id = {$regionId} AND name='Zamboanga City' AND lgu_type='independent_city' LIMIT 1");
        $cityId = (int)($cityRes->fetch_assoc()['id'] ?? 0);
        if ($cityId > 0) {
            $districts = [
                ['District I', 1],
                ['District II', 2],
            ];
            foreach ($districts as $d) {
                [$dname, $order] = $d;
                $stmt = $conn->prepare("INSERT IGNORE INTO ph_lgu_districts (lgu_id, name, sort_order) VALUES (?, ?, ?)");
                $stmt->bind_param("isi", $cityId, $dname, $order);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    
    // Check if super admin exists, if not create it
    $result = $conn->query("SELECT id FROM users WHERE username = 'superadmin'");
    if ($result->num_rows == 0) {
        $password = 'admin123';
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $username = 'superadmin';
        $email = 'superadmin@system.com';
        $full_name = 'Super Administrator';
        $role = 'super_admin';
        $status = 'active';
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $role, $status);
        $stmt->execute();
        $stmt->close();
    }
}
?>


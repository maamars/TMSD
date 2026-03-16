<?php
// Database configuration
define('DB_DRVR', 'mysql'); // 'mysql' or 'sqlite'
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'record_keeping_system');

// Create database connection (PDO)
function getDBConnection()
{
    try {
        if (DB_DRVR === 'sqlite') {
            $dbPath = __DIR__ . '/../data/' . DB_NAME . '.sqlite';
            if (!is_dir(dirname($dbPath))) {
                mkdir(dirname($dbPath), 0777, true);
            }
            $dsn = "sqlite:$dbPath";
            $conn = new PDO($dsn);
        } else {
            // First, connect without database to create it if needed
            $dsn_no_db = "mysql:host=" . DB_HOST;
            $conn = new PDO($dsn_no_db, DB_USER, DB_PASS);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Create database if it doesn't exist
            $conn->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            // Reconnect with database
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $conn = new PDO($dsn, DB_USER, DB_PASS);
        }

        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Create tables if they don't exist
        createTablesIfNotExist($conn);

        return $conn;
    } catch (PDOException $e) {
        die("Database connection error: " . $e->getMessage());
    }
}

// Create tables if they don't exist
function createTablesIfNotExist($conn)
{
    $is_sqlite = (DB_DRVR === 'sqlite');

    // SQLite uses slightly different SQL syntax
    $auto_inc = $is_sqlite ? "AUTOINCREMENT" : "AUTO_INCREMENT";
    $timestamp_def = $is_sqlite ? "DATETIME DEFAULT CURRENT_TIMESTAMP" : "TIMESTAMP DEFAULT CURRENT_TIMESTAMP";

    // Ensure a column exists (safe migration for existing DBs) - MySQL specific for schema check
    $ensureColumn = function ($table, $column, $definition) use ($conn, $is_sqlite) {
        if ($is_sqlite)
            return; // Basic sqlite support doesn't easy-check columns like this without PRAGMA

        $db = DB_NAME;
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS c
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
        ");
        $stmt->execute([$db, $table, $column]);
        $exists = (int) $stmt->fetchColumn() > 0;

        if (!$exists) {
            $conn->exec("ALTER TABLE `$table` ADD COLUMN $definition");
        }
    };

    // Ensure an index exists (safe migration)
    $ensureIndex = function ($table, $indexName, $createSql) use ($conn, $is_sqlite) {
        if ($is_sqlite)
            return;

        $db = DB_NAME;
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS c
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?
        ");
        $stmt->execute([$db, $table, $indexName]);
        $exists = (int) $stmt->fetchColumn() > 0;

        if (!$exists) {
            $conn->exec($createSql);
        }
    };

    // Users table
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY $auto_inc,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role VARCHAR(20) DEFAULT 'user',
        status VARCHAR(20) DEFAULT 'active',
        created_at $timestamp_def,
        updated_at $timestamp_def,
        created_by INT,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Records table
    $conn->exec("CREATE TABLE IF NOT EXISTS records (
        id INTEGER PRIMARY KEY $auto_inc,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        category VARCHAR(100),
        status VARCHAR(20) DEFAULT 'active',
        file_path VARCHAR(500),
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // Activity logs table
    $conn->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INTEGER PRIMARY KEY $auto_inc,
        user_id INT,
        action VARCHAR(100) NOT NULL,
        table_name VARCHAR(50),
        record_id INT,
        details TEXT,
        ip_address VARCHAR(45),
        created_at $timestamp_def,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");

    // Ancestral Domains table (AD)
    $conn->exec("CREATE TABLE IF NOT EXISTS ancestral_domains (
        id INTEGER PRIMARY KEY $auto_inc,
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
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // AD Covered Areas
    $conn->exec("CREATE TABLE IF NOT EXISTS ancestral_domain_coverages (
        id INTEGER PRIMARY KEY $auto_inc,
        ad_id INT NOT NULL,
        seq INT NOT NULL DEFAULT 1,
        region VARCHAR(100) NULL,
        province VARCHAR(150) NULL,
        municipality VARCHAR(150) NULL,
        district VARCHAR(100) NULL,
        barangay VARCHAR(150) NULL,
        sitio VARCHAR(150) NULL,
        address VARCHAR(255) NULL,
        created_at $timestamp_def,
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE
    )");

    // ADSDPP Records
    $conn->exec("CREATE TABLE IF NOT EXISTS adsdpp_records (
        id INTEGER PRIMARY KEY $auto_inc,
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
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // FPIC Records
    $conn->exec("CREATE TABLE IF NOT EXISTS fpic_records (
        id INTEGER PRIMARY KEY $auto_inc,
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
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // CRMDP Records
    $conn->exec("CREATE TABLE IF NOT EXISTS crmdp_records (
        id INTEGER PRIMARY KEY $auto_inc,
        fpic_id INT NULL,
        ad_id INT NULL,
        adsdpp_reference VARCHAR(10) DEFAULT 'no',
        adsdpp_year INT NULL,
        project_title VARCHAR(255) NULL,
        date_formulated DATE NULL,
        document_file VARCHAR(255) NULL,
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // EPR Records
    $conn->exec("CREATE TABLE IF NOT EXISTS epr_records (
        id INTEGER PRIMARY KEY $auto_inc,
        fpic_id INT NULL,
        ad_id INT NULL,
        adsdpp_reference VARCHAR(255) NULL,
        adsdpp_year INT NULL,
        project_title VARCHAR(255) NULL,
        date_of_issuance DATE NULL,
        document_file VARCHAR(255) NULL,
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // IPS Records
    $conn->exec("CREATE TABLE IF NOT EXISTS ips_records (
        id INTEGER PRIMARY KEY $auto_inc,
        ad_id INT NOT NULL,
        ad_owner VARCHAR(255) NOT NULL,
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // COC Records
    $conn->exec("CREATE TABLE IF NOT EXISTS coc_records (
        id INTEGER PRIMARY KEY $auto_inc,
        ad_id INT NOT NULL,
        coc_number VARCHAR(100) NULL,
        status VARCHAR(20) DEFAULT 'issued',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // Tribal Barangay Records
    $conn->exec("CREATE TABLE IF NOT EXISTS tribal_barangay_records (
        id INTEGER PRIMARY KEY $auto_inc,
        ad_id INT NOT NULL,
        barangay_id INT NULL,
        barangay_name VARCHAR(255) NULL,
        resolution_number VARCHAR(100) NULL,
        date_recognized DATE NULL,
        characterization TEXT NULL,
        status VARCHAR(20) DEFAULT 'active',
        created_by INT NOT NULL,
        created_at $timestamp_def,
        updated_at $timestamp_def,
        FOREIGN KEY (ad_id) REFERENCES ancestral_domains(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    )");

    // Location Module Tables
    $conn->exec("CREATE TABLE IF NOT EXISTS ph_regions (
        id INTEGER PRIMARY KEY $auto_inc,
        code VARCHAR(10) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS ph_provinces (
        id INTEGER PRIMARY KEY $auto_inc,
        region_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        capital VARCHAR(150) NULL,
        FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS ph_lgus (
        id INTEGER PRIMARY KEY $auto_inc,
        region_id INT NOT NULL,
        province_id INT NULL,
        name VARCHAR(150) NOT NULL,
        lgu_type VARCHAR(50) NOT NULL,
        classification VARCHAR(50) NULL,
        province_id_nn INT DEFAULT 0,
        FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE,
        FOREIGN KEY (province_id) REFERENCES ph_provinces(id) ON DELETE SET NULL
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS ph_lgu_districts (
        id INTEGER PRIMARY KEY $auto_inc,
        lgu_id INT NOT NULL,
        name VARCHAR(60) NOT NULL,
        sort_order INT DEFAULT 0,
        FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id) ON DELETE CASCADE
    )");

    $conn->exec("CREATE TABLE IF NOT EXISTS ph_barangays (
        id INTEGER PRIMARY KEY $auto_inc,
        lgu_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id) ON DELETE CASCADE
    )");

    // Migration / Seeding Logic
    if (!$is_sqlite) {
        $ensureColumn('adsdpp_records', 'government_basic_services', "`government_basic_services` INT NOT NULL DEFAULT 0");
        $ensureColumn('ph_lgus', 'province_id_nn', "`province_id_nn` INT GENERATED ALWAYS AS (IFNULL(`province_id`, 0)) STORED");
        $ensureIndex('ph_lgus', 'uq_lgu_scope_nn', "ALTER TABLE ph_lgus ADD UNIQUE KEY uq_lgu_scope_nn (region_id, province_id_nn, lgu_type, name)");
    }

    // Seed Region IX if empty
    $res = $conn->query("SELECT id FROM ph_regions WHERE code='R09' LIMIT 1");
    $row = $res->fetch();
    if (!$row) {
        $conn->exec("INSERT INTO ph_regions (code, name) VALUES ('R09', 'Region IX – Zamboanga Peninsula')");
        $regionId = $conn->lastInsertId();
    } else {
        $regionId = $row['id'];
    }

    // Seed Super Admin if empty
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = 'superadmin'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['superadmin', 'superadmin@system.com', $password, 'Super Administrator', 'super_admin', 'active']);
    }
}
?>
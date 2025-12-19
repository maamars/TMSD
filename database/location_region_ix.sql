-- Location Module (NCIP-style) - SQL-ready structure
-- Focus: Region IX (Zamboanga Peninsula)
--
-- Correct hierarchy rules implemented:
-- 1) Provinces contain LGUs (municipalities + component cities).
-- 2) Cities and municipalities are on the same level (both are LGUs).
-- 3) Highly Urbanized Cities (HUC) are independent and NOT under any province.
-- 4) Barangay is under LGU.
-- 5) Sitio is free-text input (NOT modeled as a table by default).
--
-- Notes:
-- - Barangays are intentionally NOT seeded here to avoid hard-coding large datasets.
--   You can add them later via bulk import per LGU.

CREATE TABLE IF NOT EXISTS ph_regions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ph_provinces (
    id INT AUTO_INCREMENT PRIMARY KEY,
    region_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    capital VARCHAR(150) NULL,
    UNIQUE KEY uq_province_region_name (region_id, name),
    FOREIGN KEY (region_id) REFERENCES ph_regions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- LGU (Local Government Unit) includes municipalities, component cities, and independent cities (HUC/ICC).
CREATE TABLE IF NOT EXISTS ph_lgus (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Districts only where applicable (e.g., Zamboanga City: District I / District II).
CREATE TABLE IF NOT EXISTS ph_lgu_districts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lgu_id INT NOT NULL,
    name VARCHAR(60) NOT NULL,
    sort_order INT DEFAULT 0,
    UNIQUE KEY uq_lgu_district (lgu_id, name),
    FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Barangays (NOT seeded here; you can bulk import later).
CREATE TABLE IF NOT EXISTS ph_barangays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lgu_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    UNIQUE KEY uq_barangay_lgu_name (lgu_id, name),
    FOREIGN KEY (lgu_id) REFERENCES ph_lgus(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================
-- Seed: Region IX
-- =========================

INSERT INTO ph_regions (code, name)
VALUES ('R09', 'Region IX – Zamboanga Peninsula')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Provinces under Region IX (Zamboanga Peninsula)
INSERT INTO ph_provinces (region_id, name, capital)
SELECT r.id, p.name, p.capital
FROM ph_regions r
JOIN (
    SELECT 'Zamboanga del Norte' AS name, 'Dipolog City' AS capital
    UNION ALL SELECT 'Zamboanga del Sur', 'Pagadian City'
    UNION ALL SELECT 'Zamboanga Sibugay', 'Ipil'
    UNION ALL SELECT 'Sulu', 'Jolo'
) p
WHERE r.code = 'R09'
ON DUPLICATE KEY UPDATE capital = VALUES(capital);

-- LGUs: Zamboanga del Norte (municipalities + component cities)
INSERT INTO ph_lgus (region_id, province_id, name, lgu_type, classification)
SELECT r.id, pr.id, l.name, l.lgu_type, l.classification
FROM ph_regions r
JOIN ph_provinces pr ON pr.region_id = r.id AND pr.name = 'Zamboanga del Norte'
JOIN (
    SELECT 'Baliguian' AS name, 'municipality' AS lgu_type, 'MUNICIPALITY' AS classification
    UNION ALL SELECT 'Godod','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Gutalac','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Jose Dalman','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Kalawit','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Katipunan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'La Libertad','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Labason','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Leon B. Postigo','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Liloy','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Manukan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Mutia','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Piñan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Polanco','municipality','MUNICIPALITY'
    UNION ALL SELECT 'President Manuel A. Roxas','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Rizal','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Salug','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Sergio Osmeña Sr.','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Siayan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Sibuco','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Sibutad','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Sindangan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Siocon','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Sirawai','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tampilisan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Dapitan City','component_city','CC'
    UNION ALL SELECT 'Dipolog City','component_city','CC'
) l
WHERE r.code = 'R09'
ON DUPLICATE KEY UPDATE lgu_type = VALUES(lgu_type), classification = VALUES(classification);

-- LGUs: Zamboanga del Sur
INSERT INTO ph_lgus (region_id, province_id, name, lgu_type, classification)
SELECT r.id, pr.id, l.name, l.lgu_type, l.classification
FROM ph_regions r
JOIN ph_provinces pr ON pr.region_id = r.id AND pr.name = 'Zamboanga del Sur'
JOIN (
    SELECT 'Aurora' AS name, 'municipality' AS lgu_type, 'MUNICIPALITY' AS classification
    UNION ALL SELECT 'Bayog','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Dimataling','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Dinas','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Dumalinao','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Dumingag','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Guipos','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Josefina','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Kumalarang','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Labangan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Lakewood','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Lapuyan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Mahayag','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Margosatubig','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Midsalip','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Molave','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Pitogo','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Ramon Magsaysay','municipality','MUNICIPALITY'
    UNION ALL SELECT 'San Miguel','municipality','MUNICIPALITY'
    UNION ALL SELECT 'San Pablo','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Sominot','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tabina','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tambulig','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tigbao','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tukuran','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Vincenzo A. Sagun','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Pagadian City','component_city','CC'
) l
WHERE r.code = 'R09'
ON DUPLICATE KEY UPDATE lgu_type = VALUES(lgu_type), classification = VALUES(classification);

-- LGUs: Zamboanga Sibugay
INSERT INTO ph_lgus (region_id, province_id, name, lgu_type, classification)
SELECT r.id, pr.id, l.name, l.lgu_type, l.classification
FROM ph_regions r
JOIN ph_provinces pr ON pr.region_id = r.id AND pr.name = 'Zamboanga Sibugay'
JOIN (
    SELECT 'Alicia' AS name, 'municipality' AS lgu_type, 'MUNICIPALITY' AS classification
    UNION ALL SELECT 'Buug','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Diplahan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Imelda','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Ipil','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Kabasalan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Mabuhay','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Malangas','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Naga','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Olutanga','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Payao','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Roseller Lim','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Siay','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Talusan','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Titay','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tungawan','municipality','MUNICIPALITY'
) l
WHERE r.code = 'R09'
ON DUPLICATE KEY UPDATE lgu_type = VALUES(lgu_type), classification = VALUES(classification);

-- LGUs: Sulu
INSERT INTO ph_lgus (region_id, province_id, name, lgu_type, classification)
SELECT r.id, pr.id, l.name, l.lgu_type, l.classification
FROM ph_regions r
JOIN ph_provinces pr ON pr.region_id = r.id AND pr.name = 'Sulu'
JOIN (
    SELECT 'Indanan' AS name, 'municipality' AS lgu_type, 'MUNICIPALITY' AS classification
    UNION ALL SELECT 'Jolo','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Kalingalan Caluang','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Luuk','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Maimbung','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Hadji Panglima Tahil','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Old Panamao','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Pangutaran','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Parang','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Pata','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Patikul','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Siasi','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Talipao','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tapul','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Tongkil','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Panglima Estino','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Lugus','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Pandami','municipality','MUNICIPALITY'
    UNION ALL SELECT 'Omar','municipality','MUNICIPALITY'
) l
WHERE r.code = 'R09'
ON DUPLICATE KEY UPDATE lgu_type = VALUES(lgu_type), classification = VALUES(classification);

-- Independent City (HUC): Zamboanga City (NOT under a province)
INSERT INTO ph_lgus (region_id, province_id, name, lgu_type, classification)
SELECT r.id, NULL, 'Zamboanga City', 'independent_city', 'HUC'
FROM ph_regions r
WHERE r.code = 'R09'
ON DUPLICATE KEY UPDATE lgu_type = VALUES(lgu_type), classification = VALUES(classification);

-- Districts for Zamboanga City
INSERT INTO ph_lgu_districts (lgu_id, name, sort_order)
SELECT l.id, d.name, d.sort_order
FROM ph_lgus l
JOIN ph_regions r ON r.id = l.region_id AND r.code = 'R09'
JOIN (
    SELECT 'District I' AS name, 1 AS sort_order
    UNION ALL SELECT 'District II', 2
) d
WHERE l.name = 'Zamboanga City' AND l.lgu_type = 'independent_city'
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

-- Barangays:
-- Leave empty for now. Later you can bulk import:
-- INSERT INTO ph_barangays (lgu_id, name) VALUES ((SELECT id FROM ph_lgus WHERE name='Zamboanga City' AND lgu_type='independent_city'), 'Barangay Name');



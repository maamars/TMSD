<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <?php
    // Load color configuration
    $colors = require __DIR__ . '/../config/colors.php';
    if (!is_array($colors)) {
        $colors = [
            'primary' => '#1a5490',
            'primary-dark' => '#0d3a5f',
            'primary-light' => '#2d6ba8',
            'secondary' => '#6c757d',
            'accent' => '#ffc107',
            'success' => '#2f9f56',
            'warning' => '#ffc107',
            'danger' => '#dc3545',
            'info' => '#17a2b8',
            'dark' => '#343a40',
            'light' => '#f8f9fa',
            'white' => '#ffffff',
            'text' => '#333333',
            'text-light' => '#6c757d',
            'border' => '#dee2e6',
            'background' => '#f8f9fa',
        ];
    }
    ?>
    <style>
        :root {
            --primary-color:
                <?php echo $colors['primary']; ?>
            ;
            --primary-dark:
                <?php echo $colors['primary-dark']; ?>
            ;
            --primary-light:
                <?php echo $colors['primary-light']; ?>
            ;
            --secondary-color:
                <?php echo $colors['secondary']; ?>
            ;
            --accent-color:
                <?php echo $colors['accent']; ?>
            ;
            --success-color:
                <?php echo $colors['success']; ?>
            ;
            --warning-color:
                <?php echo $colors['warning']; ?>
            ;
            --danger-color:
                <?php echo $colors['danger']; ?>
            ;
            --info-color:
                <?php echo $colors['info']; ?>
            ;
            --dark-color:
                <?php echo $colors['dark']; ?>
            ;
            --light-color:
                <?php echo $colors['light']; ?>
            ;
            --white-color:
                <?php echo $colors['white']; ?>
            ;
            --text-color:
                <?php echo $colors['text']; ?>
            ;
            --text-light:
                <?php echo $colors['text-light']; ?>
            ;
            --border-color:
                <?php echo $colors['border']; ?>
            ;
            --background-color:
                <?php echo $colors['background']; ?>
            ;
            --sidebar-width: 280px;

            /* Glassmorphism Tokens */
            --glass-bg: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(255, 255, 255, 0.4);
            --glass-blur: blur(15px);
            --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);

            /* Spacing Rules */
            --section-spacing: 30px;
            --card-padding: 24px;
            --input-spacing: 16px;

            /* Readability & Hierarchy */
            --tmsd-font-base: 13px;
            --tmsd-line-height: 1.5;
            --h1-size: 1.5rem;
            --h2-size: 1.35rem;
            --h3-size: 1.15rem;
            --h4-size: 1.05rem;
            --h5-size: 0.95rem;
            --h6-size: 0.85rem;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #F4F7EF 0%, #ECF5D7 50%, #BDDB75 100%);
            background-attachment: fixed;
            color: var(--text-color);
            min-height: 100vh;
            font-size: var(--tmsd-font-base);
            line-height: var(--tmsd-line-height);
            text-rendering: optimizeLegibility;
            overflow-x: hidden;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Ambient background glow */
        body::before {
            content: '';
            position: fixed;
            top: -20%;
            right: -10%;
            width: 60%;
            height: 60%;
            background: radial-gradient(circle, rgba(142, 168, 45, 0.08) 0%, transparent 70%);
            z-index: -1;
            pointer-events: none;
        }

        h1 {
            font-size: var(--h1-size);
        }

        h2 {
            font-size: var(--h2-size);
        }

        h3 {
            font-size: var(--h3-size);
        }

        h4 {
            font-size: var(--h4-size);
        }

        h5 {
            font-size: var(--h5-size);
        }

        h6 {
            font-size: var(--h6-size);
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            letter-spacing: -0.01em;
            color: var(--primary-dark);
        }

        /* Glass Sidebar */
        .app-sidebar {
            position: fixed;
            top: 20px;
            left: 20px;
            bottom: 20px;
            width: var(--sidebar-width);
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            box-shadow: var(--glass-shadow);
            z-index: 1050;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            animation: fadeIn 0.35s ease-in-out;
        }

        .app-sidebar__header {
            padding: 24px 20px;
            border-bottom: 1px solid var(--glass-border);
        }

        .app-brand__logo {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .app-brand__logo img {
            max-width: 100%;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.2));
            animation: floatAppLogo 3s ease-in-out infinite;
        }

        @keyframes floatAppLogo {
            0% {
                transform: translateY(0px) scale(1);
                filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.2));
            }

            50% {
                transform: translateY(-4px) scale(1.02);
                filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.15));
            }

            100% {
                transform: translateY(0px) scale(1);
                filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.2));
            }
        }

        .app-brand__title {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 2px;
            letter-spacing: -0.01em;
        }

        .app-brand__sub {
            font-size: 11px;
            color: var(--text-light);
            font-weight: 500;
        }

        .app-sidebar__system {
            margin-top: 16px;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.4);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
        }

        .app-sidebar__system .name {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .app-sidebar__system .subtitle {
            font-size: 11px;
            color: var(--text-light);
            margin-bottom: 0;
        }

        .app-sidebar__nav {
            padding: 20px;
            flex-grow: 1;
            overflow-y: auto;
        }

        .page-header-block {
            margin-bottom: var(--section-spacing) !important;
            word-wrap: break-word;
            /* prevent header overflow */
        }

        .quick-actions {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-light);
        }

        .nav-section {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-light);
            padding: 20px 12px 8px;
        }

        .nav-item,
        .nav-parent {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 16px;
            color: var(--text-color);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
            margin-bottom: 6px;
            border: 1px solid transparent;
            background: transparent;
            justify-content: space-between;
        }

        .nav-label {
            flex-grow: 1;
            text-align: left;
            line-height: 1.35;
        }

        .nav-item:hover,
        .nav-parent:hover {
            background: rgba(255, 255, 255, 0.6);
            border-color: var(--glass-border);
            transform: translateX(4px);
            color: var(--primary-color);
        }

        .nav-item.active,
        .nav-parent.active {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: white;
            box-shadow: 0 10px 20px rgba(31, 122, 76, 0.2);
            border: none;
        }

        .nav-icon {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.5);
            font-size: 15px;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .nav-item.active .nav-icon,
        .nav-parent.active .nav-icon {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .nav-sub {
            padding-left: 20px;
            margin-top: 6px;
            border-left: 1px solid var(--glass-border);
            margin-left: 32px;
        }

        .nav-sub a {
            display: flex;
            align-items: center;
            padding: 8px 16px;
            font-size: 12.5px;
            color: var(--text-light);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.2s;
        }

        .nav-sub a:hover,
        .nav-sub a.active {
            background: rgba(255, 255, 255, 0.5);
            color: var(--primary-color);
            font-weight: 700;
        }

        /* Main Content Glass Layout */
        .main-content {
            margin-left: calc(var(--sidebar-width) + 40px);
            padding: 40px 40px;
            transition: all 0.4s ease;
            animation: fadeIn 0.35s ease-in-out;
        }

        /* Dashboard Specific Spacing */
        .dash-hero {
            margin-bottom: var(--section-spacing);
        }

        .dash-filters {
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: var(--glass-shadow);
            padding: 24px;
            margin-bottom: var(--section-spacing);
        }

        /* Glass Navbar */
        .navbar {
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            box-shadow: var(--glass-shadow);
            padding: 12px 24px;
            margin-bottom: var(--section-spacing);
            display: flex;
            align-items: center;
        }

        .navbar-text {
            font-weight: 600;
            color: var(--text-color);
        }

        .navbar-text .bi {
            margin-right: 8px;
            color: var(--primary-color);
        }

        .badge-role {
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .badge-super-admin {
            background-color: var(--primary-color);
            color: white;
        }

        .badge-admin {
            background-color: var(--accent-color);
            color: white;
        }

        .badge-user {
            background-color: var(--text-light);
            color: white;
        }

        /* Glass Cards */
        .card {
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: var(--glass-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            margin-bottom: var(--section-spacing);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08);
        }

        .card-header {
            background: rgba(255, 255, 255, 0.4);
            border-bottom: 1px solid var(--glass-border);
            padding: 18px 24px;
            font-weight: 700;
            color: var(--primary-dark);
            word-wrap: break-word;
            white-space: normal;
        }

        .card-body {
            padding: var(--card-padding);
        }

        /* Futuristic KPI Tiles */
        .kpi-tile {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.8) 0%, rgba(255, 255, 255, 0.4) 100%);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 24px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .kpi-tile:hover {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(255, 255, 255, 0.6) 100%);
            transform: scale(1.02);
        }

        .kpi-tile::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.3) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .kpi-tile:hover::before {
            opacity: 1;
        }

        .kpi-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--text-light);
            margin-bottom: 8px;
        }

        .kpi-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary-dark);
            letter-spacing: -0.5px;
        }

        .kpi-icon {
            position: absolute;
            right: 20px;
            bottom: 20px;
            font-size: 40px;
            color: var(--primary-color);
            opacity: 0.15;
            transition: all 0.3s ease;
        }

        .kpi-tile:hover .kpi-icon {
            opacity: 0.4;
            transform: scale(1.1) rotate(-10deg);
        }

        /* Status Cards & Metrics Utilities */
        .status-card {
            background: var(--glass-bg);
            backdrop-filter: var(--glass-blur);
            -webkit-backdrop-filter: var(--glass-blur);
            border: 1px solid var(--glass-border);
            border-radius: 18px;
            padding: 20px;
            height: 100%;
            transition: all 0.3s ease;
        }

        .status-card:hover {
            transform: translateY(-3px);
            background: rgba(255, 255, 255, 0.85);
        }

        .metric-value {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 0;
            letter-spacing: -0.01em;
        }

        .metric-label {
            font-size: 10.5px;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-icon-box {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        /* Glass Buttons */
        .btn {
            border-radius: 14px;
            padding: 10px 24px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.05em;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid transparent;
        }

        .btn-primary,
        .btn-success {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            box-shadow: 0 4px 15px rgba(89, 110, 49, 0.2) !important;
            border: none;
            color: white;
        }

        .btn-primary:hover,
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(89, 110, 49, 0.3) !important;
            filter: brightness(1.1);
            color: white;
        }

        .btn-outline-primary,
        .btn-outline-success {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(5px);
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline-primary:hover,
        .btn-outline-success:hover {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 4px 15px rgba(89, 110, 49, 0.2) !important;
        }

        /* Modern Table */
        .table {
            border-collapse: separate;
            border-spacing: 0 8px;
            background: transparent;
        }

        .table thead th {
            background: transparent;
            border: none;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-light);
            padding: 12px 18px;
            white-space: normal;
            word-wrap: break-word;
        }

        .table tbody tr {
            background: rgba(255, 255, 255, 0.5);
            transition: all 0.2s;
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.9);
            transform: scale(1.005);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .table tbody td {
            border: none;
            padding: 14px 18px;
            vertical-align: middle;
            font-size: 12.5px;
        }

        .table tbody tr td:first-child {
            border-radius: 16px 0 0 16px;
        }

        .table tbody tr td:last-child {
            border-radius: 0 16px 16px 0;
        }

        /* Custom Tabs */
        .dash-tabs {
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 100px;
            padding: 6px;
            display: inline-flex;
            gap: 5px;
            box-shadow: var(--glass-shadow);
        }

        .dash-tab {
            padding: 10px 24px;
            border-radius: 100px;
            border: none;
            background: transparent;
            color: var(--text-light);
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s;
        }

        .dash-tab.active {
            background: white;
            color: var(--primary-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        /* Form Controls */
        .form-control,
        .form-select,
        .input-group-text {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid var(--glass-border);
            font-size: 12.5px;
            padding: 10px 16px;
            color: var(--text-color);
            transition: all 0.3s;
        }

        .form-control,
        .form-select {
            border-radius: 12px;
        }

        .input-group>.input-group-text:first-child {
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }

        .input-group>.form-control:not(:first-child),
        .input-group>.form-select:not(:first-child) {
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        /* Input Group Focus Enhancements */
        .input-group {
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .input-group:focus-within {
            box-shadow: 0 0 0 4px rgba(89, 110, 49, 0.15) !important;
            border-radius: 12px;
        }

        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control,
        .input-group:focus-within .form-select {
            border-color: var(--primary-color) !important;
        }

        .input-group .form-control:focus,
        .input-group .form-select:focus {
            box-shadow: none !important;
        }

        .form-control:focus,
        .form-select:focus {
            background: white !important;
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 4px rgba(89, 110, 49, 0.15) !important;
            outline: none !important;
        }

        /* Glass Modals */
        .modal-content {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .modal-header {
            border-bottom: 1px solid var(--glass-border);
            padding: 20px 24px;
        }

        /* Responsive */
        @media (max-width: 991.98px) {
            .app-sidebar {
                transform: translateX(-110%);
                top: 0;
                left: 0;
                bottom: 0;
                border-radius: 0;
            }

            body.sidebar-open .app-sidebar {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }

        @media print {

            .app-sidebar,
            .navbar,
            .btn,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            body {
                background: white !important;
            }
        }
    </style>
    <!-- SheetJS for Excel Export/Import -->
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>

</head>

<body>
    <?php if (isLoggedIn()): ?>
        <?php
        $currentPage = basename($_SERVER['PHP_SELF']);
        $activeCategory = $_GET['category'] ?? null;

        $isActivePage = function (string $file) use ($currentPage) {
            return $currentPage === $file;
        };

        $isActiveCategory = function (string $cat) use ($currentPage, $activeCategory) {
            return $currentPage === 'records.php' && $activeCategory === $cat;
        };

        $isActiveCategoryAny = function (array $cats) use ($currentPage, $activeCategory) {
            return $currentPage === 'records.php' && in_array($activeCategory, $cats, true);
        };

        $adCats = ['AD', 'ADSDPP', 'FPIC', 'CRMDP', 'EPR'];
        $isAdOpen = $isActiveCategoryAny($adCats) || in_array($currentPage, ['ad.php', 'adsdpp.php', 'fpic.php', 'crmdp.php', 'epr.php'], true);
        $sgCats = ['IPS', 'IPO', 'COC', 'Tribal Barangay', 'IPMR'];
        $isSgOpen = $isActiveCategoryAny($sgCats) || in_array($currentPage, ['ips.php', 'ipo.php', 'coc.php', 'tribal_barangay.php', 'ipmr.php'], true);
        $isAdminOpen = in_array($_SESSION['user_role'], ['super_admin', 'admin'], true) && in_array($currentPage, ['users.php'], true) && !$isAdOpen && !$isSgOpen;
        ?>

        <div class="app-overlay" id="appOverlay"></div>
        <aside class="app-sidebar" id="appSidebar">
            <div class="app-sidebar__header">
                <div class="app-brand d-flex flex-column align-items-center text-center">
                    <div class="app-brand__logo mb-2">
                        <img src="img/NCIP%20LOGO.png" alt="NCIP Logo" />
                    </div>
                    <div>
                        <p class="app-brand__title mb-0">NCIP Region IX</p>
                        <p class="app-brand__sub mb-0">TMSD – AD Records System</p>
                    </div>
                </div>

                <div class="app-sidebar__system">
                    <p class="subtitle">Logged in as:</p>
                    <p class="name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                </div>
            </div>

            <nav class="app-sidebar__nav">
                <div class="nav-section">Main</div>
                <a class="nav-item <?php echo $isActivePage('index.php') ? 'active' : ''; ?>" href="index.php">
                    <span class="nav-icon"><i class="bi bi-speedometer2"></i></span>
                    <span class="nav-label">Dashboard</span>
                </a>

                <button class="nav-parent <?php echo $isAdOpen ? 'active' : ''; ?>" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navAd" aria-expanded="<?php echo $isAdOpen ? 'true' : 'false'; ?>"
                    aria-controls="navAd">
                    <span class="nav-icon"><i class="bi bi-folder2-open"></i></span>
                    <span class="nav-label">Rights to Ancestral Domains</span>
                    <i class="bi bi-chevron-down nav-chevron"></i>
                </button>
                <div class="collapse <?php echo $isAdOpen ? 'show' : ''; ?>" id="navAd">
                    <div class="nav-sub">
                        <a class="<?php echo $isActivePage('ad.php') ? 'active' : ''; ?>" href="ad.php">
                            <span class="nav-dot"></span> Ancestral Domains (AD)
                        </a>
                        <a class="<?php echo $isActivePage('adsdpp.php') ? 'active' : ''; ?>" href="adsdpp.php">
                            <span class="nav-dot"></span> ADSDPP
                        </a>
                        <a class="<?php echo $isActivePage('fpic.php') ? 'active' : ''; ?>" href="fpic.php">
                            <span class="nav-dot"></span> FPIC
                        </a>
                        <a class="<?php echo $isActivePage('crmdp.php') ? 'active' : ''; ?>" href="crmdp.php">
                            <span class="nav-dot"></span> CRMDP
                        </a>
                        <a class="<?php echo $isActivePage('epr.php') ? 'active' : ''; ?>" href="epr.php">
                            <span class="nav-dot"></span> EPR
                        </a>
                    </div>
                </div>

                <button class="nav-parent <?php echo $isSgOpen ? 'active' : ''; ?>" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navSg" aria-expanded="<?php echo $isSgOpen ? 'true' : 'false'; ?>"
                    aria-controls="navSg">
                    <span class="nav-icon"><i class="bi bi-people"></i></span>
                    <span class="nav-label">Rights to Self-Governance and Empowerment</span>
                    <i class="bi bi-chevron-down nav-chevron"></i>
                </button>
                <div class="collapse <?php echo $isSgOpen ? 'show' : ''; ?>" id="navSg">
                    <div class="nav-sub">
                        <a class="<?php echo $isActivePage('ips.php') ? 'active' : ''; ?>" href="ips.php">
                            <span class="nav-dot"></span> IPS
                        </a>
                        <a class="<?php echo $isActivePage('ipo.php') ? 'active' : ''; ?>" href="ipo.php">
                            <span class="nav-dot"></span> IPO
                        </a>
                        <a class="<?php echo $isActivePage('coc.php') ? 'active' : ''; ?>" href="coc.php">
                            <span class="nav-dot"></span> COC
                        </a>
                        <a class="<?php echo $isActivePage('tribal_barangay.php') ? 'active' : ''; ?>"
                            href="tribal_barangay.php">
                            <span class="nav-dot"></span> Tribal Barangay
                        </a>
                        <a class="<?php echo ($currentPage === 'ipmr.php') ? 'active' : ''; ?>" href="ipmr.php">
                            <span class="nav-dot"></span> IPMR
                        </a>
                    </div>
                </div>
                <a class="nav-item <?php echo $isActivePage('module.php') && (($_GET['m'] ?? '') === 'social-justice') ? 'active' : ''; ?>"
                    href="module.php?m=social-justice">
                    <span class="nav-icon"><i class="bi bi-shield-check"></i></span>
                    <span class="nav-label">Rights to Social Justice and Human Rights</span>
                </a>
                <a class="nav-item <?php echo $isActivePage('module.php') && (($_GET['m'] ?? '') === 'cultural-integrity') ? 'active' : ''; ?>"
                    href="module.php?m=cultural-integrity">
                    <span class="nav-icon"><i class="bi bi-palette2"></i></span>
                    <span class="nav-label">Rights to Cultural Integrity</span>
                </a>
                <a class="nav-item <?php echo $isActivePage('module.php') && (($_GET['m'] ?? '') === 'reports') ? 'active' : ''; ?>"
                    href="module.php?m=reports">
                    <span class="nav-icon"><i class="bi bi-bar-chart"></i></span>
                    <span class="nav-label">Reports</span>
                </a>
                <a class="nav-item <?php echo $isActivePage('module.php') && (($_GET['m'] ?? '') === 'proponents') ? 'active' : ''; ?>"
                    href="module.php?m=proponents">
                    <span class="nav-icon"><i class="bi bi-building"></i></span>
                    <span class="nav-label">Proponents (FPIC)</span>
                </a>

                <div class="nav-section">Account</div>
                <a class="nav-item <?php echo $isActivePage('profile.php') ? 'active' : ''; ?>" href="profile.php">
                    <span class="nav-icon"><i class="bi bi-person-circle"></i></span>
                    <span class="nav-label">My Profile</span>
                </a>

                <?php if ($_SESSION['user_role'] === 'super_admin'): ?>
                    <a class="nav-item <?php echo $isActivePage('activity_logs.php') ? 'active' : ''; ?>"
                        href="activity_logs.php">
                        <span class="nav-icon"><i class="bi bi-clock-history"></i></span>
                        <span class="nav-label">Activity Logs</span>
                    </a>
                <?php endif; ?>

                <?php if (in_array($_SESSION['user_role'], ['super_admin', 'admin'], true)): ?>
                    <button class="nav-parent <?php echo $isAdminOpen ? 'active' : ''; ?>" type="button"
                        data-bs-toggle="collapse" data-bs-target="#navAdmin"
                        aria-expanded="<?php echo $isAdminOpen ? 'true' : 'false'; ?>" aria-controls="navAdmin">
                        <span class="nav-icon"><i class="bi bi-gear"></i></span>
                        <span class="nav-label">Administration</span>
                        <i class="bi bi-chevron-down nav-chevron"></i>
                    </button>
                    <div class="collapse <?php echo $isAdminOpen ? 'show' : ''; ?>" id="navAdmin">
                        <div class="nav-sub">
                            <a class="<?php echo $isActivePage('users.php') ? 'active' : ''; ?>" href="users.php"><span
                                    class="nav-dot"></span> User Management</a>
                        </div>
                    </div>
                <?php endif; ?>
            </nav>

            <div class="app-sidebar__footer">
                <a class="nav-item" href="logout.php">
                    <span class="nav-icon"><i class="bi bi-box-arrow-right"></i></span>
                    <span class="nav-label">Logout</span>
                </a>
            </div>
        </aside>
    <?php endif; ?>

    <div class="main-content">
        <?php if (isLoggedIn()): ?>
            <nav class="navbar px-3">
                <div class="container-fluid d-flex align-items-center justify-content-between p-0">
                    <div class="d-flex align-items-center gap-3">
                        <button class="btn btn-sm btn-outline-secondary d-md-none" type="button" id="sidebarToggle">
                            <i class="bi bi-list"></i>
                        </button>
                        <div class="d-none d-md-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary" style="font-size: 14px;"></i>
                            <span
                                style="font-size: 12px; font-weight: 600; color: var(--text-light); text-transform: uppercase; letter-spacing: 0.05em;">Access
                                Level:</span>
                            <span
                                class="badge badge-role badge-<?php echo str_replace('_', '-', $_SESSION['user_role']); ?>">
                                <?php echo ucwords(str_replace('_', ' ', $_SESSION['user_role'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="navbar-text d-flex align-items-center" style="font-size: 13px;">
                            <i class="bi bi-calendar3 me-2"></i> <?php echo date('M d, Y'); ?>
                        </span>
                    </div>
                </div>
            </nav>
        <?php endif; ?>
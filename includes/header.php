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

            /* Spacing Rules */
            --section-spacing: 30px;
            --card-padding: 20px;
            --input-spacing: 16px;

            /* Readability */
            --tmsd-font-base: 16px;
            --tmsd-line-height: 1.6;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--background-color) 0%, var(--white-color) 40%, var(--accent-color) 100%);
            background-attachment: fixed;
            color: var(--text-color);
            min-height: 100vh;
            font-size: var(--tmsd-font-base);
            line-height: var(--tmsd-line-height);
            text-rendering: optimizeLegibility;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }

        /* Keep mobile from getting too large */
        @media (max-width: 575.98px) {
            :root {
                --tmsd-font-base: 17px;
            }
        }

        /* Bootstrap "small" is too tiny for older users */
        small,
        .small {
            font-size: 0.95rem;
        }

        /* Forms & tables: slightly larger baseline */
        .form-control,
        .form-select,
        .btn {
            font-size: 1rem;
        }

        .table {
            font-size: 1rem;
        }

        /* ===== NCIP-like App Sidebar ===== */
        .app-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease-in-out;
            z-index: 1040;
        }

        .app-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--white-color);
            color: var(--text-color);
            box-shadow: 4px 0 12px rgba(0, 0, 0, 0.03);
            border-right: 1px solid var(--border-color);
            z-index: 1050;
            overflow: hidden;
            transform: translateX(0);
            transition: transform .25s ease-in-out;
            display: flex;
            flex-direction: column;
        }

        .app-sidebar__header {
            padding: 24px 20px;
            background: var(--white-color);
            border-bottom: 1px solid var(--border-color);
        }

        .app-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .app-brand__logo {
            width: 44px;
            height: 44px;
            border-radius: 999px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(0, 0, 0, 0.10);
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .app-brand__logo img {
            width: 100%;
            height: 100%;
            /* Show the whole logo (no cropping) */
            object-fit: contain;
            padding: 4px;
            background: rgba(255, 255, 255, 0.95);
        }

        .app-brand__title {
            font-weight: 800;
            line-height: 1.1;
            font-size: 17px;
            margin: 0;
            color: var(--primary-dark);
        }

        .app-brand__sub {
            margin: 2px 0 0;
            font-size: 14px;
            color: rgba(0, 0, 0, 0.55);
            line-height: 1.2;
        }

        .app-sidebar__system {
            margin-top: 12px;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.70);
            border: 1px solid rgba(0, 0, 0, 0.10);
        }

        .app-sidebar__system .name {
            font-weight: 800;
            font-size: 16px;
            margin: 0;
            color: var(--primary-dark);
        }

        .app-sidebar__system .subtitle {
            font-size: 14px;
            color: rgba(0, 0, 0, 0.60);
            margin: 2px 0 0;
        }

        .app-sidebar__nav {
            padding: 10px 10px 14px;
            overflow-y: auto;
            flex: 1 1 auto;
        }

        .nav-section {
            font-size: 13px;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: rgba(0, 0, 0, 0.55);
            padding: 10px 10px 6px;
        }

        .nav-item,
        .nav-parent {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 10px;
            color: var(--text-light);
            text-decoration: none;
            border: 1px solid transparent;
            background: transparent;
            transition: all 0.3s ease;
            margin-bottom: 4px;
        }

        .nav-item:hover,
        .nav-parent:hover {
            background: var(--accent-color);
            color: var(--primary-color);
        }

        .nav-item:active,
        .nav-parent:active {
            transform: translateY(1px);
        }

        .nav-item.active,
        .nav-parent.active {
            background: var(--primary-light);
            color: white;
            font-weight: 600;
        }

        .nav-item.active .nav-icon i,
        .nav-parent.active .nav-icon i {
            color: white;
        }

        .nav-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
        }

        .nav-icon i {
            font-size: 18px;
            color: var(--primary-dark);
        }

        .nav-label {
            font-weight: 700;
            font-size: 15px;
            line-height: 1.2;
        }

        .nav-chevron {
            margin-left: auto;
            opacity: .75;
            transition: transform .2s ease;
        }

        .nav-parent[aria-expanded="true"] .nav-chevron {
            transform: rotate(180deg);
        }

        .nav-sub {
            padding-left: 46px;
            margin-top: 6px;
        }

        .nav-sub a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 10px;
            text-decoration: none;
            color: rgba(0, 0, 0, 0.75);
            border: 1px solid transparent;
        }

        .nav-sub a:hover {
            background: rgba(0, 0, 0, 0.05);
            color: rgba(0, 0, 0, 0.90);
        }

        .nav-sub a.active {
            background: rgba(0, 0, 0, 0.07);
            border-color: rgba(0, 0, 0, 0.08);
            color: rgba(0, 0, 0, 0.92);
        }

        .nav-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: rgba(0, 0, 0, 0.20);
        }

        .nav-sub a.active .nav-dot {
            background: var(--primary-dark);
        }

        .nav-sub-button {
            background: var(--primary-color) !important;
            color: white !important;
            font-weight: 600 !important;
            border: none !important;
            margin-bottom: 6px;
        }

        .nav-sub-button:hover {
            background: var(--primary-dark) !important;
            color: white !important;
        }

        .nav-sub-button.active {
            background: var(--primary-dark) !important;
            color: white !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .app-sidebar__footer {
            padding: 12px 10px 14px;
            border-top: 1px solid rgba(0, 0, 0, 0.08);
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
        }

        /* Mobile: sidebar becomes a drawer */
        @media (max-width: 767.98px) {
            .main-content {
                margin-left: 0;
                padding: 16px;
            }

            .app-sidebar {
                transform: translateX(-100%);
            }

            body.sidebar-open .app-sidebar {
                transform: translateX(0);
            }

            body.sidebar-open .app-overlay {
                opacity: 1;
                pointer-events: auto;
            }
        }

        .navbar {
            background: var(--white-color);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            padding: 15px 20px;
            border-radius: 8px;
        }

        .card {
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            border-radius: 16px;
            margin-bottom: var(--section-spacing);
            background: var(--white-color);
            border: 1px solid var(--border-color);
        }

        /* Global Button Refinements */
        .btn {
            border-radius: 10px;
            padding: 8px 18px;
            font-weight: 600;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(31, 122, 76, 0.2);
        }

        .btn-success {
            background-color: #2E7D32;
            border-color: #2E7D32;
        }

        .btn-success:hover {
            background-color: #1B5E20;
            border-color: #1B5E20;
            transform: translateY(-1px);
        }

        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .card-header {
            /* Light-green header to match the theme */
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, var(--primary-light) 100%);
            color: var(--primary-dark);
            border-radius: 10px 10px 0 0 !important;
            padding: 15px 20px;
            font-weight: 600;
        }

        /* Dashboard statistic cards (light theme) */
        .stat-card {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.06);
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, var(--primary-light) 100%);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            background: var(--primary-dark);
        }

        .stat-card .card-title {
            color: rgba(0, 0, 0, 0.65);
            font-weight: 700;
            margin-bottom: 6px;
        }

        .stat-card .stat-value {
            color: var(--primary-dark);
            font-weight: 800;
        }

        .stat-card .stat-icon {
            color: rgba(0, 0, 0, 0.18);
        }

        /* ===== NCIP-like Dashboard (hero + tabs + KPI tiles) ===== */
        .dash-hero {
            position: relative;
            overflow: hidden;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            color: #fff;
            padding: 40px 30px;
            box-shadow: 0 10px 30px rgba(31, 122, 76, 0.15);
            margin-bottom: var(--section-spacing);
        }

        .dash-hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url('img/Background.png');
            background-size: cover;
            background-position: right center;
            opacity: 0.18;
            pointer-events: none;
        }

        .dash-hero>* {
            position: relative;
            z-index: 1;
        }

        .dash-hero .welcome {
            font-size: 16px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            opacity: 0.9;
        }

        .dash-hero .title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 12px;
            line-height: 1.2;
        }

        .dash-hero .subtitle {
            font-size: 15px;
            opacity: 0.85;
            max-width: 700px;
            font-weight: 400;
        }

        .quick-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            align-items: center;
            flex-wrap: wrap;
        }

        .quick-actions .btn {
            border-radius: 50px;
            padding: 10px 24px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            font-size: 14px;
        }

        .quick-actions .btn-light {
            background: #ffffff;
            color: var(--primary-color) !important;
            border: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .quick-actions .btn-outline-light {
            border: 2px solid rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            color: #ffffff !important;
        }

        .quick-actions .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            filter: brightness(1.05);
        }

        .quick-actions .btn-outline-light:hover {
            border-color: #ffffff;
            background: rgba(255, 255, 255, 0.2);
        }

        @media (max-width: 991.98px) {
            .quick-actions {
                justify-content: flex-start;
            }
        }

        .dash-tabs {
            display: flex;
            gap: 8px;
            background: var(--white-color);
            border: 1px solid var(--border-color);
            border-radius: 40px;
            padding: 6px;
            width: fit-content;
            margin: -25px auto 30px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
            position: relative;
            z-index: 10;
        }

        .dash-tab {
            border: 0;
            padding: 10px 24px;
            border-radius: 30px;
            background: transparent;
            color: var(--text-light);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .dash-tab.active {
            background: var(--primary-color);
            color: #fff;
            box-shadow: 0 4px 12px rgba(31, 122, 76, 0.2);
        }

        .dash-filters {
            border-radius: 16px;
            background: var(--white-color);
            border: 1px solid var(--border-color);
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            margin-bottom: var(--section-spacing);
        }

        .kpi-tile {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: var(--white-color);
            color: var(--text-color);
            padding: 24px;
            border: 1px solid var(--border-color);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
            border-top: 5px solid var(--primary-light);
            min-height: 120px;
        }

        .kpi-tile:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
        }

        .kpi-tile::after {
            display: none;
        }

        .kpi-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }

        .kpi-value {
            font-size: 32px;
            font-weight: 700;
            line-height: 1;
            color: var(--primary-color);
        }

        .kpi-icon {
            position: absolute;
            right: 20px;
            bottom: 20px;
            font-size: 32px;
            color: var(--accent-color);
            opacity: 1;
        }

        .kpi-tile.alt {
            border-top-color: var(--primary-dark);
        }

        /* ===== AD Module: "View" detail panel like reference ===== */
        .ad-listbar {
            background: var(--primary-dark);
            color: #fff;
            border-radius: 12px 12px 0 0;
            padding: 10px 14px;
            font-weight: 800;
            font-size: 13px;
        }

        .ad-row-meta {
            color: rgba(0, 0, 0, 0.55);
            font-size: 12px;
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            align-items: center;
        }

        .ad-row-meta .meta-item {
            display: inline-flex;
            gap: 6px;
            align-items: center;
        }

        .ad-detail {
            border: 1px solid rgba(0, 0, 0, 0.08);
            border-top: 0;
            border-radius: 0 0 12px 12px;
            background: rgba(255, 255, 255, 0.85);
            padding: 14px;
        }

        .ad-detail h6 {
            font-weight: 800;
            margin-bottom: 10px;
        }

        .ad-kv {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px 18px;
        }

        .ad-kv .k {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.60);
            font-weight: 700;
        }

        .ad-kv .v {
            font-size: 15px;
            font-weight: 700;
            color: rgba(0, 0, 0, 0.82);
        }

        .ad-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.08);
            font-size: 14px;
            font-weight: 700;
            color: rgba(0, 0, 0, 0.72);
        }

        @media (max-width: 991.98px) {
            .ad-kv {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 575.98px) {
            .ad-kv {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 767.98px) {
            .dash-hero .title {
                font-size: 28px;
            }

            .dash-tabs {
                width: 100%;
                justify-content: space-between;
            }

            .dash-tab {
                flex: 1 1 auto;
                text-align: center;
            }
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-color) 100%);
            color: white;
        }

        .badge-role {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        .table thead {
            background-color: var(--light-color);
            color: var(--text-color);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 84, 144, 0.25);
        }

        .badge-super-admin {
            background-color: var(--danger-color);
            color: white;
        }

        .badge-admin {
            background-color: var(--warning-color);
            color: #000;
        }

        .badge-user {
            background-color: var(--info-color);
            color: white;
        }

        /* Override Bootstrap colors with palette */
        .bg-primary {
            background-color: var(--primary-color) !important;
        }

        .bg-success {
            background-color: var(--success-color) !important;
        }

        .bg-info {
            background-color: var(--info-color) !important;
        }

        .bg-warning {
            background-color: var(--warning-color) !important;
        }

        .bg-danger {
            background-color: var(--danger-color) !important;
        }

        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }

        .btn-info {
            background-color: var(--info-color);
            border-color: var(--info-color);
        }

        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
        }

        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        /* Modal scrollable styling */
        .modal-dialog-scrollable .modal-body {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }

        @media (max-height: 600px) {
            .modal-dialog-scrollable .modal-body {
                max-height: calc(100vh - 150px);
            }
        }

        /* ===== New Premium Styles (IPS/COC) ===== */
        .page-header-block {
            background-color: var(--white-color);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .page-header-block h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-dark);
        }

        /* Custom Tabs (Clean text style with active underline/color) */
        .nav-tabs-custom {
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 30px;
        }

        .nav-tabs-custom .nav-link {
            border: none;
            background: transparent;
            padding: 10px 5px;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            position: relative;
            cursor: pointer;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .nav-tabs-custom .nav-link:hover {
            color: var(--primary-color);
        }

        .nav-tabs-custom .nav-link.active {
            color: var(--success-color);
            /* Green active state per screenshot */
            font-weight: 700;
        }

        .nav-tabs-custom .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--success-color);
            border-radius: 3px 3px 0 0;
        }


        /* Green Header Table */
        .table-custom-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .table-custom thead {
            background-color: #1b5e20;
            /* Deep Green */
            color: white;
        }

        .table-custom thead th {
            padding: 15px 20px;
            font-weight: 600;
            border: none;
            white-space: nowrap;
            background-color: transparent;
            /* Inherit from thead */
            color: white;
        }

        .table-custom tbody td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            color: var(--text-color);
        }

        .table-custom tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.01);
        }

        @media print {

            .app-sidebar,
            .page-header-block button,
            .btn,
            .alert,
            .navbar,
            .form-control,
            .pagination,
            .modal,
            .no-print,
            .ad-listbar,
            .d-flex.gap-3 {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .card {
                box-shadow: none !important;
                border: none !important;
            }

            .table-responsive {
                overflow: visible !important;
            }

            table {
                width: 100% !important;
            }

            /* Hide columns that shouldn't print like Actions */
            th:last-child,
            td:last-child {
                display: none !important;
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
                <div class="app-brand">
                    <div class="app-brand__logo">
                        <img src="img/NCIP%20LOGO.png" alt="NCIP Logo" />
                    </div>
                    <div>
                        <p class="app-brand__title mb-0">TMSD System</p>
                        <p class="app-brand__sub mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    </div>
                </div>

                <div class="app-sidebar__system">
                    <p class="name">AD Records System</p>
                    <p class="subtitle">Ancestral Domain – Region IX</p>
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
            <nav class="navbar">
                <div class="container-fluid">
                    <button class="btn btn-sm btn-outline-secondary d-md-none" type="button" id="sidebarToggle"
                        aria-label="Toggle sidebar">
                        <i class="bi bi-list"></i>
                    </button>
                    <span class="navbar-text">
                        <span class="badge badge-role badge-<?php echo str_replace('_', '-', $_SESSION['user_role']); ?>">
                            <?php echo ucwords(str_replace('_', ' ', $_SESSION['user_role'])); ?>
                        </span>
                    </span>
                    <span class="navbar-text">
                        <i class="bi bi-calendar3"></i> <?php echo date('F d, Y'); ?>
                    </span>
                </div>
            </nav>
        <?php endif; ?>
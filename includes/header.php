<?php
ob_start();
date_default_timezone_set('Asia/Colombo');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';
require_once __DIR__ . '/../helpers/FormatHelper.php';

// Detect the base path dynamically (supports virtual hosts and subfolders)
$base_path = "/construction_payroll";
if (strpos($_SERVER['REQUEST_URI'], '/construction_payroll') === false) {
    $base_path = "";
}

$current_page = $_SERVER['PHP_SELF'];
$is_login_page = (strpos($current_page, 'login.php') !== false);

if (!$is_login_page && !AuthHelper::isLoggedIn()) {
    header("Location: " . $base_path . "/auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Construction Payroll Management System for daily labourers and permanent employees.">
    <title><?php echo isset($page_title) ? $page_title . " - Payroll System" : "Construction Payroll Management System"; ?></title>
    <!-- Local CSS -->
    <link href="<?php echo $base_path; ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo $base_path; ?>/assets/css/all.min.css" rel="stylesheet">
    <link href="<?php echo $base_path; ?>/assets/css/style.css?v=1.0.1" rel="stylesheet">
</head>
<body>
    <div id="wrapper">
        <?php 
        // Load sidebar if user is logged in and not on login page
        if (!$is_login_page) {
            include __DIR__ . '/sidebar.php';
        }
        ?>
        <!-- Page Content -->
        <div id="content">
            <?php if (!$is_login_page): ?>
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light navbar-custom">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-dark">
                        <i class="fas fa-align-left"></i>
                    </button>
                    <div class="ms-3 font-weight-bold d-none d-sm-inline-block">
                        <h4 class="m-0 fs-5 text-dark"><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h4>
                    </div>
                    
                    <button class="btn btn-dark d-inline-block d-lg-none ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                        <i class="fas fa-align-justify"></i>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <ul class="nav navbar-nav ms-auto">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle btn btn-light text-dark px-3 py-2 border-0" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-circle me-1"></i> <?php echo FormatHelper::escape($_SESSION['user_name']); ?> (<?php echo FormatHelper::escape($_SESSION['user_role']); ?>)
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="navbarDropdown">
                                    <li>
                                        <a class="dropdown-item py-2" href="/construction_payroll/auth/logout.php">
                                            <i class="fas fa-sign-out-alt me-2 text-danger"></i> Logout
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
            <div class="container-fluid p-4">
            <?php endif; ?>

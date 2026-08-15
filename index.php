<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/helpers/AuthHelper.php';

if (AuthHelper::isLoggedIn()) {
    AuthHelper::redirectToDashboard();
} else {
    header("Location: /construction_payroll/auth/login.php");
}
exit();
?>

<?php
require_once __DIR__ . '/../helpers/AuthHelper.php';
AuthHelper::logout();
header("Location: /construction_payroll/auth/login.php");
exit();
?>

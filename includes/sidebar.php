<?php
$role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
$uri = $_SERVER['REQUEST_URI'];

// Auto-expand the correct group based on current page
$admin_open = (strpos($uri, 'admin/users/') !== false || strpos($uri, 'admin/departments/') !== false || strpos($uri, 'admin/projects/') !== false || strpos($uri, 'modules/chatbot/') !== false);
$workforce_open = (strpos($uri, 'hr/employees/') !== false || strpos($uri, 'hr/labourers/') !== false);
$operations_open = (strpos($uri, 'hr/attendance/') !== false || strpos($uri, 'hr/overtime/') !== false || strpos($uri, 'hr/allowances/') !== false || strpos($uri, 'hr/deductions/') !== false);
$requests_open = (strpos($uri, 'hr/leaves/') !== false || strpos($uri, 'hr/advances/') !== false);
$payroll_open = (strpos($uri, 'hr/payroll/') !== false);
?>
<nav id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-hard-hat me-2 text-info"></i>ConstruPay</h3>
    </div>

    <ul class="list-unstyled components">
        <!-- ==================== ADMIN NAVIGATION ==================== -->
        <?php if ($role === 'Admin'): ?>
            <li class="<?php echo (strpos($uri, 'admin/dashboard.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>

            <!-- Administration Group -->
            <li>
                <a href="#adminSubmenu" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $admin_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $admin_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-cogs"></i> Administration
                </a>
                <ul class="collapse list-unstyled <?php echo $admin_open ? 'show' : ''; ?>" id="adminSubmenu">
                    <li class="<?php echo (strpos($uri, 'admin/users/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/admin/users/index.php"><i class="fas fa-users-cog"></i> User Accounts</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'admin/departments/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/admin/departments/index.php"><i class="fas fa-sitemap"></i> Departments</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'admin/projects/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/admin/projects/index.php"><i class="fas fa-building"></i> Projects</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'modules/chatbot/chatbot_intents.php') !== false || strpos($uri, 'modules/chatbot/chatbot_create.php') !== false || strpos($uri, 'modules/chatbot/chatbot_edit.php') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/modules/chatbot/chatbot_intents.php"><i class="fas fa-brain"></i> Chatbot Intents</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'modules/chatbot/chatbot_logs.php') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/modules/chatbot/chatbot_logs.php"><i class="fas fa-clipboard-list"></i> Chatbot Logs</a>
                    </li>
                </ul>
            </li>

            <!-- Workforce Group -->
            <li>
                <a href="#workforceSubmenu" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $workforce_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $workforce_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-user-friends"></i> Workforce
                </a>
                <ul class="collapse list-unstyled <?php echo $workforce_open ? 'show' : ''; ?>" id="workforceSubmenu">
                    <li class="<?php echo (strpos($uri, 'hr/employees/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/employees/index.php"><i class="fas fa-user-tie"></i> Employees</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/labourers/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/labourers/index.php"><i class="fas fa-users"></i> Daily Labourers</a>
                    </li>
                </ul>
            </li>

            <!-- Daily Operations Group -->
            <li>
                <a href="#opsSubmenu" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $operations_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $operations_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-clipboard-list"></i> Operations
                </a>
                <ul class="collapse list-unstyled <?php echo $operations_open ? 'show' : ''; ?>" id="opsSubmenu">
                    <li class="<?php echo (strpos($uri, 'hr/attendance/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/attendance/index.php"><i class="fas fa-calendar-check"></i> Attendance</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/overtime/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/overtime/index.php"><i class="fas fa-business-time"></i> Overtime</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/allowances/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/allowances/index.php"><i class="fas fa-gift"></i> Allowances</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/deductions/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/deductions/index.php"><i class="fas fa-minus-circle"></i> Deductions</a>
                    </li>
                </ul>
            </li>

            <!-- Requests Group -->
            <li>
                <a href="#reqSubmenu" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $requests_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $requests_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-envelope-open-text"></i> Requests
                </a>
                <ul class="collapse list-unstyled <?php echo $requests_open ? 'show' : ''; ?>" id="reqSubmenu">
                    <li class="<?php echo (strpos($uri, 'hr/leaves/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/leaves/index.php"><i class="fas fa-calendar-minus"></i> Leave Requests</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/advances/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/advances/index.php"><i class="fas fa-hand-holding-usd"></i> Salary Advances</a>
                    </li>
                </ul>
            </li>

            <!-- Payroll (Direct Link) -->
            <li class="<?php echo $payroll_open ? 'active' : ''; ?>">
                <a href="/construction_payroll/hr/payroll/index.php"><i class="fas fa-file-invoice-dollar"></i> Process Payroll</a>
            </li>

            <!-- Reports (Direct Link) -->
            <li class="<?php echo (strpos($uri, 'reports/') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/reports/index.php"><i class="fas fa-chart-bar"></i> Reports</a>
            </li>

        <!-- ==================== HR MANAGER NAVIGATION ==================== -->
        <?php elseif ($role === 'HR Manager'): ?>
            <li class="<?php echo (strpos($uri, 'hr/dashboard.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/hr/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>

            <!-- Workforce Group -->
            <li>
                <a href="#workforceSubmenuHR" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $workforce_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $workforce_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-user-friends"></i> Workforce
                </a>
                <ul class="collapse list-unstyled <?php echo $workforce_open ? 'show' : ''; ?>" id="workforceSubmenuHR">
                    <li class="<?php echo (strpos($uri, 'hr/employees/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/employees/index.php"><i class="fas fa-user-tie"></i> Employees</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/labourers/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/labourers/index.php"><i class="fas fa-users"></i> Daily Labourers</a>
                    </li>
                </ul>
            </li>

            <!-- Daily Operations Group -->
            <li>
                <a href="#opsSubmenuHR" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $operations_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $operations_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-clipboard-list"></i> Operations
                </a>
                <ul class="collapse list-unstyled <?php echo $operations_open ? 'show' : ''; ?>" id="opsSubmenuHR">
                    <li class="<?php echo (strpos($uri, 'hr/attendance/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/attendance/index.php"><i class="fas fa-calendar-check"></i> Attendance</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/overtime/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/overtime/index.php"><i class="fas fa-business-time"></i> Overtime</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/allowances/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/allowances/index.php"><i class="fas fa-gift"></i> Allowances</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/deductions/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/deductions/index.php"><i class="fas fa-minus-circle"></i> Deductions</a>
                    </li>
                </ul>
            </li>

            <!-- Requests Group -->
            <li>
                <a href="#reqSubmenuHR" data-bs-toggle="collapse" class="dropdown-toggle <?php echo $requests_open ? '' : 'collapsed'; ?>" aria-expanded="<?php echo $requests_open ? 'true' : 'false'; ?>">
                    <i class="fas fa-envelope-open-text"></i> Requests
                </a>
                <ul class="collapse list-unstyled <?php echo $requests_open ? 'show' : ''; ?>" id="reqSubmenuHR">
                    <li class="<?php echo (strpos($uri, 'hr/leaves/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/leaves/index.php"><i class="fas fa-calendar-minus"></i> Leave Requests</a>
                    </li>
                    <li class="<?php echo (strpos($uri, 'hr/advances/') !== false) ? 'active' : ''; ?>">
                        <a href="/construction_payroll/hr/advances/index.php"><i class="fas fa-hand-holding-usd"></i> Salary Advances</a>
                    </li>
                </ul>
            </li>

            <!-- Payroll (Direct Link) -->
            <li class="<?php echo $payroll_open ? 'active' : ''; ?>">
                <a href="/construction_payroll/hr/payroll/index.php"><i class="fas fa-file-invoice-dollar"></i> Process Payroll</a>
            </li>

            <!-- Reports (Direct Link) -->
            <li class="<?php echo (strpos($uri, 'reports/') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/reports/index.php"><i class="fas fa-chart-bar"></i> Reports</a>
            </li>

        <!-- ==================== EMPLOYEE NAVIGATION ==================== -->
        <?php elseif ($role === 'Employee'): ?>
            <li class="<?php echo (strpos($uri, 'employee/dashboard.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/employee/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>
            <li class="<?php echo (strpos($uri, 'employee/attendance.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/employee/attendance.php"><i class="fas fa-calendar-check"></i> Attendance</a>
            </li>
            <li class="<?php echo (strpos($uri, 'employee/leaves.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/employee/leaves.php"><i class="fas fa-plane-departure"></i> Leave Requests</a>
            </li>
            <li class="<?php echo (strpos($uri, 'employee/advances.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/employee/advances.php"><i class="fas fa-hand-holding-usd"></i> Salary Advances</a>
            </li>
            <li class="<?php echo (strpos($uri, 'employee/payroll.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/employee/payroll.php"><i class="fas fa-file-invoice-dollar"></i> Payslips</a>
            </li>

        <!-- ==================== LABOURER NAVIGATION ==================== -->
        <?php elseif ($role === 'Labourer'): ?>
            <li class="<?php echo (strpos($uri, 'labourer/dashboard.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/labourer/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>
            <li class="<?php echo (strpos($uri, 'labourer/attendance.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/labourer/attendance.php"><i class="fas fa-calendar-check"></i> Attendance</a>
            </li>
            <li class="<?php echo (strpos($uri, 'labourer/payments.php') !== false) ? 'active' : ''; ?>">
                <a href="/construction_payroll/labourer/payments.php"><i class="fas fa-file-invoice-dollar"></i> My Payments</a>
            </li>
        <?php endif; ?>
        
        <li class="border-top border-secondary mt-3 pt-2 <?php echo (strpos($uri, 'auth/profile.php') !== false) ? 'active' : ''; ?>">
            <a href="/construction_payroll/auth/profile.php"><i class="fas fa-user-cog"></i> Profile Settings</a>
        </li>
        <li>
            <a href="/construction_payroll/auth/logout.php" class="text-danger-emphasis"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
</nav>

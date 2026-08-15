CREATE DATABASE IF NOT EXISTS construction_payroll_db;
USE construction_payroll_db;

-- 1. Departments Table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    ot_multiplier DECIMAL(3, 2) DEFAULT 1.50,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Projects Table
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_name VARCHAR(150) NOT NULL,
    location VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    status ENUM('Active', 'Completed', 'Pending') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Users Table (Role-based authentication)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'HR Manager', 'Employee', 'Labourer') NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Employees Table (Permanent Monthly Employees)
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE, -- Links to credentials if they log in
    employee_id VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    NIC VARCHAR(20) NOT NULL UNIQUE,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    address TEXT NOT NULL,
    department_id INT NOT NULL,
    position VARCHAR(100) NOT NULL,
    join_date DATE NOT NULL,
    basic_salary DECIMAL(12, 2) NOT NULL,
    bank_account VARCHAR(50) NOT NULL,
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB;

-- 5. Labourers Table (Daily Wage Workers)
CREATE TABLE IF NOT EXISTS labourers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE, -- If daily labourers are granted dashboard access
    labour_id VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    NIC VARCHAR(20) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    job_type ENUM('Mason', 'Carpenter', 'Electrician', 'Helper') NOT NULL,
    daily_rate DECIMAL(10, 2) NOT NULL,
    assigned_project_id INT,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Employee Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    check_in TIME,
    check_out TIME,
    status ENUM('Present', 'Absent', 'Leave', 'Half Day') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_employee_date (employee_id, date),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Labour Attendance Table
CREATE TABLE IF NOT EXISTS labour_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    labour_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_labour_date (labour_id, date),
    FOREIGN KEY (labour_id) REFERENCES labourers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Leaves Table (Permanent Employees only)
CREATE TABLE IF NOT EXISTS leaves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type VARCHAR(50) NOT NULL, -- e.g., Casual, Sick, Annual
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    action_by INT, -- HR Manager or Admin user ID
    action_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (action_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. Overtime Table
CREATE TABLE IF NOT EXISTS overtime (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    hours DECIMAL(4, 2) NOT NULL,
    rate DECIMAL(10, 2) NOT NULL, -- rate per hour
    amount DECIMAL(10, 2) NOT NULL, -- auto calculated (hours * rate)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Allowances Table
CREATE TABLE IF NOT EXISTS allowances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    type ENUM('Transport Allowance', 'Food Allowance', 'Housing Allowance', 'Travel Allowance') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    month VARCHAR(7) NOT NULL, -- Format: YYYY-MM
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Deductions Table
CREATE TABLE IF NOT EXISTS deductions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    type ENUM('EPF', 'Loan', 'Advance Salary', 'Other') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    month VARCHAR(7) NOT NULL, -- Format: YYYY-MM
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Advance Payments Table
CREATE TABLE IF NOT EXISTS advances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    request_date DATE NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    action_by INT, -- HR Manager or Admin user ID
    action_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (action_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 13. Permanent Employee Payroll Table
CREATE TABLE IF NOT EXISTS payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    month VARCHAR(7) NOT NULL, -- Format: YYYY-MM
    basic_salary DECIMAL(12, 2) NOT NULL,
    overtime DECIMAL(10, 2) DEFAULT 0.00,
    allowance DECIMAL(10, 2) DEFAULT 0.00,
    deduction DECIMAL(10, 2) DEFAULT 0.00,
    bonus DECIMAL(10, 2) DEFAULT 0.00,
    epf DECIMAL(10, 2) DEFAULT 0.00,
    net_salary DECIMAL(12, 2) NOT NULL,
    status ENUM('Pending', 'Paid') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_employee_payroll_month (employee_id, month),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 14. Labour Payments Table
CREATE TABLE IF NOT EXISTS labour_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    labour_id INT NOT NULL,
    month VARCHAR(7) NOT NULL, -- Format: YYYY-MM
    working_days INT NOT NULL,
    daily_rate DECIMAL(10, 2) NOT NULL,
    overtime DECIMAL(10, 2) DEFAULT 0.00,
    total_payment DECIMAL(12, 2) NOT NULL,
    status ENUM('Pending', 'Paid') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_labour_payment_month (labour_id, month),
    FOREIGN KEY (labour_id) REFERENCES labourers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- SEED DATA
-- ==========================================

-- Default Users
INSERT INTO users (name, email, password, role, status) VALUES 
('System Admin', 'admin@gmail.com', '$2y$10$yMvYkf5kW2PRuTR7Htw5fe6pFEF8tNYZvt4OaPEmedaa0IquG0Rji', 'Admin', 'Active'),
('HR Manager', 'hr@gmail.com', '$2y$10$f3QKtEu2YlUqrNQL1a002e4hUOj5hgRwD.dFbdTY3UXDbGXJv3OkK', 'HR Manager', 'Active');

-- Departments
INSERT INTO departments (department_name, description, ot_multiplier) VALUES
('Engineering', 'Engineering designs, site management, and technical supervision', 1.50),
('Finance', 'Financial management, bookkeeping, and budget tracking', 1.20),
('Construction', 'On-site construction labor and operational execution', 2.00),
('Electrical', 'Electrical wiring, grid setups, and system installations', 1.75);

-- Projects
INSERT INTO projects (project_name, location, start_date, end_date, status) VALUES
('Site Alpha - City Center Plaza', 'Colombo 03', '2026-01-15', '2026-12-31', 'Active'),
('Site Beta - Coastal Resort', 'Galle Face', '2026-03-01', '2027-02-28', 'Active'),
('City Mall Renovation', 'Kandy Road, Colombo', '2025-06-10', '2026-05-30', 'Completed'),
('Metro Bridge Extension', 'Outer Circular Highway', '2026-08-01', NULL, 'Pending');

-- Let's create Employee User Account (John Doe - Employee)
INSERT INTO users (name, email, password, role, status) VALUES
('John Doe', 'john@gmail.com', '$2y$10$wO324o1NlR1uF0ZgP2FveO6qZ2M.010u65T7ZJp3hW3Y282y1W4re', 'Employee', 'Active'); -- password: admin123

-- Employee Details
INSERT INTO employees (user_id, employee_id, name, NIC, gender, date_of_birth, phone, email, address, department_id, position, join_date, basic_salary, bank_account, status) VALUES
(3, 'EMP001', 'John Doe', '199512345678', 'Male', '1995-05-12', '+94771234567', 'john@gmail.com', '123 Main Street, Colombo', 1, 'Site Engineer', '2026-02-01', 75000.00, '123-456789-001', 'Active');

-- Let's create Labourer User Account (Sunil Perera - Labourer)
INSERT INTO users (name, email, password, role, status) VALUES
('Sunil Perera', 'sunil@gmail.com', '$2y$10$wO324o1NlR1uF0ZgP2FveO6qZ2M.010u65T7ZJp3hW3Y282y1W4re', 'Labourer', 'Active'); -- password: admin123

-- Labourer Details
INSERT INTO labourers (user_id, labour_id, name, NIC, phone, job_type, daily_rate, assigned_project_id, status) VALUES
(4, 'LAB001', 'Sunil Perera', '198887654321', '+94777654321', 'Mason', 3000.00, 1, 'Active');

-- Add some sample attendance for employee
INSERT INTO attendance (employee_id, date, check_in, check_out, status) VALUES
(1, '2026-07-01', '08:00:00', '17:00:00', 'Present'),
(1, '2026-07-02', '08:15:00', '17:05:00', 'Present'),
(1, '2026-07-03', '08:05:00', '17:15:00', 'Present'),
(1, '2026-07-04', NULL, NULL, 'Leave'),
(1, '2026-07-05', '08:00:00', '12:30:00', 'Half Day'),
(1, '2026-07-06', '08:10:00', '17:00:00', 'Present');

-- Add some sample attendance for labourer
INSERT INTO labour_attendance (labour_id, date, status) VALUES
(1, '2026-07-01', 'Present'),
(1, '2026-07-02', 'Present'),
(1, '2026-07-03', 'Present'),
(1, '2026-07-04', 'Absent'),
(1, '2026-07-05', 'Present'),
(1, '2026-07-06', 'Present');

-- Add some sample allowance/deductions for employee for month 2026-07
INSERT INTO allowances (employee_id, type, amount, month) VALUES
(1, 'Transport Allowance', 5000.00, '2026-07'),
(1, 'Food Allowance', 3000.00, '2026-07');

INSERT INTO deductions (employee_id, type, amount, month) VALUES
(1, 'EPF', 6000.00, '2026-07'); -- 8% of 75000 is 6000

-- Add some sample leaves and advances
INSERT INTO leaves (employee_id, leave_type, start_date, end_date, reason, status) VALUES
(1, 'Casual', '2026-07-04', '2026-07-04', 'Family event', 'Approved');

INSERT INTO advances (employee_id, amount, request_date, status) VALUES
(1, 10000.00, '2026-07-03', 'Pending');

<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Employee.php';
require_once __DIR__ . '/../../models/Labourer.php';
require_once __DIR__ . '/../../models/Attendance.php';
require_once __DIR__ . '/../../models/Leave.php';
require_once __DIR__ . '/../../models/Payroll.php';
require_once __DIR__ . '/../../models/Advance.php';

class ChatbotController {
    /**
     * Processes a user message and returns a personalized chatbot response.
     */
    public static function processMessage($userId, $role, $message) {
        $message = strtolower(trim($message));
        if (empty($message)) {
            return "Please type a message, and I'll do my best to assist you.";
        }

        // 1. Fetch all active intents from database
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM chatbot_intents WHERE status = 'Active'");
        $stmt->execute();
        $intents = $stmt->fetchAll();

        // 2. Score intents based on keyword matches
        $bestIntent = null;
        $highestScore = 0;

        foreach ($intents as $intent) {
            $keywords = array_map('trim', explode(',', strtolower($intent['keywords'])));
            $score = 0;

            foreach ($keywords as $kw) {
                if (empty($kw)) continue;
                
                // Match keyword/phrase with word boundaries to avoid partial matching (e.g., 'hi' in 'this')
                $pattern = '/\b' . preg_quote($kw, '/') . '\b/i';
                if (preg_match($pattern, $message)) {
                    $score += 1;
                    
                    // Extra weight if the keyword is a multi-word phrase
                    if (strpos($kw, ' ') !== false) {
                        $score += 2;
                    }
                }
            }

            if ($score > $highestScore) {
                $highestScore = $score;
                $bestIntent = $intent;
            }
        }

        // Fallback response if no keywords matched
        if ($highestScore === 0 || !$bestIntent) {
            return "I'm sorry, I couldn't quite understand that. You can ask me questions like 'What is my salary?', 'Show my attendance', 'Check my leave balance', or 'Outstanding advance salary'.";
        }

        // 3. Resolve dynamic responses if the matched intent is a query
        $intentName = $bestIntent['intent_name'];
        
        switch ($intentName) {
            case 'attendance_query':
                return self::resolveAttendance($userId, $role);
            case 'leave_query':
                return self::resolveLeaves($userId, $role);
            case 'payroll_query':
                return self::resolvePayroll($userId, $role);
            case 'advance_query':
                return self::resolveAdvances($userId, $role);
            case 'payslip_query':
                return self::resolvePayslips($userId, $role);
            default:
                // Predefined static response
                return $bestIntent['response_text'];
        }
    }

    /**
     * Resolve attendance status details for Employee or Labourer
     */
    private static function resolveAttendance($userId, $role) {
        $month = date('Y-m');
        $monthName = date('F Y');
        
        if ($role === 'Employee') {
            $emp = Employee::getByUserId($userId);
            if (!$emp) return "I couldn't locate your employee profile to fetch attendance.";
            
            $att_summary = Attendance::getEmployeeAttendanceSummary($emp['id'], $month);
            $workingDays = $att_summary['Present'];
            
            // Query late arrivals count
            $db = Database::connect();
            $stmt = $db->prepare("SELECT COUNT(*) as late_count, SUM(late_fine) as total_fines FROM attendance WHERE employee_id = :emp_id AND date LIKE :month AND is_late = 1");
            $stmt->execute([':emp_id' => $emp['id'], ':month' => "$month%"]);
            $lateData = $stmt->fetch();
            $lateCount = $lateData['late_count'] ?? 0;
            $totalFines = $lateData['total_fines'] ?? 0.00;

            $resp = "Here are your attendance stats for **{$monthName}**:\n";
            $resp .= "• **Days Present**: {$workingDays} days\n";
            $resp .= "• **Late Arrivals**: {$lateCount} times\n";
            if ($lateCount > 0) {
                $resp .= "• **Accumulated Late Fines**: Rs. " . number_format($totalFines, 2) . "\n";
            }
            return $resp;
            
        } elseif ($role === 'Labourer') {
            $lab = Labourer::getByUserId($userId);
            if (!$lab) return "I couldn't locate your labourer profile to fetch attendance.";
            
            $workingDays = Attendance::getLabourWorkingDays($lab['id'], $month);
            
            // Query late stats
            $db = Database::connect();
            $stmt = $db->prepare("SELECT COUNT(*) as late_count, SUM(late_fine) as total_fines FROM labour_attendance WHERE labour_id = :lab_id AND date LIKE :month AND is_late = 1");
            $stmt->execute([':lab_id' => $lab['id'], ':month' => "$month%"]);
            $lateData = $stmt->fetch();
            $lateCount = $lateData['late_count'] ?? 0;
            $totalFines = $lateData['total_fines'] ?? 0.00;

            $resp = "Here are your attendance stats for **{$monthName}**:\n";
            $resp .= "• **Days Worked**: {$workingDays} days\n";
            $resp .= "• **Late Arrivals**: {$lateCount} times\n";
            if ($lateCount > 0) {
                $resp .= "• **Wage Deductions for Lateness**: Rs. " . number_format($totalFines, 2) . " (calculated proportionally based on hourly rates)\n";
            }
            return $resp;
        }
        
        return "Role unrecognized for attendance lookup.";
    }

    /**
     * Resolve leave balances and status details (Employees only)
     */
    private static function resolveLeaves($userId, $role) {
        if ($role !== 'Employee') {
            return "Leaves and formal leave balances are only applicable to monthly permanent employees. Daily wage labourers are paid directly based on working attendance sheets.";
        }

        $emp = Employee::getByUserId($userId);
        if (!$emp) return "I couldn't locate your employee profile to fetch leave logs.";

        // Fetch leave balance (basic system offers e.g. 14 days annual base)
        $db = Database::connect();
        
        // Count approved leaves
        $stmt = $db->prepare("SELECT SUM(DATEDIFF(end_date, start_date) + 1) as approved_days FROM leaves WHERE employee_id = :emp_id AND status = 'Approved'");
        $stmt->execute([':emp_id' => $emp['id']]);
        $approvedDays = $stmt->fetch()['approved_days'] ?? 0;
        
        $totalEntitlement = 14; // Default annual entitlement
        $availableBalance = max(0, $totalEntitlement - $approvedDays);

        // Fetch pending requests
        $stmt = $db->prepare("SELECT COUNT(*) as pending_count FROM leaves WHERE employee_id = :emp_id AND status = 'Pending'");
        $stmt->execute([':emp_id' => $emp['id']]);
        $pendingCount = $stmt->fetch()['pending_count'] ?? 0;

        $resp = "Your current leave summary:\n";
        $resp .= "• **Annual Entitlement**: {$totalEntitlement} days\n";
        $resp .= "• **Approved Leaves taken**: {$approvedDays} days\n";
        $resp .= "• **Available Leave Balance**: **{$availableBalance} days**\n";
        if ($pendingCount > 0) {
            $resp .= "• **Pending Leave Requests**: You have **{$pendingCount}** request(s) awaiting approval.\n";
        }
        return $resp;
    }

    /**
     * Resolve payroll, salary, and wage details
     */
    private static function resolvePayroll($userId, $role) {
        if ($role === 'Employee') {
            $emp = Employee::getByUserId($userId);
            if (!$emp) return "I couldn't locate your profile to check salary details.";

            // Get last processed payroll
            $db = Database::connect();
            $stmt = $db->prepare("SELECT * FROM payroll WHERE employee_id = :emp_id ORDER BY month DESC LIMIT 1");
            $stmt->execute([':emp_id' => $emp['id']]);
            $payroll = $stmt->fetch();

            $resp = "Your salary setup details:\n";
            $resp .= "• **Basic Monthly Salary**: Rs. " . number_format($emp['basic_salary'], 2) . "\n";
            
            if ($payroll) {
                $resp .= "\n**Last Processed Pay Slip ({$payroll['month']})**:\n";
                $resp .= "• Basic Pay: Rs. " . number_format($payroll['basic_salary'], 2) . "\n";
                $resp .= "• Overtime Earnings: Rs. " . number_format($payroll['overtime'], 2) . "\n";
                $resp .= "• Allowances/Bonuses: Rs. " . number_format($payroll['allowance'] + $payroll['bonus'], 2) . "\n";
                $resp .= "• Late Fine Deductions: Rs. " . number_format($payroll['late_fine'], 2) . "\n";
                $resp .= "• EPF & Other Deductions: Rs. " . number_format($payroll['deduction'], 2) . "\n";
                $resp .= "• **Net Salary Paid**: **Rs. " . number_format($payroll['net_salary'], 2) . "**\n";
            } else {
                $resp .= "\nNo processed monthly payslip records found yet.";
            }
            return $resp;
            
        } elseif ($role === 'Labourer') {
            $lab = Labourer::getByUserId($userId);
            if (!$lab) return "I couldn't locate your profile to check wage rates.";

            // Fetch last payment
            $db = Database::connect();
            $stmt = $db->prepare("SELECT * FROM labour_payments WHERE labour_id = :lab_id ORDER BY month DESC LIMIT 1");
            $stmt->execute([':lab_id' => $lab['id']]);
            $payment = $stmt->fetch();

            $resp = "Your wage rate setup details:\n";
            $resp .= "• **Daily Wage Rate**: Rs. " . number_format($lab['daily_rate'], 2) . "\n";
            $resp .= "• **Assigned Project**: " . ($lab['project_name'] ? $lab['project_name'] : 'Unassigned') . "\n";
            
            if ($payment) {
                $resp .= "\n**Last Processed Wage Statement ({$payment['month']})**:\n";
                $resp .= "• Working Days: {$payment['working_days']} Days\n";
                $resp .= "• Overtime Wages: Rs. " . number_format($payment['overtime'], 2) . "\n";
                $resp .= "• Late Fines Deducted: Rs. " . number_format($payment['late_fine'], 2) . "\n";
                $resp .= "• **Total Amount Paid**: **Rs. " . number_format($payment['total_payment'], 2) . "**\n";
            } else {
                $resp .= "\nNo processed monthly wage records found yet.";
            }
            return $resp;
        }

        return "Unrecognized user role for salary check.";
    }

    /**
     * Resolve advance requests and outstanding advance balances
     */
    private static function resolveAdvances($userId, $role) {
        $db = Database::connect();
        
        if ($role === 'Employee') {
            $emp = Employee::getByUserId($userId);
            if (!$emp) return "I couldn't check your advance salary details.";

            // Check outstanding balance & latest status
            $stmt = $db->prepare("SELECT * FROM advances WHERE employee_id = :emp_id ORDER BY id DESC LIMIT 1");
            $stmt->execute([':emp_id' => $emp['id']]);
            $lastAdvance = $stmt->fetch();

            // Total outstanding approved but unpaid/unrecovered advances
            $stmt = $db->prepare("SELECT SUM(amount) as total_advances FROM advances WHERE employee_id = :emp_id AND status = 'Approved'");
            $stmt->execute([':emp_id' => $emp['id']]);
            $outstanding = $stmt->fetch()['total_advances'] ?? 0.00;

            $resp = "Your Salary Advance details:\n";
            if ($lastAdvance) {
                $resp .= "• **Last Request**: Rs. " . number_format($lastAdvance['amount'], 2) . " on " . FormatHelper::date($lastAdvance['request_date']) . "\n";
                $resp .= "• **Last Request Status**: **{$lastAdvance['status']}**\n";
                $resp .= "• **Total Approved (Unrecovered)**: Rs. " . number_format($outstanding, 2) . "\n";
            } else {
                $resp .= "No salary advance request history found.";
            }
            return $resp;
            
        } elseif ($role === 'Labourer') {
            return "Formal advance salary requests through the online form are only applicable to permanent monthly staff. Please contact your site supervisor directly for cash advancements.";
        }

        return "Unrecognized user role for advance checks.";
    }

    /**
     * Fetch payslip download and view links
     */
    private static function resolvePayslips($userId, $role) {
        $db = Database::connect();

        if ($role === 'Employee') {
            $emp = Employee::getByUserId($userId);
            if (!$emp) return "I couldn't locate your profile for payslip lookup.";

            $stmt = $db->prepare("SELECT id, month FROM payroll WHERE employee_id = :emp_id ORDER BY month DESC LIMIT 1");
            $stmt->execute([':emp_id' => $emp['id']]);
            $latest = $stmt->fetch();

            if ($latest) {
                $link = "/construction_payroll/controllers/download_payslip.php?id=" . $latest['id'];
                return "Your latest payslip for **" . FormatHelper::month($latest['month']) . "** is ready. Click below to download your PDF payslip: <a href='{$link}' class='btn btn-sm btn-danger mt-1'><i class='fas fa-file-pdf me-1'></i>Download PDF Payslip</a>";
            }
            return "No payslips have been processed for your account yet.";
            
        } elseif ($role === 'Labourer') {
            $lab = Labourer::getByUserId($userId);
            if (!$lab) return "I couldn't locate your profile for wage statement checks.";

            $stmt = $db->prepare("SELECT month FROM labour_payments WHERE labour_id = :lab_id ORDER BY month DESC LIMIT 1");
            $stmt->execute([':lab_id' => $lab['id']]);
            $latest = $stmt->fetch();

            if ($latest) {
                return "Your latest wage payments for **" . FormatHelper::month($latest['month']) . "** have been processed. Please view details in your **My Payments** portal logs.";
            }
            return "No wage payment logs found for your account yet.";
        }

        return "Unrecognized role for payslip link lookup.";
    }
}
?>

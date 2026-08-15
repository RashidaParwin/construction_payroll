<?php
class FormatHelper {
    /**
     * Format decimal to currency display (LKR/Rs.)
     */
    public static function currency($amount) {
        return "Rs. " . number_format($amount, 2);
    }

    /**
     * Format date to standard display (e.g. Jul 07, 2026)
     */
    public static function date($date) {
        if (empty($date)) return "N/A";
        return date("d M Y", strtotime($date));
    }

    /**
     * Format month string YYYY-MM to word display (e.g. July 2026)
     */
    public static function month($monthStr) {
        if (empty($monthStr)) return "N/A";
        return date("F Y", strtotime($monthStr . "-01"));
    }

    /**
     * Format time (e.g. 08:00:00 -> 08:00 AM)
     */
    public static function time($time) {
        if (empty($time)) return "N/A";
        return date("h:i A", strtotime($time));
    }
    
    /**
     * Escape HTML content for safe rendering
     */
    public static function escape($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
}
?>

<?php
session_start();

// Application Configuration
define('APP_NAME', 'Automobile CRM');
define('APP_URL', 'http://localhost/AutoMobile/');
define('TIMEZONE', 'Asia/Kolkata');

date_default_timezone_set(TIMEZONE);

// Include database configuration
require_once __DIR__ . '/database.php';

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . 'login.php');
        exit;
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        header('Location: ' . APP_URL . 'dashboard.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
}

function logActivity($action, $entityType = null, $entityId = null, $description = null) {
    $userId = $_SESSION['user_id'] ?? null;
    executeQuery(
        "INSERT INTO activity_log (user_id, action, entity_type, entity_id, description) VALUES (?, ?, ?, ?, ?)",
        [$userId, $action, $entityType, $entityId, $description]
    );
}

function generateCode($prefix, $table, $codeColumn) {
    $year = date('Y');
    $month = date('m');
    $prefixWithDate = $prefix . $year . $month;
    
    $result = fetchOne(
        "SELECT $codeColumn FROM $table WHERE $codeColumn LIKE ? ORDER BY id DESC LIMIT 1",
        [$prefixWithDate . '%']
    );
    
    if ($result) {
        $lastNum = intval(substr($result[$codeColumn], -4));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefixWithDate . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

function formatDate($date) {
    if (empty($date) || $date == '0000-00-00') return '-';
    return date('d M Y', strtotime($date));
}

function formatDateTime($datetime) {
    if (empty($datetime)) return '-';
    return date('d M Y h:i A', strtotime($datetime));
}

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}


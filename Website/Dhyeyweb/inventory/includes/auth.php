<?php
/**
 * Authentication Functions
 * Core Inventory Management System
 */

session_start();

require_once __DIR__ . '/../config/database.php';

/**
 * Authenticate user with username/email and password
 * @param string $username
 * @param string $password
 * @return array|false User data or false on failure
 */
function authenticateUser($username, $password) {
    $sql = "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1";
    $user = dbFetchOne($sql, [$username, $username]);
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    
    return false;
}

/**
 * Login user and create session
 * @param array $user
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Get current logged in user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged in user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Logout user and destroy session
 */
function logoutUser() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: /inventory/index.php');
        exit;
    }
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hash password securely
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Update user password
 * @param int $userId
 * @param string $newPassword
 * @return bool
 */
function updateUserPassword($userId, $newPassword) {
    $hashedPassword = hashPassword($newPassword);
    $sql = "UPDATE users SET password = ? WHERE id = ?";
    return dbExecute($sql, [$hashedPassword, $userId]) > 0;
}

/**
 * Update user profile
 * @param int $userId
 * @param array $data
 * @return bool
 */
function updateUserProfile($userId, $data) {
    $sql = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
    $result = dbExecute($sql, [$data['full_name'], $data['email'], $userId]);
    
    if ($result) {
        $_SESSION['full_name'] = $data['full_name'];
    }
    
    return $result > 0;
}

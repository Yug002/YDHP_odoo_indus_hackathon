<?php

// Enable CORS and define Content-Type
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle Preflight Request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Require vendor autoloader if it exists (Composer). 
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    // Basic fallback autoloader for our own classes if composer hasn't been run yet
    // NOT recommended for production/JWT, but good for bootstrapping.
    spl_autoload_register(function ($class_name) {
        $dirs = ['config/', 'utils/', 'models/', 'controllers/', 'middleware/'];
        foreach ($dirs as $dir) {
            $file = __DIR__ . '/' . $dir . $class_name . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    });
}

// Default JWT secret
if (!defined('JWT_SECRET')) {
    define('JWT_SECRET', 'coreinventory_super_secret_key_2026!');
}

// Call the router
require_once __DIR__ . '/routes/api.php';
?>

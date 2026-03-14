<?php
/**
 * Logout Handler
 * Core Inventory Management System
 */

require_once __DIR__ . '/includes/auth.php';

logoutUser();

header('Location: index.php');
exit;

<?php
// Database configuration settings
define('DB_HOST', 'localhost');     // Database host
define('DB_NAME', 'purchasing'); // Database name
define('DB_USER', 'root');          // Database username
define('DB_PASS', '');              // Database password

// Application settings
define('SITE_NAME', 'Purchasing Management System');
define('SITE_URL', 'http://localhost/purchase_system/'); // Change this to your actual URL
define('ADMIN_EMAIL', 'admin@company.com');

// Error reporting settings (set to 0 in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Session settings
session_start();

// Define user roles
define('ROLE_ADMIN', 'Administrator');
define('ROLE_MANAGER', 'Manager');
define('ROLE_BUYER', 'Buyer');
define('ROLE_RECEIVER', 'Receiver');
define('ROLE_ACCOUNTANT', 'Accountant');

// Define order status constants
define('ORDER_PENDING', 'Pending');
define('ORDER_APPROVED', 'Approved');
define('ORDER_DELIVERED', 'Delivered');
define('ORDER_COMPLETED', 'Completed');
define('ORDER_CANCELLED', 'Cancelled');

// Define payment status constants
define('PAYMENT_UNPAID', 'Unpaid');
define('PAYMENT_PARTIAL', 'Partial');
define('PAYMENT_PAID', 'Paid');

// Set timezone
date_default_timezone_set('UTC');
?>
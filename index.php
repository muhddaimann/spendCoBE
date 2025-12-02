<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set a default timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Include the router
require_once __DIR__ . '/routes/api.php';

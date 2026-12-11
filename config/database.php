<?php
// config/database.php

$host = 'localhost';
$dbname = 'family_store';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Set MySQL timezone to Myanmar (UTC+6:30)
    $conn->exec("SET time_zone = '+06:30'");
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set PHP timezone to Myanmar
date_default_timezone_set('Asia/Yangon');

// Base URL
define('BASE_URL', '/family-store/');
?>
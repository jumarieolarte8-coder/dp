<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$hostHeader = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];

if ($hostHeader === 'localhost' || $hostHeader === '127.0.0.1' || str_ends_with($hostHeader, '.test')) {
    $host     = 'localhost';
    $username = 'root';
    $password = '';
    $database = 'users'; 
} else {
    $host     = 'sql103.infinityfree.com';
    $username = 'if0_42521811';
    $password = 'pogiakomm123';
    $database = 'if0_42521811_users';
}

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
    // LOCAL CONFIGURATION
    $host     = 'localhost';
    $username = 'root';
    $password = '';
    $database = 'dp'; 
} else {
    $host     = 'sql103.infinityfree.com';
    $username = 'if0_42521811';
    $password = 'pogiakomm123'; // Fixed closing quote!
    $database = 'if0_42521811_users';
}

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
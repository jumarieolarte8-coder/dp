<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);



$host     = 'sql103.infinityfree.com'; // Paste your MySQL Host here
$username = 'if0_42521811';            // Your Account Username
$password = 'pogiakomm123';   // Password from Account Details
$database = 'if0_42521811_users';      // Full Database Name
$port     = 3306;

$conn = mysqli_connect($host, $username, $password, $database, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
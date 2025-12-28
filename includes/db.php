<?php
// includes/db.php

// Database Configuration
$host = "localhost";
$user = "root";
$password = "";
$dbname = "MLG_HRS_final1"; // Matches the new schema provided

// Create Connection
$conn = new mysqli($host, $user, $password, $dbname);

// Check Connection
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// Set Charset to UTF-8 (Handles special characters/emojis correctly)
$conn->set_charset("utf8mb4");
?>
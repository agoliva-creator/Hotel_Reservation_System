<?php
// includes/check_admin_auth.php

// 1. Check if a session is NOT already started before starting one
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in AND is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // If not, redirect to login
    // Note: We need to adjust the path because this file is included from 'admin/'
    header("Location: ../auth/login.php");
    exit();
}
?>
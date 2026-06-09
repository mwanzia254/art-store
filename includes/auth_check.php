<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Prevent inactive users
if (isset($_SESSION['status']) && $_SESSION['status'] === 'inactive') {
    session_destroy();
    header("Location: ../index.php");
    exit();
}

// Optional safety defaults
if(!isset($_SESSION['role'])){
    $_SESSION['role'] = '';
}

if(!isset($_SESSION['name'])){
    $_SESSION['name'] = 'User';
}
?>
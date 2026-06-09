<?php
session_start();

// Check if logged in AND role is manager
if(!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'manager'){
    header("Location: ../index.php"); // go to login
    exit();
}
?>
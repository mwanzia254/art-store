<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

// Check login
if(!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])){
    header("Location: ../index.php");
    exit();
}

// OPTIONAL: Prevent undefined errors
if(!isset($_SESSION['role'])){
    $_SESSION['role'] = '';
}

if(!isset($_SESSION['name'])){
    $_SESSION['name'] = 'User';
}
?>
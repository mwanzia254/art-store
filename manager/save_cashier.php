<?php
require_once "../config/database.php";
require_once "../includes/manager_auth.php";

// Only manager
if($_SESSION['role'] != 'manager'){
    header("Location: ../index.php");
    exit();
}

// Get POST data
$cashier_id = $_POST['cashier_id'] ?? '';
$full_name  = trim($_POST['full_name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$phone      = trim($_POST['phone'] ?? '');

// Validation
if(empty($full_name) || empty($email) || empty($phone)){
    die("All fields are required.");
}

/* =========================
   UPDATE CASHIER
========================= */
if(!empty($cashier_id)){
    $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE id=? AND role='cashier'");
    $stmt->bind_param("sssi", $full_name, $email, $phone, $cashier_id);

    if($stmt->execute()){
        header("Location: cashier.php?success=updated");
        exit();
    } else {
        die("Update failed: " . $stmt->error);
    }
}

/* =========================
   ADD NEW CASHIER
========================= */
else {
    // Check duplicate email
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if($check->num_rows > 0){
        die("Email already exists.");
    }

    // Default password
    $default_password = "123456";
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    $role = "cashier";

    $stmt = $conn->prepare("INSERT INTO users (full_name,email,phone,password,role) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssss", $full_name, $email, $phone, $hashed_password, $role);

    if($stmt->execute()){
        header("Location: cashier.php?success=added");
        exit();
    } else {
        die("Insert failed: " . $stmt->error);
    }
}
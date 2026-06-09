<?php
require_once "config/database.php";

$message = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // ✅ Password validation (8+ strong password)
    if (strlen($password) < 8) {
        $message = "Password must be at least 8 characters!";
    } 
    elseif (!preg_match("/[A-Z]/", $password)) {
        $message = "Include at least one uppercase letter!";
    } 
    elseif (!preg_match("/[a-z]/", $password)) {
        $message = "Include at least one lowercase letter!";
    } 
    elseif (!preg_match("/[0-9]/", $password)) {
        $message = "Include at least one number!";
    } 
    elseif ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } 
    else {

        // 🔐 Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Email already registered!";
        } else {

            // ✅ Insert new admin
            $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,?,?)");

            $role = "admin";
            $status = "active";

            $stmt->bind_param("sssss", $name, $email, $hashed_password, $role, $status);

            if ($stmt->execute()) {
                $message = "✅ New Admin Registered Successfully!";
            } else {
                $message = "❌ Error registering admin.";
            }
        }
    }
}
?>
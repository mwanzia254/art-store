<?php
session_start();
require_once "../config/database.php";

if (isset($_POST['login'])) {

    $email = $_POST['email'];
    $password = $_POST['password'];

    // Use prepared statement (SECURITY FIX)
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            // ✅ SET ALL REQUIRED SESSIONS
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name']; // IMPORTANT
            $_SESSION['role'] = $user['role'];

            // ✅ ROLE-BASED REDIRECT
            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($user['role'] === 'cashier') {
                header("Location: ../cashier/pos.php");
            } else {
                header("Location: ../index.php");
            }

            exit();

        } else {
            echo "Invalid Password!";
        }

    } else {
        echo "User not found!";
    }
}
?>
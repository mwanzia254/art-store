<?php
session_start();
require_once "config/database.php";

$error = "";

if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $user = $result->fetch_assoc();

        // 🔒 Check if account is inactive BEFORE password verification
        if ($user['status'] == 'inactive') {
            $error = "Your account is inactive! Contact Admin.";
        } 
        else {

            if (password_verify($password, $user['password'])) {

                // Store session values
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['full_name'];
                $_SESSION['status'] = $user['status'];

                // 🔥 Role-based redirection
                if ($user['role'] == "admin") {
                    header("Location: admin/dashboard.php");
                } 
                elseif ($user['role'] == "manager") {
                    header("Location: manager/dashboard.php");
                } 
                else {
                    header("Location: cashier/pos.php");
                }

                exit();
            } 
            else {
                $error = "Invalid password!";
            }
        }

    } else {
        $error = "User not found!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Arts Supply Store System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Poppins', sans-serif;
        }

        body{
            height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            overflow:hidden;
        }

        /* Animated background circles */
        body::before, body::after{
            content:'';
            position:absolute;
            border-radius:50%;
            background:rgba(255,255,255,0.1);
            animation: float 8s infinite ease-in-out;
        }

        body::before{
            width:300px;
            height:300px;
            top:-50px;
            left:-50px;
        }

        body::after{
            width:400px;
            height:400px;
            bottom:-100px;
            right:-100px;
            animation-delay:2s;
        }

        @keyframes float{
            0%,100%{ transform:translateY(0); }
            50%{ transform:translateY(20px); }
        }

        .container{
            position:relative;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(15px);
            padding:40px;
            width:350px;
            border-radius:20px;
            box-shadow:0 20px 40px rgba(0,0,0,0.3);
            animation: fadeIn 1.5s ease;
        }

        @keyframes fadeIn{
            from{ opacity:0; transform:translateY(-20px); }
            to{ opacity:1; transform:translateY(0); }
        }

        h2{
            text-align:center;
            color:#fff;
            margin-bottom:20px;
        }

        .input-group{
            margin-bottom:20px;
        }

        .input-group input{
            width:100%;
            padding:12px;
            border:none;
            border-radius:8px;
            outline:none;
        }

        .btn{
            width:100%;
            padding:12px;
            border:none;
            border-radius:8px;
            background:#fff;
            font-weight:600;
            cursor:pointer;
            transition:0.3s;
        }

        .btn:hover{
            background:#000;
            color:#fff;
            transform:scale(1.05);
        }

        .error{
            color:#ffdddd;
            background:#ff4d4d;
            padding:8px;
            border-radius:5px;
            margin-bottom:10px;
            text-align:center;
            font-size:14px;
        }

        .footer{
            margin-top:15px;
            text-align:center;
            color:#fff;
            font-size:12px;
        }

        .brand{
            position:absolute;
            top:30px;
            font-size:24px;
            color:#fff;
            font-weight:600;
            letter-spacing:1px;
        }
    </style>
</head>
<body>

<div class="brand">🎨 Arts Store</div>

<div class="container">
    <h2>Login</h2>

    <?php if($error != ""): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="input-group">
            <input type="email" name="email" placeholder="Enter Email" required>
        </div>

        <div class="input-group">
            <input type="password" name="password" placeholder="Enter Password" required>
        </div>

        <button type="submit" name="login" class="btn">Login</button>
    </form>

    <div class="footer">
        © <?= date("Y"); ?> Arts Supply Store System
    </div>
</div>

</body>
</html>

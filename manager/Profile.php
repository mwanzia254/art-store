<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

/* =========================
   FETCH USER DATA
========================= */
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT full_name, email, phone, role FROM users WHERE id = ?");
if (!$stmt) die("Prepare failed: " . $conn->error);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found. Please login again.");
}

$user = $result->fetch_assoc();

/* =========================
   UPDATE PROFILE
========================= */
$error = '';
if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (empty($full_name) || empty($email)) {
        $error = "Name and Email are required.";
    } else {
        // Check if email is used by another user
        $stmtCheck = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $stmtCheck->bind_param("si", $email, $user_id);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();

        if ($resCheck->num_rows > 0) {
            $error = "Email already in use by another account.";
        } elseif (!empty($password) && strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } else {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmtUpdate = $conn->prepare(
                    "UPDATE users SET full_name=?, email=?, phone=?, password=? WHERE id=?"
                );
                $stmtUpdate->bind_param("ssssi", $full_name, $email, $phone, $hashed_password, $user_id);
            } else {
                $stmtUpdate = $conn->prepare(
                    "UPDATE users SET full_name=?, email=?, phone=? WHERE id=?"
                );
                $stmtUpdate->bind_param("sssi", $full_name, $email, $phone, $user_id);
            }

            if ($stmtUpdate->execute()) {
                $_SESSION['full_name'] = $full_name;
                header("Location: profile.php?success=1");
                exit();
            } else {
                $error = "Update failed: " . $stmtUpdate->error;
            }
        }
    }
}

include "../includes/sidebar_manager.php";
?>

<div class="main-content">
    <h1>My Profile</h1>

    <?php if(isset($_GET['success'])): ?>
        <div class="success">Profile updated successfully!</div>
    <?php endif; ?>

    <?php if(!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="role-badge">
        Role: <?= strtoupper($user['role']) ?>
    </div>

    <div class="card-form">
        <form method="POST" class="form-box" autocomplete="off">
            <!-- Full Name -->
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name"
                   value="<?= htmlspecialchars($user['full_name']) ?>"
                   placeholder="Full Name" required>

            <!-- Email -->
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($user['email']) ?>"
                   placeholder="Email" required>

            <!-- Phone -->
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone"
                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                   placeholder="Phone">

            <!-- Password -->
            <label for="password">New Password</label>
            <input type="password" id="password" name="password"
                   placeholder="Leave blank to keep current password (min 8 chars)">

            <!-- Submit Button -->
            <button type="submit" class="btn-primary">Update Profile</button>
        </form>
    </div>
</div>

<style>
/* ===== MAIN CONTENT ===== */
.main-content{
    padding:20px;
    margin-left:250px;
    min-height:100vh;
    background:#f4f6f9;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

h1{
    color:#1e3a8a;
    margin-bottom:20px;
}

/* ===== CARD FORM ===== */
.card-form{
    background:white;
    padding:25px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
    max-width:450px;
}

/* ===== FORM BOX ===== */
.form-box{
    display:flex;
    flex-direction:column;
    gap:12px;
}

.form-box input{
    width:100%;
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
    font-size:15px;
    transition:border-color 0.3s;
}

.form-box input:focus{
    border-color:#2563eb;
    outline:none;
    box-shadow:0 0 5px rgba(37,99,235,0.3);
}

button.btn-primary{
    padding:12px;
    background:#2563eb;
    color:white;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:16px;
    transition:background 0.3s;
}

button.btn-primary:hover{
    background:#1d4ed8;
}

/* ===== SUCCESS / ERROR MESSAGES ===== */
.success{
    background:#d1fae5;
    padding:10px;
    border-radius:5px;
    margin-bottom:15px;
    color:#065f46;
    border:1px solid #10b981;
}

.error{
    background:#fee2e2;
    padding:10px;
    border-radius:5px;
    margin-bottom:15px;
    color:#991b1b;
    border:1px solid #ef4444;
}

/* ===== ROLE BADGE ===== */
.role-badge{
    background:#e5e7eb;
    padding:5px 12px;
    border-radius:20px;
    display:inline-block;
    margin-bottom:15px;
    font-weight:600;
    color:#1e40af;
}

/* ===== RESPONSIVE ===== */
@media(max-width:600px){
    .main-content{
        margin-left:0;
        padding:15px;
    }
    .card-form{
        padding:20px;
    }
}
</style>
<?php
session_start();
require_once "../config/database.php";

// Make sure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, full_name, email, phone, role FROM users WHERE id=?");
if (!$stmt) die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) die("User not found. Please login again.");

// Handle profile update
$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']); // optional

    if (empty($full_name) || empty($email) || empty($phone)) {
        $message = "Full Name, Email, and Phone are required.";
    } else {
        if (!empty($password) && strlen($password) < 8) {
            $message = "Password must be at least 8 characters.";
        } else {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET full_name=?, email=?, phone=?, `password`=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssi", $full_name, $email, $phone, $hashed_password, $user_id);
            } else {
                $sql = "UPDATE users SET full_name=?, email=?, phone=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $full_name, $email, $phone, $user_id);
            }

            if ($stmt->execute()) {
                $message = "Profile updated successfully.";
                $_SESSION['name'] = $full_name; // update session name
                $user['full_name'] = $full_name;
                $user['email'] = $email;
                $user['phone'] = $phone;
            } else {
                $message = "Failed to update profile: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Include sidebar based on role
switch ($user['role']) {
    case 'admin':
        include "../includes/sidebar.php";
        break;
    case 'manager':
        include "../includes/sidebar_manager.php";
        break;
    case 'cashier':
        include "../includes/sidebar_cashier.php";
        break;
    default:
        echo "Invalid role.";
        exit();
}
?>

<div class="main-content">
    <h1>Profile</h1>
    <p>Welcome, <strong><?= htmlspecialchars($user['full_name']); ?></strong></p>

    <?php if(!empty($message)): ?>
        <div class="alert"><?= htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="card-form">
        <form method="POST" class="filter-form">
            <input type="text" name="full_name" placeholder="Full Name" value="<?= htmlspecialchars($user['full_name']); ?>" required>
            <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($user['email']); ?>" required>
            <input type="text" name="phone" placeholder="Phone" value="<?= htmlspecialchars($user['phone']); ?>" required>
            <input type="password" name="password" placeholder="New Password (leave blank to keep current, min 8 chars)">
            <button type="submit" class="btn-primary">Update Profile</button>
        </form>
    </div>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.main-content{padding:20px; margin-left:250px;}
.alert{
    padding:12px;
    background:#d1fae5;
    color:#065f46;
    border-radius:6px;
    margin-bottom:15px;
}
.card-form{
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
    margin-top:20px;
}
.filter-form{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.filter-form input{
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
    flex:1;
    min-width:200px;
}
.filter-form button,
.filter-form .btn-primary{
    padding:10px 15px;
    background:#2563eb;
    color:white;
    border:none;
    border-radius:6px;
    cursor:pointer;
    transition:0.3s;
}
.filter-form button:hover,
.filter-form .btn-primary:hover{
    background:#1d4ed8;
}
</style>
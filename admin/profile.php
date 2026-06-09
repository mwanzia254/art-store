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

if (!$user) {
    die("User not found. Please login again.");
}

// Handle profile update
$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']); // optional

    // Validate required fields
    if (empty($full_name) || empty($email) || empty($phone)) {
        $message = "Full Name, Email, and Phone are required.";
    } else {
        // Check password length if provided
        if (!empty($password) && strlen($password) < 8) {
            $message = "Password must be at least 8 characters.";
        } else {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET full_name=?, email=?, phone=?, `password`=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                if (!$stmt) die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
                $stmt->bind_param("ssssi", $full_name, $email, $phone, $hashed_password, $user_id);
            } else {
                $sql = "UPDATE users SET full_name=?, email=?, phone=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                if (!$stmt) die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
                $stmt->bind_param("sssi", $full_name, $email, $phone, $user_id);
            }

            if ($stmt->execute()) {
                $message = "Profile updated successfully.";
                $_SESSION['name'] = $full_name; // update session name
                // Refresh user data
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
        <p style="color:green; font-weight:bold;"><?= htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST" class="profile-form">
        <label>Full Name</label>
        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']); ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']); ?>" required>

        <label>New Password (leave blank to keep current, min 8 chars)</label>
        <input type="password" name="password" placeholder="Enter new password">

        <button type="submit" class="btn-primary">Update Profile</button>
    </form>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.main-content{padding:20px; margin-left:250px;}
.profile-form{max-width:400px; margin-top:20px; display:flex; flex-direction:column; gap:15px;}
.profile-form label{font-weight:600;}
.profile-form input{padding:10px; border:1px solid #ccc; border-radius:6px; width:100%;}
.btn-primary{padding:10px 15px; background:#2563eb; color:white; border:none; border-radius:6px; cursor:pointer;}
.btn-primary:hover{background:#1d4ed8;}
</style>
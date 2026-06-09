<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$id = intval($_GET['id']);
$user = $conn->query("SELECT * FROM users WHERE id=$id")->fetch_assoc();

if (!$user) {
    die("User not found!");
}

include "../includes/sidebar.php";
?>

<div class="main-content">
<h2>Edit User</h2>

<div class="card-form">
<form method="POST" action="users.php" class="filter-form">
    <input type="hidden" name="id" value="<?= $user['id'] ?>">

    <input type="text" name="full_name" placeholder="Full Name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
    <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($user['email']) ?>" required>

    <input type="password" name="password" placeholder="New Password (optional, min 8 chars)">

    <select name="role" required>
        <option value="admin" <?= $user['role']=='admin'?'selected':'' ?>>Admin</option>
        <option value="manager" <?= $user['role']=='manager'?'selected':'' ?>>Manager</option>
        <option value="cashier" <?= $user['role']=='cashier'?'selected':'' ?>>Cashier</option>
    </select>

    <button type="submit" name="update_user" class="btn-primary">Update User</button>
</form>
</div>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.card-form{
    background:#fff;
    padding:20px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
    margin-bottom:20px;
}

.filter-form{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}

.filter-form input,
.filter-form select{
    padding:8px;
    border:1px solid #ccc;
    border-radius:6px;
    flex:1;
    min-width:200px;
}

.filter-form button,
.filter-form .btn-primary{
    padding:8px 12px;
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
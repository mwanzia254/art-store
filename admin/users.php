<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$message = "";

// ==========================
// ADD USER
// ==========================
if (isset($_POST['add_user'])) {

    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    if (strlen($password) < 8) {
        $message = "Password must be at least 8 characters!";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } else {

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "Email already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,?, 'active')");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            $message = $stmt->execute() 
                ? "✅ User created successfully!" 
                : "❌ Error creating user!";
        }
    }
}

// ==========================
// UPDATE USER
// ==========================
if (isset($_POST['update_user'])) {

    $id = $_POST['id'];
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    if (!empty($password)) {
        if (strlen($password) < 8) {
            $message = "Password must be at least 8 characters!";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, role=?, password=? WHERE id=?");
            $stmt->bind_param("ssssi", $name, $email, $role, $hashed, $id);
            $stmt->execute();
            $message = "✅ User updated with new password!";
        }
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, role=? WHERE id=?");
        $stmt->bind_param("sssi", $name, $email, $role, $id);
        $stmt->execute();
        $message = "✅ User updated!";
    }
}

// ==========================
// DELETE USER
// ==========================
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    if ($id == $_SESSION['user_id']) {
        $message = "❌ Cannot delete yourself!";
    } else {
        $conn->query("DELETE FROM users WHERE id=$id");
        header("Location: users.php");
        exit();
    }
}

// ==========================
// TOGGLE STATUS
// ==========================
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);

    if ($id == $_SESSION['user_id']) {
        $message = "❌ Cannot deactivate yourself!";
    } else {
        $conn->query("UPDATE users 
            SET status = IF(status='active','inactive','active') 
            WHERE id=$id");
        header("Location: users.php");
        exit();
    }
}

// ==========================
// SEARCH
// ==========================
$search = $_GET['search'] ?? '';

if ($search != "") {
    $stmt = $conn->prepare("SELECT * FROM users WHERE full_name LIKE ? OR email LIKE ?");
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $users = $conn->query("SELECT * FROM users ORDER BY id DESC");
}

include "../includes/sidebar.php";
?>

<div class="main-content">

<h2>User Management (Advanced)</h2>

<?php if($message): ?>
<div class="alert"><?= $message ?></div>
<?php endif; ?>

<!-- SEARCH -->
<form method="GET" class="filter-form">
    <input type="text" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Search</button>
</form>

<!-- ADD USER -->
<div class="card-form">
<h3>Add User</h3>

<form method="POST" class="filter-form">
    <input type="text" name="full_name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password (min 8 chars)" required>
    <input type="password" name="confirm_password" placeholder="Confirm Password" required>

    <select name="role" required>
        <option value="">Role</option>
        <option value="admin">Admin</option>
        <option value="manager">Manager</option>
        <option value="cashier">Cashier</option>
    </select>

    <button type="submit" name="add_user" class="btn-primary">Create</button>
</form>
</div>

<hr>

<!-- USERS TABLE -->
<table class="styled-table">
<tr>
<th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th>
</tr>

<?php while($row = $users->fetch_assoc()): ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['full_name']) ?></td>
<td><?= htmlspecialchars($row['email']) ?></td>
<td><?= $row['role'] ?></td>
<td><?= $row['status'] ?></td>
<td>
    <a href="edit_user.php?id=<?= $row['id'] ?>" class="btn-edit">Edit</a>

    <?php if($row['id'] != $_SESSION['user_id']): ?>
        <a href="?toggle=<?= $row['id'] ?>" class="<?= $row['status']=='active' ? 'btn-deactivate' : 'btn-activate' ?>">
            <?= $row['status']=='active' ? 'Deactivate' : 'Activate' ?>
        </a>
        <a href="?delete=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Delete this user?')">Delete</a>
    <?php else: ?>
        <span class="btn-current">Current User</span>
    <?php endif; ?>
</td>
</tr>
<?php endwhile; ?>

</table>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.alert{
    background:#d1fae5;
    padding:10px;
    margin-bottom:10px;
    color:#065f46;
    border-radius:6px;
}

.card-form{
    background:#fff;
    padding:15px;
    margin-bottom:20px;
    border-radius:10px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.filter-form{
    display:flex;
    gap:10px;
    margin-bottom:20px;
    flex-wrap:wrap;
}

.filter-form input,
.filter-form select{
    padding:8px;
    border:1px solid #ccc;
    border-radius:6px;
}

.filter-form button,
.filter-form .btn-primary{
    padding:8px 12px;
    background:#2563eb;
    color:white;
    border:none;
    border-radius:6px;
    cursor:pointer;
    text-decoration:none;
}

.styled-table{
    width:100%;
    border-collapse:collapse;
    background:white;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.styled-table th,
.styled-table td{
    padding:12px;
    border-bottom:1px solid #eee;
}

.styled-table th{
    background:#f1f5f9;
    text-align:left;
}

/* ===================== */
/* ACTION BUTTON STYLES  */
/* ===================== */
.btn-edit, .btn-activate, .btn-deactivate, .btn-delete, .btn-current {
    padding:5px 10px;
    margin-right:5px;
    border-radius:5px;
    color:white;
    text-decoration:none;
    font-size:13px;
    font-weight:500;
    transition:0.3s;
}

.btn-edit { background:#2563eb; }
.btn-edit:hover { background:#1d4ed8; }

.btn-activate { background:#10b981; }
.btn-activate:hover { background:#059669; }

.btn-deactivate { background:#f59e0b; }
.btn-deactivate:hover { background:#d97706; }

.btn-delete { background:#ef4444; }
.btn-delete:hover { background:#dc2626; }

.btn-current { background:#6b7280; cursor:default; }
</style>
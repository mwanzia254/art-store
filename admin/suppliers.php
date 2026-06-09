<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

// Only admin
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$message = "";

/* =========================
   ADD SUPPLIER
========================= */
if(isset($_POST['add_supplier'])){
    $name = trim($_POST['supplier_name']);
    $contact = trim($_POST['contact_person']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    if(!empty($name)){
        $stmt = $conn->prepare("INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $contact, $phone, $email, $address);

        if($stmt->execute()){
            $message = "Supplier added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
    } else {
        $message = "Supplier name cannot be empty!";
    }
}

/* =========================
   DELETE SUPPLIER
========================= */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM suppliers WHERE id=$id");
    header("Location: suppliers.php");
    exit();
}

/* =========================
   FETCH SUPPLIERS
========================= */
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY id DESC");

include "../includes/sidebar.php";
?>

<div class="main-content">

<h2>Suppliers Management</h2>

<?php if($message): ?>
    <div class="alert"><?= $message ?></div>
<?php endif; ?>

<!-- ADD SUPPLIER FORM -->
<div class="card-form">
<h3>Add Supplier</h3>
<form method="POST">
    <input type="text" name="supplier_name" placeholder="Supplier Name" required>
    <input type="text" name="contact_person" placeholder="Contact Person">
    <input type="text" name="phone" placeholder="Phone">
    <input type="email" name="email" placeholder="Email">
    <textarea name="address" placeholder="Address"></textarea>
    <button type="submit" name="add_supplier" class="btn-primary">Add Supplier</button>
</form>
</div>

<hr>

<!-- SUPPLIERS TABLE -->
<table class="styled-table">
<tr>
    <th>ID</th>
    <th>Supplier Name</th>
    <th>Contact Person</th>
    <th>Phone</th>
    <th>Email</th>
    <th>Address</th>
    <th>Action</th>
</tr>

<?php if($suppliers && $suppliers->num_rows > 0): ?>
    <?php while($row = $suppliers->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['supplier_name']) ?></td>
        <td><?= htmlspecialchars($row['contact_person']) ?></td>
        <td><?= htmlspecialchars($row['phone']) ?></td>
        <td><?= htmlspecialchars($row['email']) ?></td>
        <td><?= htmlspecialchars($row['address']) ?></td>
        <td>
            <a href="suppliers.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this supplier?')" class="btn-danger">Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="7">No suppliers found.</td></tr>
<?php endif; ?>

</table>

</div>

<?php include "../includes/footer.php"; ?>

<style>
.alert{background:#d1fae5;padding:12px;border-radius:6px;margin-bottom:15px;}
.card-form{background:white;padding:20px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.05);margin-bottom:20px;}
.card-form form{display:flex;flex-wrap:wrap;gap:10px;}
.card-form input, .card-form textarea{padding:10px;border:1px solid #ccc;border-radius:6px;flex:1;min-width:200px;}
.card-form textarea{min-height:60px;}
.btn-primary{background:#2563eb;color:white;padding:10px 15px;border:none;border-radius:6px;cursor:pointer;}
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px;border-bottom:1px solid #eee;}
.styled-table th{background:#f1f5f9;text-align:left;}
.btn-danger{background:#ef4444;color:white;padding:6px 10px;border-radius:5px;text-decoration:none;}
</style>

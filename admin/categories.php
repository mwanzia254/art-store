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
   ADD CATEGORY
========================= */
if(isset($_POST['add_category'])){
    $name = trim($_POST['category_name']);
    $description = trim($_POST['description']);

    if(!empty($name)){
        $stmt = $conn->prepare("INSERT INTO categories (category_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $description);

        if($stmt->execute()){
            $message = "Category added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
    } else {
        $message = "Category name cannot be empty!";
    }
}

/* =========================
   DELETE CATEGORY
========================= */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM categories WHERE id=$id");
    header("Location: categories.php");
    exit();
}

/* =========================
   FETCH CATEGORIES
========================= */
$categories = $conn->query("SELECT * FROM categories ORDER BY id DESC");

include "../includes/sidebar.php";
?>

<div class="main-content">

<h2>Categories Management</h2>

<?php if($message): ?>
    <div class="alert"><?= $message ?></div>
<?php endif; ?>

<!-- ADD CATEGORY FORM -->
<div class="card-form">
<h3>Add Category</h3>
<form method="POST">
    <input type="text" name="category_name" placeholder="Category Name" required>
    <textarea name="description" placeholder="Description"></textarea>
    <button type="submit" name="add_category" class="btn-primary">Add Category</button>
</form>
</div>

<hr>

<!-- CATEGORIES TABLE -->
<table class="styled-table">
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Description</th>
    <th>Action</th>
</tr>

<?php if($categories && $categories->num_rows > 0): ?>
    <?php while($row = $categories->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['category_name']) ?></td>
        <td><?= htmlspecialchars($row['description']) ?></td>
        <td>
            <a href="categories.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this category?')" class="btn-danger">Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="4">No categories found.</td></tr>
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

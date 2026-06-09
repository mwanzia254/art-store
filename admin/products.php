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
   ADD PRODUCT
========================= */
if(isset($_POST['add_product'])){

    $name = $_POST['product_name'];
    $category = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $supplier = !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null;
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $description = $_POST['description'];

    $imageName = "";
    $uploadDir = "../uploads/";

    // Ensure upload folder exists
    if(!is_dir($uploadDir)){
        mkdir($uploadDir, 0755, true);
    }

    if(!empty($_FILES['image']['name'])){
        $imageName = time() . "_" . basename($_FILES['image']['name']);
        $targetFile = $uploadDir . $imageName;

        if(!move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)){
            $message = "Failed to upload image!";
        }
    }

    // Insert into DB
    $stmt = $conn->prepare("INSERT INTO products 
        (product_name, category_id, supplier_id, price, quantity, description, image) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siidiss", $name, $category, $supplier, $price, $quantity, $description, $imageName);

    if($stmt->execute()){
        $message = "Product added successfully!";
    } else {
        $message = "Error: " . $stmt->error;
    }
}

/* =========================
   DELETE PRODUCT
========================= */
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM products WHERE id=$id");
    header("Location: products.php");
    exit();
}

/* =========================
   SEARCH PRODUCTS
========================= */
$search = "";
$sql = "
    SELECT p.*, c.category_name, s.supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
";

if(isset($_GET['search']) && !empty($_GET['search'])){
    $search = $conn->real_escape_string($_GET['search']);
    $sql .= " WHERE p.product_name LIKE '%$search%'";
}

$sql .= " ORDER BY p.id DESC";
$products = $conn->query($sql);
if(!$products) die("Database Error: " . $conn->error);

// Fetch categories and suppliers
$categories = $conn->query("SELECT * FROM categories");
$suppliers = $conn->query("SELECT * FROM suppliers");

include "../includes/sidebar.php";
?>

<div class="main-content">

<h2>Products Management</h2>

<?php if($message): ?>
    <div class="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- ADD PRODUCT FORM -->
<div class="card-form">
<h3>Add Product</h3>
<form method="POST" enctype="multipart/form-data">
    <input type="text" name="product_name" placeholder="Product Name" required>
    
    <select name="category_id">
        <option value="">Select Category</option>
        <?php if($categories && $categories->num_rows > 0): ?>
            <?php while($cat = $categories->fetch_assoc()): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
            <?php endwhile; ?>
        <?php endif; ?>
    </select>

    <select name="supplier_id">
        <option value="">Select Supplier</option>
        <?php if($suppliers && $suppliers->num_rows > 0): ?>
            <?php while($sup = $suppliers->fetch_assoc()): ?>
                <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['supplier_name']) ?></option>
            <?php endwhile; ?>
        <?php endif; ?>
    </select>

    <input type="number" step="0.01" name="price" placeholder="Price" required>
    <input type="number" name="quantity" placeholder="Quantity" required>
    <textarea name="description" placeholder="Description"></textarea>
    <input type="file" name="image">

    <button type="submit" name="add_product" class="btn-primary">Add Product</button>
</form>
</div>

<hr>

<!-- SEARCH -->
<form method="GET" class="search-box">
    <input type="text" name="search" placeholder="Search product..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Search</button>
</form>

<!-- PRODUCTS TABLE -->
<table class="styled-table">
<tr>
    <th>Image</th>
    <th>Name</th>
    <th>Category</th>
    <th>Supplier</th>
    <th>Price</th>
    <th>Qty</th>
    <th>Action</th>
</tr>

<?php if($products->num_rows > 0): ?>
    <?php while($row = $products->fetch_assoc()): ?>
    <tr class="<?= $row['quantity'] <= 5 ? 'low-stock' : '' ?>">
        <td>
            <?php if($row['image']): ?>
                <img src="../uploads/<?= htmlspecialchars($row['image']) ?>" width="50">
            <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($row['product_name']) ?></td>
        <td><?= !empty($row['category_name']) ? htmlspecialchars($row['category_name']) : 'N/A' ?></td>
        <td><?= !empty($row['supplier_name']) ? htmlspecialchars($row['supplier_name']) : 'N/A' ?></td>
        <td>Ksh <?= number_format($row['price'],2) ?></td>
        <td><?= $row['quantity'] ?></td>
        <td>
            <a href="products.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete product?')" class="btn-danger">Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="7">No products found.</td></tr>
<?php endif; ?>
</table>

</div>

<?php include "../includes/footer.php"; ?>

<style>
.alert{background:#d1fae5;padding:12px;border-radius:6px;margin-bottom:15px;}
.card-form{background:white;padding:20px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.05);margin-bottom:20px;}
.card-form form{display:flex;flex-wrap:wrap;gap:10px;}
.card-form input,.card-form select,.card-form textarea{padding:10px;border:1px solid #ccc;border-radius:6px;flex:1;min-width:200px;}
.card-form textarea{min-height:60px;}
.btn-primary{background:#2563eb;color:white;padding:10px 15px;border:none;border-radius:6px;cursor:pointer;}
.search-box{margin:15px 0;}
.search-box input{padding:8px;border:1px solid #ccc;border-radius:5px;}
.search-box button{padding:8px 12px;background:#2563eb;color:white;border:none;border-radius:5px;}
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px;border-bottom:1px solid #eee;}
.styled-table th{background:#f1f5f9;text-align:left;}
.btn-danger{background:#ef4444;color:white;padding:6px 10px;border-radius:5px;text-decoration:none;}
.low-stock{background:#fef2f2;}
</style>

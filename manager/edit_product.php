<?php
require_once "../config/database.php";
require_once "../includes/manager_auth.php";

// Handle form submission
if(isset($_POST['edit_product'])){

    $product_id   = intval($_POST['product_id']);
    $product_name = trim($_POST['product_name']);
    $category_id  = intval($_POST['category_id'] ?? 0);
    $supplier_id  = intval($_POST['supplier_id'] ?? 0);
    $price        = floatval($_POST['price']);
    $quantity     = intval($_POST['quantity']);
    $description  = trim($_POST['description']);
    $old_image    = $_POST['old_image'];

    // Validate category and supplier
    $catCheck = $conn->query("SELECT id FROM categories WHERE id=$category_id");
    if($catCheck->num_rows === 0){
        die("Selected category does not exist.");
    }

    $supCheck = $conn->query("SELECT id FROM suppliers WHERE id=$supplier_id");
    if($supCheck->num_rows === 0){
        die("Selected supplier does not exist.");
    }

    // Handle image upload
    $image_file_name = $old_image; // default to old image
    if(isset($_FILES['image']) && $_FILES['image']['error'] === 0){
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_file_name = uniqid() . "." . $ext;
        $target = "../uploads/" . $image_file_name;

        if(!move_uploaded_file($_FILES['image']['tmp_name'], $target)){
            die("Failed to upload image.");
        }

        // Delete old image
        if($old_image && file_exists("../uploads/".$old_image)){
            unlink("../uploads/".$old_image);
        }
    }

    // Update product safely
    $stmt = $conn->prepare("
        UPDATE products SET 
            product_name=?,
            category_id=?,
            supplier_id=?,
            price=?,
            quantity=?,
            description=?,
            image=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "siidissi",
        $product_name,
        $category_id,
        $supplier_id,
        $price,
        $quantity,
        $description,
        $image_file_name,
        $product_id
    );

    if($stmt->execute()){
        echo "<script>alert('Product updated successfully'); window.location='edit_product.php';</script>";
    } else {
        die("Failed to update product: " . $stmt->error);
    }
}

// === FETCH DATA FOR DISPLAY ===

// Summary
$totalProducts = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc()['total'];
$lowStock = $conn->query("SELECT COUNT(*) AS total FROM products WHERE quantity <= 5")->fetch_assoc()['total'];

// Fetch products
$search = "";
$sql = "
    SELECT p.id, p.product_name, p.price, p.quantity, p.description, p.image,
           p.category_id, p.supplier_id,
           c.category_name, s.supplier_name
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

// Fetch categories and suppliers for modal
$categories = $conn->query("SELECT * FROM categories");
$suppliers  = $conn->query("SELECT * FROM suppliers");
?>

<!-- Flex container: sidebar + content -->
<div class="dashboard-container">
    <?php include "../includes/sidebar_manager.php"; ?>

    <div class="main-content">
        <h1>Products Management</h1>

        <!-- Dashboard Cards -->
        <div class="dashboard-cards">
            <div class="card">
                <h3>Total Products</h3>
                <p><?= $totalProducts ?></p>
            </div>
            <div class="card">
                <h3>Low Stock</h3>
                <p><?= $lowStock ?></p>
            </div>
        </div>

        <!-- Search -->
        <form method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search product..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Search</button>
        </form>

        <!-- Products Table -->
        <div class="table-container">
            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($products->num_rows > 0): ?>
                    <?php while($row = $products->fetch_assoc()): ?>
                        <tr class="<?= $row['quantity'] <= 5 ? 'low-stock' : '' ?>">
                            <td>
                                <?php if($row['image']): ?>
                                    <img src="../uploads/<?= $row['image'] ?>" class="product-thumb">
                                <?php else: ?>
                                    <span class="no-image">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['product_name']) ?></td>
                            <td><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['supplier_name'] ?? 'N/A') ?></td>
                            <td>Ksh <?= number_format($row['price'],2) ?></td>
                            <td><?= $row['quantity'] ?></td>
                            <td>
                                <button class="btn-primary"
                                    onclick="openEditForm(
                                        <?= $row['id'] ?>,
                                        '<?= addslashes($row['product_name']) ?>',
                                        <?= $row['category_id'] ?? 0 ?>,
                                        <?= $row['supplier_id'] ?? 0 ?>,
                                        <?= $row['price'] ?>,
                                        <?= $row['quantity'] ?>,
                                        '<?= addslashes($row['description']) ?>',
                                        '<?= $row['image'] ?>'
                                    )">Edit</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;">No products found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeEditForm()">&times;</span>
        <h3>Edit Product</h3>
        <form method="POST" enctype="multipart/form-data" action="edit_product.php">
            <input type="hidden" name="product_id" id="edit_id">
            <input type="hidden" name="old_image" id="edit_old_image">

            <input type="text" name="product_name" id="edit_name" placeholder="Product Name" required>

            <select name="category_id" id="edit_category" required>
                <option value="">Select Category</option>
                <?php
                // reset pointer
                $categories->data_seek(0);
                while($cat = $categories->fetch_assoc()):
                ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                <?php endwhile; ?>
            </select>

            <select name="supplier_id" id="edit_supplier" required>
                <option value="">Select Supplier</option>
                <?php
                $suppliers->data_seek(0);
                while($sup = $suppliers->fetch_assoc()):
                ?>
                    <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['supplier_name']) ?></option>
                <?php endwhile; ?>
            </select>

            <input type="number" step="0.01" name="price" id="edit_price" placeholder="Price" required>
            <input type="number" name="quantity" id="edit_quantity" placeholder="Quantity" required>
            <textarea name="description" id="edit_description" placeholder="Description"></textarea>
            <input type="file" name="image">

            <button type="submit" name="edit_product" class="btn-primary">Update Product</button>
        </form>
    </div>
</div>

<script>
function openEditForm(id,name,category,supplier,price,qty,desc,image){
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_category').value = category;
    document.getElementById('edit_supplier').value = supplier;
    document.getElementById('edit_price').value = price;
    document.getElementById('edit_quantity').value = qty;
    document.getElementById('edit_description').value = desc;
    document.getElementById('edit_old_image').value = image;
    document.getElementById('editModal').style.display = 'flex';
}
function closeEditForm(){ document.getElementById('editModal').style.display = 'none'; }
</script>

<style>
/* Flex layout: sidebar + content */
.dashboard-container { display:flex; min-height:100vh; background:#f9fafb; }
.main-content { flex:1; padding:20px; }
.dashboard-cards { display:flex; gap:20px; margin-bottom:20px; }
.dashboard-cards .card { flex:1; padding:20px; background:#fff; border-radius:12px; box-shadow:0 5px 15px rgba(0,0,0,0.05); text-align:center; }
.dashboard-cards .card h3 {font-size:16px;color:#64748b;margin-bottom:10px;}
.dashboard-cards .card p {font-size:28px;color:#2563eb;font-weight:600;}

.styled-table { width:100%; border-collapse:collapse; background:white; box-shadow:0 5px 15px rgba(0,0,0,0.05); }
.styled-table th,.styled-table td { padding:12px; border-bottom:1px solid #eee; text-align:center; }
.styled-table th { background:#f1f5f9; }
.low-stock { background:#fef2f2; }
.product-thumb { width:50px; height:50px; object-fit:cover; border-radius:4px; }
.no-image { color:#aaa; }
.btn-primary { background:#2563eb; color:white; padding:6px 10px; border:none; border-radius:6px; cursor:pointer; }
.search-box { margin:15px 0; display:flex; gap:10px; }
.search-box input{ flex:1; padding:8px; border:1px solid #ccc; border-radius:5px; }
.search-box button{ padding:8px 12px; background:#2563eb; color:white; border:none; border-radius:5px; cursor:pointer; }

/* Modal */
.modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; }
.modal-content { background:white; padding:20px; border-radius:10px; max-width:500px; margin:auto; position:relative; }
.modal-content .close { position:absolute; top:10px; right:15px; font-size:25px; cursor:pointer; }
.modal-content input,.modal-content select,.modal-content textarea{ width:100%; padding:8px; margin:5px 0; border:1px solid #ccc; border-radius:5px; }
</style>
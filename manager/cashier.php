<?php
require_once "../config/database.php";
require_once "../includes/manager_auth.php";

// Extra protection
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager'){
    header("Location: ../index.php");
    exit();
}

/* =========================
   FETCH CASHIERS
========================= */
$search = "";
$sql = "SELECT id, full_name, email, phone FROM users WHERE role='cashier'";

if(isset($_GET['search']) && !empty($_GET['search'])){
    $search = $conn->real_escape_string($_GET['search']);
    $sql .= " AND full_name LIKE '%$search%'";
}

$sql .= " ORDER BY id DESC";

$cashiers = $conn->query($sql);
if(!$cashiers){
    die("Database Error: " . $conn->error);
}

include "../includes/sidebar_manager.php";
?>

<div class="main-content">
    <h1>Cashiers Management</h1>

    <!-- Search + Add -->
    <div class="top-actions">
        <form method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search cashier..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Search</button>
        </form>
        <button class="btn-primary" onclick="openAddCashier()">Add Cashier</button>
    </div>

    <!-- Cashiers Table -->
    <div class="table-container">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($cashiers->num_rows > 0): ?>
                    <?php while($row = $cashiers->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= htmlspecialchars($row['full_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['phone'] ?? 'N/A') ?></td>
                            <td>
                                <?php 
                                    $cashierData = json_encode([
                                        'id' => $row['id'],
                                        'full_name' => $row['full_name'],
                                        'email' => $row['email'],
                                        'phone' => $row['phone']
                                    ]);
                                ?>
                                <button class="btn-primary" onclick='openEditCashier(<?= $cashierData ?>)'>Edit</button>
                                <a href="delete_cashier.php?id=<?= $row['id'] ?>" 
                                   onclick="return confirm('Delete this cashier?')" 
                                   class="btn-danger">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">No cashiers found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="cashierModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeCashierModal()">&times;</span>
        <h3 id="cashierModalTitle">Add Cashier</h3>

        <form method="POST" action="save_cashier.php">
            <input type="hidden" name="cashier_id" id="cashier_id">
            <input type="text" name="full_name" id="full_name" placeholder="Full Name" required>
            <input type="email" name="email" id="email" placeholder="Email" required>
            <input type="text" name="phone" id="phone" placeholder="Phone" required>
            <button type="submit" class="btn-primary">Save</button>
        </form>
    </div>
</div>

<script>
function openAddCashier(){
    document.getElementById('cashierModalTitle').innerText = 'Add Cashier';
    document.getElementById('cashier_id').value = '';
    document.getElementById('full_name').value = '';
    document.getElementById('email').value = '';
    document.getElementById('phone').value = '';
    document.getElementById('cashierModal').style.display = 'flex';
}

function openEditCashier(cashier){
    document.getElementById('cashierModalTitle').innerText = 'Edit Cashier';
    document.getElementById('cashier_id').value = cashier.id;
    document.getElementById('full_name').value = cashier.full_name;
    document.getElementById('email').value = cashier.email;
    document.getElementById('phone').value = cashier.phone;
    document.getElementById('cashierModal').style.display = 'flex';
}

function closeCashierModal(){
    document.getElementById('cashierModal').style.display = 'none';
}
</script>

<style>
.main-content{padding:20px;margin-left:250px;}
.top-actions{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;flex-wrap:wrap;}
.search-box{display:flex;gap:5px;}
.search-box input{padding:8px;border:1px solid #ccc;border-radius:5px;}
.search-box button{padding:8px 12px;background:#2563eb;color:white;border:none;border-radius:5px;cursor:pointer;}
.btn-primary{background:#2563eb;color:white;padding:6px 12px;border:none;border-radius:6px;cursor:pointer;}
.btn-danger{background:#ef4444;color:white;padding:6px 12px;border:none;border-radius:6px;cursor:pointer;}
.table-container{overflow-x:auto;}
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px;border-bottom:1px solid #eee;text-align:center;}
.styled-table th{background:#f1f5f9;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;}
.modal-content{background:white;padding:20px;border-radius:10px;max-width:400px;width:100%;position:relative;}
.modal-content input{width:100%;padding:8px;margin:6px 0;border:1px solid #ccc;border-radius:5px;}
.modal-content .close{position:absolute;top:10px;right:15px;font-size:22px;cursor:pointer;}
</style>
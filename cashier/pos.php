<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

// Secure role check
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'cashier'){
    header("Location: ../index.php");
    exit();
}

// Fetch products
$stmt = $conn->prepare("
    SELECT id, product_name, price, quantity 
    FROM products 
    WHERE quantity > 0
    ORDER BY product_name ASC
");

$stmt->execute();

// Compatible fetch (works on all servers)
$stmt->bind_result($id, $name, $price, $quantity);

$products = [];

while($stmt->fetch()){
    $products[] = [
        'id' => $id,
        'product_name' => $name,
        'price' => $price,
        'quantity' => $quantity
    ];
}

include "../includes/sidebar_cashier.php";
?>

<!DOCTYPE html>
<html>
<head>
<title>Cashier POS</title>

<style>

.main-content{
    margin-left:250px;
    padding:20px;
    background:#f4f6f9;
    min-height:100vh;
}

.pos-box{
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
}

.row{
    display:flex;
    gap:10px;
    margin-bottom:15px;
}

select,input{
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
}

button{
    padding:10px 15px;
    border:none;
    border-radius:6px;
    color:white;
    cursor:pointer;
}

.btn-blue{
    background:#2563eb;
}

.btn-green{
    background:#16a34a;
}

.btn-red{
    background:#dc2626;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th,td{
    padding:10px;
    border:1px solid #ddd;
    text-align:center;
}

th{
    background:#2563eb;
    color:white;
}

.total-box{
    margin-top:20px;
    font-size:22px;
    font-weight:bold;
}

</style>

</head>
<body>

<div class="main-content">

<div class="pos-box">

<h2>Point of Sale (POS)</h2>

<p>Welcome: <b><?php echo htmlspecialchars($_SESSION['name']); ?></b></p>

<div class="row">

<select id="product">
<option value="">Select product</option>

<?php foreach($products as $p): ?>

<option 
value="<?= $p['id'] ?>"
data-name="<?= htmlspecialchars($p['product_name']) ?>"
data-price="<?= $p['price'] ?>"
data-stock="<?= $p['quantity'] ?>"
>
<?= htmlspecialchars($p['product_name']) ?> (Stock: <?= $p['quantity'] ?>)
</option>

<?php endforeach; ?>

</select>

<input type="number" id="qty" value="1" min="1">

<button class="btn-blue" onclick="addCart()">Add</button>

</div>

<table>

<thead>
<tr>
<th>Product</th>
<th>Price</th>
<th>Qty</th>
<th>Total</th>
<th>Action</th>
</tr>
</thead>

<tbody id="cart_body"></tbody>

</table>

<div class="total-box">
Total: Ksh <span id="total">0.00</span>
</div>

<button class="btn-green btn-checkout" onclick="checkout()">
Checkout
</button>

</div>
</div>

<script>

let cart = [];

/* ADD TO CART */
function addCart(){

    const select = document.getElementById("product");
    const id = select.value;

    if(id === ""){
        alert("Please select a product");
        return;
    }

    const option = select.options[select.selectedIndex];

    const name  = option.dataset.name;
    const price = parseFloat(option.dataset.price);
    const stock = parseInt(option.dataset.stock);

    const qtyInput = document.getElementById("qty");
    const qty = parseInt(qtyInput.value);

    if(isNaN(qty) || qty <= 0){
        alert("Enter valid quantity");
        return;
    }

    const existing = cart.find(item => item.id == id);
    const totalQty = existing ? existing.qty + qty : qty;

    if(totalQty > stock){
        alert("Not enough stock. Available: " + stock);
        return;
    }

    if(existing){
        existing.qty += qty;
    }else{
        cart.push({
            id: id,
            name: name,
            price: price,
            qty: qty,
            stock: stock
        });
    }

    renderCart();

    qtyInput.value = 1;
    select.value = "";
}

/* RENDER CART */
function renderCart(){

    const body = document.getElementById("cart_body");
    body.innerHTML = "";

    let total = 0;

    cart.forEach((item, index) => {

        const subtotal = item.price * item.qty;
        total += subtotal;

        body.innerHTML += `
        <tr>
            <td>${item.name}</td>
            <td>Ksh ${item.price.toFixed(2)}</td>
            <td>${item.qty}</td>
            <td>Ksh ${subtotal.toFixed(2)}</td>
            <td>
                <button class="btn-red" onclick="removeItem(${index})">
                    Remove
                </button>
            </td>
        </tr>
        `;
    });

    document.getElementById("total").innerText = total.toFixed(2);
}

/* REMOVE ITEM */
function removeItem(index){
    cart.splice(index, 1);
    renderCart();
}

/* CHECKOUT */
function checkout(){

    if(cart.length === 0){
        alert("Cart is empty");
        return;
    }

    const btn = document.querySelector(".btn-checkout");
    btn.disabled = true;

    fetch("pos_save.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({ cart: cart })
    })
    .then(res => res.json())
    .then(data => {

        if(data.success){
            alert("Sale completed successfully");
            cart = [];
            renderCart();
            location.reload();
        }else{
            alert(data.message || "Checkout failed");
        }

    })
    .catch(err => {
        console.error(err);
        alert("Error processing sale");
    })
    .finally(() => {
        btn.disabled = false;
    });
}

</script>

</body>
</html>
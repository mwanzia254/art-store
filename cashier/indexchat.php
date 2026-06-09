<?php
session_start();
require_once "../config/database.php";
require_once "../includes/auth.php";

// Only cashier can access
if ($_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

// Initialize cart session
if(!isset($_SESSION['current_bill'])){
    $_SESSION['current_bill'] = [];
}

// Dashboard Data
$totalSalesToday = $conn->query("SELECT SUM(total_price) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$totalTransactionsToday = $conn->query("SELECT COUNT(*) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$totalProducts = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'] ?? 0;
$lowStock = $conn->query("SELECT COUNT(*) as total FROM products WHERE quantity <= 5")->fetch_assoc()['total'] ?? 0;

include "../includes/sidebar_cashier.php";
?>

<div class="main-content">
    <h1>Cashier Dashboard</h1>
    <p>Welcome <strong><?= htmlspecialchars($_SESSION['name']); ?></strong></p>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <div class="card card-blue">
            <h3>Total Sales Today</h3>
            <p>Ksh <?= number_format($totalSalesToday, 2); ?></p>
        </div>
        <div class="card card-green">
            <h3>Transactions Today</h3>
            <p><?= $totalTransactionsToday; ?></p>
        </div>
        <div class="card card-yellow">
            <h3>Total Products</h3>
            <p><?= $totalProducts; ?></p>
        </div>
        <div class="card card-red">
            <h3>Low Stock Items</h3>
            <p><?= $lowStock; ?></p>
        </div>
    </div>

    <!-- Chat POS Assistant -->
    <div class="chat-section">
        <h2>🎨 Cashier Assistant POS</h2>

        <div class="chat-container">
            <div id="chat-messages" class="chat-messages"></div>

            <div class="input-area">
                <input type="text" id="user-input" placeholder="E.g. Add 2 acrylic paints..." autocomplete="off">
                <button id="send-btn">Send</button>
            </div>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>

<style>
/* Main content & dashboard layout */
.main-content { padding: 20px; margin-left: 250px; }

.dashboard-cards {
    display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px;
}

.card {
    flex:1; min-width:220px; padding:25px; border-radius:12px;
    color:white; text-align:center; box-shadow:0 10px 20px rgba(0,0,0,0.1);
    transition:0.3s;
}
.card:hover{ transform:translateY(-5px);}
.card h3{ font-size:16px; margin-bottom:10px; }
.card p{ font-size:28px; font-weight:600; }

.card-blue{ background:linear-gradient(135deg,#2563eb,#3b82f6);}
.card-green{ background:linear-gradient(135deg,#16a34a,#4ade80);}
.card-yellow{ background:linear-gradient(135deg,#ca8a04,#facc15); color:#333;}
.card-red{ background:linear-gradient(135deg,#dc2626,#f87171);}

/* Chat Section */
.chat-section{ margin-top:40px; }
.chat-section h2{ font-size:20px; margin-bottom:15px; }

.chat-container{
    max-width:100%; background:white; border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,0.05); display:flex; flex-direction:column;
    overflow:hidden;
}

.chat-messages{
    height:400px; overflow-y:auto; padding:15px; background:#f9fafb; display:flex; flex-direction:column;
}

.message{ margin:8px 0; padding:10px 15px; border-radius:18px; max-width:75%; word-wrap:break-word; }
.user{ background:#2563eb; color:white; align-self:flex-end; }
.bot{ background:#e5e7eb; color:black; align-self:flex-start; }

.bill-summary{
    background:#fef3c7; padding:8px; border-radius:8px; margin:5px 0; font-size:14px;
}

/* Input */
.input-area{ display:flex; padding:10px; border-top:1px solid #eee; }
.input-area input{ flex:1; padding:12px; border:1px solid #ccc; border-radius:25px; }
.input-area button{ padding:12px 20px; margin-left:10px; border:none; background:#16a34a; color:white; border-radius:25px; cursor:pointer; }
.input-area button:disabled{ background:#aaa; }
</style>

<script>
const chatMessages = document.getElementById('chat-messages');
const userInput = document.getElementById('user-input');
const sendBtn = document.getElementById('send-btn');

function addMessage(text, type){
    const div = document.createElement('div');
    div.className = `message ${type}`;
    div.innerHTML = text;
    chatMessages.appendChild(div);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Send command to backend chatbot API
async function sendMessage(){
    const message = userInput.value.trim();
    if(!message) return;

    addMessage(message,'user');
    userInput.value='';
    sendBtn.disabled = true;

    try{
        const response = await fetch('api/chatbot.php',{
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'message='+encodeURIComponent(message)
        });

        if(!response.ok) throw new Error("Server error");

        const data = await response.json();

        addMessage(data.reply || "⚠️ AI did not respond.",'bot');

        // Show bill summary if available
        if(data.bill_summary){
            const summary = document.createElement('div');
            summary.className='bill-summary';
            summary.innerHTML=data.bill_summary;
            chatMessages.appendChild(summary);
        }

        // Auto-suggest products
        if(data.suggestions){
            const suggestionText = data.suggestions.map(p => `<b>${p.name}</b> - Ksh ${p.price} (${p.stock} left)`).join('<br>');
            addMessage("💡 Suggestions:<br>"+suggestionText,'bot');
        }

    }catch(err){
        addMessage("❌ Failed to connect server.",'bot');
        console.error(err);
    }

    sendBtn.disabled=false;
}

sendBtn.addEventListener('click',sendMessage);
userInput.addEventListener('keypress',e=>{ if(e.key==='Enter') sendMessage(); });

window.onload=()=> {
    addMessage("👋 Welcome! I can help you manage sales.<br>Commands:<br>• Add [qty] [product]<br>• Remove [product]<br>• Show bill<br>• Clear bill<br>• Checkout",'bot');
};
</script>
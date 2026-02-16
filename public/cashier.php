<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'cashier' && $_SESSION['role'] !== 'admin')) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->connect();

// Products
$query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.is_available = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent Orders (Para sa Void)
$recent_query = "SELECT * FROM orders WHERE status != 'voided' ORDER BY created_at DESC LIMIT 10";
$recent_stmt = $db->prepare($recent_query);
$recent_stmt->execute();
$recent_orders = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Categories
$cat_query = "SELECT * FROM categories";
$cat_stmt = $db->prepare($cat_query);
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cashier Terminal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/cashier.css"> 
</head>
<body>
    <div class="pos-container">
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-header">
                <div>
                    <h3 class="fw-bold m-0">Menu</h3>
                    <small class="text-muted"><?= date('l, d M Y') ?></small>
                </div>
                <div class="d-flex gap-2">
                    <!-- SEARCH BAR -->
                    <div class="search-bar">
                        <input type="text" id="searchInput" placeholder="Search menu...">
                    </div>
                    <!-- VOID / HISTORY BUTTON -->
                    <button class="btn btn-outline-secondary bg-white shadow-sm border-0" data-bs-toggle="modal" data-bs-target="#historyModal">
                        <i class="bi bi-clock-history"></i> History / Void
                    </button>
                </div>
            </div>

            <!-- Categories -->
            <div class="category-scroll no-scrollbar">
                <button class="btn-cat active" onclick="filterMenu('all')">All Items</button>
                <?php foreach($categories as $cat): ?>
                    <button class="btn-cat" onclick="filterMenu('<?= $cat['name'] ?>')"><?= $cat['name'] ?></button>
                <?php endforeach; ?>
            </div>

            <!-- Product Grid -->
            <div class="product-grid" id="menu-container">
                <?php foreach($products as $prod): ?>
                <div class="product-card product-item" 
                     data-category="<?= $prod['category_name'] ?>" 
                     data-name="<?= strtolower($prod['name']) ?>" 
                     onclick="addToCart(<?= $prod['id'] ?>, '<?= addslashes($prod['name']) ?>', <?= $prod['price'] ?>)">
                    
                    <div class="img-box">
                        <i class="bi bi-cup-hot h1 opacity-25"></i>
                    </div>
                    <div class="prod-title"><?= $prod['name'] ?></div>
                    <div class="prod-price">₱<?= number_format($prod['price'], 2) ?></div>
                    <div class="btn-plus"><i class="bi bi-plus"></i></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Sidebar Cart -->
        <div class="sidebar-cart">
            <div class="cart-header">
                <h5 class="fw-bold m-0">Order Details</h5>
                <a href="login.php" class="text-danger"><i class="bi bi-power h5"></i></a>
            </div>

            <div class="mb-3">
                <select id="order-type" class="form-select order-type-select">
                    <option value="Dine In">🍽️ Dine In</option>
                    <option value="Take Out">🛍️ Take Out</option>
                </select>
            </div>

            <div class="cart-items-container no-scrollbar" id="cart-list">
                <div class="text-center mt-5 text-muted small">Cart is empty</div>
            </div>

            <div class="cart-summary mt-auto">
                <div class="sum-row">
                    <span>Subtotal</span>
                    <span id="sub-total">₱0.00</span>
                </div>
                <div class="total-row">
                    <span>Total</span>
                    <span id="total-price" style="color: var(--primary-orange);">₱0.00</span>
                </div>
                <button class="btn-pay" onclick="openPaymentModal()">Pay Now</button>
                <div class="text-center mt-2">
                    <button class="btn btn-sm text-danger border-0 bg-transparent" onclick="resetOrder()">Reset Order</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: PAYMENT -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg p-4" style="border-radius: 20px;">
                <h4 class="fw-bold text-center mb-4">Payment</h4>
                
                <div class="text-center mb-4 bg-light p-3 rounded-3">
                    <small class="text-muted fw-bold">TOTAL AMOUNT</small>
                    <h1 id="modal-total" class="fw-bold text-dark m-0">₱0.00</h1>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Amount Tendered</label>
                    <input type="number" id="amount-tendered" class="form-control form-control-lg border-0 bg-light fw-bold" oninput="calculateChange()">
                </div>

                <div class="d-flex justify-content-between h5 mb-4">
                    <span>Change:</span>
                    <span id="modal-change" class="text-success fw-bold">₱0.00</span>
                </div>

                <!-- NOTE: Class here is 'btn-pay' -->
                <button class="btn-pay mt-0" onclick="processPayment()">Confirm & Print</button>
            </div>
        </div>
    </div>

    <!-- MODAL: HISTORY / VOID -->
    <div class="modal fade" id="historyModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Recent Transactions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Order #</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_orders as $ro): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= $ro['order_number'] ?></td>
                                <td>₱<?= number_format($ro['total_amount'], 2) ?></td>
                                <td>
                                    <span class="badge <?= ($ro['status'] == 'completed') ? 'bg-success' : 'bg-warning text-dark' ?>">
                                        <?= strtoupper($ro['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($ro['status'] == 'pending' || $ro['status'] == 'preparing'): ?>
                                        <button class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="voidOrder(<?= $ro['id'] ?>)">Void</button>
                                    <?php else: ?>
                                        <small class="text-muted">Locked</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- HIDDEN RECEIPT CONTAINER -->
    <div id="receipt-print"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = [];
        let pModal = null;
        
        // WebSocket
        const wsProtocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
        const wsHost = window.location.hostname;
        let conn;
        try {
            conn = new WebSocket(wsProtocol + wsHost + ':8080');
        } catch (e) {}

        // Search
        document.getElementById('searchInput').addEventListener('input', function(e) {
            let term = e.target.value.toLowerCase();
            document.querySelectorAll('.product-item').forEach(item => {
                let name = item.dataset.name;
                item.style.display = name.includes(term) ? 'block' : 'none';
            });
        });

        function filterMenu(category) {
            document.querySelectorAll('.product-item').forEach(item => {
                item.style.display = (category === 'all' || item.dataset.category === category) ? 'block' : 'none';
            });
            document.querySelectorAll('.btn-cat').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
        }

        function addToCart(id, name, price) {
            const index = cart.findIndex(item => item.id === id);
            if (index > -1) cart[index].qty++;
            else cart.push({ id, name, price, qty: 1 });
            renderCart();
        }

        function updateQty(id, delta) {
            const index = cart.findIndex(item => item.id === id);
            if (index > -1) {
                cart[index].qty += delta;
                if (cart[index].qty <= 0) cart.splice(index, 1);
                renderCart();
            }
        }

        function renderCart() {
            const list = document.getElementById('cart-list');
            list.innerHTML = '';
            let total = 0;

            if (cart.length === 0) {
                list.innerHTML = '<div class="text-center mt-5 text-muted small">Cart is empty</div>';
            }

            cart.forEach((item) => {
                total += item.price * item.qty;
                list.innerHTML += `
                    <div class="cart-item">
                        <div class="cart-img"></div>
                        <div class="cart-info">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold small">${item.name}</span>
                                <span class="fw-bold small">₱${(item.price * item.qty).toFixed(2)}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <small class="text-muted">₱${item.price}</small>
                                <div class="qty-wrapper">
                                    <div class="qty-btn" onclick="updateQty(${item.id}, -1)">-</div>
                                    <span class="small fw-bold">${item.qty}</span>
                                    <div class="qty-btn" onclick="updateQty(${item.id}, 1)">+</div>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });

            document.getElementById('total-price').innerText = `₱${total.toFixed(2)}`;
            document.getElementById('sub-total').innerText = `₱${total.toFixed(2)}`;
        }

        function resetOrder() {
            if(confirm("Clear cart?")) {
                cart = [];
                renderCart();
            }
        }

        function openPaymentModal() {
            if (cart.length === 0) return alert("Cart is empty!");
            const totalStr = document.getElementById('total-price').innerText;
            document.getElementById('modal-total').innerText = totalStr;
            document.getElementById('amount-tendered').value = '';
            document.getElementById('modal-change').innerText = '₱0.00';
            
            pModal = new bootstrap.Modal(document.getElementById('paymentModal'));
            pModal.show();
        }

        function calculateChange() {
            const total = parseFloat(document.getElementById('modal-total').innerText.replace('₱', ''));
            const tendered = parseFloat(document.getElementById('amount-tendered').value) || 0;
            const change = Math.max(0, tendered - total);
            document.getElementById('modal-change').innerText = `₱${change.toFixed(2)}`;
        }

        // --- FIXED PROCESS PAYMENT ---
        function processPayment() {
            const total = parseFloat(document.getElementById('modal-total').innerText.replace('₱', ''));
            const tendered = parseFloat(document.getElementById('amount-tendered').value) || 0;
            const orderType = document.getElementById('order-type').value;

            if (tendered < total) return alert("Insufficient Cash!");

            // FIX: Changed selector from .btn-primary to .btn-pay to match HTML
            const btn = document.querySelector('#paymentModal .btn-pay');
            const originalText = btn.innerText;
            btn.disabled = true;
            btn.innerText = "Processing...";

            fetch('process_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart: cart, total: total, order_type: orderType })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (conn && conn.readyState === WebSocket.OPEN) {
                        conn.send(JSON.stringify({ 
                            type: 'NEW_ORDER', 
                            order_id: data.order_id, 
                            order_number: data.order_number 
                        }));
                    }
                    
                    // --- THERMAL RECEIPT GENERATION ---
                    // Generate Items HTML
                    let itemsHtml = '';
                    cart.forEach(i => {
                        itemsHtml += `
                        <div class="rec-item-row">
                            <span style="width: 60%;">${i.qty}x ${i.name}</span>
                            <span style="width: 40%; text-align: right;">${(i.price*i.qty).toFixed(2)}</span>
                        </div>`;
                    });

                    // Inject Complete HTML for Printing
                    document.getElementById('receipt-print').innerHTML = `
                        <h3>CAFETERIA POS</h3>
                        <p>${new Date().toLocaleString()}</p>
                        <p>Order: <strong>${data.order_number}</strong></p>
                        <p>Type: <strong>${orderType.toUpperCase()}</strong></p>
                        <hr>
                        ${itemsHtml}
                        <hr>
                        <div class="rec-total-row"><span>TOTAL</span><span>${total.toFixed(2)}</span></div>
                        <div class="rec-item-row"><span>Cash</span><span>${tendered.toFixed(2)}</span></div>
                        <div class="rec-item-row"><span>Change</span><span>${(tendered - total).toFixed(2)}</span></div>
                        <hr>
                        <p>Thank you for your purchase!</p>
                    `;

                    pModal.hide();
                    
                    setTimeout(() => { 
                        window.print(); 
                        location.reload(); 
                    }, 500);
                } else {
                    alert("Error: " + (data.message || "Unknown error"));
                    btn.disabled = false;
                    btn.innerText = originalText;
                }
            })
            .catch(err => {
                console.error(err);
                alert("Server Error");
                btn.disabled = false;
                btn.innerText = originalText;
            });
        }

        function voidOrder(id) {
            if (confirm("Void this order? Items will return to stock.")) {
                fetch('void_order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if (conn && conn.readyState === WebSocket.OPEN) {
                            conn.send(JSON.stringify({ type: 'VOID_ORDER', order_id: id }));
                        }
                        alert("Void Success!");
                        location.reload();
                    } else {
                        alert("Error: " + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>
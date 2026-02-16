<?php
session_start();
require_once '../db.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->connect();

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $stock = $_POST['stock'];

    $query = "INSERT INTO products (name, price, category_id, stock) VALUES (:name, :price, :category_id, :stock)";
    $stmt = $db->prepare($query);
    $stmt->execute([':name' => $name, ':price' => $price, ':category_id' => $category_id, ':stock' => $stock]);
    header("Location: admin.php"); 
    exit();
}

// Handle Restock
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['restock_product'])) {
    $id = $_POST['id'];
    $quantity_to_add = $_POST['quantity_added'];
    
    $query = "UPDATE products SET stock = stock + :qty WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->execute([':qty' => $quantity_to_add, ':id' => $id]);
    header("Location: admin.php");
    exit();
}

// Handle Status Toggle (Enable/Disable logic inside same file or external)
// Note: Normally handled by toggle_availability.php, but let's ensure the UI triggers it.

$query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.name ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cat_query = "SELECT * FROM categories";
$cat_stmt = $db->prepare($cat_query);
$cat_stmt->execute();
$categories = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="brand"><i class="bi bi-shield-lock-fill"></i> Admin</div>
            <a href="admin.php" class="nav-link active"><i class="bi bi-grid"></i> Products</a>
            <a href="reports.php" class="nav-link"><i class="bi bi-graph-up"></i> Reports</a>
            <a href="users.php" class="nav-link"><i class="bi bi-people"></i> Users</a>
            <a href="login.php" class="nav-link logout-link"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
        
        <div class="main-panel">
            <div class="action-bar">
                <div>
                    <div class="header-title">Inventory</div>
                    <small class="text-muted">Manage your product catalog</small>
                </div>
                <!-- 1. FIXED: Button targets correct modal ID -->
                <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addProductModal">+ Add Item</button>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $prod): ?>
                    <tr>
                        <td><div class="fw-bold"><?= $prod['name'] ?></div></td>
                        <td><?= $prod['category_name'] ?></td>
                        <td class="fw-bold">₱<?= number_format($prod['price'], 2) ?></td>
                        <td>
                            <span class="<?= $prod['stock'] <= 5 ? 'text-danger fw-bold' : '' ?>">
                                <?= $prod['stock'] ?>
                            </span>
                        </td>
                        <td>
                            <!-- 3. FIXED: Status is now a Form Button -->
                            <form method="POST" action="toggle_availability.php" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $prod['id'] ?>">
                                <input type="hidden" name="status" value="<?= $prod['is_available'] ? 0 : 1 ?>">
                                <button type="submit" class="border-0 bg-transparent p-0" style="cursor: pointer;">
                                    <span class="status-badge <?= $prod['is_available'] ? 'status-active' : 'status-disabled' ?>">
                                        <?= $prod['is_available'] ? 'Active' : 'Disabled' ?>
                                    </span>
                                </button>
                            </form>
                        </td>
                        <td>
                            <!-- 2. FIXED: Function name matches JS -->
                            <button class="btn btn-light btn-sm rounded-pill border" onclick="openRestock(<?= $prod['id'] ?>, '<?= addslashes($prod['name']) ?>')">
                                <i class="bi bi-plus-lg"></i> Restock
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 1. FIXED: ADD PRODUCT MODAL (This was missing) -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Add New Product</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Product Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label small text-muted fw-bold">Price</label>
                                <input type="number" step="0.01" name="price" class="form-control" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label small text-muted fw-bold">Initial Stock</label>
                                <input type="number" name="stock" class="form-control" value="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-muted fw-bold">Category</label>
                            <select name="category_id" class="form-select">
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="add_product" class="btn-primary-custom w-100 mt-3">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- RESTOCK MODAL -->
    <div class="modal fade" id="restockModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Restock Inventory</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body pt-2">
                        <input type="hidden" name="id" id="modal-id">
                        <p class="text-muted small mb-3" id="modal-name"></p>
                        
                        <div class="mb-3">
                            <input type="number" name="quantity_added" class="form-control form-control-lg text-center fw-bold" placeholder="0" required min="1">
                            <small class="text-muted d-block text-center mt-1">Quantity to add</small>
                        </div>
                        
                        <button type="submit" name="restock_product" class="btn-primary-custom w-100">Confirm Add</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 2. FIXED: Function name adjusted to 'openRestock' to match HTML onclick
        function openRestock(id, name) {
            document.getElementById('modal-id').value = id;
            document.getElementById('modal-name').innerText = "Updating stock for: " + name;
            new bootstrap.Modal(document.getElementById('restockModal')).show();
        }

        // WebSocket for Realtime Updates
        const wsProtocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
        const wsHost = window.location.hostname;
        
        try {
            const conn = new WebSocket(wsProtocol + wsHost + ':8080');
            conn.onopen = () => console.log("Admin Connected");
            
            conn.onmessage = function(e) {
                const data = JSON.parse(e.data);
                if (data.type === 'NEW_ORDER' || data.type === 'VOID_ORDER') {
                    location.reload(); 
                }
            };
        } catch(e) {
            console.error("WebSocket Error:", e);
        }
    </script>
</body>
</html> 
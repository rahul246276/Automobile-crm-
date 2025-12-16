<?php
require_once 'config/config.php';
requireRole(['admin', 'sales_executive', 'accountant']);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderNumber = generateCode('SO', 'sales_orders', 'order_number');
    $salePrice = floatval($_POST['sale_price']);
    $discount = floatval($_POST['discount'] ?? 0);
    $finalAmount = $salePrice - $discount;
    $taxAmount = $finalAmount * 0.18; // 18% GST
    $totalAmount = $finalAmount + $taxAmount;
    
    $data = [
        $orderNumber,
        $_POST['lead_id'] ?? null,
        $_POST['customer_id'],
        sanitize($_POST['vehicle_make']),
        sanitize($_POST['vehicle_model']),
        sanitize($_POST['variant'] ?? ''),
        sanitize($_POST['color'] ?? ''),
        $salePrice,
        $discount,
        $finalAmount,
        $taxAmount,
        $totalAmount,
        $_POST['payment_status'] ?? 'pending',
        $_POST['delivery_status'] ?? 'pending',
        $_POST['delivery_date'] ?? null,
        $_SESSION['user_role'] === 'sales_executive' ? $_SESSION['user_id'] : ($_POST['sales_executive_id'] ?? null),
        sanitize($_POST['notes'] ?? '')
    ];
    
    $result = executeQuery(
        "INSERT INTO sales_orders (order_number, lead_id, customer_id, vehicle_make, vehicle_model, variant, color, sale_price, discount, final_amount, tax_amount, total_amount, payment_status, delivery_status, delivery_date, sales_executive_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        $data
    );
    
    $orderId = getDBConnection()->insert_id;
    
    // Update lead status if linked
    if (!empty($_POST['lead_id'])) {
        executeQuery("UPDATE leads SET status = 'closed_won' WHERE id = ?", [$_POST['lead_id']]);
    }
    
    logActivity('create', 'sales_order', $orderId, 'Sales order created: ' . $orderNumber);
    header('Location: sales_orders.php?success=Sales order created successfully');
    exit;
}

if ($action === 'edit' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $salePrice = floatval($_POST['sale_price']);
    $discount = floatval($_POST['discount'] ?? 0);
    $finalAmount = $salePrice - $discount;
    $taxAmount = $finalAmount * 0.18;
    $totalAmount = $finalAmount + $taxAmount;
    
    $data = [
        sanitize($_POST['vehicle_make']),
        sanitize($_POST['vehicle_model']),
        sanitize($_POST['variant'] ?? ''),
        sanitize($_POST['color'] ?? ''),
        $salePrice,
        $discount,
        $finalAmount,
        $taxAmount,
        $totalAmount,
        $_POST['payment_status'],
        $_POST['delivery_status'],
        $_POST['delivery_date'] ?? null,
        sanitize($_POST['notes'] ?? ''),
        $id
    ];
    
    executeQuery(
        "UPDATE sales_orders SET vehicle_make=?, vehicle_model=?, variant=?, color=?, sale_price=?, discount=?, final_amount=?, tax_amount=?, total_amount=?, payment_status=?, delivery_status=?, delivery_date=?, notes=? WHERE id=?",
        $data
    );
    
    logActivity('update', 'sales_order', $id, 'Sales order updated');
    header('Location: sales_orders.php?success=Sales order updated successfully');
    exit;
}

$search = $_GET['search'] ?? '';
$orders = [];
if ($action === 'list') {
    if ($search) {
        $orders = fetchAll(
            "SELECT so.*, c.first_name, c.last_name, c.phone, u.full_name as sales_executive_name FROM sales_orders so JOIN customers c ON so.customer_id = c.id LEFT JOIN users u ON so.sales_executive_id = u.id WHERE so.order_number LIKE ? OR c.first_name LIKE ? OR c.phone LIKE ? ORDER BY so.id DESC",
            ["%$search%", "%$search%", "%$search%"]
        );
    } else {
        $orders = fetchAll("SELECT so.*, c.first_name, c.last_name, c.phone, u.full_name as sales_executive_name FROM sales_orders so JOIN customers c ON so.customer_id = c.id LEFT JOIN users u ON so.sales_executive_id = u.id ORDER BY so.id DESC LIMIT 50");
    }
}

$order = null;
$customers = [];
$leads = [];
$salesExecutives = [];

if ($id) {
    $order = fetchOne("SELECT * FROM sales_orders WHERE id = ?", [$id]);
}

if ($action === 'add') {
    $leadId = $_GET['lead_id'] ?? null;
    if ($leadId) {
        $lead = fetchOne("SELECT * FROM leads WHERE id = ?", [$leadId]);
    }
}

$customers = fetchAll("SELECT id, customer_code, first_name, last_name, phone FROM customers ORDER BY first_name");
$salesExecutives = fetchAll("SELECT id, full_name FROM users WHERE role = 'sales_executive' AND status = 'active'");
$openLeads = fetchAll("SELECT id, lead_code, first_name, last_name, phone, interested_vehicle_make, interested_vehicle_model FROM leads WHERE status NOT IN ('closed_won', 'closed_lost') ORDER BY id DESC");

$pageTitle = 'Sales Orders';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_GET['success']; ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-shopping-cart me-2"></i>Sales Orders</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Create Sales Order</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="mb-3">
            <div class="row">
                <div class="col-md-10">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search by order number, customer name, or phone..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Delivery Status</th>
                        <th>Sales Executive</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No sales orders found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?php echo $o['order_number']; ?></td>
                        <td><?php echo htmlspecialchars($o['first_name'] . ' ' . $o['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($o['vehicle_make'] . ' ' . $o['vehicle_model']); ?></td>
                        <td><?php echo formatCurrency($o['total_amount']); ?></td>
                        <td><span class="badge status-<?php echo $o['payment_status']; ?>"><?php echo ucfirst($o['payment_status']); ?></span></td>
                        <td><span class="badge status-<?php echo $o['delivery_status']; ?>"><?php echo ucfirst($o['delivery_status']); ?></span></td>
                        <td><?php echo htmlspecialchars($o['sales_executive_name'] ?? '-'); ?></td>
                        <td>
                            <a href="?action=view&id=<?php echo $o['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            <a href="?action=edit&id=<?php echo $o['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<h2 class="mb-4"><i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $action === 'add' ? 'Create' : 'Edit'; ?> Sales Order</h2>

<div class="card">
    <div class="card-body">
        <form method="POST" id="salesOrderForm">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Customer *</label>
                    <select class="form-select" name="customer_id" id="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($order['customer_id'] ?? '') == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['customer_code'] . ' - ' . $c['first_name'] . ' ' . $c['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Link to Lead (Optional)</label>
                    <select class="form-select" name="lead_id" id="lead_id">
                        <option value="">No Lead</option>
                        <?php foreach ($openLeads as $l): ?>
                        <option value="<?php echo $l['id']; ?>" <?php echo (($order['lead_id'] ?? ($leadId ?? '')) == $l['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($l['lead_code'] . ' - ' . $l['first_name'] . ' ' . $l['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Vehicle Make *</label>
                    <input type="text" class="form-control" name="vehicle_make" id="vehicle_make" value="<?php echo htmlspecialchars(($order['vehicle_make'] ?? $lead['interested_vehicle_make'] ?? '')); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Vehicle Model *</label>
                    <input type="text" class="form-control" name="vehicle_model" id="vehicle_model" value="<?php echo htmlspecialchars(($order['vehicle_model'] ?? $lead['interested_vehicle_model'] ?? '')); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Variant</label>
                    <input type="text" class="form-control" name="variant" value="<?php echo htmlspecialchars($order['variant'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Color</label>
                    <input type="text" class="form-control" name="color" value="<?php echo htmlspecialchars($order['color'] ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Sale Price (₹) *</label>
                    <input type="number" class="form-control currency-input" name="sale_price" id="sale_price" value="<?php echo $order['sale_price'] ?? ''; ?>" step="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Discount (₹)</label>
                    <input type="number" class="form-control currency-input" name="discount" id="discount" value="<?php echo $order['discount'] ?? 0; ?>" step="0.01">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-4">
                    <strong>Final Amount: <span id="final_amount">₹0.00</span></strong>
                </div>
                <div class="col-md-4">
                    <strong>Tax (18% GST): <span id="tax_amount">₹0.00</span></strong>
                </div>
                <div class="col-md-4">
                    <strong>Total Amount: <span id="total_amount">₹0.00</span></strong>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Payment Status</label>
                    <select class="form-select" name="payment_status">
                        <option value="pending" <?php echo ($order['payment_status'] ?? 'pending') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="partial" <?php echo ($order['payment_status'] ?? '') == 'partial' ? 'selected' : ''; ?>>Partial</option>
                        <option value="paid" <?php echo ($order['payment_status'] ?? '') == 'paid' ? 'selected' : ''; ?>>Paid</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Delivery Status</label>
                    <select class="form-select" name="delivery_status">
                        <option value="pending" <?php echo ($order['delivery_status'] ?? 'pending') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="ready" <?php echo ($order['delivery_status'] ?? '') == 'ready' ? 'selected' : ''; ?>>Ready</option>
                        <option value="delivered" <?php echo ($order['delivery_status'] ?? '') == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Delivery Date</label>
                    <input type="date" class="form-control" name="delivery_date" value="<?php echo $order['delivery_date'] ?? ''; ?>">
                </div>
            </div>
            <?php if ($_SESSION['user_role'] === 'admin' && $action === 'add'): ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Sales Executive</label>
                    <select class="form-select" name="sales_executive_id">
                        <option value="">Unassigned</option>
                        <?php foreach ($salesExecutives as $se): ?>
                        <option value="<?php echo $se['id']; ?>"><?php echo htmlspecialchars($se['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($order['notes'] ?? ''); ?></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save</button>
                <a href="sales_orders.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function calculateTotals() {
        const salePrice = parseFloat(document.getElementById('sale_price').value) || 0;
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const finalAmount = salePrice - discount;
        const taxAmount = finalAmount * 0.18;
        const totalAmount = finalAmount + taxAmount;
        
        document.getElementById('final_amount').textContent = '₹' + finalAmount.toFixed(2);
        document.getElementById('tax_amount').textContent = '₹' + taxAmount.toFixed(2);
        document.getElementById('total_amount').textContent = '₹' + totalAmount.toFixed(2);
    }
    
    document.getElementById('sale_price').addEventListener('input', calculateTotals);
    document.getElementById('discount').addEventListener('input', calculateTotals);
    calculateTotals();
    
    // Auto-fill vehicle details from lead
    document.getElementById('lead_id').addEventListener('change', function() {
        const leadId = this.value;
        if (leadId) {
            // In a real app, you'd fetch lead details via AJAX
            // For now, this is handled server-side
        }
    });
});
</script>

<?php elseif ($action === 'view' && $order): ?>
<h2 class="mb-4"><i class="fas fa-eye me-2"></i>Sales Order Details</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $order['order_number']; ?></h5>
            </div>
            <div class="card-body">
                <?php
                $customer = fetchOne("SELECT * FROM customers WHERE id = ?", [$order['customer_id']]);
                ?>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Customer:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name'] . ' (' . $customer['phone'] . ')'); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Vehicle:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($order['vehicle_make'] . ' ' . $order['vehicle_model'] . ($order['variant'] ? ' - ' . $order['variant'] : '')); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Sale Price:</strong></div>
                    <div class="col-md-6"><?php echo formatCurrency($order['sale_price']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Discount:</strong></div>
                    <div class="col-md-6"><?php echo formatCurrency($order['discount']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Final Amount:</strong></div>
                    <div class="col-md-6"><?php echo formatCurrency($order['final_amount']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Tax (GST 18%):</strong></div>
                    <div class="col-md-6"><?php echo formatCurrency($order['tax_amount']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Total Amount:</strong></div>
                    <div class="col-md-6"><strong><?php echo formatCurrency($order['total_amount']); ?></strong></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Payment Status:</strong></div>
                    <div class="col-md-6"><span class="badge status-<?php echo $order['payment_status']; ?>"><?php echo ucfirst($order['payment_status']); ?></span></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Delivery Status:</strong></div>
                    <div class="col-md-6"><span class="badge status-<?php echo $order['delivery_status']; ?>"><?php echo ucfirst($order['delivery_status']); ?></span></div>
                </div>
                <div class="mt-3">
                    <a href="?action=edit&id=<?php echo $order['id']; ?>" class="btn btn-warning"><i class="fas fa-edit me-2"></i>Edit</a>
                    <a href="payments.php?action=add&type=sale&related_id=<?php echo $order['id']; ?>&customer_id=<?php echo $order['customer_id']; ?>" class="btn btn-success"><i class="fas fa-money-bill-wave me-2"></i>Record Payment</a>
                    <a href="sales_orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>


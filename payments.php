<?php
require_once 'config/config.php';
requireRole(['admin', 'accountant']);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation
    if (empty($_POST['customer_id']) || empty($_POST['payment_type']) || empty($_POST['related_id']) || empty($_POST['amount']) || empty($_POST['payment_method']) || empty($_POST['payment_date'])) {
        header('Location: payments.php?action=add&error=Please fill all required fields');
        exit;
    }
    
    $amount = floatval($_POST['amount']);
    if ($amount <= 0) {
        header('Location: payments.php?action=add&error=Payment amount must be greater than zero');
        exit;
    }
    
    $paymentNumber = generateCode('PAY', 'payments', 'payment_number');
    
    $data = [
        $paymentNumber,
        intval($_POST['customer_id']),
        $_POST['payment_type'],
        intval($_POST['related_id']),
        $amount,
        $_POST['payment_method'],
        $_POST['payment_date'],
        sanitize($_POST['notes'] ?? ''),
        $_SESSION['user_id']
    ];
    
    try {
        executeQuery(
            "INSERT INTO payments (payment_number, customer_id, payment_type, related_id, amount, payment_method, payment_date, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            $data
        );
        
        // Update payment status in related entity
        if ($_POST['payment_type'] === 'sale') {
            $order = fetchOne("SELECT total_amount FROM sales_orders WHERE id = ?", [intval($_POST['related_id'])]);
            if ($order) {
                $paidAmount = fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE payment_type = 'sale' AND related_id = ?", [intval($_POST['related_id'])])['total'];
                if ($paidAmount >= $order['total_amount']) {
                    executeQuery("UPDATE sales_orders SET payment_status = 'paid' WHERE id = ?", [intval($_POST['related_id'])]);
                } else {
                    executeQuery("UPDATE sales_orders SET payment_status = 'partial' WHERE id = ?", [intval($_POST['related_id'])]);
                }
            }
        } elseif ($_POST['payment_type'] === 'service') {
            // Update service job card payment status if needed
            $jobCard = fetchOne("SELECT id FROM service_job_cards WHERE id = ?", [intval($_POST['related_id'])]);
            if ($jobCard) {
                // Service payment tracking can be added here if needed
            }
        }
        
        logActivity('create', 'payment', null, 'Payment recorded: ' . $paymentNumber);
        header('Location: payments.php?success=Payment recorded successfully');
        exit;
    } catch (Exception $e) {
        header('Location: payments.php?action=add&error=Error recording payment: ' . urlencode($e->getMessage()));
        exit;
    }
}

$search = $_GET['search'] ?? '';
$paymentTypeFilter = $_GET['payment_type'] ?? '';
$payments = [];

if ($action === 'list') {
    $where = "1=1";
    $params = [];
    
    if ($paymentTypeFilter) {
        $where .= " AND payment_type = ?";
        $params[] = $paymentTypeFilter;
    }
    
    if ($search) {
        $where .= " AND (p.payment_number LIKE ? OR c.first_name LIKE ? OR c.phone LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    }
    
    $payments = fetchAll(
        "SELECT p.*, c.first_name, c.last_name, c.phone, u.full_name as created_by_name FROM payments p JOIN customers c ON p.customer_id = c.id LEFT JOIN users u ON p.created_by = u.id WHERE $where ORDER BY p.created_at DESC LIMIT 100",
        $params
    );
}

$customers = [];
$relatedItems = [];

if ($action === 'add') {
    $customers = fetchAll("SELECT id, customer_code, first_name, last_name, phone FROM customers ORDER BY first_name");
    
    $type = $_GET['type'] ?? '';
    $relatedId = $_GET['related_id'] ?? null;
    $customerId = $_GET['customer_id'] ?? null;
    
    if ($type === 'sale') {
        if ($relatedId) {
            $relatedItems = fetchAll("SELECT id, order_number, total_amount, customer_id, (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'sale' AND related_id = sales_orders.id) as paid_amount FROM sales_orders WHERE id = ?", [$relatedId]);
            // Auto-set customer_id from related item if not provided
            if (!$customerId && !empty($relatedItems[0])) {
                $customerId = $relatedItems[0]['customer_id'];
            }
        } else {
            if ($customerId) {
                $relatedItems = fetchAll("SELECT id, order_number, total_amount, customer_id, (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'sale' AND related_id = sales_orders.id) as paid_amount FROM sales_orders WHERE customer_id = ? ORDER BY id DESC LIMIT 50", [$customerId]);
            } else {
                $relatedItems = fetchAll("SELECT id, order_number, total_amount, customer_id, (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'sale' AND related_id = sales_orders.id) as paid_amount FROM sales_orders ORDER BY id DESC LIMIT 50");
            }
        }
    } elseif ($type === 'service') {
        if ($relatedId) {
            $relatedItems = fetchAll("SELECT sjc.id, sjc.job_card_number as order_number, sjc.customer_id, (SELECT COALESCE(SUM(si.total_price), 0) FROM service_items si WHERE si.job_card_id = sjc.id) as total_amount, (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'service' AND related_id = sjc.id) as paid_amount FROM service_job_cards sjc WHERE sjc.id = ?", [$relatedId]);
            // Auto-set customer_id from related item if not provided
            if (!$customerId && !empty($relatedItems[0])) {
                $customerId = $relatedItems[0]['customer_id'];
            }
        } else {
            if ($customerId) {
                $relatedItems = fetchAll("SELECT sjc.id, sjc.job_card_number as order_number, sjc.customer_id, (SELECT COALESCE(SUM(si.total_price), 0) FROM service_items si WHERE si.job_card_id = sjc.id) as total_amount, (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'service' AND related_id = sjc.id) as paid_amount FROM service_job_cards sjc WHERE sjc.customer_id = ? ORDER BY sjc.id DESC LIMIT 50", [$customerId]);
            } else {
                $relatedItems = fetchAll("SELECT sjc.id, sjc.job_card_number as order_number, sjc.customer_id, (SELECT COALESCE(SUM(si.total_price), 0) FROM service_items si WHERE si.job_card_id = sjc.id) as total_amount, (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_type = 'service' AND related_id = sjc.id) as paid_amount FROM service_job_cards sjc ORDER BY sjc.id DESC LIMIT 50");
            }
        }
    }
    
    // Store customer_id for use in form
    $selectedCustomerId = $customerId ?? null;
} else {
    $selectedCustomerId = null;
}

$pageTitle = 'Payments';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo htmlspecialchars($_GET['success']); ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo htmlspecialchars($_GET['error']); ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-money-bill-wave me-2"></i>Payments</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Record Payment</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="mb-3">
            <div class="row">
                <div class="col-md-4">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="payment_type">
                        <option value="">All Types</option>
                        <option value="sale" <?php echo $paymentTypeFilter === 'sale' ? 'selected' : ''; ?>>Sale</option>
                        <option value="service" <?php echo $paymentTypeFilter === 'service' ? 'selected' : ''; ?>>Service</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-3 text-end">
                    <a href="payments.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Payment #</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Payment Date</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No payments found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?php echo $p['payment_number']; ?></td>
                        <td><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></td>
                        <td><span class="badge bg-info"><?php echo ucfirst($p['payment_type']); ?></span></td>
                        <td><?php echo formatCurrency($p['amount']); ?></td>
                        <td><?php echo ucwords(str_replace('_', ' ', $p['payment_method'])); ?></td>
                        <td><?php echo formatDate($p['payment_date']); ?></td>
                        <td><?php echo htmlspecialchars($p['created_by_name'] ?? '-'); ?></td>
                        <td>
                            <a href="?action=view&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'add'): ?>
<h2 class="mb-4"><i class="fas fa-plus me-2"></i>Record Payment</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Customer *</label>
                    <select class="form-select" name="customer_id" id="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo (isset($selectedCustomerId) && $selectedCustomerId == $c['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['customer_code'] . ' - ' . $c['first_name'] . ' ' . $c['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Payment Type *</label>
                    <select class="form-select" name="payment_type" id="payment_type" required>
                        <option value="sale" <?php echo (($_GET['type'] ?? $_POST['payment_type'] ?? '') === 'sale') ? 'selected' : ''; ?>>Sale</option>
                        <option value="service" <?php echo (($_GET['type'] ?? $_POST['payment_type'] ?? '') === 'service') ? 'selected' : ''; ?>>Service</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Related Order/Job Card *</label>
                    <select class="form-select" name="related_id" id="related_id" required>
                        <option value="">Select...</option>
                        <?php if (!empty($relatedItems)): ?>
                        <?php foreach ($relatedItems as $item): ?>
                        <?php 
                        $itemKey = 'order_number';
                        $itemLabel = ($_GET['type'] ?? $type) === 'sale' ? 'Order' : 'Job Card';
                        $pendingAmount = ($item['total_amount'] ?? 0) - ($item['paid_amount'] ?? 0);
                        $selected = isset($_GET['related_id']) && $_GET['related_id'] == $item['id'] ? 'selected' : '';
                        ?>
                        <option value="<?php echo $item['id']; ?>" data-amount="<?php echo $pendingAmount; ?>" <?php echo $selected; ?>>
                            <?php echo $itemLabel . ': ' . $item[$itemKey] . ' (Pending: ' . formatCurrency($pendingAmount) . ')'; ?>
                        </option>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted">Select the related <?php echo ($_GET['type'] ?? '') === 'sale' ? 'sales order' : 'job card'; ?></small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Amount (₹) *</label>
                    <input type="number" class="form-control currency-input" name="amount" id="amount" step="0.01" value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Payment Method *</label>
                    <select class="form-select" name="payment_method" required>
                        <option value="cash" <?php echo ($_POST['payment_method'] ?? '') === 'cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="card" <?php echo ($_POST['payment_method'] ?? '') === 'card' ? 'selected' : ''; ?>>Card</option>
                        <option value="upi" <?php echo ($_POST['payment_method'] ?? '') === 'upi' ? 'selected' : ''; ?>>UPI</option>
                        <option value="cheque" <?php echo ($_POST['payment_method'] ?? '') === 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                        <option value="bank_transfer" <?php echo ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="other" <?php echo ($_POST['payment_method'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Payment Date *</label>
                    <input type="date" class="form-control" name="payment_date" value="<?php echo htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')); ?>" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Record Payment</button>
                <a href="payments.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('related_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const pendingAmount = parseFloat(selectedOption.getAttribute('data-amount')) || 0;
    document.getElementById('amount').value = pendingAmount > 0 ? pendingAmount.toFixed(2) : '';
    document.getElementById('amount').max = pendingAmount;
});
</script>

<?php endif; ?>
<?php include 'includes/footer.php'; ?>


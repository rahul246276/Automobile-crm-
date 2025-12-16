<?php
require_once 'config/config.php';
requireRole(['admin', 'service_advisor', 'technician']);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobCardNumber = generateCode('JC', 'service_job_cards', 'job_card_number');
    
    $data = [
        $jobCardNumber,
        $_POST['customer_id'],
        $_POST['vehicle_id'],
        $_POST['service_type'],
        $_POST['priority'] ?? 'normal',
        sanitize($_POST['issues_reported'] ?? ''),
        $_POST['odometer_reading'] ?? 0,
        $_POST['estimated_cost'] ?? null,
        $_POST['estimated_delivery_date'] ?? null,
        $_SESSION['user_role'] === 'service_advisor' ? $_SESSION['user_id'] : ($_POST['service_advisor_id'] ?? null),
        'pending'
    ];
    
    $result = executeQuery(
        "INSERT INTO service_job_cards (job_card_number, customer_id, vehicle_id, service_type, priority, issues_reported, odometer_reading, estimated_cost, estimated_delivery_date, service_advisor_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        $data
    );
    
    $jobCardId = getDBConnection()->insert_id;
    
    // Assign technician if provided
    if (!empty($_POST['technician_id'])) {
        executeQuery(
            "INSERT INTO technician_assignments (job_card_id, technician_id) VALUES (?, ?)",
            [$jobCardId, $_POST['technician_id']]
        );
        executeQuery("UPDATE service_job_cards SET status = 'in_progress' WHERE id = ?", [$jobCardId]);
    }
    
    logActivity('create', 'service_job_card', $jobCardId, 'Service job card created: ' . $jobCardNumber);
    header('Location: service_job_cards.php?success=Job card created successfully');
    exit;
}

if ($action === 'edit' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['service_type'],
        $_POST['priority'],
        sanitize($_POST['issues_reported'] ?? ''),
        $_POST['odometer_reading'] ?? 0,
        $_POST['estimated_cost'] ?? null,
        $_POST['estimated_delivery_date'] ?? null,
        $_POST['status'],
        $id
    ];
    
    executeQuery(
        "UPDATE service_job_cards SET service_type=?, priority=?, issues_reported=?, odometer_reading=?, estimated_cost=?, estimated_delivery_date=?, status=? WHERE id=?",
        $data
    );
    
    // Update technician assignment
    if (isset($_POST['technician_id']) && $_POST['technician_id']) {
        // Remove existing assignments
        executeQuery("DELETE FROM technician_assignments WHERE job_card_id = ?", [$id]);
        // Add new assignment
        executeQuery(
            "INSERT INTO technician_assignments (job_card_id, technician_id) VALUES (?, ?)",
            [$id, $_POST['technician_id']]
        );
    }
    
    logActivity('update', 'service_job_card', $id, 'Service job card updated');
    header('Location: service_job_cards.php?success=Job card updated successfully');
    exit;
}

if ($action === 'add_item' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobCardId = $_POST['job_card_id'];
    $quantity = intval($_POST['quantity']);
    $unitPrice = floatval($_POST['unit_price']);
    $totalPrice = $quantity * $unitPrice;
    
    executeQuery(
        "INSERT INTO service_items (job_card_id, item_name, item_type, quantity, unit_price, total_price, notes) VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$jobCardId, sanitize($_POST['item_name']), $_POST['item_type'], $quantity, $unitPrice, $totalPrice, sanitize($_POST['notes'] ?? '')]
    );
    
    header('Location: service_job_cards.php?action=view&id=' . $jobCardId . '&success=Item added successfully');
    exit;
}

if ($action === 'delete_item' && $_GET['item_id']) {
    $itemId = intval($_GET['item_id']);
    $item = fetchOne("SELECT job_card_id FROM service_items WHERE id = ?", [$itemId]);
    if ($item) {
        $jobCardId = $item['job_card_id'];
        executeQuery("DELETE FROM service_items WHERE id = ?", [$itemId]);
        header('Location: service_job_cards.php?action=view&id=' . $jobCardId . '&success=Item deleted successfully');
        exit;
    } else {
        header('Location: service_job_cards.php?error=Item not found');
        exit;
    }
}

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$jobCards = [];

if ($action === 'list') {
    $where = "1=1";
    $params = [];
    
    if ($statusFilter) {
        $where .= " AND sjc.status = ?";
        $params[] = $statusFilter;
    }
    
    if ($search) {
        $where .= " AND (sjc.job_card_number LIKE ? OR c.first_name LIKE ? OR v.vehicle_number LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    }
    
    if ($_SESSION['user_role'] === 'technician') {
        $where .= " AND EXISTS (SELECT 1 FROM technician_assignments ta WHERE ta.job_card_id = sjc.id AND ta.technician_id = ?)";
        $params[] = $_SESSION['user_id'];
    }
    
    $jobCards = fetchAll(
        "SELECT sjc.*, c.first_name, c.last_name, c.phone, v.vehicle_number, v.make, v.model, u.full_name as service_advisor_name FROM service_job_cards sjc JOIN customers c ON sjc.customer_id = c.id JOIN vehicles v ON sjc.vehicle_id = v.id LEFT JOIN users u ON sjc.service_advisor_id = u.id WHERE $where ORDER BY sjc.created_at DESC LIMIT 100",
        $params
    );
}

$jobCard = null;
$customers = [];
$vehicles = [];
$technicians = [];
$serviceAdvisors = [];

if ($id) {
    $jobCard = fetchOne("SELECT * FROM service_job_cards WHERE id = ?", [$id]);
    if ($jobCard) {
        $vehicles = fetchAll("SELECT * FROM vehicles WHERE customer_id = ?", [$jobCard['customer_id']]);
    }
} elseif ($action === 'add') {
    // For add action, vehicles will be loaded via AJAX when customer is selected
}

$customers = fetchAll("SELECT id, customer_code, first_name, last_name, phone FROM customers ORDER BY first_name");
$technicians = fetchAll("SELECT id, full_name FROM users WHERE role = 'technician' AND status = 'active'");
$serviceAdvisors = fetchAll("SELECT id, full_name FROM users WHERE role = 'service_advisor' AND status = 'active'");

$pageTitle = 'Service Job Cards';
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
    <h2><i class="fas fa-wrench me-2"></i>Service Job Cards</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Create Job Card</a>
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
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo $statusFilter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="quality_check" <?php echo $statusFilter === 'quality_check' ? 'selected' : ''; ?>>Quality Check</option>
                        <option value="ready" <?php echo $statusFilter === 'ready' ? 'selected' : ''; ?>>Ready</option>
                        <option value="delivered" <?php echo $statusFilter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-3 text-end">
                    <a href="service_job_cards.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Job Card #</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Service Type</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Estimated Cost</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jobCards)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No job cards found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($jobCards as $jc): ?>
                    <tr>
                        <td><?php echo $jc['job_card_number']; ?></td>
                        <td><?php echo htmlspecialchars($jc['first_name'] . ' ' . $jc['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($jc['vehicle_number']); ?></td>
                        <td><?php echo ucwords(str_replace('_', ' ', $jc['service_type'])); ?></td>
                        <td><span class="badge priority-<?php echo $jc['priority']; ?>"><?php echo ucfirst($jc['priority']); ?></span></td>
                        <td><span class="badge status-<?php echo str_replace('_', '-', $jc['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $jc['status'])); ?></span></td>
                        <td><?php echo $jc['estimated_cost'] ? formatCurrency($jc['estimated_cost']) : '-'; ?></td>
                        <td>
                            <a href="?action=view&id=<?php echo $jc['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            <a href="?action=edit&id=<?php echo $jc['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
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
<h2 class="mb-4"><i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $action === 'add' ? 'Create' : 'Edit'; ?> Job Card</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Customer *</label>
                    <select class="form-select" name="customer_id" id="customer_id" required <?php echo $action === 'edit' ? 'disabled' : ''; ?>>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($jobCard['customer_id'] ?? '') == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['customer_code'] . ' - ' . $c['first_name'] . ' ' . $c['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="customer_id" value="<?php echo $jobCard['customer_id']; ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Vehicle *</label>
                    <select class="form-select" name="vehicle_id" id="vehicle_id" required>
                        <option value="">Select Customer First</option>
                        <?php 
                        $vehicleList = ($action === 'edit' && !empty($jobCard)) ? $vehicles : [];
                        foreach ($vehicleList as $v): 
                        ?>
                        <option value="<?php echo $v['id']; ?>" <?php echo ($jobCard['vehicle_id'] ?? '') == $v['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($v['vehicle_number'] . ' - ' . $v['make'] . ' ' . $v['model']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Service Type *</label>
                    <select class="form-select" name="service_type" required>
                        <option value="regular_service" <?php echo ($jobCard['service_type'] ?? '') == 'regular_service' ? 'selected' : ''; ?>>Regular Service</option>
                        <option value="repair" <?php echo ($jobCard['service_type'] ?? '') == 'repair' ? 'selected' : ''; ?>>Repair</option>
                        <option value="accident_repair" <?php echo ($jobCard['service_type'] ?? '') == 'accident_repair' ? 'selected' : ''; ?>>Accident Repair</option>
                        <option value="warranty" <?php echo ($jobCard['service_type'] ?? '') == 'warranty' ? 'selected' : ''; ?>>Warranty</option>
                        <option value="other" <?php echo ($jobCard['service_type'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Priority</label>
                    <select class="form-select" name="priority">
                        <option value="low" <?php echo ($jobCard['priority'] ?? 'normal') == 'low' ? 'selected' : ''; ?>>Low</option>
                        <option value="normal" <?php echo ($jobCard['priority'] ?? 'normal') == 'normal' ? 'selected' : ''; ?>>Normal</option>
                        <option value="high" <?php echo ($jobCard['priority'] ?? 'normal') == 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="urgent" <?php echo ($jobCard['priority'] ?? 'normal') == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Odometer Reading</label>
                    <input type="number" class="form-control" name="odometer_reading" value="<?php echo $jobCard['odometer_reading'] ?? 0; ?>" min="0">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Estimated Cost (₹)</label>
                    <input type="number" class="form-control currency-input" name="estimated_cost" value="<?php echo $jobCard['estimated_cost'] ?? ''; ?>" step="0.01">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Estimated Delivery Date</label>
                    <input type="date" class="form-control" name="estimated_delivery_date" value="<?php echo $jobCard['estimated_delivery_date'] ?? ''; ?>">
                </div>
                <?php if ($action === 'edit'): ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="pending" <?php echo ($jobCard['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo ($jobCard['status'] ?? '') == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="quality_check" <?php echo ($jobCard['status'] ?? '') == 'quality_check' ? 'selected' : ''; ?>>Quality Check</option>
                        <option value="ready" <?php echo ($jobCard['status'] ?? '') == 'ready' ? 'selected' : ''; ?>>Ready</option>
                        <option value="delivered" <?php echo ($jobCard['status'] ?? '') == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="cancelled" <?php echo ($jobCard['status'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($_SESSION['user_role'] === 'admin' && $action === 'add'): ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Service Advisor</label>
                    <select class="form-select" name="service_advisor_id">
                        <option value="">Unassigned</option>
                        <?php foreach ($serviceAdvisors as $sa): ?>
                        <option value="<?php echo $sa['id']; ?>"><?php echo htmlspecialchars($sa['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($action === 'add' || ($action === 'edit' && in_array($jobCard['status'], ['pending', 'in_progress']))): ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Assign Technician</label>
                    <select class="form-select" name="technician_id">
                        <option value="">No Assignment</option>
                        <?php foreach ($technicians as $t): ?>
                        <option value="<?php echo $t['id']; ?>" <?php echo (($action === 'edit' && fetchOne("SELECT technician_id FROM technician_assignments WHERE job_card_id = ?", [$id])['technician_id'] ?? '') == $t['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($t['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Issues Reported</label>
                <textarea class="form-control" name="issues_reported" rows="4"><?php echo htmlspecialchars($jobCard['issues_reported'] ?? ''); ?></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save</button>
                <a href="service_job_cards.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
const customerSelect = document.getElementById('customer_id');
if (customerSelect) {
    customerSelect.addEventListener('change', function() {
        const customerId = this.value;
        const vehicleSelect = document.getElementById('vehicle_id');
        if (customerId) {
            vehicleSelect.innerHTML = '<option value="">Loading...</option>';
            fetch('api/get_vehicles.php?customer_id=' + customerId)
                .then(response => response.json())
                .then(data => {
                    vehicleSelect.innerHTML = '<option value="">Select Vehicle</option>';
                    if (data.length === 0) {
                        vehicleSelect.innerHTML += '<option value="" disabled>No vehicles found for this customer</option>';
                    } else {
                        data.forEach(vehicle => {
                            const option = document.createElement('option');
                            option.value = vehicle.id;
                            option.textContent = vehicle.vehicle_number + ' - ' + vehicle.make + ' ' + vehicle.model;
                            vehicleSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    vehicleSelect.innerHTML = '<option value="">Error loading vehicles</option>';
                });
        } else {
            vehicleSelect.innerHTML = '<option value="">Select Customer First</option>';
        }
    });
}
</script>

<?php elseif ($action === 'view' && $jobCard): ?>
<?php
$customer = fetchOne("SELECT * FROM customers WHERE id = ?", [$jobCard['customer_id']]);
$vehicle = fetchOne("SELECT * FROM vehicles WHERE id = ?", [$jobCard['vehicle_id']]);
$assignedTechnician = fetchOne("SELECT u.full_name FROM technician_assignments ta JOIN users u ON ta.technician_id = u.id WHERE ta.job_card_id = ?", [$jobCard['id']]);
$serviceItems = fetchAll("SELECT * FROM service_items WHERE job_card_id = ?", [$jobCard['id']]);
$totalCost = array_sum(array_column($serviceItems, 'total_price'));
?>
<h2 class="mb-4"><i class="fas fa-eye me-2"></i>Job Card Details</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $jobCard['job_card_number']; ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Customer:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name'] . ' (' . $customer['phone'] . ')'); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Vehicle:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($vehicle['vehicle_number'] . ' - ' . $vehicle['make'] . ' ' . $vehicle['model']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Service Type:</strong></div>
                    <div class="col-md-6"><?php echo ucwords(str_replace('_', ' ', $jobCard['service_type'])); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Priority:</strong></div>
                    <div class="col-md-6"><span class="badge priority-<?php echo $jobCard['priority']; ?>"><?php echo ucfirst($jobCard['priority']); ?></span></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Status:</strong></div>
                    <div class="col-md-6"><span class="badge status-<?php echo str_replace('_', '-', $jobCard['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $jobCard['status'])); ?></span></div>
                </div>
                <?php if ($assignedTechnician): ?>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Assigned Technician:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($assignedTechnician['full_name']); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($jobCard['issues_reported']): ?>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Issues Reported:</strong></div>
                    <div class="col-md-6"><?php echo nl2br(htmlspecialchars($jobCard['issues_reported'])); ?></div>
                </div>
                <?php endif; ?>
                <div class="mt-3">
                    <a href="?action=edit&id=<?php echo $jobCard['id']; ?>" class="btn btn-warning"><i class="fas fa-edit me-2"></i>Edit</a>
                    <a href="service_job_cards.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Service Items</h5>
            </div>
            <div class="card-body">
                <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addItemModal">
                    <i class="fas fa-plus me-2"></i>Add Item
                </button>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Type</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($serviceItems)): ?>
                            <tr>
                                <td colspan="6" class="text-center">No items added</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($serviceItems as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo ucfirst($item['item_type']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo formatCurrency($item['unit_price']); ?></td>
                                <td><?php echo formatCurrency($item['total_price']); ?></td>
                                <td>
                                    <a href="?action=delete_item&item_id=<?php echo $item['id']; ?>" class="btn btn-sm btn-danger btn-delete"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="table-info">
                                <td colspan="4" class="text-end"><strong>Total:</strong></td>
                                <td><strong><?php echo formatCurrency($totalCost); ?></strong></td>
                                <td></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Service Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="job_card_id" value="<?php echo $jobCard['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Item Name *</label>
                        <input type="text" class="form-control" name="item_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Item Type *</label>
                        <select class="form-select" name="item_type" required>
                            <option value="part">Part</option>
                            <option value="labor">Labor</option>
                            <option value="service">Service</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Quantity *</label>
                            <input type="number" class="form-control" name="quantity" value="1" min="1" required>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Unit Price (₹) *</label>
                            <input type="number" class="form-control currency-input" name="unit_price" step="0.01" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="action" value="add_item" class="btn btn-primary">Add Item</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>


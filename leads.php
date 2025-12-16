<?php
require_once 'config/config.php';
requireRole(['admin', 'sales_executive']);

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $leadCode = generateCode('LEAD', 'leads', 'lead_code');
    $customerId = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
    
    $data = [
        $leadCode,
        $customerId,
        sanitize($_POST['first_name']),
        sanitize($_POST['last_name'] ?? ''),
        sanitize($_POST['email'] ?? ''),
        sanitize($_POST['phone']),
        $_POST['source'],
        sanitize($_POST['interested_vehicle_make'] ?? ''),
        sanitize($_POST['interested_vehicle_model'] ?? ''),
        $_POST['status'] ?? 'new_enquiry',
        $_SESSION['user_role'] === 'sales_executive' ? $_SESSION['user_id'] : ($_POST['assigned_to'] ?? null),
        $_POST['estimated_value'] ?? null,
        sanitize($_POST['notes'] ?? ''),
        $_POST['next_followup_date'] ?? null
    ];
    
    executeQuery(
        "INSERT INTO leads (lead_code, customer_id, first_name, last_name, email, phone, source, interested_vehicle_make, interested_vehicle_model, status, assigned_to, estimated_value, notes, next_followup_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        $data
    );
    
    logActivity('create', 'lead', null, 'New lead created: ' . $leadCode);
    header('Location: leads.php?success=Lead added successfully');
    exit;
}

if ($action === 'edit' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        sanitize($_POST['first_name']),
        sanitize($_POST['last_name'] ?? ''),
        sanitize($_POST['email'] ?? ''),
        sanitize($_POST['phone']),
        $_POST['source'],
        sanitize($_POST['interested_vehicle_make'] ?? ''),
        sanitize($_POST['interested_vehicle_model'] ?? ''),
        $_POST['status'],
        $_SESSION['user_role'] === 'admin' ? ($_POST['assigned_to'] ?? null) : fetchOne("SELECT assigned_to FROM leads WHERE id = ?", [$id])['assigned_to'],
        $_POST['estimated_value'] ?? null,
        sanitize($_POST['notes'] ?? ''),
        $_POST['next_followup_date'] ?? null,
        $id
    ];
    
    executeQuery(
        "UPDATE leads SET first_name=?, last_name=?, email=?, phone=?, source=?, interested_vehicle_make=?, interested_vehicle_model=?, status=?, assigned_to=?, estimated_value=?, notes=?, next_followup_date=? WHERE id=?",
        $data
    );
    
    logActivity('update', 'lead', $id, 'Lead updated');
    header('Location: leads.php?success=Lead updated successfully');
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$leads = [];

if ($action === 'list') {
    $where = "1=1";
    $params = [];
    
    if ($statusFilter) {
        $where .= " AND status = ?";
        $params[] = $statusFilter;
    }
    
    if ($search) {
        $where .= " AND (first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ? OR lead_code LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
    }
    
    if ($_SESSION['user_role'] === 'sales_executive') {
        $where .= " AND assigned_to = ?";
        $params[] = $_SESSION['user_id'];
    }
    
    $leads = fetchAll(
        "SELECT l.*, u.full_name as assigned_to_name, c.customer_code FROM leads l LEFT JOIN users u ON l.assigned_to = u.id LEFT JOIN customers c ON l.customer_id = c.id WHERE $where ORDER BY l.created_at DESC LIMIT 100",
        $params
    );
}

$lead = null;
$customers = [];
$salesExecutives = [];
if ($id) {
    $lead = fetchOne("SELECT * FROM leads WHERE id = ?", [$id]);
}
$customers = fetchAll("SELECT id, customer_code, first_name, last_name, phone FROM customers ORDER BY first_name");
$salesExecutives = fetchAll("SELECT id, full_name FROM users WHERE role = 'sales_executive' AND status = 'active'");

$pageTitle = 'Leads';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_GET['success']; ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-user-tie me-2"></i>Leads Management</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Lead</a>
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
                        <option value="new_enquiry" <?php echo $statusFilter === 'new_enquiry' ? 'selected' : ''; ?>>New Enquiry</option>
                        <option value="contacted" <?php echo $statusFilter === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                        <option value="test_drive" <?php echo $statusFilter === 'test_drive' ? 'selected' : ''; ?>>Test Drive</option>
                        <option value="negotiation" <?php echo $statusFilter === 'negotiation' ? 'selected' : ''; ?>>Negotiation</option>
                        <option value="closed_won" <?php echo $statusFilter === 'closed_won' ? 'selected' : ''; ?>>Closed Won</option>
                        <option value="closed_lost" <?php echo $statusFilter === 'closed_lost' ? 'selected' : ''; ?>>Closed Lost</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-3 text-end">
                    <a href="leads.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Lead Code</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Interested Vehicle</th>
                        <th>Source</th>
                        <th>Status</th>
                        <th>Assigned To</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leads)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No leads found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($leads as $l): ?>
                    <tr>
                        <td><?php echo $l['lead_code']; ?></td>
                        <td><?php echo htmlspecialchars($l['first_name'] . ' ' . $l['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($l['phone']); ?></td>
                        <td><?php echo htmlspecialchars(trim(($l['interested_vehicle_make'] ?? '') . ' ' . ($l['interested_vehicle_model'] ?? '')) ?: '-'); ?></td>
                        <td><?php echo ucwords(str_replace('_', ' ', $l['source'])); ?></td>
                        <td><span class="badge status-<?php echo str_replace('_', '-', $l['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $l['status'])); ?></span></td>
                        <td><?php echo htmlspecialchars($l['assigned_to_name'] ?? '-'); ?></td>
                        <td>
                            <a href="?action=view&id=<?php echo $l['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            <a href="?action=edit&id=<?php echo $l['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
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
<h2 class="mb-4"><i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $action === 'add' ? 'Add' : 'Edit'; ?> Lead</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">First Name *</label>
                    <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($lead['first_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Last Name</label>
                    <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($lead['last_name'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone *</label>
                    <input type="text" class="form-control phone-input" name="phone" value="<?php echo htmlspecialchars($lead['phone'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($lead['email'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Lead Source *</label>
                    <select class="form-select" name="source" required>
                        <option value="walk_in" <?php echo ($lead['source'] ?? '') == 'walk_in' ? 'selected' : ''; ?>>Walk In</option>
                        <option value="website" <?php echo ($lead['source'] ?? '') == 'website' ? 'selected' : ''; ?>>Website</option>
                        <option value="phone" <?php echo ($lead['source'] ?? '') == 'phone' ? 'selected' : ''; ?>>Phone</option>
                        <option value="referral" <?php echo ($lead['source'] ?? '') == 'referral' ? 'selected' : ''; ?>>Referral</option>
                        <option value="social_media" <?php echo ($lead['source'] ?? '') == 'social_media' ? 'selected' : ''; ?>>Social Media</option>
                        <option value="other" <?php echo ($lead['source'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Status *</label>
                    <select class="form-select" name="status" required>
                        <option value="new_enquiry" <?php echo ($lead['status'] ?? 'new_enquiry') == 'new_enquiry' ? 'selected' : ''; ?>>New Enquiry</option>
                        <option value="contacted" <?php echo ($lead['status'] ?? '') == 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                        <option value="test_drive" <?php echo ($lead['status'] ?? '') == 'test_drive' ? 'selected' : ''; ?>>Test Drive</option>
                        <option value="negotiation" <?php echo ($lead['status'] ?? '') == 'negotiation' ? 'selected' : ''; ?>>Negotiation</option>
                        <option value="closed_won" <?php echo ($lead['status'] ?? '') == 'closed_won' ? 'selected' : ''; ?>>Closed Won</option>
                        <option value="closed_lost" <?php echo ($lead['status'] ?? '') == 'closed_lost' ? 'selected' : ''; ?>>Closed Lost</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Interested Vehicle Make</label>
                    <input type="text" class="form-control" name="interested_vehicle_make" value="<?php echo htmlspecialchars($lead['interested_vehicle_make'] ?? ''); ?>" placeholder="e.g., Toyota">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Interested Vehicle Model</label>
                    <input type="text" class="form-control" name="interested_vehicle_model" value="<?php echo htmlspecialchars($lead['interested_vehicle_model'] ?? ''); ?>" placeholder="e.g., Camry">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Estimated Value (₹)</label>
                    <input type="number" class="form-control currency-input" name="estimated_value" value="<?php echo $lead['estimated_value'] ?? ''; ?>" step="0.01">
                </div>
            </div>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Assign To</label>
                    <select class="form-select" name="assigned_to">
                        <option value="">Unassigned</option>
                        <?php foreach ($salesExecutives as $se): ?>
                        <option value="<?php echo $se['id']; ?>" <?php echo ($lead['assigned_to'] ?? '') == $se['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($se['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Next Follow-up Date</label>
                    <input type="datetime-local" class="form-control" name="next_followup_date" value="<?php echo $lead['next_followup_date'] ? date('Y-m-d\TH:i', strtotime($lead['next_followup_date'])) : ''; ?>">
                </div>
            </div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" rows="3"><?php echo htmlspecialchars($lead['notes'] ?? ''); ?></textarea>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save</button>
                <a href="leads.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'view' && $lead): ?>
<h2 class="mb-4"><i class="fas fa-eye me-2"></i>Lead Details</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $lead['lead_code']; ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Name:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($lead['first_name'] . ' ' . $lead['last_name']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Phone:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($lead['phone']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Email:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($lead['email'] ?: '-'); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Status:</strong></div>
                    <div class="col-md-6"><span class="badge status-<?php echo str_replace('_', '-', $lead['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $lead['status'])); ?></span></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Interested Vehicle:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars(trim(($lead['interested_vehicle_make'] ?? '') . ' ' . ($lead['interested_vehicle_model'] ?? '')) ?: '-'); ?></div>
                </div>
                <?php if ($lead['estimated_value']): ?>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Estimated Value:</strong></div>
                    <div class="col-md-6"><?php echo formatCurrency($lead['estimated_value']); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($lead['notes']): ?>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Notes:</strong></div>
                    <div class="col-md-6"><?php echo nl2br(htmlspecialchars($lead['notes'])); ?></div>
                </div>
                <?php endif; ?>
                <div class="mt-3">
                    <a href="?action=edit&id=<?php echo $lead['id']; ?>" class="btn btn-warning"><i class="fas fa-edit me-2"></i>Edit</a>
                    <?php if ($lead['status'] !== 'closed_won' && $lead['status'] !== 'closed_lost'): ?>
                    <a href="sales_orders.php?action=add&lead_id=<?php echo $lead['id']; ?>" class="btn btn-success"><i class="fas fa-shopping-cart me-2"></i>Create Sale</a>
                    <?php endif; ?>
                    <a href="leads.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>


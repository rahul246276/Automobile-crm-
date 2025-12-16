<?php
require_once 'config/config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerCode = generateCode('CUST', 'customers', 'customer_code');
    $data = [
        $customerCode,
        sanitize($_POST['first_name']),
        sanitize($_POST['last_name']),
        sanitize($_POST['email'] ?? ''),
        sanitize($_POST['phone']),
        sanitize($_POST['alternate_phone'] ?? ''),
        sanitize($_POST['address'] ?? ''),
        sanitize($_POST['city'] ?? ''),
        sanitize($_POST['state'] ?? ''),
        sanitize($_POST['pincode'] ?? ''),
        $_POST['date_of_birth'] ?? null
    ];
    
    executeQuery(
        "INSERT INTO customers (customer_code, first_name, last_name, email, phone, alternate_phone, address, city, state, pincode, date_of_birth) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        $data
    );
    
    logActivity('create', 'customer', null, 'New customer created: ' . $customerCode);
    header('Location: customers.php?success=Customer added successfully');
    exit;
}

if ($action === 'edit' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        sanitize($_POST['first_name']),
        sanitize($_POST['last_name']),
        sanitize($_POST['email'] ?? ''),
        sanitize($_POST['phone']),
        sanitize($_POST['alternate_phone'] ?? ''),
        sanitize($_POST['address'] ?? ''),
        sanitize($_POST['city'] ?? ''),
        sanitize($_POST['state'] ?? ''),
        sanitize($_POST['pincode'] ?? ''),
        $_POST['date_of_birth'] ?? null,
        $id
    ];
    
    executeQuery(
        "UPDATE customers SET first_name=?, last_name=?, email=?, phone=?, alternate_phone=?, address=?, city=?, state=?, pincode=?, date_of_birth=? WHERE id=?",
        $data
    );
    
    logActivity('update', 'customer', $id, 'Customer updated');
    header('Location: customers.php?success=Customer updated successfully');
    exit;
}

if ($action === 'delete' && $id) {
    executeQuery("DELETE FROM customers WHERE id = ?", [$id]);
    logActivity('delete', 'customer', $id, 'Customer deleted');
    header('Location: customers.php?success=Customer deleted successfully');
    exit;
}

$search = $_GET['search'] ?? '';
$customers = [];
if ($action === 'list') {
    if ($search) {
        $customers = fetchAll(
            "SELECT * FROM customers WHERE first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ? OR customer_code LIKE ? ORDER BY id DESC",
            ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]
        );
    } else {
        $customers = fetchAll("SELECT * FROM customers ORDER BY id DESC LIMIT 50");
    }
}

$customer = null;
if ($id) {
    $customer = fetchOne("SELECT * FROM customers WHERE id = ?", [$id]);
}

$pageTitle = 'Customers';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_GET['success']; ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-users me-2"></i>Customers</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Customer</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="mb-3">
            <div class="row">
                <div class="col-md-10">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search by name, phone, email, or code..." value="<?php echo htmlspecialchars($search); ?>">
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
                        <th>Code</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>City</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No customers found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?php echo $c['customer_code']; ?></td>
                        <td><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['phone']); ?></td>
                        <td><?php echo htmlspecialchars($c['email'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($c['city'] ?: '-'); ?></td>
                        <td>
                            <a href="?action=view&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            <a href="?action=edit&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                            <a href="?action=delete&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger btn-delete"><i class="fas fa-trash"></i></a>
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
<h2 class="mb-4"><i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $action === 'add' ? 'Add' : 'Edit'; ?> Customer</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">First Name *</label>
                    <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($customer['first_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Last Name *</label>
                    <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($customer['last_name'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone *</label>
                    <input type="text" class="form-control phone-input" name="phone" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Alternate Phone</label>
                    <input type="text" class="form-control phone-input" name="alternate_phone" value="<?php echo htmlspecialchars($customer['alternate_phone'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" class="form-control" name="date_of_birth" value="<?php echo $customer['date_of_birth'] ?? ''; ?>">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">City</label>
                    <input type="text" class="form-control" name="city" value="<?php echo htmlspecialchars($customer['city'] ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">State</label>
                    <input type="text" class="form-control" name="state" value="<?php echo htmlspecialchars($customer['state'] ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Pincode</label>
                    <input type="text" class="form-control" name="pincode" value="<?php echo htmlspecialchars($customer['pincode'] ?? ''); ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save</button>
                <a href="customers.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'view' && $customer): ?>
<h2 class="mb-4"><i class="fas fa-eye me-2"></i>Customer Details</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Customer Code:</strong></div>
                    <div class="col-md-6"><?php echo $customer['customer_code']; ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Phone:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($customer['phone']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Email:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($customer['email'] ?: '-'); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Address:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($customer['address'] ?: '-'); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>City/State/Pincode:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars(trim(($customer['city'] ?? '') . ', ' . ($customer['state'] ?? '') . ' - ' . ($customer['pincode'] ?? ''), ', - ')); ?></div>
                </div>
                <div class="mt-3">
                    <a href="?action=edit&id=<?php echo $customer['id']; ?>" class="btn btn-warning"><i class="fas fa-edit me-2"></i>Edit</a>
                    <a href="customers.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$vehicles = fetchAll("SELECT * FROM vehicles WHERE customer_id = ?", [$customer['id']]);
if (!empty($vehicles)):
?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Vehicles</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Vehicle Number</th>
                                <th>Make/Model</th>
                                <th>Year</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($v['vehicle_number']); ?></td>
                                <td><?php echo htmlspecialchars($v['make'] . ' ' . $v['model']); ?></td>
                                <td><?php echo $v['year']; ?></td>
                                <td><a href="vehicles.php?view=<?php echo $v['id']; ?>" class="btn btn-sm btn-info">View</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>
<?php include 'includes/footer.php'; ?>


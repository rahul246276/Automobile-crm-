<?php
require_once 'config/config.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['customer_id'],
        sanitize($_POST['vehicle_number']),
        sanitize($_POST['chassis_number'] ?? ''),
        sanitize($_POST['engine_number'] ?? ''),
        sanitize($_POST['make']),
        sanitize($_POST['model']),
        sanitize($_POST['variant'] ?? ''),
        $_POST['year'] ?? null,
        sanitize($_POST['color'] ?? ''),
        $_POST['fuel_type'] ?? 'petrol',
        $_POST['purchase_date'] ?? null,
        $_POST['insurance_expiry'] ?? null,
        $_POST['registration_date'] ?? null,
        $_POST['odometer_reading'] ?? 0
    ];
    
    executeQuery(
        "INSERT INTO vehicles (customer_id, vehicle_number, chassis_number, engine_number, make, model, variant, year, color, fuel_type, purchase_date, insurance_expiry, registration_date, odometer_reading) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        $data
    );
    
    logActivity('create', 'vehicle', null, 'New vehicle registered: ' . sanitize($_POST['vehicle_number']));
    header('Location: vehicles.php?success=Vehicle added successfully');
    exit;
}

if ($action === 'edit' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['customer_id'],
        sanitize($_POST['vehicle_number']),
        sanitize($_POST['chassis_number'] ?? ''),
        sanitize($_POST['engine_number'] ?? ''),
        sanitize($_POST['make']),
        sanitize($_POST['model']),
        sanitize($_POST['variant'] ?? ''),
        $_POST['year'] ?? null,
        sanitize($_POST['color'] ?? ''),
        $_POST['fuel_type'] ?? 'petrol',
        $_POST['purchase_date'] ?? null,
        $_POST['insurance_expiry'] ?? null,
        $_POST['registration_date'] ?? null,
        $_POST['odometer_reading'] ?? 0,
        $id
    ];
    
    executeQuery(
        "UPDATE vehicles SET customer_id=?, vehicle_number=?, chassis_number=?, engine_number=?, make=?, model=?, variant=?, year=?, color=?, fuel_type=?, purchase_date=?, insurance_expiry=?, registration_date=?, odometer_reading=? WHERE id=?",
        $data
    );
    
    logActivity('update', 'vehicle', $id, 'Vehicle updated');
    header('Location: vehicles.php?success=Vehicle updated successfully');
    exit;
}

$search = $_GET['search'] ?? '';
$vehicles = [];
if ($action === 'list') {
    if ($search) {
        $vehicles = fetchAll(
            "SELECT v.*, c.first_name, c.last_name, c.phone FROM vehicles v JOIN customers c ON v.customer_id = c.id WHERE v.vehicle_number LIKE ? OR v.make LIKE ? OR v.model LIKE ? OR c.first_name LIKE ? OR c.phone LIKE ? ORDER BY v.id DESC",
            ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]
        );
    } else {
        $vehicles = fetchAll("SELECT v.*, c.first_name, c.last_name, c.phone FROM vehicles v JOIN customers c ON v.customer_id = c.id ORDER BY v.id DESC LIMIT 50");
    }
}

$vehicle = null;
$customers = [];
if ($id) {
    $vehicle = fetchOne("SELECT * FROM vehicles WHERE id = ?", [$id]);
}
$customers = fetchAll("SELECT id, customer_code, first_name, last_name, phone FROM customers ORDER BY first_name");

$pageTitle = 'Vehicles';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_GET['success']; ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-car-side me-2"></i>Vehicles</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Vehicle</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="mb-3">
            <div class="row">
                <div class="col-md-10">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search by vehicle number, make, model, or customer..." value="<?php echo htmlspecialchars($search); ?>">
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
                        <th>Vehicle Number</th>
                        <th>Make/Model</th>
                        <th>Year</th>
                        <th>Owner</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vehicles)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No vehicles found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($vehicles as $v): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($v['vehicle_number']); ?></td>
                        <td><?php echo htmlspecialchars($v['make'] . ' ' . $v['model']); ?></td>
                        <td><?php echo $v['year'] ?? '-'; ?></td>
                        <td><?php echo htmlspecialchars($v['first_name'] . ' ' . $v['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($v['phone']); ?></td>
                        <td>
                            <a href="?action=view&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                            <a href="?action=edit&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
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
<h2 class="mb-4"><i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $action === 'add' ? 'Add' : 'Edit'; ?> Vehicle</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Customer *</label>
                    <select class="form-select" name="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($vehicle['customer_id'] ?? '') == $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['customer_code'] . ' - ' . $c['first_name'] . ' ' . $c['last_name'] . ' (' . $c['phone'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Vehicle Number *</label>
                    <input type="text" class="form-control" name="vehicle_number" value="<?php echo htmlspecialchars($vehicle['vehicle_number'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Make *</label>
                    <input type="text" class="form-control" name="make" value="<?php echo htmlspecialchars($vehicle['make'] ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Model *</label>
                    <input type="text" class="form-control" name="model" value="<?php echo htmlspecialchars($vehicle['model'] ?? ''); ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Variant</label>
                    <input type="text" class="form-control" name="variant" value="<?php echo htmlspecialchars($vehicle['variant'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Year</label>
                    <input type="number" class="form-control" name="year" value="<?php echo $vehicle['year'] ?? ''; ?>" min="1900" max="<?php echo date('Y') + 1; ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Color</label>
                    <input type="text" class="form-control" name="color" value="<?php echo htmlspecialchars($vehicle['color'] ?? ''); ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Fuel Type</label>
                    <select class="form-select" name="fuel_type">
                        <option value="petrol" <?php echo ($vehicle['fuel_type'] ?? 'petrol') == 'petrol' ? 'selected' : ''; ?>>Petrol</option>
                        <option value="diesel" <?php echo ($vehicle['fuel_type'] ?? '') == 'diesel' ? 'selected' : ''; ?>>Diesel</option>
                        <option value="electric" <?php echo ($vehicle['fuel_type'] ?? '') == 'electric' ? 'selected' : ''; ?>>Electric</option>
                        <option value="hybrid" <?php echo ($vehicle['fuel_type'] ?? '') == 'hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                        <option value="cng" <?php echo ($vehicle['fuel_type'] ?? '') == 'cng' ? 'selected' : ''; ?>>CNG</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Odometer Reading</label>
                    <input type="number" class="form-control" name="odometer_reading" value="<?php echo $vehicle['odometer_reading'] ?? 0; ?>" min="0">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Chassis Number</label>
                    <input type="text" class="form-control" name="chassis_number" value="<?php echo htmlspecialchars($vehicle['chassis_number'] ?? ''); ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Engine Number</label>
                    <input type="text" class="form-control" name="engine_number" value="<?php echo htmlspecialchars($vehicle['engine_number'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Purchase Date</label>
                    <input type="date" class="form-control" name="purchase_date" value="<?php echo $vehicle['purchase_date'] ?? ''; ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Registration Date</label>
                    <input type="date" class="form-control" name="registration_date" value="<?php echo $vehicle['registration_date'] ?? ''; ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Insurance Expiry</label>
                    <input type="date" class="form-control" name="insurance_expiry" value="<?php echo $vehicle['insurance_expiry'] ?? ''; ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save</button>
                <a href="vehicles.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'view' && $vehicle): ?>
<h2 class="mb-4"><i class="fas fa-eye me-2"></i>Vehicle Details</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Vehicle Number:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($vehicle['vehicle_number']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Make/Model:</strong></div>
                    <div class="col-md-6"><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model'] . ($vehicle['variant'] ? ' - ' . $vehicle['variant'] : '')); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Year:</strong></div>
                    <div class="col-md-6"><?php echo $vehicle['year'] ?? '-'; ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Fuel Type:</strong></div>
                    <div class="col-md-6"><?php echo ucfirst($vehicle['fuel_type']); ?></div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6"><strong>Odometer Reading:</strong></div>
                    <div class="col-md-6"><?php echo number_format($vehicle['odometer_reading']); ?> km</div>
                </div>
                <div class="mt-3">
                    <a href="?action=edit&id=<?php echo $vehicle['id']; ?>" class="btn btn-warning"><i class="fas fa-edit me-2"></i>Edit</a>
                    <a href="vehicles.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Back</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$serviceHistory = fetchAll("SELECT sjc.*, c.first_name, c.last_name FROM service_job_cards sjc JOIN customers c ON sjc.customer_id = c.id WHERE sjc.vehicle_id = ? ORDER BY sjc.created_at DESC LIMIT 10", [$vehicle['id']]);
if (!empty($serviceHistory)):
?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Service History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Job Card</th>
                                <th>Service Type</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($serviceHistory as $service): ?>
                            <tr>
                                <td><?php echo $service['job_card_number']; ?></td>
                                <td><?php echo ucwords(str_replace('_', ' ', $service['service_type'])); ?></td>
                                <td><?php echo formatDate($service['created_at']); ?></td>
                                <td><span class="badge status-<?php echo str_replace('_', '-', $service['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $service['status'])); ?></span></td>
                                <td><a href="service_job_cards.php?view=<?php echo $service['id']; ?>" class="btn btn-sm btn-info">View</a></td>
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


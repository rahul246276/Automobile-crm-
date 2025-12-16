<?php
require_once 'config/config.php';
requireRole('admin');

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $data = [
        sanitize($_POST['username']),
        sanitize($_POST['email']),
        $hashedPassword,
        sanitize($_POST['full_name']),
        $_POST['role'],
        sanitize($_POST['phone'] ?? ''),
        'active'
    ];
    
    executeQuery(
        "INSERT INTO users (username, email, password, full_name, role, phone, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
        $data
    );
    
    logActivity('create', 'user', null, 'New user created: ' . sanitize($_POST['username']));
    header('Location: users.php?success=User added successfully');
    exit;
}

if ($action === 'edit' && $id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        sanitize($_POST['email']),
        sanitize($_POST['full_name']),
        $_POST['role'],
        sanitize($_POST['phone'] ?? ''),
        $_POST['status'],
        $id
    ];
    
    if (!empty($_POST['password'])) {
        $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
        executeQuery(
            "UPDATE users SET email=?, password=?, full_name=?, role=?, phone=?, status=? WHERE id=?",
            array_merge([$data[0], $hashedPassword], array_slice($data, 1))
        );
    } else {
        executeQuery(
            "UPDATE users SET email=?, full_name=?, role=?, phone=?, status=? WHERE id=?",
            $data
        );
    }
    
    logActivity('update', 'user', $id, 'User updated');
    header('Location: users.php?success=User updated successfully');
    exit;
}

$users = fetchAll("SELECT * FROM users ORDER BY id DESC");
$user = null;
if ($id) {
    $user = fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
}

$pageTitle = 'User Management';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_GET['success']; ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-users-cog me-2"></i>User Management</h2>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add User</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo ucwords(str_replace('_', ' ', $u['role'])); ?></span></td>
                        <td><?php echo htmlspecialchars($u['phone'] ?: '-'); ?></td>
                        <td><span class="badge bg-<?php echo $u['status'] === 'active' ? 'success' : 'danger'; ?>"><?php echo ucfirst($u['status']); ?></span></td>
                        <td>
                            <a href="?action=edit&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<h2 class="mb-4"><i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $action === 'add' ? 'Add' : 'Edit'; ?> User</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required <?php echo $action === 'edit' ? 'readonly' : ''; ?>>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" class="form-control phone-input" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Role *</label>
                    <select class="form-select" name="role" required>
                        <option value="admin" <?php echo ($user['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="sales_executive" <?php echo ($user['role'] ?? '') == 'sales_executive' ? 'selected' : ''; ?>>Sales Executive</option>
                        <option value="service_advisor" <?php echo ($user['role'] ?? '') == 'service_advisor' ? 'selected' : ''; ?>>Service Advisor</option>
                        <option value="technician" <?php echo ($user['role'] ?? '') == 'technician' ? 'selected' : ''; ?>>Technician</option>
                        <option value="accountant" <?php echo ($user['role'] ?? '') == 'accountant' ? 'selected' : ''; ?>>Accountant</option>
                    </select>
                </div>
                <?php if ($action === 'edit'): ?>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <option value="active" <?php echo ($user['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($user['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label">Password <?php echo $action === 'edit' ? '(leave blank to keep current)' : '*'; ?></label>
                <input type="password" class="form-control" name="password" <?php echo $action === 'add' ? 'required' : ''; ?>>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save</button>
                <a href="users.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>


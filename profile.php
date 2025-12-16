<?php
require_once 'config/config.php';
requireLogin();

$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        sanitize($_POST['email']),
        sanitize($_POST['full_name']),
        sanitize($_POST['phone'] ?? ''),
        $_SESSION['user_id']
    ];
    
    if (!empty($_POST['password'])) {
        $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
        executeQuery(
            "UPDATE users SET email=?, password=?, full_name=?, phone=? WHERE id=?",
            [$data[0], $hashedPassword, $data[1], $data[2], $data[3]]
        );
    } else {
        executeQuery(
            "UPDATE users SET email=?, full_name=?, phone=? WHERE id=?",
            $data
        );
    }
    
    $_SESSION['full_name'] = sanitize($_POST['full_name']);
    header('Location: profile.php?success=Profile updated successfully');
    exit;
}

$pageTitle = 'My Profile';
include 'includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_GET['success']; ?></div>
<?php endif; ?>

<h2 class="mb-4"><i class="fas fa-user me-2"></i>My Profile</h2>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" class="form-control phone-input" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Role</label>
                    <input type="text" class="form-control" value="<?php echo ucwords(str_replace('_', ' ', $user['role'])); ?>" readonly>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" class="form-control" name="password">
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Profile</button>
                <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-times me-2"></i>Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>


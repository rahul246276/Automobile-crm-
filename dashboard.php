<?php
require_once 'config/config.php';
requireLogin();

$userRole = $_SESSION['user_role'];

// Get statistics based on user role
$stats = [];

if (in_array($userRole, ['admin', 'sales_executive'])) {
    $stats['total_leads'] = fetchOne("SELECT COUNT(*) as count FROM leads")['count'];
    $stats['new_leads'] = fetchOne("SELECT COUNT(*) as count FROM leads WHERE status = 'new_enquiry'")['count'];
    $stats['closed_sales'] = fetchOne("SELECT COUNT(*) as count FROM sales_orders WHERE payment_status = 'paid'")['count'];
    $stats['sales_revenue'] = fetchOne("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales_orders WHERE payment_status = 'paid'")['total'];
}

if (in_array($userRole, ['admin', 'service_advisor', 'technician'])) {
    $stats['pending_jobs'] = fetchOne("SELECT COUNT(*) as count FROM service_job_cards WHERE status IN ('pending', 'in_progress')")['count'];
    $stats['completed_jobs'] = fetchOne("SELECT COUNT(*) as count FROM service_job_cards WHERE status = 'delivered'")['count'];
}

if (in_array($userRole, ['admin', 'accountant'])) {
    $stats['total_customers'] = fetchOne("SELECT COUNT(*) as count FROM customers")['count'];
    $stats['service_revenue'] = fetchOne("SELECT COALESCE(SUM(total_price), 0) as total FROM service_items si JOIN service_job_cards sjc ON si.job_card_id = sjc.id WHERE sjc.status = 'delivered'")['total'];
}

// Get recent activities
$recentLeads = [];
$recentJobs = [];

if (in_array($userRole, ['admin', 'sales_executive'])) {
    $recentLeads = fetchAll("SELECT l.*, u.full_name as assigned_to_name FROM leads l LEFT JOIN users u ON l.assigned_to = u.id ORDER BY l.created_at DESC LIMIT 5");
}

if (in_array($userRole, ['admin', 'service_advisor', 'technician'])) {
    $recentJobs = fetchAll("SELECT sjc.*, c.first_name, c.last_name, v.vehicle_number FROM service_job_cards sjc JOIN customers c ON sjc.customer_id = c.id JOIN vehicles v ON sjc.vehicle_id = v.id ORDER BY sjc.created_at DESC LIMIT 5");
}

$pageTitle = 'Dashboard';
include 'includes/header.php';
?>
<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-home me-2"></i>Dashboard</h2>
    </div>
</div>

<div class="row">
    <?php if (in_array($userRole, ['admin', 'sales_executive'])): ?>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-primary"><i class="fas fa-user-tie"></i></div>
            <div class="stat-value text-primary"><?php echo $stats['total_leads'] ?? 0; ?></div>
            <div class="stat-label">Total Leads</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-info"><i class="fas fa-user-plus"></i></div>
            <div class="stat-value text-info"><?php echo $stats['new_leads'] ?? 0; ?></div>
            <div class="stat-label">New Leads</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value text-success"><?php echo $stats['closed_sales'] ?? 0; ?></div>
            <div class="stat-label">Closed Sales</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-warning"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value text-warning"><?php echo formatCurrency($stats['sales_revenue'] ?? 0); ?></div>
            <div class="stat-label">Sales Revenue</div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (in_array($userRole, ['admin', 'service_advisor', 'technician'])): ?>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-danger"><i class="fas fa-tools"></i></div>
            <div class="stat-value text-danger"><?php echo $stats['pending_jobs'] ?? 0; ?></div>
            <div class="stat-label">Pending Jobs</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-check-double"></i></div>
            <div class="stat-value text-success"><?php echo $stats['completed_jobs'] ?? 0; ?></div>
            <div class="stat-label">Completed Jobs</div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (in_array($userRole, ['admin', 'accountant'])): ?>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-info"><i class="fas fa-users"></i></div>
            <div class="stat-value text-info"><?php echo $stats['total_customers'] ?? 0; ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value text-success"><?php echo formatCurrency($stats['service_revenue'] ?? 0); ?></div>
            <div class="stat-label">Service Revenue</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="row mt-4">
    <?php if (in_array($userRole, ['admin', 'sales_executive']) && !empty($recentLeads)): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-tie me-2"></i>Recent Leads</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Lead Code</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentLeads as $lead): ?>
                            <tr>
                                <td><a href="leads.php?view=<?php echo $lead['id']; ?>"><?php echo $lead['lead_code']; ?></a></td>
                                <td><?php echo htmlspecialchars($lead['first_name'] . ' ' . $lead['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($lead['phone']); ?></td>
                                <td><span class="badge status-<?php echo str_replace('_', '-', $lead['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $lead['status'])); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="leads.php" class="btn btn-primary btn-sm w-100 mt-2">View All Leads</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (in_array($userRole, ['admin', 'service_advisor', 'technician']) && !empty($recentJobs)): ?>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-wrench me-2"></i>Recent Service Jobs</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Job Card</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentJobs as $job): ?>
                            <tr>
                                <td><a href="service_job_cards.php?view=<?php echo $job['id']; ?>"><?php echo $job['job_card_number']; ?></a></td>
                                <td><?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($job['vehicle_number']); ?></td>
                                <td><span class="badge status-<?php echo str_replace('_', '-', $job['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $job['status'])); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="service_job_cards.php" class="btn btn-primary btn-sm w-100 mt-2">View All Jobs</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>


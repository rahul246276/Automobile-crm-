<?php
require_once 'config/config.php';
requireRole(['admin', 'accountant']);

$reportType = $_GET['type'] ?? 'sales';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$pageTitle = 'Reports';
include 'includes/header.php';
?>

<h2 class="mb-4"><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Report Type</label>
                <select class="form-select" name="type" id="report_type">
                    <option value="sales" <?php echo $reportType === 'sales' ? 'selected' : ''; ?>>Sales Reports</option>
                    <option value="service" <?php echo $reportType === 'service' ? 'selected' : ''; ?>>Service Reports</option>
                    <option value="financial" <?php echo $reportType === 'financial' ? 'selected' : ''; ?>>Financial Summary</option>
                    <option value="leads" <?php echo $reportType === 'leads' ? 'selected' : ''; ?>>Lead Conversion</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="<?php echo $startDate; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" value="<?php echo $endDate; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">Generate Report</button>
            </div>
        </form>
    </div>
</div>

<?php if ($reportType === 'sales'): ?>
<?php
$totalSales = fetchOne("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales_orders WHERE DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate]);
$salesByStatus = fetchAll("SELECT payment_status, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales_orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY payment_status", [$startDate, $endDate]);
$salesByExecutive = fetchAll("SELECT u.full_name, COUNT(so.id) as count, COALESCE(SUM(so.total_amount), 0) as total FROM sales_orders so LEFT JOIN users u ON so.sales_executive_id = u.id WHERE DATE(so.created_at) BETWEEN ? AND ? GROUP BY so.sales_executive_id, u.full_name ORDER BY total DESC", [$startDate, $endDate]);
$recentSales = fetchAll("SELECT so.*, c.first_name, c.last_name FROM sales_orders so JOIN customers c ON so.customer_id = c.id WHERE DATE(so.created_at) BETWEEN ? AND ? ORDER BY so.created_at DESC LIMIT 10", [$startDate, $endDate]);
?>
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-primary"><i class="fas fa-shopping-cart"></i></div>
            <div class="stat-value text-primary"><?php echo $totalSales['count']; ?></div>
            <div class="stat-label">Total Sales Orders</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value text-success"><?php echo formatCurrency($totalSales['total']); ?></div>
            <div class="stat-label">Total Sales Revenue</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-info"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value text-info"><?php echo fetchOne("SELECT COUNT(*) as count FROM sales_orders WHERE payment_status = 'paid' AND DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate])['count']; ?></div>
            <div class="stat-label">Paid Orders</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Sales by Payment Status</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                                <th>Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salesByStatus as $status): ?>
                            <tr>
                                <td><span class="badge status-<?php echo $status['payment_status']; ?>"><?php echo ucfirst($status['payment_status']); ?></span></td>
                                <td><?php echo $status['count']; ?></td>
                                <td><?php echo formatCurrency($status['total']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Sales by Executive</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Executive</th>
                                <th>Orders</th>
                                <th>Total Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salesByExecutive as $exec): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($exec['full_name'] ?: 'Unassigned'); ?></td>
                                <td><?php echo $exec['count']; ?></td>
                                <td><?php echo formatCurrency($exec['total']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Recent Sales</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSales as $sale): ?>
                    <tr>
                        <td><?php echo $sale['order_number']; ?></td>
                        <td><?php echo htmlspecialchars($sale['first_name'] . ' ' . $sale['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($sale['vehicle_make'] . ' ' . $sale['vehicle_model']); ?></td>
                        <td><?php echo formatCurrency($sale['total_amount']); ?></td>
                        <td><?php echo formatDate($sale['created_at']); ?></td>
                        <td><span class="badge status-<?php echo $sale['payment_status']; ?>"><?php echo ucfirst($sale['payment_status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($reportType === 'service'): ?>
<?php
$totalJobs = fetchOne("SELECT COUNT(*) as count FROM service_job_cards WHERE DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate]);
$jobsByStatus = fetchAll("SELECT status, COUNT(*) as count FROM service_job_cards WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status", [$startDate, $endDate]);
$serviceRevenue = fetchOne("SELECT COALESCE(SUM(si.total_price), 0) as total FROM service_items si JOIN service_job_cards sjc ON si.job_card_id = sjc.id WHERE sjc.status = 'delivered' AND DATE(sjc.created_at) BETWEEN ? AND ?", [$startDate, $endDate]);
$recentJobs = fetchAll("SELECT sjc.*, c.first_name, c.last_name, v.vehicle_number FROM service_job_cards sjc JOIN customers c ON sjc.customer_id = c.id JOIN vehicles v ON sjc.vehicle_id = v.id WHERE DATE(sjc.created_at) BETWEEN ? AND ? ORDER BY sjc.created_at DESC LIMIT 10", [$startDate, $endDate]);
?>
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-primary"><i class="fas fa-wrench"></i></div>
            <div class="stat-value text-primary"><?php echo $totalJobs['count']; ?></div>
            <div class="stat-label">Total Job Cards</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value text-success"><?php echo formatCurrency($serviceRevenue['total']); ?></div>
            <div class="stat-label">Service Revenue</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-info"><i class="fas fa-check-double"></i></div>
            <div class="stat-value text-info"><?php echo fetchOne("SELECT COUNT(*) as count FROM service_job_cards WHERE status = 'delivered' AND DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate])['count']; ?></div>
            <div class="stat-label">Completed Jobs</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Jobs by Status</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobsByStatus as $status): ?>
                            <tr>
                                <td><span class="badge status-<?php echo str_replace('_', '-', $status['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $status['status'])); ?></span></td>
                                <td><?php echo $status['count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Recent Service Jobs</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Job Card #</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Service Type</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentJobs as $job): ?>
                    <tr>
                        <td><?php echo $job['job_card_number']; ?></td>
                        <td><?php echo htmlspecialchars($job['first_name'] . ' ' . $job['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($job['vehicle_number']); ?></td>
                        <td><?php echo ucwords(str_replace('_', ' ', $job['service_type'])); ?></td>
                        <td><?php echo formatDate($job['created_at']); ?></td>
                        <td><span class="badge status-<?php echo str_replace('_', '-', $job['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $job['status'])); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($reportType === 'leads'): ?>
<?php
$totalLeads = fetchOne("SELECT COUNT(*) as count FROM leads WHERE DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate]);
$leadsByStatus = fetchAll("SELECT status, COUNT(*) as count FROM leads WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status", [$startDate, $endDate]);
$leadsBySource = fetchAll("SELECT source, COUNT(*) as count FROM leads WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY source ORDER BY count DESC", [$startDate, $endDate]);
$conversionRate = $totalLeads['count'] > 0 ? (fetchOne("SELECT COUNT(*) as count FROM leads WHERE status = 'closed_won' AND DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate])['count'] / $totalLeads['count']) * 100 : 0;
?>
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-primary"><i class="fas fa-user-tie"></i></div>
            <div class="stat-value text-primary"><?php echo $totalLeads['count']; ?></div>
            <div class="stat-label">Total Leads</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-percentage"></i></div>
            <div class="stat-value text-success"><?php echo number_format($conversionRate, 2); ?>%</div>
            <div class="stat-label">Conversion Rate</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon text-info"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value text-info"><?php echo fetchOne("SELECT COUNT(*) as count FROM leads WHERE status = 'closed_won' AND DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate])['count']; ?></div>
            <div class="stat-label">Won Leads</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Leads by Status</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leadsByStatus as $status): ?>
                            <tr>
                                <td><span class="badge status-<?php echo str_replace('_', '-', $status['status']); ?>"><?php echo ucwords(str_replace('_', ' ', $status['status'])); ?></span></td>
                                <td><?php echo $status['count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Leads by Source</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Source</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leadsBySource as $source): ?>
                            <tr>
                                <td><?php echo ucwords(str_replace('_', ' ', $source['source'])); ?></td>
                                <td><?php echo $source['count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($reportType === 'financial'): ?>
<?php
$salesRevenue = fetchOne("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales_orders WHERE payment_status = 'paid' AND DATE(created_at) BETWEEN ? AND ?", [$startDate, $endDate]);
$serviceRevenue = fetchOne("SELECT COALESCE(SUM(si.total_price), 0) as total FROM service_items si JOIN service_job_cards sjc ON si.job_card_id = sjc.id WHERE sjc.status = 'delivered' AND DATE(sjc.created_at) BETWEEN ? AND ?", [$startDate, $endDate]);
$totalRevenue = $salesRevenue['total'] + $serviceRevenue['total'];
$totalPayments = fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE DATE(payment_date) BETWEEN ? AND ?", [$startDate, $endDate]);
?>
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-success"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-value text-success"><?php echo formatCurrency($salesRevenue['total']); ?></div>
            <div class="stat-label">Sales Revenue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-info"><i class="fas fa-tools"></i></div>
            <div class="stat-value text-info"><?php echo formatCurrency($serviceRevenue['total']); ?></div>
            <div class="stat-label">Service Revenue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-primary"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-value text-primary"><?php echo formatCurrency($totalRevenue); ?></div>
            <div class="stat-label">Total Revenue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon text-warning"><i class="fas fa-cash-register"></i></div>
            <div class="stat-value text-warning"><?php echo formatCurrency($totalPayments['total']); ?></div>
            <div class="stat-label">Payments Received</div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>


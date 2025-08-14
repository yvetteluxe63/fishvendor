<?php
$pageTitle = 'Reports';
require_once '../includes/config.php';
require_once '../classes/Report.php';
require_once '../classes/Sale.php';

// Require login
requireLogin();

// Initialize classes
$report = new Report($pdo);
$sale = new Sale($pdo);

// Get report parameters
$reportType = $_GET['type'] ?? 'sales';
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today
$groupBy = $_GET['group_by'] ?? 'daily';
$userId = $_GET['user_id'] ?? null;

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "report_{$reportType}_{$startDate}_to_{$endDate}.csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $sale->exportToCSV($startDate, $endDate);
    exit();
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">Reports</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-download"></i> Export CSV
        </a>
    </div>
</div>

<!-- Report Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-3">
                <label for="type" class="form-label">Report Type</label>
                <select class="form-control" id="type" name="type">
                    <option value="sales" <?php echo $reportType === 'sales' ? 'selected' : ''; ?>>Sales Report</option>
                    <option value="profit" <?php echo $reportType === 'profit' ? 'selected' : ''; ?>>Profit Report</option>
                    <option value="stock" <?php echo $reportType === 'stock' ? 'selected' : ''; ?>>Stock Report</option>
                    <?php if (isAdmin()): ?>
                    <option value="user" <?php echo $reportType === 'user' ? 'selected' : ''; ?>>User Performance</option>
                    <?php endif; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" 
                       value="<?php echo $startDate; ?>">
            </div>
            
            <div class="col-md-3">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" 
                       value="<?php echo $endDate; ?>">
            </div>
            
            <div class="col-md-3">
                <label for="group_by" class="form-label">Group By</label>
                <select class="form-control" id="group_by" name="group_by">
                    <option value="daily" <?php echo $groupBy === 'daily' ? 'selected' : ''; ?>>Daily</option>
                    <option value="weekly" <?php echo $groupBy === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                    <option value="monthly" <?php echo $groupBy === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                </select>
            </div>
            
            <?php if (isAdmin()): ?>
            <div class="col-md-3">
                <label for="user_id" class="form-label">User</label>
                <select class="form-control" id="user_id" name="user_id">
                    <option value="">All Users</option>
                    <?php
                    $stmt = $pdo->query("SELECT id, username FROM users ORDER BY username");
                    while ($user = $stmt->fetch()) {
                        $selected = $userId == $user['id'] ? 'selected' : '';
                        echo '<option value="' . $user['id'] . '" ' . $selected . '>' . 
                             htmlspecialchars($user['username']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Generate Report</button>
            </div>
        </form>
    </div>
</div>

<!-- Report Content -->
<div class="card">
    <div class="card-body">
        <?php if ($reportType === 'sales'): ?>
            <!-- Sales Report -->
            <h5 class="card-title">Sales Report</h5>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Transactions</th>
                            <th>Total Quantity</th>
                            <th>Total Amount</th>
                            <th>Total Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $salesReport = $report->getSalesReport($startDate, $endDate, $userId);
                        $totalTransactions = $totalQuantity = $totalAmount = $totalProfit = 0;
                        
                        foreach ($salesReport as $row):
                            $totalTransactions += $row['total_transactions'];
                            $totalQuantity += $row['total_quantity'];
                            $totalAmount += $row['total_amount'];
                            $totalProfit += $row['total_profit'];
                        ?>
                        <tr>
                            <td><?php echo date('Y-m-d', strtotime($row['sale_date'])); ?></td>
                            <td><?php echo number_format($row['total_transactions']); ?></td>
                            <td><?php echo number_format($row['total_quantity'], 2); ?></td>
                            <td>₱<?php echo number_format($row['total_amount'], 2); ?></td>
                            <td>₱<?php echo number_format($row['total_profit'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr class="table-info">
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($totalTransactions); ?></strong></td>
                            <td><strong><?php echo number_format($totalQuantity, 2); ?></strong></td>
                            <td><strong>₱<?php echo number_format($totalAmount, 2); ?></strong></td>
                            <td><strong>₱<?php echo number_format($totalProfit, 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($reportType === 'profit'): ?>
            <!-- Profit Report -->
            <h5 class="card-title">Profit Report</h5>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Period</th>
                            <th>Sales</th>
                            <th>Profit</th>
                            <th>Transactions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $profitReport = $report->getProfitReport($startDate, $endDate, $groupBy);
                        $totalSales = $totalProfit = $totalTransactions = 0;
                        
                        foreach ($profitReport as $row):
                            $totalSales += $row['total_sales'];
                            $totalProfit += $row['total_profit'];
                            $totalTransactions += $row['transaction_count'];
                        ?>
                        <tr>
                            <td><?php echo $row['period']; ?></td>
                            <td>₱<?php echo number_format($row['total_sales'], 2); ?></td>
                            <td>₱<?php echo number_format($row['total_profit'], 2); ?></td>
                            <td><?php echo number_format($row['transaction_count']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr class="table-info">
                            <td><strong>Total</strong></td>
                            <td><strong>₱<?php echo number_format($totalSales, 2); ?></strong></td>
                            <td><strong>₱<?php echo number_format($totalProfit, 2); ?></strong></td>
                            <td><strong><?php echo number_format($totalTransactions); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($reportType === 'stock'): ?>
            <!-- Stock Report -->
            <h5 class="card-title">Stock Report</h5>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Unit</th>
                            <th>Stock</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Profit Margin</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stockReport = $report->getStockReport();
                        foreach ($stockReport as $item):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['unit']); ?></td>
                            <td><?php echo number_format($item['stock_quantity'], 2); ?></td>
                            <td>₱<?php echo number_format($item['cost_price'], 2); ?></td>
                            <td>₱<?php echo number_format($item['selling_price'], 2); ?></td>
                            <td>₱<?php echo number_format($item['profit_margin'], 2); ?></td>
                            <td>
                                <?php if ($item['stock_quantity'] <= $item['low_stock_threshold']): ?>
                                <span class="badge bg-danger">Low Stock</span>
                                <?php else: ?>
                                <span class="badge bg-success">In Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($reportType === 'user' && isAdmin()): ?>
            <!-- User Performance Report -->
            <h5 class="card-title">User Performance Report</h5>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Total Sales</th>
                            <th>Total Amount</th>
                            <th>Total Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $userReport = $report->getUserPerformance($startDate, $endDate);
                        $totalSales = $totalAmount = $totalProfit = 0;
                        
                        foreach ($userReport as $row):
                            $totalSales += $row['total_sales'];
                            $totalAmount += $row['total_amount'];
                            $totalProfit += $row['total_profit'];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo number_format($row['total_sales']); ?></td>
                            <td>₱<?php echo number_format($row['total_amount'], 2); ?></td>
                            <td>₱<?php echo number_format($row['total_profit'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr class="table-info">
                            <td><strong>Total</strong></td>
                            <td><strong><?php echo number_format($totalSales); ?></strong></td>
                            <td><strong>₱<?php echo number_format($totalAmount, 2); ?></strong></td>
                            <td><strong>₱<?php echo number_format($totalProfit, 2); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?> 
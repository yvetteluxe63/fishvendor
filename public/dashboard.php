<?php
$pageTitle = 'Dashboard';
require_once '../includes/config.php';
require_once '../classes/User.php';
require_once '../classes/Product.php';
require_once '../classes/Sale.php';

// Require login
requireLogin();

// Initialize classes
$product = new Product($pdo);
$sale = new Sale($pdo);

// Get dashboard statistics
$totalProducts = $product->getTotalProducts();
$lowStockProducts = $product->getLowStockProducts();
$todaySales = $sale->getTodaySales();
$monthSales = $sale->getMonthSales();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3><?php echo formatGhanaCedis($todaySales['total'] ?? 0); ?></h3>
                    <p>Today's Sales</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-cash-register fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #27AE60 0%, #2ECC71 100%)">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3><?php echo formatGhanaCedis($monthSales['total'] ?? 0); ?></h3>
                    <p>Monthly Sales</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-chart-line fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #E67E22 0%, #F39C12 100%)">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3><?php echo $totalProducts; ?></h3>
                    <p>Total Products</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-box fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card" style="background: linear-gradient(135deg, #E74C3C 0%, #C0392B 100%)">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3><?php echo count($lowStockProducts); ?></h3>
                    <p>Low Stock Alerts</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Sales</h5>
                <a href="./sales.php" class="btn btn-light btn-sm">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Amount</th>
                                <th>Profit</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sale->getRecentSales(5) as $recentSale): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($recentSale['product_name']); ?></td>
                                <td><?php echo $recentSale['quantity'] . ' ' . htmlspecialchars($recentSale['unit']); ?></td>
                                <td class="currency"><?php echo formatGhanaCedis($recentSale['total_amount']); ?></td>
                                <td class="currency text-success"><?php echo formatGhanaCedis($recentSale['profit']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($recentSale['sale_date'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Low Stock Alerts</h5>
                <a href="./products.php" class="btn btn-light btn-sm">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($lowStockProducts)): ?>
                <div class="text-center text-success py-3">
                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                    <p class="mb-0">All products are well stocked!</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($lowStockProducts as $product): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                            <small class="text-muted">
                                Current Stock: <?php echo $product['stock_quantity'] . ' ' . htmlspecialchars($product['unit']); ?>
                            </small>
                        </div>
                        <span class="badge bg-danger">
                            Low Stock
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.stats-card {
    position: relative;
    overflow: hidden;
}

.stats-icon {
    opacity: 0.2;
    position: relative;
    z-index: 1;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(-100%);
    transition: transform 0.3s ease;
}

.stats-card:hover::before {
    transform: translateX(0);
}

.list-group-item {
    border: none;
    margin-bottom: 0.5rem;
    border-radius: 8px !important;
    transition: all 0.3s ease;
}

.list-group-item:hover {
    background-color: rgba(46, 64, 83, 0.05);
    transform: translateX(5px);
}

.currency {
    font-family: 'Arial', sans-serif;
    font-weight: 600;
}
</style>

<?php require_once '../includes/footer.php'; ?> 
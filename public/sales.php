<?php
$pageTitle = 'Sales Management';
require_once '../includes/config.php';
require_once '../classes/Product.php';
require_once '../classes/Sale.php';

// Require login
requireLogin();

// Initialize classes
$product = new Product($pdo);
$sale = new Sale($pdo);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sale'])) {
    try {
        $productId = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        
        // Calculate profit and total
        $calculation = $product->calculateProfit($productId, $quantity);
        
        // Add sale
        if ($sale->addSale(
            $productId,
            $quantity,
            $calculation['selling_price'],
            $calculation['total'],
            $calculation['profit']
        )) {
            setFlashMessage('Sale recorded successfully!', 'success');
        }
    } catch (Exception $e) {
        setFlashMessage($e->getMessage(), 'danger');
    }
    header('Location: sales.php');
    exit;
}

// Get all products for dropdown
$products = $product->getAllProducts();

// Get recent sales
$recentSales = $sale->getRecentSales(10);

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Record New Sale</h5>
            </div>
            <div class="card-body">
                <form action="" method="post" id="saleForm">
                    <div class="mb-3">
                        <label for="product_id" class="form-label">Product</label>
                        <select class="form-select" id="product_id" name="product_id" required>
                            <option value="">Select Product</option>
                            <?php foreach ($products as $prod): ?>
                            <option value="<?php echo $prod['id']; ?>" 
                                    data-price="<?php echo $prod['selling_price']; ?>"
                                    data-unit="<?php echo htmlspecialchars($prod['unit']); ?>"
                                    data-stock="<?php echo $prod['stock_quantity']; ?>">
                                <?php echo htmlspecialchars($prod['name']); ?> 
                                (<?php echo formatGhanaCedis($prod['selling_price']); ?>/<?php echo htmlspecialchars($prod['unit']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="quantity" name="quantity" step="0.01" required>
                            <span class="input-group-text" id="unit-addon">unit</span>
                        </div>
                        <small class="text-muted">Available stock: <span id="available-stock">0</span></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total Amount</label>
                        <div class="form-control bg-light" id="total-amount">₵0.00</div>
                    </div>
                    <button type="submit" name="add_sale" class="btn btn-primary w-100">
                        <i class="fas fa-plus-circle me-2"></i>Record Sale
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Recent Sales</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="salesTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <th>Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSales as $sale): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></td>
                                <td><?php echo htmlspecialchars($sale['product_name']); ?></td>
                                <td><?php echo $sale['quantity'] . ' ' . htmlspecialchars($sale['unit']); ?></td>
                                <td class="currency"><?php echo formatGhanaCedis($sale['unit_price']); ?></td>
                                <td class="currency"><?php echo formatGhanaCedis($sale['total_amount']); ?></td>
                                <td class="currency text-success"><?php echo formatGhanaCedis($sale['profit']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('saleForm');
    const productSelect = document.getElementById('product_id');
    const quantityInput = document.getElementById('quantity');
    const unitAddon = document.getElementById('unit-addon');
    const totalAmount = document.getElementById('total-amount');
    const availableStock = document.getElementById('available-stock');

    // Initialize DataTable
    $('#salesTable').DataTable({
        order: [[0, 'desc']],
        pageLength: 10,
        language: {
            search: "Search sales:"
        }
    });

    function updateTotal() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        const price = selectedOption ? parseFloat(selectedOption.dataset.price) : 0;
        const quantity = parseFloat(quantityInput.value) || 0;
        const total = price * quantity;
        totalAmount.textContent = '₵' + total.toFixed(2);
    }

    function updateProductInfo() {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            unitAddon.textContent = selectedOption.dataset.unit;
            availableStock.textContent = parseFloat(selectedOption.dataset.stock).toFixed(2) + ' ' + selectedOption.dataset.unit;
            quantityInput.max = selectedOption.dataset.stock;
        } else {
            unitAddon.textContent = 'unit';
            availableStock.textContent = '0';
            quantityInput.max = '';
        }
        updateTotal();
    }

    productSelect.addEventListener('change', updateProductInfo);
    quantityInput.addEventListener('input', updateTotal);

    form.addEventListener('submit', function(e) {
        const selectedOption = productSelect.options[productSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            const stock = parseFloat(selectedOption.dataset.stock);
            const quantity = parseFloat(quantityInput.value);
            
            if (quantity > stock) {
                e.preventDefault();
                alert('Quantity cannot exceed available stock!');
            }
        }
    });

    // Initialize product info
    updateProductInfo();
});
</script>

<?php require_once '../includes/footer.php'; ?> 
<?php
$pageTitle = 'Products Management';
require_once '../includes/config.php';
require_once '../classes/Product.php';
require_once '../classes/Category.php';

// Require login
requireLogin();

// Initialize classes
$product = new Product($pdo);
$category = new Category($pdo);

// Get all categories for dropdowns
$categories = $category->getAllCategories();

// Handle actions
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add_product'])) {
            // Debug: Log form data
            error_log("Form submitted with data: " . print_r($_POST, true));
            
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $cost_price = floatval($_POST['cost_price']);
            $selling_price = floatval($_POST['selling_price']);
            $stock_quantity = floatval($_POST['stock_quantity']);
            $unit = trim($_POST['unit']);
            $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
            $low_stock_threshold = floatval($_POST['low_stock_threshold'] ?? 5);
            
            // Debug: Log processed data
            error_log("Processed data: " . print_r([
                'name' => $name,
                'description' => $description,
                'cost_price' => $cost_price,
                'selling_price' => $selling_price,
                'stock_quantity' => $stock_quantity,
                'unit' => $unit,
                'category_id' => $category_id,
                'low_stock_threshold' => $low_stock_threshold
            ], true));

            // Validation
            $errors = [];
            
            if (empty($name)) {
                $errors[] = "Product name is required.";
            }
            
            if ($cost_price <= 0) {
                $errors[] = "Cost price must be greater than 0.";
            }

            if ($selling_price <= 0) {
                $errors[] = "Selling price must be greater than 0.";
            }
            
            if ($stock_quantity < 0) {
                $errors[] = "Stock quantity cannot be negative.";
            }

            if (empty($unit)) {
                $errors[] = "Unit is required.";
            }

            // If there are validation errors, throw them as one message
            if (!empty($errors)) {
                throw new Exception(implode("<br>", $errors));
            }
            
            try {
                // Debug: Log that we're attempting to add the product
                error_log("Attempting to add product to database");
                
                $product->addProduct($name, $description, $cost_price, $selling_price, $stock_quantity, $unit, $category_id, $low_stock_threshold);
                
                // Debug: Log success
                error_log("Product added successfully");
                setFlashMessage("Product added successfully!", "success");
            } catch (Exception $e) {
                // Debug: Log the specific error
                error_log("Error adding product: " . $e->getMessage());
                throw new Exception("Failed to add product: " . $e->getMessage());
            }
            
        } elseif (isset($_POST['update_product'])) {
            $id = $_POST['product_id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $cost_price = floatval($_POST['cost_price']);
            $selling_price = floatval($_POST['selling_price']);
            $stock_quantity = floatval($_POST['stock_quantity']);
            $unit = trim($_POST['unit']);
            $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
            $low_stock_threshold = floatval($_POST['low_stock_threshold'] ?? 5);
            
            if (empty($name)) {
                throw new Exception("Product name is required.");
            }
            
            if ($cost_price <= 0) {
                throw new Exception("Cost price must be greater than 0.");
            }

            if ($selling_price <= 0) {
                throw new Exception("Selling price must be greater than 0.");
            }
            
            if ($stock_quantity < 0) {
                throw new Exception("Stock quantity cannot be negative.");
            }

            if (empty($unit)) {
                throw new Exception("Unit is required.");
            }
            
            $product->updateProduct($id, $name, $description, $cost_price, $selling_price, $stock_quantity, $unit, $category_id, $low_stock_threshold);
            setFlashMessage("Product updated successfully!", "success");
            
        } elseif (isset($_POST['delete_product'])) {
            $id = $_POST['product_id'];
            $product->deleteProduct($id);
            setFlashMessage("Product deleted successfully!", "success");
        }
    } catch (Exception $e) {
        error_log("Exception caught in form processing: " . $e->getMessage());
        setFlashMessage($e->getMessage(), "danger");
    }
    
    header("Location: products.php");
    exit();
}

// Get all products
$products = $product->getAllProducts();

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
    <h1 class="h2">Products</h1>
    <?php if (isAdmin()): ?>
    <div class="btn-toolbar mb-2 mb-md-0">
        <?php if ($action === 'list'): ?>
        <a href="?action=add" class="btn btn-sm btn-primary">
            <i class="bi bi-plus"></i> Add New Product
        </a>
        <?php else: ?>
        <a href="products.php" class="btn btn-sm btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to List
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php if ($error): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
    <!-- Products List -->
    <div class="card">
        <div class="card-body">
            <?php 
            // Display flash messages
            $flash = getFlashMessage();
            if ($flash): 
            ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $flash['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Stock Qty</th>
                            <th>Unit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $prod): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($prod['name']); ?></td>
                            <td>
                                <?php if ($prod['category_name']): ?>
                                <span class="badge bg-info">
                                    <?php echo htmlspecialchars($prod['category_name']); ?>
                                </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($prod['description'] ?? ''); ?></td>
                            <td>₵<?php echo number_format($prod['cost_price'], 2); ?></td>
                            <td>₵<?php echo number_format($prod['selling_price'], 2); ?></td>
                            <td><?php echo $prod['stock_quantity']; ?> <?php echo $prod['unit']; ?></td>
                            <td><?php echo htmlspecialchars($prod['unit']); ?></td>
                            <td>
                                <?php if (isAdmin()): ?>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-primary edit-product" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editProductModal"
                                            data-id="<?php echo $prod['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($prod['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($prod['description'] ?? ''); ?>"
                                            data-category-id="<?php echo $prod['category_id'] ?? ''; ?>"
                                            data-cost-price="<?php echo $prod['cost_price']; ?>"
                                            data-selling-price="<?php echo $prod['selling_price']; ?>"
                                            data-stock-quantity="<?php echo $prod['stock_quantity']; ?>"
                                            data-unit="<?php echo $prod['unit']; ?>"
                                            data-low-stock-threshold="<?php echo $prod['low_stock_threshold']; ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger delete-product"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteProductModal"
                                            data-id="<?php echo $prod['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($prod['name']); ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Add Product Form -->
    <div class="card">
        <div class="card-body">
            <form method="post" action="products.php" class="needs-validation" novalidate>
                <input type="hidden" name="add_product" value="1">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Product Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                            <div class="invalid-feedback">Please provide a product name.</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-control" id="category_id" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="cost_price" class="form-label">Cost Price (₵) *</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="cost_price" name="cost_price" required>
                            <div class="invalid-feedback">Please provide a valid cost price greater than 0.</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="selling_price" class="form-label">Selling Price (₵) *</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="selling_price" name="selling_price" required>
                            <div class="invalid-feedback">Please provide a valid selling price greater than 0.</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="stock_quantity" class="form-label">Stock Quantity *</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="stock_quantity" name="stock_quantity" required>
                            <div class="invalid-feedback">Please provide a valid stock quantity (0 or greater).</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="unit" class="form-label">Unit *</label>
                            <select class="form-control" id="unit" name="unit" required>
                                <option value="">Select Unit</option>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="piece">Piece</option>
                                <option value="box">Box</option>
                                <option value="carton">Carton</option>
                            </select>
                            <div class="invalid-feedback">Please select a unit.</div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="low_stock_threshold" class="form-label">Low Stock Alert Threshold</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="low_stock_threshold" name="low_stock_threshold" value="5">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <button type="submit" class="btn btn-primary">Add Product</button>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<!-- Add client-side validation -->
<script>
(function () {
    'use strict'
    
    // Fetch all the forms we want to apply custom Bootstrap validation styles to
    var forms = document.querySelectorAll('.needs-validation')
    
    // Loop over them and prevent submission
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

<?php endif; ?>

<!-- Edit Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="products.php">
                <div class="modal-body">
                    <input type="hidden" name="update_product" value="1">
                    <input type="hidden" name="product_id" id="edit_product_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_category_id" class="form-label">Category</label>
                        <select class="form-control" id="edit_category_id" name="category_id">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_cost_price" class="form-label">Cost Price (₵)</label>
                        <input type="number" class="form-control" id="edit_cost_price" name="cost_price" step="0.01" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_selling_price" class="form-label">Selling Price (₵)</label>
                        <input type="number" class="form-control" id="edit_selling_price" name="selling_price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_stock_quantity" class="form-label">Stock Quantity</label>
                        <input type="number" class="form-control" id="edit_stock_quantity" name="stock_quantity" step="0.01" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_unit" class="form-label">Unit</label>
                        <select class="form-control" id="edit_unit" name="unit" required>
                            <option value="">Select Unit</option>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="piece">Piece</option>
                            <option value="box">Box</option>
                            <option value="carton">Carton</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_low_stock_threshold" class="form-label">Low Stock Alert Threshold</label>
                        <input type="number" class="form-control" id="edit_low_stock_threshold" name="low_stock_threshold" step="0.01" min="0" value="5">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Product Modal -->
<div class="modal fade" id="deleteProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the product "<span id="delete_product_name"></span>"?</p>
                <p class="text-danger mb-0">This action cannot be undone.</p>
            </div>
            <form action="" method="post">
                <input type="hidden" name="product_id" id="delete_product_id">
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_product" class="btn btn-danger">Delete Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#productsTable').DataTable({
        order: [[0, 'asc']],
        pageLength: 10,
        language: {
            search: "Search products:"
        }
    });
    
    // Handle edit product modal
    document.querySelectorAll('.edit-product').forEach(function(button) {
        button.addEventListener('click', function() {
            document.getElementById('edit_product_id').value = this.dataset.id;
            document.getElementById('edit_name').value = this.dataset.name;
            document.getElementById('edit_description').value = this.dataset.description;
            document.getElementById('edit_category_id').value = this.dataset.categoryId;
            document.getElementById('edit_cost_price').value = this.dataset.costPrice;
            document.getElementById('edit_selling_price').value = this.dataset.sellingPrice;
            document.getElementById('edit_stock_quantity').value = this.dataset.stockQuantity;
            document.getElementById('edit_unit').value = this.dataset.unit;
            document.getElementById('edit_low_stock_threshold').value = this.dataset.lowStockThreshold;
        });
    });
    
    // Handle delete product modal
    document.querySelectorAll('.delete-product').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('delete_product_id').value = this.dataset.id;
            document.getElementById('delete_product_name').textContent = this.dataset.name;
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?> 
<?php
$pageTitle = 'Category Management';
require_once '../includes/config.php';
require_once '../classes/Category.php';

// Require admin login
requireAdmin();

// Initialize Category class
$category = new Category($pdo);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add_category'])) {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            
            if (empty($name)) {
                throw new Exception("Category name is required.");
            }
            
            $category->addCategory($name, $description);
            setFlashMessage("Category added successfully!", "success");
            
        } elseif (isset($_POST['update_category'])) {
            $id = $_POST['category_id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            
            if (empty($name)) {
                throw new Exception("Category name is required.");
            }
            
            $category->updateCategory($id, $name, $description);
            setFlashMessage("Category updated successfully!", "success");
            
        } elseif (isset($_POST['delete_category'])) {
            $id = $_POST['category_id'];
            $category->deleteCategory($id);
            setFlashMessage("Category deleted successfully!", "success");
        }
    } catch (Exception $e) {
        setFlashMessage($e->getMessage(), "danger");
    }
    
    header("Location: categories.php");
    exit();
}

// Get all categories
$categories = $category->getAllCategories();

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Add New Category</h5>
            </div>
            <div class="card-body">
                <form action="" method="post">
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <button type="submit" name="add_category" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>Add Category
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Categories</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="categoriesTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td><?php echo htmlspecialchars($cat['description'] ?? ''); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $cat['product_count']; ?> products
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($cat['created_at'])); ?></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary edit-category" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editCategoryModal"
                                            data-id="<?php echo $cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($cat['description'] ?? ''); ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($cat['product_count'] == 0): ?>
                                    <button type="button" class="btn btn-sm btn-danger delete-category"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteCategoryModal"
                                            data-id="<?php echo $cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name']); ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="post">
                <div class="modal-body">
                    <input type="hidden" name="category_id" id="edit_category_id">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_category" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Category Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the category "<span id="delete_category_name"></span>"?</p>
                <p class="text-danger mb-0">This action cannot be undone.</p>
            </div>
            <form action="" method="post">
                <input type="hidden" name="category_id" id="delete_category_id">
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_category" class="btn btn-danger">Delete Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable
    $('#categoriesTable').DataTable({
        order: [[0, 'asc']],
        pageLength: 10,
        language: {
            search: "Search categories:"
        }
    });
    
    // Handle edit category modal
    document.querySelectorAll('.edit-category').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('edit_category_id').value = this.dataset.id;
            document.getElementById('edit_name').value = this.dataset.name;
            document.getElementById('edit_description').value = this.dataset.description;
        });
    });
    
    // Handle delete category modal
    document.querySelectorAll('.delete-category').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('delete_category_id').value = this.dataset.id;
            document.getElementById('delete_category_name').textContent = this.dataset.name;
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?> 
<?php
$pageTitle = 'Users';
require_once '../includes/config.php';
require_once '../classes/User.php';

// Require admin login
requireLogin();
requireAdmin();

// Initialize User class
$user = new User($pdo);

// Handle actions
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'staff';
    
    try {
        if ($action === 'add') {
            if ($user->register($username, $password, $role)) {
                $_SESSION['flash_message'] = 'User added successfully.';
                $_SESSION['flash_type'] = 'success';
                header('Location: users.php');
                exit();
            } else {
                $error = 'Username already exists.';
            }
        } elseif ($action === 'edit' && $id) {
            if (!empty($password)) {
                $user->updatePassword($id, $password);
            }
            if ($user->updateRole($id, $role)) {
                $_SESSION['flash_message'] = 'User updated successfully.';
                $_SESSION['flash_type'] = 'success';
                header('Location: users.php');
                exit();
            }
        } elseif ($action === 'delete' && $id) {
            if ($id != $_SESSION['user_id']) {
                if ($user->delete($id)) {
                    $_SESSION['flash_message'] = 'User deleted successfully.';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: users.php');
                    exit();
                }
            } else {
                $error = 'You cannot delete your own account.';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get user data for editing
$editUser = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editUser = $stmt->fetch();
    if (!$editUser) {
        header('Location: users.php');
        exit();
    }
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
    <h1 class="h2">
        <i class="fas fa-users me-2"></i> 
        <?php echo $action === 'list' ? 'Manage Users' : ($action === 'add' ? 'Add New User' : 'Edit User'); ?>
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <?php if ($action === 'list'): ?>
        <a href="?action=add" class="btn btn-primary">
            <i class="fas fa-user-plus me-1"></i> Add New User
        </a>
        <?php else: ?>
        <a href="users.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to List
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?php echo htmlspecialchars($success); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
    <!-- Users List -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">System Users</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover datatable">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($user->getAll() as $item): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar me-2 bg-<?php echo $item['role'] === 'admin' ? 'danger' : 'primary'; ?> rounded-circle">
                                        <span class="avatar-text"><?php echo strtoupper(substr($item['username'], 0, 1)); ?></span>
                                    </div>
                                    <?php echo htmlspecialchars($item['username']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $item['role'] === 'admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                    <?php echo ucfirst(htmlspecialchars($item['role'])); ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($item['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="Edit User">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($item['id'] != $_SESSION['user_id']): ?>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Delete User"
                                            onclick="if(confirm('Are you sure you want to delete this user?')) {
                                                document.getElementById('delete-form-<?php echo $item['id']; ?>').submit();
                                            }">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <form id="delete-form-<?php echo $item['id']; ?>" action="?action=delete" method="post" style="display: none;">
                                        <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Add/Edit User Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <?php echo $action === 'add' ? 'Add New User' : 'Edit User: ' . htmlspecialchars($editUser['username']); ?>
            </h5>
        </div>
        <div class="card-body">
            <form method="post" action="?action=<?php echo $action; ?>" class="needs-validation" novalidate>
                <?php if ($editUser): ?>
                <input type="hidden" name="id" value="<?php echo $editUser['id']; ?>">
                <?php endif; ?>
                
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" 
                           value="<?php echo $editUser ? htmlspecialchars($editUser['username']) : ''; ?>" 
                           <?php echo $editUser ? 'readonly' : 'required'; ?>>
                    <div class="invalid-feedback">Please enter a username.</div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">
                        <?php echo $editUser ? 'New Password (leave blank to keep current)' : 'Password'; ?>
                    </label>
                    <input type="password" class="form-control" id="password" name="password" 
                           <?php echo $editUser ? '' : 'required'; ?>>
                    <div class="invalid-feedback">Please enter a password.</div>
                </div>
                
                <div class="mb-3">
                    <label for="role" class="form-label">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="staff" <?php echo ($editUser && $editUser['role'] === 'staff') ? 'selected' : ''; ?>>Staff</option>
                        <option value="admin" <?php echo ($editUser && $editUser['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                    <div class="invalid-feedback">Please select a role.</div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="users.php" class="btn btn-secondary me-md-2">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <?php echo $action === 'edit' ? 'Update' : 'Add'; ?> User
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<style>
.avatar {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
}
.avatar-text {
    font-size: 14px;
}
</style>

<?php require_once '../includes/footer.php'; ?> 
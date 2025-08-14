<?php
$pageTitle = 'Register';
require_once '../includes/config.php';
require_once '../classes/User.php';

// Check if any admin exists
$stmt = $pdo->query("SELECT COUNT(*) as admin_count FROM users WHERE role = 'admin'");
$result = $stmt->fetch();
$adminExists = $result['admin_count'] > 0;

// If admin exists and user is not logged in as admin, redirect to login
if ($adminExists && (!isLoggedIn() || !isAdmin())) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($password) || empty($confirmPassword)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $user = new User($pdo);
        try {
            // First user is always admin, subsequent registrations depend on logged-in admin
            $role = !$adminExists ? 'admin' : 'staff';
            if ($user->register($username, $password, $role)) {
                $success = 'Registration successful! You can now login.';
                if (!$adminExists) {
                    header('Refresh: 2; URL=login.php');
                }
            } else {
                $error = 'Username already exists.';
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

require_once '../includes/header.php';
?>

<style>
.register-container {
    max-width: 500px;
    margin: 50px auto;
}

.card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
}

.card-header {
    background: linear-gradient(135deg, #0d6efd 0%, #0099ff 100%);
    color: white;
    border-radius: 15px 15px 0 0 !important;
    padding: 20px;
}

.card-body {
    padding: 30px;
}

.form-control {
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 15px;
    border: 1px solid #ddd;
    transition: all 0.3s ease;
}

.form-control:focus {
    box-shadow: 0 0 5px rgba(13, 110, 253, 0.3);
    border-color: #0d6efd;
}

.btn-primary {
    background: linear-gradient(135deg, #0d6efd 0%, #0099ff 100%);
    border: none;
    border-radius: 8px;
    padding: 12px 20px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(13, 110, 253, 0.3);
}

.alert {
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-success {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
}

.alert-danger {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}
</style>

<div class="register-container">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title mb-0">
                <?php echo !$adminExists ? 'Create Admin Account' : 'Register New User'; ?>
            </h4>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <form method="post" action="" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                    <div class="invalid-feedback">Please choose a username.</div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <div class="invalid-feedback">Please enter a password.</div>
                </div>
                
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    <div class="invalid-feedback">Please confirm your password.</div>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <?php echo !$adminExists ? 'Create Admin Account' : 'Register User'; ?>
                    </button>
                    <a href="login.php" class="btn btn-light">Back to Login</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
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

<?php require_once '../includes/footer.php'; ?> 
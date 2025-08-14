<?php
class User {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function register($username, $password, $role = 'staff') {
        try {
            // Check if username already exists
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                throw new Exception("Username already exists.");
            }
            
            // Check if this is the first user
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM users");
            $userCount = $stmt->fetchColumn();
            if ($userCount === 0) {
                $role = 'admin'; // First user is always admin
            }
            
            // Validate password strength
            if (strlen($password) < 6) {
                throw new Exception("Password must be at least 6 characters long.");
            }
            
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $this->pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $success = $stmt->execute([$username, $hashedPassword, $role]);
            
            if (!$success) {
                throw new Exception("Failed to create user account.");
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            throw new Exception("Registration failed. Please try again.");
        }
    }
    
    public function login($username, $password) {
        try {
            // Validate input
            if (empty($username) || empty($password)) {
                throw new Exception("Please enter both username and password.");
            }
            
            // Get user from database
            $stmt = $this->pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify credentials
            if (!$user || !password_verify($password, $user['password'])) {
                throw new Exception("Invalid username or password.");
            }
            
            // Start a new session
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            // Regenerate session ID for security
            session_regenerate_id(true);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            
            return true;
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            throw new Exception("Login failed. Please try again.");
        }
    }
    
    public function logout() {
        // Unset all session variables
        $_SESSION = array();
        
        // Destroy the session cookie
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        
        // Destroy the session
        session_destroy();
    }
    
    public function getAll() {
        try {
            $stmt = $this->pdo->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching users: " . $e->getMessage());
            throw new Exception("Failed to fetch users.");
        }
    }
    
    public function delete($id) {
        try {
            // Prevent deleting own account
            if ($_SESSION['user_id'] == $id) {
                throw new Exception("Cannot delete your own account.");
            }
            
            // Prevent deleting the last admin
            $stmt = $this->pdo->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
            if ($user['role'] === 'admin') {
                $stmt = $this->pdo->query("SELECT COUNT(*) as admin_count FROM users WHERE role = 'admin'");
                $result = $stmt->fetch();
                if ($result['admin_count'] <= 1) {
                    throw new Exception("Cannot delete the last admin user.");
                }
            }
            
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error deleting user: " . $e->getMessage());
            throw new Exception("Failed to delete user.");
        }
    }
    
    public function updateRole($id, $newRole) {
        try {
            // Prevent changing own role
            if ($_SESSION['user_id'] == $id) {
                throw new Exception("Cannot change your own role.");
            }
            
            // Prevent changing role of the last admin
            if ($newRole !== 'admin') {
                $stmt = $this->pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch();
                
                if ($user['role'] === 'admin') {
                    $stmt = $this->pdo->query("SELECT COUNT(*) as admin_count FROM users WHERE role = 'admin'");
                    $result = $stmt->fetch();
                    if ($result['admin_count'] <= 1) {
                        throw new Exception("Cannot change role of the last admin user.");
                    }
                }
            }
            
            $stmt = $this->pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            return $stmt->execute([$newRole, $id]);
        } catch (PDOException $e) {
            error_log("Error updating user role: " . $e->getMessage());
            throw new Exception("Failed to update user role.");
        }
    }
    
    public function updatePassword($id, $newPassword) {
        try {
            // Validate password strength
            if (strlen($newPassword) < 6) {
                throw new Exception("Password must be at least 6 characters long.");
            }
            
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            return $stmt->execute([$hashedPassword, $id]);
        } catch (PDOException $e) {
            error_log("Error updating password: " . $e->getMessage());
            throw new Exception("Failed to update password.");
        }
    }
    
    public function getUserById($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, username, role, created_at FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception("User not found.");
            }
            
            return $user;
        } catch (PDOException $e) {
            error_log("Error fetching user: " . $e->getMessage());
            throw new Exception("Failed to fetch user details.");
        }
    }
} 
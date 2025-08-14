<?php
class Category {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getAllCategories() {
        try {
            $query = "SELECT c.*, 
                     (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) as product_count 
                     FROM categories c 
                     ORDER BY c.name";
            $stmt = $this->pdo->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching categories: " . $e->getMessage());
            throw new Exception("Failed to fetch categories.");
        }
    }
    
    public function getCategoryById($id) {
        try {
            $query = "SELECT * FROM categories WHERE id = :id";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':id' => $id]);
            $category = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$category) {
                throw new Exception("Category not found.");
            }
            
            return $category;
        } catch (PDOException $e) {
            error_log("Error fetching category: " . $e->getMessage());
            throw new Exception("Failed to fetch category details.");
        }
    }
    
    public function addCategory($name, $description = '') {
        try {
            // Check if category name already exists
            $stmt = $this->pdo->prepare("SELECT id FROM categories WHERE name = :name");
            $stmt->execute([':name' => $name]);
            if ($stmt->fetch()) {
                throw new Exception("A category with this name already exists.");
            }
            
            $query = "INSERT INTO categories (name, description) VALUES (:name, :description)";
            $stmt = $this->pdo->prepare($query);
            $success = $stmt->execute([
                ':name' => $name,
                ':description' => $description
            ]);
            
            if (!$success) {
                throw new Exception("Failed to create category.");
            }
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error adding category: " . $e->getMessage());
            throw new Exception("Failed to add category.");
        }
    }
    
    public function updateCategory($id, $name, $description = '') {
        try {
            // Check if category name already exists for other categories
            $stmt = $this->pdo->prepare("SELECT id FROM categories WHERE name = :name AND id != :id");
            $stmt->execute([':name' => $name, ':id' => $id]);
            if ($stmt->fetch()) {
                throw new Exception("A category with this name already exists.");
            }
            
            $query = "UPDATE categories 
                     SET name = :name, 
                         description = :description 
                     WHERE id = :id";
            $stmt = $this->pdo->prepare($query);
            $success = $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':description' => $description
            ]);
            
            if (!$success) {
                throw new Exception("Failed to update category.");
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Error updating category: " . $e->getMessage());
            throw new Exception("Failed to update category.");
        }
    }
    
    public function deleteCategory($id) {
        try {
            // Check if category has products
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Cannot delete category with existing products. Please reassign or delete the products first.");
            }
            
            $query = "DELETE FROM categories WHERE id = :id";
            $stmt = $this->pdo->prepare($query);
            $success = $stmt->execute([':id' => $id]);
            
            if (!$success) {
                throw new Exception("Failed to delete category.");
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Error deleting category: " . $e->getMessage());
            throw new Exception("Failed to delete category.");
        }
    }
} 
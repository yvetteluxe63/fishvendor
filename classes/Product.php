<?php
class Product {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getTotalProducts() {
        $query = "SELECT COUNT(*) FROM products";
        $stmt = $this->pdo->query($query);
        return $stmt->fetchColumn();
    }

    public function getLowStockProducts() {
        $query = "SELECT p.*, c.name as category_name 
                 FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.stock_quantity <= p.low_stock_threshold";
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllProducts() {
        try {
            $query = "SELECT p.*, c.name as category_name 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     ORDER BY p.name";
            $stmt = $this->pdo->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching products: " . $e->getMessage());
            throw new Exception("Failed to fetch products.");
        }
    }

    public function getProductById($id) {
        try {
            $query = "SELECT p.*, c.name as category_name 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     WHERE p.id = :id";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching product: " . $e->getMessage());
            throw new Exception("Failed to fetch product details.");
        }
    }

    public function addProduct($name, $description, $cost_price, $selling_price, $stock_quantity, $unit, $category_id = null, $low_stock_threshold = 5) {
        try {
            // Debug: Log the SQL parameters
            error_log("Adding product with parameters: " . print_r([
                'name' => $name,
                'description' => $description,
                'cost_price' => $cost_price,
                'selling_price' => $selling_price,
                'stock_quantity' => $stock_quantity,
                'unit' => $unit,
                'category_id' => $category_id,
                'low_stock_threshold' => $low_stock_threshold
            ], true));

            // Debug: Log the stack trace
            $e = new Exception();
            error_log("Stack trace: " . $e->getTraceAsString());

            $query = "INSERT INTO products (
                        name, 
                        description, 
                        cost_price, 
                        selling_price, 
                        stock_quantity, 
                        unit, 
                        category_id, 
                        low_stock_threshold
                    ) VALUES (
                        :name, 
                        :description, 
                        :cost_price, 
                        :selling_price, 
                        :stock_quantity, 
                        :unit, 
                        :category_id, 
                        :low_stock_threshold
                    )";
            
            // Debug: Log the SQL query
            error_log("SQL Query: " . $query);
            
            $stmt = $this->pdo->prepare($query);
            
            $params = [
                ':name' => $name,
                ':description' => $description,
                ':cost_price' => $cost_price,
                ':selling_price' => $selling_price,
                ':stock_quantity' => $stock_quantity,
                ':unit' => $unit,
                ':category_id' => $category_id,
                ':low_stock_threshold' => $low_stock_threshold
            ];
            
            // Debug: Log the actual values being bound
            error_log("Binding parameters: " . print_r($params, true));
            
            $stmt->execute($params);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            // Log detailed error information
            error_log("Database error in addProduct: " . $e->getMessage());
            error_log("SQL State: " . $e->errorInfo[0]);
            error_log("Error Code: " . $e->errorInfo[1]);
            error_log("Error Message: " . $e->errorInfo[2]);
            throw new Exception("Failed to add product: " . $e->getMessage());
        }
    }

    public function updateProduct($id, $name, $description, $cost_price, $selling_price, $stock_quantity, $unit, $category_id = null, $low_stock_threshold = 5) {
        try {
            $query = "UPDATE products 
                     SET name = :name, 
                         description = :description, 
                         cost_price = :cost_price,
                         selling_price = :selling_price,
                         stock_quantity = :stock_quantity,
                         unit = :unit,
                         category_id = :category_id,
                         low_stock_threshold = :low_stock_threshold
                     WHERE id = :id";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':description' => $description,
                ':cost_price' => $cost_price,
                ':selling_price' => $selling_price,
                ':stock_quantity' => $stock_quantity,
                ':unit' => $unit,
                ':category_id' => $category_id,
                ':low_stock_threshold' => $low_stock_threshold
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("Error updating product: " . $e->getMessage());
            throw new Exception("Failed to update product: " . $e->getMessage());
        }
    }

    public function deleteProduct($id) {
        // Check if product has associated sales
        $query = "SELECT COUNT(*) FROM sales WHERE product_id = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cannot delete product with existing sales records");
        }

        // Delete the product
        $query = "DELETE FROM products WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    public function updateStock($id, $quantity) {
        $query = "UPDATE products 
                 SET stock_quantity = stock_quantity + :quantity 
                 WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([
            ':id' => $id,
            ':quantity' => $quantity
        ]);
    }

    public function searchProducts($term) {
        $query = "SELECT p.*, c.name as category_name 
                 FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.name LIKE :term 
                 OR p.description LIKE :term 
                 OR c.name LIKE :term";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':term' => "%$term%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductsByCategory($categoryId) {
        $query = "SELECT p.*, c.name as category_name 
                 FROM products p 
                 LEFT JOIN categories c ON p.category_id = c.id 
                 WHERE p.category_id = :category_id";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':category_id' => $categoryId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function calculateProfit($productId, $quantity) {
        $product = $this->getProductById($productId);
        if (!$product) {
            throw new Exception("Product not found");
        }
        
        $profit = ($product['selling_price'] - $product['cost_price']) * $quantity;
        $total = $product['selling_price'] * $quantity;
        
        return [
            'cost_price' => $product['cost_price'],
            'selling_price' => $product['selling_price'],
            'quantity' => $quantity,
            'total' => $total,
            'profit' => $profit
        ];
    }
} 
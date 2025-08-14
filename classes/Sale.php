<?php
class Sale {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function recordSale($productId, $userId, $quantity, $unitPrice) {
        try {
            $this->pdo->beginTransaction();
            
            // Get product details
            $stmt = $this->pdo->prepare("SELECT cost_price, stock_quantity FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if (!$product || $product['stock_quantity'] < $quantity) {
                throw new Exception("Insufficient stock");
            }
            
            // Calculate total and profit
            $totalAmount = $quantity * $unitPrice;
            $profit = ($unitPrice - $product['cost_price']) * $quantity;
            
            // Record sale
            $stmt = $this->pdo->prepare("
                INSERT INTO sales (product_id, user_id, quantity, unit_price, total_amount, profit)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$productId, $userId, $quantity, $unitPrice, $totalAmount, $profit]);
            
            // Update stock
            $stmt = $this->pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ?
            ");
            $stmt->execute([$quantity, $productId]);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    public function getSaleById($id) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, p.name as product_name, u.username as user_name
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN users u ON s.user_id = u.id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function getAllSales() {
        $stmt = $this->pdo->query("
            SELECT s.*, p.name as product_name, u.username as user_name
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN users u ON s.user_id = u.id
            ORDER BY s.sale_date DESC
        ");
        return $stmt->fetchAll();
    }
    
    public function getSalesByDateRange($startDate, $endDate) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, p.name as product_name, u.username as user_name
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN users u ON s.user_id = u.id
            WHERE DATE(s.sale_date) BETWEEN ? AND ?
            ORDER BY s.sale_date DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
    
    public function getSalesByUser($userId) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, p.name as product_name, u.username as user_name
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN users u ON s.user_id = u.id
            WHERE s.user_id = ?
            ORDER BY s.sale_date DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    public function getTotalSalesAndProfit($startDate = null, $endDate = null) {
        $query = "
            SELECT 
                COUNT(*) as total_sales,
                SUM(total_amount) as total_amount,
                SUM(profit) as total_profit
            FROM sales
        ";
        
        if ($startDate && $endDate) {
            $query .= " WHERE DATE(sale_date) BETWEEN ? AND ?";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$startDate, $endDate]);
        } else {
            $stmt = $this->pdo->query($query);
        }
        
        return $stmt->fetch();
    }
    
    public function getDailySales($date) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_sales,
                SUM(total_amount) as total_amount,
                SUM(profit) as total_profit
            FROM sales
            WHERE DATE(sale_date) = ?
        ");
        $stmt->execute([$date]);
        return $stmt->fetch();
    }
    
    public function exportToCSV($startDate = null, $endDate = null) {
        $query = "
            SELECT 
                s.id,
                p.name as product_name,
                u.username as user_name,
                s.quantity,
                s.unit_price,
                s.total_amount,
                s.profit,
                s.sale_date
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN users u ON s.user_id = u.id
        ";
        
        if ($startDate && $endDate) {
            $query .= " WHERE DATE(s.sale_date) BETWEEN ? AND ?";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$startDate, $endDate]);
        } else {
            $stmt = $this->pdo->query($query);
        }
        
        $sales = $stmt->fetchAll();
        
        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['ID', 'Product', 'Sold By', 'Quantity', 'Unit Price', 'Total Amount', 'Profit', 'Sale Date']);
        
        foreach ($sales as $sale) {
            fputcsv($output, $sale);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

    public function getTodaySales() {
        $query = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total, 
                 COALESCE(SUM(profit), 0) as profit 
                 FROM sales 
                 WHERE DATE(sale_date) = CURDATE()";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getMonthSales() {
        $query = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total, 
                 COALESCE(SUM(profit), 0) as profit 
                 FROM sales 
                 WHERE MONTH(sale_date) = MONTH(CURDATE()) 
                 AND YEAR(sale_date) = YEAR(CURDATE())";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRecentSales($limit = 5) {
        $query = "SELECT s.*, p.name as product_name, p.unit 
                 FROM sales s 
                 JOIN products p ON s.product_id = p.id 
                 ORDER BY s.sale_date DESC 
                 LIMIT :limit";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addSale($productId, $quantity, $unitPrice, $totalAmount, $profit) {
        try {
            // Start transaction
            $this->pdo->beginTransaction();

            // Insert sale record
            $query = "INSERT INTO sales (product_id, user_id, quantity, unit_price, total_amount, profit, sale_date) 
                     VALUES (:product_id, :user_id, :quantity, :unit_price, :total_amount, :profit, NOW())";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':product_id' => $productId,
                ':user_id' => $_SESSION['user_id'], // Get the user ID from the session
                ':quantity' => $quantity,
                ':unit_price' => $unitPrice,
                ':total_amount' => $totalAmount,
                ':profit' => $profit
            ]);

            // Update product stock
            $query = "UPDATE products 
                     SET stock_quantity = stock_quantity - :quantity 
                     WHERE id = :product_id";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':product_id' => $productId,
                ':quantity' => $quantity
            ]);

            // Commit transaction
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            // Rollback transaction on error
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getTopSellingProducts($limit = 5) {
        $query = "SELECT p.name, p.unit, 
                 COUNT(*) as sale_count,
                 SUM(s.quantity) as total_quantity,
                 SUM(s.total_amount) as total_amount,
                 SUM(s.profit) as total_profit
                 FROM sales s 
                 JOIN products p ON s.product_id = p.id 
                 GROUP BY p.id 
                 ORDER BY total_amount DESC 
                 LIMIT :limit";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} 
<?php
class Report {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getDashboardStats() {
        // Get today's date
        $today = date('Y-m-d');
        
        // Total available stock
        $stockQuery = "SELECT COUNT(*) as total_products, SUM(stock_quantity) as total_stock FROM products";
        $stockStmt = $this->pdo->query($stockQuery);
        $stockStats = $stockStmt->fetch();
        
        // Today's sales and profit
        $salesQuery = "
            SELECT 
                COUNT(*) as total_sales,
                SUM(total_amount) as total_amount,
                SUM(profit) as total_profit
            FROM sales
            WHERE DATE(sale_date) = ?
        ";
        $salesStmt = $this->pdo->prepare($salesQuery);
        $salesStmt->execute([$today]);
        $salesStats = $salesStmt->fetch();
        
        // Low stock count
        $lowStockQuery = "SELECT COUNT(*) as low_stock_count FROM products WHERE stock_quantity <= low_stock_threshold";
        $lowStockStmt = $this->pdo->query($lowStockQuery);
        $lowStockStats = $lowStockStmt->fetch();
        
        return [
            'total_products' => $stockStats['total_products'],
            'total_stock' => $stockStats['total_stock'],
            'today_sales' => $salesStats['total_sales'],
            'today_amount' => $salesStats['total_amount'],
            'today_profit' => $salesStats['total_profit'],
            'low_stock_count' => $lowStockStats['low_stock_count']
        ];
    }
    
    public function getStockReport() {
        $query = "
            SELECT 
                p.*,
                c.name as category_name,
                (p.selling_price - p.cost_price) as profit_margin
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            ORDER BY p.stock_quantity ASC
        ";
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll();
    }
    
    public function getSalesReport($startDate, $endDate, $userId = null) {
        $params = [$startDate, $endDate];
        $userCondition = "";
        
        if ($userId) {
            $userCondition = " AND s.user_id = ?";
            $params[] = $userId;
        }
        
        $query = "
            SELECT 
                DATE(s.sale_date) as sale_date,
                COUNT(*) as total_transactions,
                SUM(s.quantity) as total_quantity,
                SUM(s.total_amount) as total_amount,
                SUM(s.profit) as total_profit
            FROM sales s
            WHERE DATE(s.sale_date) BETWEEN ? AND ?
            $userCondition
            GROUP BY DATE(s.sale_date)
            ORDER BY sale_date DESC
        ";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function getProfitReport($startDate, $endDate, $groupBy = 'daily') {
        $groupFormat = $groupBy === 'monthly' ? '%Y-%m' : ($groupBy === 'weekly' ? '%Y-%u' : '%Y-%m-%d');
        
        $query = "
            SELECT 
                DATE_FORMAT(sale_date, ?) as period,
                SUM(total_amount) as total_sales,
                SUM(profit) as total_profit,
                COUNT(*) as transaction_count
            FROM sales
            WHERE DATE(sale_date) BETWEEN ? AND ?
            GROUP BY period
            ORDER BY period DESC
        ";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$groupFormat, $startDate, $endDate]);
        return $stmt->fetchAll();
    }
    
    public function getTopSellingProducts($startDate, $endDate, $limit = 10) {
        $query = "
            SELECT 
                p.name as product_name,
                c.name as category_name,
                SUM(s.quantity) as total_quantity,
                SUM(s.total_amount) as total_amount,
                SUM(s.profit) as total_profit,
                COUNT(*) as sale_count
            FROM sales s
            JOIN products p ON s.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE DATE(s.sale_date) BETWEEN ? AND ?
            GROUP BY p.id
            ORDER BY total_quantity DESC
            LIMIT ?
        ";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$startDate, $endDate, $limit]);
        return $stmt->fetchAll();
    }
    
    public function getUserPerformance($startDate, $endDate) {
        $query = "
            SELECT 
                u.username,
                COUNT(*) as total_sales,
                SUM(s.total_amount) as total_amount,
                SUM(s.profit) as total_profit
            FROM sales s
            JOIN users u ON s.user_id = u.id
            WHERE DATE(s.sale_date) BETWEEN ? AND ?
            GROUP BY u.id
            ORDER BY total_profit DESC
        ";
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll();
    }
} 
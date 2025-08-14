# Fish Vendor Inventory and Sales Management System

A complete inventory and sales management system for fish vendors built with PHP and MySQL, following Object-Oriented Programming (OOP) principles.

## Features

### User Authentication
- Login/logout with PHP sessions
- Role-based access control (Admin and Staff)
- Secure password hashing

### Inventory Management
- Add, edit, and delete fish products
- Track stock levels in real-time
- Automatic stock deduction on sales
- Low stock alerts
- Categorize products

### Sales Management
- Record new sales with automatic calculations
- View sales history
- Stock validation during sales
- Multiple units support

### Profit Calculation
- Automatic profit calculation per sale
- Daily, weekly, and monthly profit summaries
- Track profit margins per product

### Reporting
- Sales reports with filtering
- Stock status report
- Profit analysis
- User performance report (for admins)
- Export reports to CSV

### Dashboard
- Quick overview of key metrics
- Low stock alerts
- Today's sales and profit
- Quick access to common actions

## Technical Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- PDO PHP Extension
- Modern web browser

## Installation

1. Clone the repository:
   ```bash
   git clone [repository-url]
   cd fish-vendor-inventory
   ```

2. Create a MySQL database and import the schema:
   ```bash
   mysql -u root -p
   CREATE DATABASE fish_vendor_db;
   exit;
   mysql -u root -p fish_vendor_db < database.sql
   ```

3. Configure the database connection:
   - Open `includes/config.php`
   - Update the database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'fish_vendor_db');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     ```

4. Set up your web server:
   - Point the document root to the `public` directory
   - Ensure the web server has write permissions for the uploads directory

5. Access the system:
   - Open your browser and navigate to the installation URL
   - Default admin credentials:
     - Username: admin
     - Password: admin123

## Directory Structure

```
/
├── classes/           # PHP classes
│   ├── User.php
│   ├── Product.php
│   ├── Sale.php
│   └── Report.php
├── includes/          # Common includes
│   ├── config.php
│   ├── header.php
│   └── footer.php
├── public/           # Public files
│   ├── index.php
│   ├── login.php
│   ├── dashboard.php
│   ├── products.php
│   ├── sales.php
│   ├── reports.php
│   └── users.php
└── assets/          # Static assets
    ├── css/
    └── js/
```

## Security Features

- Password hashing using `password_hash()`
- PDO prepared statements for SQL injection prevention
- Session-based authentication
- Role-based access control
- Input validation and sanitization
- CSRF protection

## Usage

1. **Login**
   - Use the provided admin credentials
   - Create additional staff accounts as needed

2. **Products**
   - Add new fish products with details
   - Set stock levels and alerts
   - Manage categories

3. **Sales**
   - Record new sales
   - View sales history
   - Track daily transactions

4. **Reports**
   - Generate various reports
   - Export data to CSV
   - Analyze performance

## Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions, please open an issue in the repository. 
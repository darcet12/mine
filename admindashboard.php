<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'peacepro_db';
$username = 'root';
$password = '';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Create connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create shop transactions table if it doesn't exist
    $sql = "
    CREATE TABLE IF NOT EXISTS shop_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        user_name VARCHAR(100),
        items TEXT NOT NULL,
        total_amount INT NOT NULL,
        transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('completed', 'pending', 'cancelled') DEFAULT 'completed',
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql);
    
    // Create products table if it doesn't exist
    $sql = "
    CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        price INT NOT NULL,
        category VARCHAR(50),
        stock INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET booking_status = ? WHERE id = ?");
        $stmt->execute([$new_status, $booking_id]);
        $success_message = "✅ Booking status updated successfully!";
    } catch(PDOException $e) {
        $error_message = "❌ Error updating booking: " . $e->getMessage();
    }
}

// Handle transaction status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_transaction'])) {
    $transaction_id = $_POST['transaction_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE shop_transactions SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $transaction_id]);
        $success_message = "✅ Transaction status updated successfully!";
    } catch(PDOException $e) {
        $error_message = "❌ Error updating transaction: " . $e->getMessage();
    }
}

// Handle adding new product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name']);
    $product_price = $_POST['product_price'];
    $product_category = $_POST['product_category'];
    $product_stock = $_POST['product_stock'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO products (name, price, category, stock) VALUES (?, ?, ?, ?)");
        $stmt->execute([$product_name, $product_price, $product_category, $product_stock]);
        $success_message = "✅ Product added successfully!";
    } catch(PDOException $e) {
        $error_message = "❌ Error adding product: " . $e->getMessage();
    }
}

// Handle deleting product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $product_id = $_POST['product_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $success_message = "✅ Product deleted successfully!";
    } catch(PDOException $e) {
        $error_message = "❌ Error deleting product: " . $e->getMessage();
    }
}

// Fetch all bookings
$bookings = [];
$stmt = $pdo->query("SELECT * FROM bookings ORDER BY booking_date DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $bookings[] = $row;
}

// Fetch all shop transactions
$transactions = [];
$stmt = $pdo->query("SELECT * FROM shop_transactions ORDER BY transaction_date DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $row['items'] = json_decode($row['items'], true);
    $transactions[] = $row;
}

// Fetch all products
$products = [];
$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $products[] = $row;
}

// Calculate statistics
$total_bookings = count($bookings);
$total_revenue = 0;
foreach ($transactions as $t) {
    $total_revenue += $t['total_amount'];
}
$total_products_sold = 0;
foreach ($transactions as $t) {
    $items = json_decode($t['items'], true);
    if (is_array($items)) {
        $total_products_sold += count($items);
    }
}
$active_bookings = 0;
foreach ($bookings as $b) {
    if ($b['booking_status'] == 'confirmed') {
        $active_bookings++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Peace Production Company LTD</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #faf9f6;
            color: #1e2a2f;
            line-height: 1.5;
        }

        /* NAVBAR */
        nav {
            background: #0b2d35;
            color: white;
            padding: 1rem 5%;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 6px 12px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        nav h1 {
            font-weight: 600;
            font-size: 1.6rem;
            letter-spacing: 0.5px;
        }

        nav h1 i {
            color: #deb887;
            margin-right: 10px;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(255,255,255,0.1);
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
        }

        .user-info i {
            color: #deb887;
            font-size: 1.2rem;
        }

        .user-info span {
            font-weight: 500;
        }

        .logout-btn {
            background: #deb887;
            color: #0b2d35;
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
            border: 2px solid transparent;
        }

        .logout-btn:hover {
            background: #c9a87c;
            transform: scale(1.05);
        }

        /* DASHBOARD LAYOUT */
        .dashboard {
            padding: 2rem 5%;
            max-width: 1400px;
            margin: 0 auto;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .dashboard-header h2 {
            font-size: 2.2rem;
            color: #0b2d35;
            position: relative;
            display: inline-block;
        }

        .dashboard-header h2::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 70px;
            height: 4px;
            background: #deb887;
            border-radius: 4px;
        }

        .date-time {
            background: white;
            padding: 1rem 2rem;
            border-radius: 40px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border: 1px solid #e0dcd3;
            font-weight: 500;
        }

        .date-time i {
            color: #deb887;
            margin-right: 10px;
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 30px;
            padding: 1.8rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
            border: 1px solid #e0dcd3;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            border-color: #deb887;
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            background: #0b2d35;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 2.5rem;
            color: #deb887;
        }

        .stat-info h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #0b2d35;
            line-height: 1.2;
        }

        .stat-info p {
            color: #5e6a6f;
            font-weight: 500;
            font-size: 1rem;
        }

        /* SECTION TABS */
        .section-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: #f0ebe3;
            padding: 0.5rem;
            border-radius: 60px;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 1rem 2rem;
            border: none;
            background: transparent;
            font-size: 1.1rem;
            font-weight: 600;
            color: #0b2d35;
            cursor: pointer;
            border-radius: 40px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .tab-btn i {
            font-size: 1.2rem;
        }

        .tab-btn.active {
            background: #0b2d35;
            color: white;
            box-shadow: 0 4px 10px rgba(11, 45, 53, 0.2);
        }

        .tab-btn:hover:not(.active) {
            background: #e0d9cc;
        }

        /* SECTIONS */
        .dashboard-section {
            display: none;
            background: white;
            border-radius: 40px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid #e0dcd3;
            margin-bottom: 2rem;
        }

        .dashboard-section.active {
            display: block;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .section-header h3 {
            font-size: 1.8rem;
            color: #0b2d35;
            font-weight: 600;
        }

        .section-header h3 i {
            color: #deb887;
            margin-right: 10px;
        }

        .add-btn {
            background: #0b2d35;
            color: white;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .add-btn:hover {
            background: #154c57;
            transform: scale(1.05);
        }

        /* TABLES */
        .table-responsive {
            overflow-x: auto;
            border-radius: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th {
            background: #0b2d35;
            color: white;
            padding: 1.2rem 1rem;
            font-weight: 600;
            text-align: left;
        }

        th:first-child {
            border-top-left-radius: 20px;
        }

        th:last-child {
            border-top-right-radius: 20px;
        }

        td {
            padding: 1.2rem 1rem;
            border-bottom: 1px solid #e0dcd3;
            color: #1e2a2f;
        }

        tr:hover td {
            background: #f8f6f0;
        }

        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-confirmed, .status-completed {
            background: #e2f3e6;
            color: #2e7d5e;
        }

        .status-pending {
            background: #fff3d9;
            color: #ffa500;
        }

        .status-cancelled {
            background: #fee9e7;
            color: #d44b4b;
        }

        .action-select {
            padding: 0.5rem;
            border-radius: 40px;
            border: 2px solid #e0dcd3;
            outline: none;
            font-weight: 500;
            cursor: pointer;
        }

        .action-select:focus {
            border-color: #deb887;
        }

        .update-btn {
            background: #0b2d35;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
            margin-left: 0.5rem;
        }

        .update-btn:hover {
            background: #154c57;
        }

        .delete-btn {
            background: #d44b4b;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
        }

        .delete-btn:hover {
            background: #b33e3e;
        }

        /* PRODUCT GRID */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .product-card {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: 1px solid #e0dcd3;
            transition: 0.3s;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-5px);
            border-color: #deb887;
        }

        .product-icon {
            width: 60px;
            height: 60px;
            background: #0b2d35;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .product-icon i {
            font-size: 2rem;
            color: #deb887;
        }

        .product-card h4 {
            font-size: 1.2rem;
            color: #0b2d35;
            margin-bottom: 0.5rem;
        }

        .product-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #deb887;
            margin-bottom: 0.3rem;
        }

        .product-stock {
            font-size: 0.9rem;
            color: #5e6a6f;
            margin-bottom: 1rem;
        }

        .product-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .product-actions form {
            flex: 1;
        }

        .product-actions button {
            width: 100%;
            padding: 0.5rem;
            border: none;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.2s;
        }

        .edit-btn {
            background: #0b2d35;
            color: white;
        }

        .edit-btn:hover {
            background: #154c57;
        }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 40px;
            padding: 2.5rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .modal-content h3 {
            font-size: 1.8rem;
            color: #0b2d35;
            margin-bottom: 1.5rem;
        }

        .modal-content input, .modal-content select {
            width: 100%;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 2px solid #e0dcd3;
            border-radius: 40px;
            outline: none;
            font-size: 1rem;
        }

        .modal-content input:focus, .modal-content select:focus {
            border-color: #deb887;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .modal-buttons button {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .save-btn {
            background: #0b2d35;
            color: white;
        }

        .save-btn:hover {
            background: #154c57;
        }

        .cancel-btn {
            background: #e0dcd3;
            color: #0b2d35;
        }

        .cancel-btn:hover {
            background: #c9bbaa;
        }

        /* MESSAGES */
        .message {
            padding: 1rem 2rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .message.success {
            background: #e2f3e6;
            color: #2e7d5e;
            border: 2px solid #2e7d5e;
        }

        .message.error {
            background: #fee9e7;
            color: #d44b4b;
            border: 2px solid #d44b4b;
        }

        /* FOOTER */
        footer {
            background: #0b2d35;
            color: #e0dccd;
            text-align: center;
            padding: 2rem;
            margin-top: 3rem;
        }

        .phone {
            margin-bottom: 0.5rem;
        }

        .phone h1 {
            font-size: 1.3rem;
            font-weight: 400;
        }

        @media (max-width: 768px) {
            nav {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-right {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .section-tabs {
                justify-content: center;
            }
            
            .tab-btn {
                padding: 0.8rem 1.2rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav>
    <h1><i class="fas fa-camera"></i> Peace Production Admin</h1>
    <div class="nav-right">
        <div class="user-info">
            <i class="fas fa-user-shield"></i>
            <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        </div>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</nav>

<div class="dashboard">
    <!-- DASHBOARD HEADER -->
    <div class="dashboard-header">
        <h2><i class="fas fa-chart-line"></i> Admin Dashboard</h2>
        <div class="date-time">
            <i class="fas fa-calendar-alt"></i> 
            <?php echo date('l, F j, Y'); ?>
        </div>
    </div>

    <!-- MESSAGES -->
    <?php if (isset($success_message)): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <!-- STATS CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_bookings; ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo number_format($total_revenue); ?> RWF</h3>
                <p>Total Revenue</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_products_sold; ?></h3>
                <p>Products Sold</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $active_bookings; ?></h3>
                <p>Active Bookings</p>
            </div>
        </div>
    </div>

    <!-- SECTION TABS -->
    <div class="section-tabs">
        <button class="tab-btn active" onclick="switchSection('bookings')">
            <i class="fas fa-calendar-alt"></i> Bookings
        </button>
        <button class="tab-btn" onclick="switchSection('transactions')">
            <i class="fas fa-shopping-cart"></i> Shop Transactions
        </button>
        <button class="tab-btn" onclick="switchSection('products')">
            <i class="fas fa-box"></i> Products
        </button>
    </div>

    <!-- BOOKINGS SECTION -->
    <div id="bookingsSection" class="dashboard-section active">
        <div class="section-header">
            <h3><i class="fas fa-calendar-check"></i> All Bookings</h3>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client Name</th>
                        <th>Booking Date</th>
                        <th>Service Type</th>
                        <th>Status</th>
                        <th>Booked On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem;">No bookings found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($booking['client_name']); ?></strong></td>
                                <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                <td><?php echo $booking['service_type']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                                        <?php echo ucfirst($booking['booking_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 0.5rem;">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <select name="status" class="action-select">
                                            <option value="confirmed" <?php echo $booking['booking_status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="pending" <?php echo $booking['booking_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="cancelled" <?php echo $booking['booking_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_booking" class="update-btn">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SHOP TRANSACTIONS SECTION -->
    <div id="transactionsSection" class="dashboard-section">
        <div class="section-header">
            <h3><i class="fas fa-shopping-cart"></i> Shop Transactions</h3>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem;">No transactions found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td>#<?php echo $transaction['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($transaction['user_name'] ?? 'Guest'); ?></strong>
                                </td>
                                <td>
                                    <?php 
                                    $items = is_array($transaction['items']) ? $transaction['items'] : [];
                                    foreach ($items as $item): 
                                        echo '<span class="item-badge" style="background: #f0ebe3; padding: 0.2rem 0.8rem; border-radius: 20px; margin: 0.2rem; display: inline-block;">' . htmlspecialchars($item['name'] ?? 'Item') . '</span>';
                                    endforeach; 
                                    ?>
                                </td>
                                <td><strong><?php echo number_format($transaction['total_amount']); ?> RWF</strong></td>
                                <td><?php echo date('M d, Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 0.5rem;">
                                        <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                                        <select name="status" class="action-select">
                                            <option value="completed" <?php echo $transaction['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="pending" <?php echo $transaction['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="cancelled" <?php echo $transaction['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_transaction" class="update-btn">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PRODUCTS SECTION -->
    <div id="productsSection" class="dashboard-section">
        <div class="section-header">
            <h3><i class="fas fa-box"></i> Manage Products</h3>
            <button class="add-btn" onclick="openAddProductModal()">
                <i class="fas fa-plus"></i> Add New Product
            </button>
        </div>
        
        <div class="product-grid">
            <?php if (empty($products)): ?>
                <p style="grid-column: 1/-1; text-align: center; padding: 3rem;">No products added yet</p>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-icon">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                        <div class="product-price"><?php echo number_format($product['price']); ?> RWF</div>
                        <div class="product-stock">
                            <i class="fas fa-boxes"></i> Stock: <?php echo $product['stock']; ?>
                        </div>
                        <div class="product-actions">
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <button type="submit" name="delete_product" class="delete-btn">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ADD PRODUCT MODAL -->
<div class="modal" id="addProductModal">
    <div class="modal-content">
        <h3><i class="fas fa-plus-circle"></i> Add New Product</h3>
        <form method="POST">
            <input type="text" name="product_name" placeholder="Product Name" required>
            <input type="number" name="product_price" placeholder="Price (RWF)" required>
            <select name="product_category" required>
                <option value="">Select Category</option>
                <option value="stationery">Stationery</option>
                <option value="printing">Printing</option>
                <option value="albums">Photo Albums</option>
                <option value="accessories">Accessories</option>
            </select>
            <input type="number" name="product_stock" placeholder="Stock Quantity" required>
            
            <div class="modal-buttons">
                <button type="submit" name="add_product" class="save-btn">
                    <i class="fas fa-save"></i> Save Product
                </button>
                <button type="button" class="cancel-btn" onclick="closeAddProductModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<footer>
    <div class="phone">
        <h1><i class="fas fa-phone-alt"></i> ☎️ 0781465972</h1>
    </div>
    © 2026 Peace Production Company LTD - Ruhango District
</footer>

<script>
// Switch between dashboard sections
function switchSection(section) {
    // Hide all sections
    document.getElementById('bookingsSection').classList.remove('active');
    document.getElementById('transactionsSection').classList.remove('active');
    document.getElementById('productsSection').classList.remove('active');
    
    // Show selected section
    document.getElementById(section + 'Section').classList.add('active');
    
    // Update tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
}

// Modal functions
function openAddProductModal() {
    document.getElementById('addProductModal').classList.add('active');
}

function closeAddProductModal() {
    document.getElementById('addProductModal').classList.remove('active');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('addProductModal');
    if (event.target == modal) {
        modal.classList.remove('active');
    }
}

// Refresh dashboard data every 30 seconds
setTimeout(function() {
    location.reload();
}, 30000);

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-RW', {
        style: 'currency',
        currency: 'RWF',
        minimumFractionDigits: 0
    }).format(amount);
}
</script    
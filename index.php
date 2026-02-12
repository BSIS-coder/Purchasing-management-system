<?php
require_once 'config.php';
require_once 'db.php';

// Initialize database connection
$database = new Database();
$conn = $database->getConnection();

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$user_id = $_SESSION['user_id'];
$user_query = "SELECT * FROM Users WHERE UserID = ?";
$user = $database->querySingle($user_query, [$user_id]);

// Dashboard statistics
$total_orders = $database->count("PurchaseOrder");
$pending_orders = $database->count("PurchaseOrder", "Status = ?", [ORDER_PENDING]);
$delivered_orders = $database->count("PurchaseOrder", "Status = ?", [ORDER_DELIVERED]);
$low_stock_items = $database->count("ItemsList", "CurrentStock <= ReorderLevel");

// Check if Bidding table exists before querying it
$active_bids = 0;
$recent_bids = [];
$table_exists_query = "SELECT COUNT(*) as count FROM information_schema.tables 
                       WHERE table_schema = DATABASE() 
                       AND table_name = 'Bidding'";
$table_check = $database->querySingle($table_exists_query);

if ($table_check && $table_check['count'] > 0) {
    // Bidding table exists, proceed with queries
    $active_bids = $database->count("Bidding", "BidStatus = ?", ['Pending']);
    
    // Get recent bids
    $recent_bids_query = "SELECT b.BidID, b.RequestDate, b.DueDate, b.TotalPrice, b.BidStatus, 
                          s.SupplierName, i.ItemName, b.Quantity 
                          FROM Bidding b 
                          JOIN Supplier s ON b.SupplierID = s.SupplierID 
                          JOIN ItemsList i ON b.ItemID = i.ItemID 
                          ORDER BY b.RequestDate DESC 
                          LIMIT 5";
    $recent_bids = $database->query($recent_bids_query);
}

// Get recent purchase orders
$recent_orders_query = "SELECT po.POID, po.OrderDate, po.TotalAmount, po.Status, s.SupplierName 
                        FROM PurchaseOrder po 
                        JOIN Supplier s ON po.SupplierID = s.SupplierID 
                        ORDER BY po.OrderDate DESC 
                        LIMIT 5";
$recent_orders = $database->query($recent_orders_query);

// Get low stock items
$low_stock_query = "SELECT i.ItemID, i.ItemName, i.CurrentStock, i.ReorderLevel, s.SupplierName 
                    FROM ItemsList i 
                    LEFT JOIN Supplier s ON i.SupplierID = s.SupplierID 
                    WHERE i.CurrentStock <= i.ReorderLevel 
                    ORDER BY (i.ReorderLevel - i.CurrentStock) DESC 
                    LIMIT 5";
$low_stock_list = $database->query($low_stock_query);

// Get recent activities (modify to check for Bidding table)
$activities_query = "SELECT 'PO Created' as ActivityType, po.POID as ID, po.OrderDate as ActivityDate, 
                    CONCAT('Purchase Order #', po.POID, ' for $', po.TotalAmount, ' created') as Description, 
                    u.Username 
                    FROM PurchaseOrder po 
                    JOIN Users u ON po.UserID = u.UserID 
                    UNION 
                    SELECT 'Items Received' as ActivityType, r.ReceivingID as ID, r.ReceivedDate as ActivityDate, 
                    CONCAT('Received items for PO #', r.POID) as Description, 
                    u.Username 
                    FROM Receiving r 
                    JOIN Users u ON r.ReceivedBy = u.UserID 
                    UNION 
                    SELECT 'Items Returned' as ActivityType, rl.ReturnID as ID, rl.ReturnDate as ActivityDate, 
                    CONCAT('Returned ', rl.QuantityReturned, ' items') as Description, 
                    u.Username 
                    FROM ReturnList rl 
                    JOIN Users u ON rl.ReturnedBy = u.UserID";

// Only add Bidding to activities if the table exists
if ($table_check && $table_check['count'] > 0) {
    $activities_query .= " UNION
                        SELECT 'Bid Created' as ActivityType, b.BidID as ID, b.RequestDate as ActivityDate, 
                        CONCAT('Bid #', b.BidID, ' from ', s.SupplierName, ' for $', b.TotalPrice) as Description, 
                        u.Username 
                        FROM Bidding b 
                        JOIN Users u ON b.CreatedBy = u.UserID 
                        JOIN Supplier s ON b.SupplierID = s.SupplierID";
}

$activities_query .= " ORDER BY ActivityDate DESC LIMIT 10";
$recent_activities = $database->query($activities_query);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: calc(100vh - 56px);
            background-color: #343a40;
            color: #fff;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.75);
        }
        .sidebar .nav-link:hover {
            color: rgba(255, 255, 255, 1);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .card-dashboard {
            transition: transform 0.3s;
        }
        .card-dashboard:hover {
            transform: translateY(-5px);
        }
        .table-scroll {
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-primary navbar-expand-lg">
        <div class="container-fluid">
        <img src="image/brigino.jpg" alt=" Logo" class="img-fluid mb-3" style="max-height: 50px;">
            <a class="navbar-brand" href="index.php"><?php echo SITE_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($user['Username']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse bg-dark">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="purchase_order.php">
                                <i class="fas fa-shopping-cart me-2"></i>Purchase Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="supplier.php">
                                <i class="fas fa-truck me-2"></i>Suppliers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="item.php">
                                <i class="fas fa-boxes me-2"></i>Items
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="bidding.php">
                                <i class="fas fa-gavel me-2"></i>Bidding
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="receiving.php">
                                <i class="fas fa-dolly me-2"></i>Receiving
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="return.php">
                                <i class="fas fa-undo me-2"></i>Returns
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="backorder.php">
                                <i class="fas fa-clock me-2"></i>Backorders
                            </a>
                        </li>
                        <?php if ($user['Role'] == ROLE_ADMIN): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="user.php">
                                <i class="fas fa-users me-2"></i>Users
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="add_po.php" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-plus"></i> New Purchase Order
                            </a>
                            <a href="add_bid.php" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-gavel"></i> New Bid Request
                            </a>
                            <a href="add_item.php" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-plus"></i> Add Item
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Dashboard Stats -->
                <div class="row">
                    <div class="col-12 col-sm-6 col-xl-3 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2 card-dashboard">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Orders</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_orders; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xl-3 mb-4">
                        <div class="card border-left-success shadow h-100 py-2 card-dashboard">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Pending Orders</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_orders; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-xl-3 mb-4">
                        <div class="card border-left-info shadow h-100 py-2 card-dashboard">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Delivered Orders</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $delivered_orders; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-truck fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 col-sm-6 col-xl-3 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2 card-dashboard">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Active Bids</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $active_bids; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-gavel fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Purchase Orders -->
                    <div class="col-12 col-lg-6 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Recent Purchase Orders</h6>
                                <a href="purchase_order.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body table-scroll">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Date</th>
                                            <th>Supplier</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recent_orders)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center">No purchase orders found</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_orders as $order): ?>
                                                <tr onclick="window.location='po_details.php?id=<?php echo $order['POID']; ?>'" style="cursor:pointer">
                                                    <td><?php echo $order['POID']; ?></td>
                                                    <td><?php echo date('Y-m-d', strtotime($order['OrderDate'])); ?></td>
                                                    <td><?php echo htmlspecialchars($order['SupplierName']); ?></td>
                                                    <td>$<?php echo number_format($order['TotalAmount'], 2); ?></td>
                                                    <td>
                                                        <?php
                                                        $badge_class = 'badge bg-secondary';
                                                        switch ($order['Status']) {
                                                            case ORDER_PENDING:
                                                                $badge_class = 'badge bg-warning text-dark';
                                                                break;
                                                            case ORDER_APPROVED:
                                                                $badge_class = 'badge bg-info text-dark';
                                                                break;
                                                            case ORDER_DELIVERED:
                                                                $badge_class = 'badge bg-primary';
                                                                break;
                                                            case ORDER_COMPLETED:
                                                                $badge_class = 'badge bg-success';
                                                                break;
                                                            case ORDER_CANCELLED:
                                                                $badge_class = 'badge bg-danger';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="<?php echo $badge_class; ?>"><?php echo $order['Status']; ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Bids -->
                    <div class="col-12 col-lg-6 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Recent Bids</h6>
                                <a href="bidding.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body table-scroll">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Item</th>
                                            <th>Supplier</th>
                                            <th>Price</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recent_bids)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center">No bids found</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_bids as $bid): ?>
                                                <tr onclick="window.location='bid_details.php?id=<?php echo $bid['BidID']; ?>'" style="cursor:pointer">
                                                    <td><?php echo $bid['BidID']; ?></td>
                                                    <td><?php echo htmlspecialchars($bid['ItemName']) . ' (' . $bid['Quantity'] . ')'; ?></td>
                                                    <td><?php echo htmlspecialchars($bid['SupplierName']); ?></td>
                                                    <td>$<?php echo number_format($bid['TotalPrice'], 2); ?></td>
                                                    <td>
                                                        <?php
                                                        $badge_class = 'badge bg-secondary';
                                                        switch ($bid['BidStatus']) {
                                                            case 'Pending':
                                                                $badge_class = 'badge bg-warning text-dark';
                                                                break;
                                                            case 'Accepted':
                                                                $badge_class = 'badge bg-success';
                                                                break;
                                                            case 'Rejected':
                                                                $badge_class = 'badge bg-danger';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="<?php echo $badge_class; ?>"><?php echo $bid['BidStatus']; ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Recent Activities</h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php if (empty($recent_activities)): ?>
                                        <li class="list-group-item">No recent activities found</li>
                                    <?php else: ?>
                                        <?php foreach ($recent_activities as $activity): ?>
                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <?php 
                                                    $badge_color = 'primary';
                                                    switch ($activity['ActivityType']) {
                                                        case 'PO Created':
                                                            $badge_color = 'primary';
                                                            break;
                                                        case 'Items Received':
                                                            $badge_color = 'success';
                                                            break;
                                                        case 'Items Returned':
                                                            $badge_color = 'danger';
                                                            break;
                                                        case 'Bid Created':
                                                            $badge_color = 'warning';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $badge_color; ?> rounded-pill me-2"><?php echo $activity['ActivityType']; ?></span>
                                                    <?php echo htmlspecialchars($activity['Description']); ?>
                                                    <small class="text-muted"> - by <?php echo htmlspecialchars($activity['Username']); ?></small>
                                                </div>
                                                <span class="text-muted"><?php echo date('Y-m-d H:i', strtotime($activity['ActivityDate'])); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light text-center py-3 mt-4">
        <div class="container">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
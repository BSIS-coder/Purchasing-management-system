<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "purchasing";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$user_id = $_SESSION['user_id'];
$user_query = "SELECT * FROM Users WHERE UserID = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

// Query to get all backorders with related information
$sql = "SELECT bo.*, pi.Quantity as OriginalQuantity, pi.POID, pi.UnitPrice,
               il.ItemName, il.UnitOfMeasure, po.OrderDate,
               s.SupplierName, s.SupplierID
        FROM BackOrder bo
        JOIN PurchaseItems pi ON bo.PurchaseItemID = pi.PurchaseItemID
        JOIN PurchaseOrder po ON pi.POID = po.POID
        JOIN ItemsList il ON pi.ItemID = il.ItemID
        JOIN Supplier s ON po.SupplierID = s.SupplierID
        ORDER BY bo.ExpectedDeliveryDate ASC";
$result = $conn->query($sql);

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Function to calculate days remaining
function daysRemaining($expectedDate) {
    $today = new DateTime();
    $expected = new DateTime($expectedDate);
    $diff = $today->diff($expected);
    
    if ($expected < $today) {
        return -1 * $diff->days; // Negative number for overdue
    } else {
        return $diff->days; // Positive number for days remaining
    }
}

// Define site name constant if not defined
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'Purchasing Management System');
}

// Define admin role if not defined
if (!defined('ROLE_ADMIN')) {
    define('ROLE_ADMIN', 'Admin');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Backorder Management</title>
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
        
        .badge-pending { background-color: #f0ad4e; }
        .badge-received { background-color: #5cb85c; }
        .badge-cancelled { background-color: #d9534f; }
        
        .days-overdue { color: #d9534f; font-weight: bold; }
        .days-critical { color: #f0ad4e; font-weight: bold; }
        .days-normal { color: #5cb85c; }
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
                            <a class="nav-link" href="index.php">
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
                            <a class="nav-link active" href="backorder.php">
                                <i class="fas fa-clock me-2"></i>Backorders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="user.php">
                                <i class="fas fa-users me-2"></i>Users
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Backorders</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_backorder.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> New Backorder
                        </a>
                    </div>
                </div>

                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>PO #</th>
                                    <th>Item</th>
                                    <th>Supplier</th>
                                    <th>Original Qty</th>
                                    <th>Backordered Qty</th>
                                    <th>Expected Delivery</th>
                                    <th>Delivery Status</th>
                                    <th>Value</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <?php 
                                        $days = daysRemaining($row["ExpectedDeliveryDate"]);
                                        $deliveryClass = 'days-normal';
                                        $deliveryText = "{$days} days remaining";
                                        
                                        if ($days < 0) {
                                            $deliveryClass = 'days-overdue';
                                            $deliveryText = abs($days) . " days overdue";
                                        } elseif ($days <= 3) {
                                            $deliveryClass = 'days-critical';
                                            $deliveryText = $days == 0 ? "Due today" : "{$days} days remaining";
                                        }
                                        
                                        $statusClass = 'badge-' . strtolower($row["Status"]);
                                        $backorderValue = $row["QuantityBackOrdered"] * $row["UnitPrice"];
                                    ?>
                                    <tr>
                                        <td><?php echo $row["BackOrderID"]; ?></td>
                                        <td><a href="view_po.php?id=<?php echo $row["POID"]; ?>"><?php echo $row["POID"]; ?></a></td>
                                        <td><?php echo htmlspecialchars($row["ItemName"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["SupplierName"]); ?></td>
                                        <td><?php echo $row["OriginalQuantity"] . " " . htmlspecialchars($row["UnitOfMeasure"]); ?></td>
                                        <td><?php echo $row["QuantityBackOrdered"] . " " . htmlspecialchars($row["UnitOfMeasure"]); ?></td>
                                        <td>
                                            <div>
                                                <?php echo date('M d, Y', strtotime($row["ExpectedDeliveryDate"])); ?>
                                            </div>
                                            <?php if ($row["Status"] == "Pending"): ?>
                                                <small class="<?php echo $deliveryClass; ?>">
                                                    <i class="fas fa-clock me-1"></i><?php echo $deliveryText; ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                                // Display delivery timeline visually
                                                if ($row["Status"] == "Pending") {
                                                    $orderDate = new DateTime($row["OrderDate"]);
                                                    $expectedDate = new DateTime($row["ExpectedDeliveryDate"]);
                                                    $today = new DateTime();
                                                    
                                                    $totalDays = $orderDate->diff($expectedDate)->days;
                                                    $elapsedDays = $orderDate->diff($today)->days;
                                                    
                                                    if ($totalDays > 0) {
                                                        $progress = min(100, round(($elapsedDays / $totalDays) * 100));
                                                        
                                                        echo '<div class="progress" style="height: 10px;">';
                                                        echo '<div class="progress-bar ';
                                                        
                                                        if ($today > $expectedDate) {
                                                            echo 'bg-danger" ';
                                                        } elseif ($progress > 75) {
                                                            echo 'bg-warning" ';
                                                        } else {
                                                            echo 'bg-info" ';
                                                        }
                                                        
                                                        echo 'role="progressbar" style="width: ' . $progress . '%;" ';
                                                        echo 'aria-valuenow="' . $progress . '" aria-valuemin="0" aria-valuemax="100"></div>';
                                                        echo '</div>';
                                                    }
                                                } elseif ($row["Status"] == "Received") {
                                                    echo '<span class="text-success"><i class="fas fa-check-circle me-1"></i>Received</span>';
                                                } else {
                                                    echo '<span class="text-danger"><i class="fas fa-times-circle me-1"></i>Cancelled</span>';
                                                }
                                            ?>
                                        </td>
                                        <td><?php echo formatCurrency($backorderValue); ?></td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $statusClass; ?>"><?php echo $row["Status"]; ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit_backorder.php?action=edit&id=<?php echo $row["BackOrderID"]; ?>" class="btn btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($row["Status"] == "Pending"): ?>
                                                    <a href="receive_backorder.php?action=receive&id=<?php echo $row["BackOrderID"]; ?>" class="btn btn-success" title="Mark as Received">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="cancel_backorder.php?action=cancel&id=<?php echo $row["BackOrderID"]; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Are you sure you want to cancel this backorder?')" title="Cancel">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No backorders found.
                    </div>
                <?php endif; ?>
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

<?php $conn->close(); ?>
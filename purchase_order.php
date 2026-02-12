<?php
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

// Get user information
$user_query = "SELECT * FROM Users WHERE UserID = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

// Query to get all purchase orders with supplier names
$sql = "SELECT po.*, s.SupplierName, u.Username 
        FROM PurchaseOrder po
        JOIN Supplier s ON po.SupplierID = s.SupplierID
        JOIN Users u ON po.UserID = u.UserID
        ORDER BY po.OrderDate DESC";
$result = $conn->query($sql);

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Define site name (matching from the first file)
define('SITE_NAME', 'Purchasing Management System');
define('ROLE_ADMIN', 'Admin');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Purchase Orders</title>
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
        .badge-approved { background-color: #5bc0de; }
        .badge-delivered { background-color: #5cb85c; }
        .badge-completed { background-color: #0275d8; }
        .badge-cancelled { background-color: #d9534f; }
        
        .payment-unpaid { color: #d9534f; }
        .payment-partial { color: #f0ad4e; }
        .payment-paid { color: #5cb85c; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-primary navbar-expand-lg">
        <div class="container-fluid">
        <div class="system-logo">
                <img src="image/brigino.jpg" alt=" Logo" class="img-fluid mb-3" style="max-height: 50px;">
            </div>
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
                            <a class="nav-link active" href="purchase_order.php">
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
                    <h1 class="h2">Purchase Orders</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_po.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> New Purchase Order
                        </a>
                    </div>
                </div>

                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>PO #</th>
                                    <th>Date</th>
                                    <th>Expected Delivery</th>
                                    <th>Supplier</th>
                                    <th>Created By</th>
                                    <th>Status</th>
                                    <th>Total Amount</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row["POID"]; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row["OrderDate"])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row["ExpectedDeliveryDate"])); ?></td>
                                        <td><?php echo htmlspecialchars($row["SupplierName"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["Username"]); ?></td>
                                        <td>
                                            <?php 
                                            $statusClass = 'badge-' . strtolower($row["Status"]);
                                            echo "<span class='badge rounded-pill {$statusClass}'>" . $row["Status"] . "</span>"; 
                                            ?>
                                        </td>
                                        <td><?php echo formatCurrency($row["TotalAmount"]); ?></td>
                                        <td>
                                            <?php 
                                            $paymentClass = 'payment-' . strtolower($row["PaymentStatus"]);
                                            echo "<span class='{$paymentClass}'><i class='fas fa-circle me-1'></i>" . $row["PaymentStatus"] . "</span>"; 
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit_po.php?action=edit&id=<?php echo $row["POID"]; ?>" class="btn btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete_po.php?action=delete&id=<?php echo $row["POID"]; ?>" class="btn btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this purchase order?')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No purchase orders found.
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
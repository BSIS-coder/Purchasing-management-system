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

// Query to get all returns with related information
$sql = "SELECT r.*, pi.POID, pi.UnitPrice, pi.Quantity as OriginalQuantity, 
               il.ItemName, il.UnitOfMeasure, 
               po.OrderDate, s.SupplierName, 
               u.Username as ReturnedByUser
        FROM ReturnList r
        JOIN PurchaseItems pi ON r.PurchaseItemID = pi.PurchaseItemID
        JOIN ItemsList il ON pi.ItemID = il.ItemID
        JOIN PurchaseOrder po ON pi.POID = po.POID
        JOIN Supplier s ON po.SupplierID = s.SupplierID
        JOIN Users u ON r.ReturnedBy = u.UserID
        ORDER BY r.ReturnDate DESC";
$result = $conn->query($sql);

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Function to format datetime
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

// Function to get appropriate badge class for status
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'Pending':
            return 'bg-warning';
        case 'Approved':
            return 'bg-info';
        case 'Completed':
            return 'bg-success';
        case 'Rejected':
            return 'bg-danger';
        default:
            return 'bg-secondary';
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
    <title><?php echo SITE_NAME; ?> - Return Management</title>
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
        .text-truncate-reason {
            max-width: 250px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: inline-block;
        }
        
        .return-value-positive {
            color: #5cb85c;
            font-weight: bold;
        }
        
        .action-buttons {
            white-space: nowrap;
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
                            <a class="nav-link active" href="return.php">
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
                    <h1 class="h2">Product Returns</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_return.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> New Return
                        </a>
                    </div>
                </div>

                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Return ID</th>
                                    <th>PO #</th>
                                    <th>Item</th>
                                    <th>Supplier</th>
                                    <th>Return Date</th>
                                    <th>Returned By</th>
                                    <th>Quantity</th>
                                    <th>Return Value</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <?php
                                        $returnValue = $row["QuantityReturned"] * $row["UnitPrice"];
                                        $statusClass = getStatusBadgeClass($row["Status"]);
                                    ?>
                                    <tr>
                                        <td><?php echo $row["ReturnID"]; ?></td>
                                        <td><a href="view_po.php?id=<?php echo $row["POID"]; ?>"><?php echo $row["POID"]; ?></a></td>
                                        <td><?php echo htmlspecialchars($row["ItemName"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["SupplierName"]); ?></td>
                                        <td><?php echo formatDateTime($row["ReturnDate"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["ReturnedByUser"]); ?></td>
                                        <td>
                                            <?php echo $row["QuantityReturned"]; ?> <?php echo htmlspecialchars($row["UnitOfMeasure"]); ?>
                                            <small class="text-muted d-block">
                                                (of <?php echo $row["OriginalQuantity"]; ?> ordered)
                                            </small>
                                        </td>
                                        <td class="return-value-positive"><?php echo formatCurrency($returnValue); ?></td>
                                        <td>
                                            <span class="text-truncate-reason" title="<?php echo htmlspecialchars($row["ReasonForReturn"]); ?>">
                                                <?php echo htmlspecialchars($row["ReasonForReturn"]); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $statusClass; ?>">
                                                <?php echo $row["Status"]; ?>
                                            </span>
                                        </td>
                                        <td class="action-buttons">
                                            <div class="btn-group btn-group-sm">
                                                <a href="view_return.php?id=<?php echo $row["ReturnID"]; ?>" class="btn btn-info" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($row["Status"] == "Pending"): ?>
                                                    <a href="edit_return.php?action=edit&id=<?php echo $row["ReturnID"]; ?>" class="btn btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="approved_return.php?action=approve&id=<?php echo $row["ReturnID"]; ?>" class="btn btn-success" title="Approve Return">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="reject_return.php?action=reject&id=<?php echo $row["ReturnID"]; ?>" 
                                                    class="btn btn-danger" 
                                                    onclick="return confirm('Are you sure you want to reject this return?')" title="Reject Return">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                <?php elseif ($row["Status"] == "Approved"): ?>
                                                    <a href="complete_return.php?action=complete&id=<?php echo $row["ReturnID"]; ?>" class="btn btn-success" title="Mark as Completed">
                                                        <i class="fas fa-check-double"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="print_return.php?id=<?php echo $row["ReturnID"]; ?>" class="btn btn-secondary" title="Print Return Form">
                                                    <i class="fas fa-print"></i>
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
                        <i class="fas fa-info-circle"></i> No returns found.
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
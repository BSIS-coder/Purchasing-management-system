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

// Start the session
session_start();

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

// Query to get all bids with supplier names, item details, and user information
$sql = "SELECT b.*, s.SupplierName, i.ItemName, i.Description as ItemDescription, 
        u.Username as CreatedByUser
        FROM Bidding b
        JOIN Supplier s ON b.SupplierID = s.SupplierID
        JOIN ItemsList i ON b.ItemID = i.ItemID
        JOIN Users u ON b.CreatedBy = u.UserID
        ORDER BY b.RequestDate DESC";
$result = $conn->query($sql);

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Function to get status badge class
function getStatusBadgeClass($status) {
    switch($status) {
        case 'Pending':
            return 'badge-pending';
        case 'Accepted':
            return 'badge-accepted';
        case 'Rejected':
            return 'badge-rejected';
        default:
            return 'badge-pending';
    }
}

// Define site name constant (should be in config.php)
define('SITE_NAME', 'Purchasing Management System');
define('ROLE_ADMIN', 'Admin');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Bidding Management</title>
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
        .badge-accepted { background-color: #5cb85c; }
        .badge-rejected { background-color: #d9534f; }
        
        .delivery-fast { color: #5cb85c; }
        .delivery-medium { color: #f0ad4e; }
        .delivery-slow { color: #d9534f; }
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
                            <a class="nav-link active" href="bidding.php">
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
            <main class="col-md-8 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Bidding Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_bid.php?action=add" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i> New Bid Request
                        </a>
                    </div>
                </div>

                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Bid #</th>
                                    <th>Request Date</th>
                                    <th>Due Date</th>
                                    <th>Item</th>
                                    <th>Supplier</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Total Price</th>
                                    <th>Delivery Time</th>
                                    <th>Payment Terms</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row["BidID"]; ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($row["RequestDate"])); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row["DueDate"])); ?></td>
                                        <td>
                                            <span data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($row["ItemDescription"]); ?>">
                                                <?php echo htmlspecialchars($row["ItemName"]); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["SupplierName"]); ?></td>
                                        <td><?php echo $row["Quantity"]; ?></td>
                                        <td><?php echo formatCurrency($row["UnitPrice"]); ?></td>
                                        <td><?php echo formatCurrency($row["TotalPrice"]); ?></td>
                                        <td>
                                            <?php 
                                            $deliveryDays = $row["DeliveryTimeInDays"];
                                            $deliveryClass = 'delivery-medium';
                                            if ($deliveryDays <= 5) {
                                                $deliveryClass = 'delivery-fast';
                                            } elseif ($deliveryDays > 10) {
                                                $deliveryClass = 'delivery-slow';
                                            }
                                            echo "<span class='{$deliveryClass}'>" . $deliveryDays . " days</span>"; 
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["PaymentTerms"]); ?></td>
                                        <td>
                                            <?php 
                                            $statusClass = getStatusBadgeClass($row["BidStatus"]);
                                            echo "<span class='badge rounded-pill {$statusClass}'>" . $row["BidStatus"] . "</span>"; 
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row["CreatedByUser"]); ?></td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a class="dropdown-item" href="view_bid.php?id=<?php echo $row["BidID"]; ?>">
                                                        <i class="fas fa-eye"></i> View Details
                                                    </a></li>
                                                    <li><a class="dropdown-item" href="edit_bid.php?action=edit&id=<?php echo $row["BidID"]; ?>">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a></li>
                                                    <?php if ($row["BidStatus"] == 'Pending'): ?>
                                                        <li><a class="dropdown-item text-success" href="accept_bid.php?action=accept&id=<?php echo $row["BidID"]; ?>"
                                                            onclick="return confirm('Are you sure you want to accept this bid?')">
                                                            <i class="fas fa-check"></i> Accept Bid
                                                        </a></li>
                                                        <li><a class="dropdown-item text-danger" href="reject_bid.php?action=reject&id=<?php echo $row["BidID"]; ?>"
                                                            onclick="return confirm('Are you sure you want to reject this bid?')">
                                                            <i class="fas fa-times"></i> Reject Bid
                                                        </a></li>
                                                    <?php endif; ?>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger" href="delete_bid.php?action=delete&id=<?php echo $row["BidID"]; ?>"
                                                        onclick="return confirm('Are you sure you want to delete this bid?')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No bids found.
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

    <!-- Add a modal for bid details -->
    <div class="modal fade" id="bidDetailsModal" tabindex="-1" aria-labelledby="bidDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bidDetailsModalLabel">Bid Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="bidDetailsContent">
                    <!-- Content will be loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        })
    </script>
</body>
</html>

<?php $conn->close(); ?>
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

// Handle activating/deactivating suppliers
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] == 'toggle_status') {
        // Get current status first
        $status_query = "SELECT IsActive FROM Supplier WHERE SupplierID = ?";
        $stmt = $conn->prepare($status_query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $current_status = $row['IsActive'];
        $stmt->close();
        
        // Toggle the status
        $new_status = $current_status ? 0 : 1;
        $update_stmt = $conn->prepare("UPDATE Supplier SET IsActive = ? WHERE SupplierID = ?");
        $update_stmt->bind_param("ii", $new_status, $id);
        
        if ($update_stmt->execute()) {
            header("Location: supplier.php?success=status_updated");
        } else {
            header("Location: supplier.php?error=update_failed");
        }
        $update_stmt->close();
        exit();
    }
    
    if ($_GET['action'] == 'delete') {
        // Check if supplier is used in purchase orders before deleting
        $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM PurchaseOrder WHERE SupplierID = ?");
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            header("Location: supplier.php?error=supplier_in_use");
            exit();
        }
        
        // Delete the supplier
        $delete_stmt = $conn->prepare("DELETE FROM Supplier WHERE SupplierID = ?");
        $delete_stmt->bind_param("i", $id);
        
        if ($delete_stmt->execute()) {
            header("Location: supplier.php?success=deleted");
        } else {
            header("Location: supplier.php?error=delete_failed");
        }
        $delete_stmt->close();
        exit();
    }
}

// Get all suppliers
$sql = "SELECT * FROM Supplier ORDER BY SupplierName";
$result = $conn->query($sql);

// Define site name and admin role (matching from the previous files)
define('SITE_NAME', 'Purchasing Management System');
define('ROLE_ADMIN', 'Admin');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Supplier Management</title>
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
        .supplier-inactive {
            background-color: #f8f9fa;
            color: #6c757d;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.1);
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
                            <a class="nav-link active" href="supplier.php">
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
                    <h1 class="h2">Supplier Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_supplier.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add New Supplier
                        </a>
                    </div>
                </div>
                
                <?php
                // Display success or error messages
                if (isset($_GET['success'])) {
                    $message = "";
                    switch ($_GET['success']) {
                        case 'added':
                            $message = "New supplier added successfully.";
                            break;
                        case 'updated':
                            $message = "Supplier information updated successfully.";
                            break;
                        case 'deleted':
                            $message = "Supplier deleted successfully.";
                            break;
                        case 'status_updated':
                            $message = "Supplier status updated successfully.";
                            break;
                    }
                    echo "<div class='alert alert-success'><i class='fas fa-check-circle'></i> {$message}</div>";
                }
                
                if (isset($_GET['error'])) {
                    $message = "";
                    switch ($_GET['error']) {
                        case 'supplier_in_use':
                            $message = "Cannot delete supplier because it is associated with purchase orders.";
                            break;
                        case 'delete_failed':
                            $message = "Failed to delete supplier. Please try again.";
                            break;
                        case 'update_failed':
                            $message = "Failed to update supplier status. Please try again.";
                            break;
                    }
                    echo "<div class='alert alert-danger'><i class='fas fa-exclamation-circle'></i> {$message}</div>";
                }
                ?>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if ($result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Supplier Name</th>
                                            <th>Contact Person</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Location</th>
                                            <th>Payment Terms</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                            <tr class="<?php echo $row['IsActive'] ? '' : 'supplier-inactive'; ?>">
                                                <td><?php echo $row["SupplierID"]; ?></td>
                                                <td><?php echo htmlspecialchars($row["SupplierName"]); ?></td>
                                                <td><?php echo htmlspecialchars($row["ContactPerson"]); ?></td>
                                                <td>
                                                    <a href="mailto:<?php echo htmlspecialchars($row["Email"]); ?>">
                                                        <?php echo htmlspecialchars($row["Email"]); ?>
                                                    </a>
                                                </td>
                                                <td><?php echo htmlspecialchars($row["Phone"]); ?></td>
                                                <td>
                                                    <?php 
                                                    $location = [];
                                                    if (!empty($row["City"])) $location[] = $row["City"];
                                                    if (!empty($row["State"])) $location[] = $row["State"];
                                                    if (!empty($row["Country"])) $location[] = $row["Country"];
                                                    echo htmlspecialchars(implode(", ", $location)); 
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($row["PaymentTerms"]); ?></td>
                                                <td>
                                                    <?php if ($row["IsActive"]): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="edit_supplier.php?id=<?php echo $row["SupplierID"]; ?>" class="btn btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="status_supplier.php?action=toggle_status&id=<?php echo $row["SupplierID"]; ?>" 
                                                           class="btn <?php echo $row["IsActive"] ? 'btn-secondary' : 'btn-success'; ?>" 
                                                           title="<?php echo $row["IsActive"] ? 'Deactivate' : 'Activate'; ?>">
                                                            <i class="fas <?php echo $row["IsActive"] ? 'fa-ban' : 'fa-check'; ?>"></i>
                                                        </a>
                                                        <a href="delete_supplier.php?action=delete&id=<?php echo $row["SupplierID"]; ?>" 
                                                           class="btn btn-danger" 
                                                           onclick="return confirm('Are you sure you want to delete this supplier?')" 
                                                           title="Delete">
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
                                <i class="fas fa-info-circle"></i> No suppliers found in the database.
                            </div>
                        <?php endif; ?>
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

<?php $conn->close(); ?>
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

// Validate request
if (!isset($_GET['action']) || !isset($_GET['id'])) {
    header("Location: supplier.php?error=invalid_request");
    exit();
}

$id = (int)$_GET['id'];
$action = $_GET['action'];

if ($action == 'toggle_status') {
    // Get current status first
    $status_query = "SELECT SupplierID, SupplierName, IsActive FROM Supplier WHERE SupplierID = ?";
    $stmt = $conn->prepare($status_query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        header("Location: supplier.php?error=supplier_not_found");
        exit();
    }
    
    $row = $result->fetch_assoc();
    $current_status = $row['IsActive'];
    $supplier_name = $row['SupplierName'];
    $stmt->close();
    
    // Toggle the status when form is submitted
    if (isset($_POST['confirm'])) {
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
} else {
    header("Location: supplier.php?error=invalid_action");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $current_status ? 'Deactivate' : 'Activate'; ?> Supplier</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-<?php echo $current_status ? 'warning' : 'success'; ?>">
                        <h5 class="card-title mb-0">
                            <i class="fas <?php echo $current_status ? 'fa-ban' : 'fa-check-circle'; ?> me-2"></i>
                            <?php echo $current_status ? 'Deactivate' : 'Activate'; ?> Supplier
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="lead">
                            Are you sure you want to <?php echo $current_status ? 'deactivate' : 'activate'; ?> 
                            the supplier <strong><?php echo htmlspecialchars($supplier_name); ?></strong>?
                        </p>
                        
                        <?php if ($current_status): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Deactivating a supplier will prevent new purchase orders from being created with this supplier.
                                Existing purchase orders will not be affected.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Activating this supplier will allow new purchase orders to be created with this supplier.
                            </div>
                        <?php endif; ?>
                        
                        <form method="post">
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                <a href="supplier.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-times me-1"></i> Cancel
                                </a>
                                <button type="submit" name="confirm" class="btn btn-<?php echo $current_status ? 'warning' : 'success'; ?>">
                                    <i class="fas <?php echo $current_status ? 'fa-ban' : 'fa-check'; ?> me-1"></i>
                                    <?php echo $current_status ? 'Deactivate' : 'Activate'; ?> Supplier
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
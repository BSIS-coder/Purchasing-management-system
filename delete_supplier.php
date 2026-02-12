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

// Initialize variables
$error = "";
$supplier = null;

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: supplier.php?error=invalid_request");
    exit();
}

$supplier_id = (int)$_GET['id'];

// Get supplier details for confirmation
$stmt = $conn->prepare("SELECT SupplierID, SupplierName FROM Supplier WHERE SupplierID = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: suppplier.php?error=supplier_not_found");
    exit();
}

$supplier = $result->fetch_assoc();
$stmt->close();

// Process deletion if confirmed
if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
    // Check if supplier is used in purchase orders before deleting
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM PurchaseOrder WHERE SupplierID = ?");
    $check_stmt->bind_param("i", $supplier_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $row = $check_result->fetch_assoc();
    $check_stmt->close();
    
    if ($row['count'] > 0) {
        $error = "Cannot delete supplier because it is associated with " . $row['count'] . " purchase order(s).";
    } else {
        // Delete the supplier
        $delete_stmt = $conn->prepare("DELETE FROM Supplier WHERE SupplierID = ?");
        $delete_stmt->bind_param("i", $supplier_id);
        
        if ($delete_stmt->execute()) {
            header("Location: supplier.php?success=deleted");
            exit();
        } else {
            $error = "Failed to delete supplier: " . $conn->error;
        }
        $delete_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Supplier - Supplier Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card shadow">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-trash-alt me-2"></i>Delete Supplier</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($supplier): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Are you sure you want to delete the supplier: <strong><?php echo htmlspecialchars($supplier['SupplierName']); ?></strong>?
                                <p class="mt-2 mb-0">This action cannot be undone.</p>
                            </div>
                            
                            <form method="post" action="delete_supplier.php?id=<?php echo $supplier_id; ?>">
                                <div class="d-flex justify-content-end mt-4">
                                    <a href="supplier.php" class="btn btn-secondary me-2">
                                        <i class="fas fa-times me-1"></i>Cancel
                                    </a>
                                    <button type="submit" name="confirm_delete" value="yes" class="btn btn-danger">
                                        <i class="fas fa-trash-alt me-1"></i>Confirm Delete
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>Supplier not found.
                            </div>
                            <div class="text-center mt-3">
                                <a href="supplier.php" class="btn btn-primary">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Supplier List
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
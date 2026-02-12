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
$id = 0;
$error = "";
$success = "";

// Check if user is trying to delete a PO
if(isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // First, check if the PO exists and get its status
    $checkSql = "SELECT Status FROM PurchaseOrder WHERE POID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $status = $row['Status'];
        
        // Check if PO can be deleted (only allow deletion of pending or cancelled orders)
        if($status == 'Pending' || $status == 'Cancelled') {
            try {
                // Start transaction
                $conn->begin_transaction();
                
                // First check if the related table exists
                $tableCheckSql = "SHOW TABLES LIKE 'orderitems'";
                $tableResult = $conn->query($tableCheckSql);
                
                if($tableResult->num_rows > 0) {
                    // If the table exists, delete related records
                    $deleteItemsSql = "DELETE FROM orderitems WHERE POID = ?";
                    $deleteItemsStmt = $conn->prepare($deleteItemsSql);
                    $deleteItemsStmt->bind_param("i", $id);
                    $deleteItemsStmt->execute();
                    $deleteItemsStmt->close();
                }
                
                // Then delete the PO
                $deletePOSql = "DELETE FROM PurchaseOrder WHERE POID = ?";
                $deletePOStmt = $conn->prepare($deletePOSql);
                $deletePOStmt->bind_param("i", $id);
                
                if($deletePOStmt->execute()) {
                    // Commit the transaction
                    $conn->commit();
                    $success = "Purchase Order #$id has been successfully deleted.";
                } else {
                    // Rollback the transaction
                    $conn->rollback();
                    $error = "Error deleting Purchase Order: " . $conn->error;
                }
                
                $deletePOStmt->close();
            } catch (Exception $e) {
                // An exception has been thrown
                $conn->rollback();
                $error = "Error: " . $e->getMessage();
            }
        } else {
            $error = "Cannot delete Purchase Order #$id because it is already $status. Only Pending or Cancelled orders can be deleted.";
        }
    } else {
        $error = "Purchase Order #$id not found.";
    }
    
    $checkStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Purchase Order</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Delete Purchase Order</h1>
            </div>
            <div class="col-auto">
                <a href="purchase_order.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Purchase Orders
                </a>
            </div>
        </div>
        
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <p class="mt-2">
                    <a href="purchase_order.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> Return to Purchase Orders List
                    </a>
                </p>
            </div>
        <?php else: ?>
            <?php if(empty($error) && $id == 0): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> No purchase order selected for deletion.
                </div>
                <p>
                    <a href="purchase_order.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> Return to Purchase Orders List
                    </a>
                </p>
            <?php elseif(!empty($error)): ?>
                <p>
                    <a href="purchase_order.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> Return to Purchase Orders List
                    </a>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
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
$backOrderID = 0;
$success = false;
$errorMessage = "";
$backorder = null;

// Check if ID is provided and action is receive
if (isset($_GET['id']) && isset($_GET['action']) && $_GET['action'] == 'receive') {
    $backOrderID = intval($_GET['id']);
    
    // Get the backorder details first
    $sql = "SELECT bo.*, pi.Quantity as OriginalQuantity, pi.POID, pi.UnitPrice, pi.ItemID,
                   il.ItemName, il.UnitOfMeasure, po.OrderDate,
                   s.SupplierName, s.SupplierID
            FROM BackOrder bo
            JOIN PurchaseItems pi ON bo.PurchaseItemID = pi.PurchaseItemID
            JOIN PurchaseOrder po ON pi.POID = po.POID
            JOIN ItemsList il ON pi.ItemID = il.ItemID
            JOIN Supplier s ON po.SupplierID = s.SupplierID
            WHERE bo.BackOrderID = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $backOrderID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $backorder = $result->fetch_assoc();
    } else {
        $errorMessage = "Backorder not found.";
    }
    $stmt->close();
    
    // Process form submission for receiving the backorder
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_receive'])) {
        $receivedDate = $_POST['received_date'];
        $receivedQuantity = floatval($_POST['received_quantity']);
        $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
        
        // Direct update approach without transaction
        try {
            // 1. Update backorder status
            $updateBackorder = "UPDATE BackOrder SET 
                               Status = 'Received', 
                               ActualDeliveryDate = ?, 
                               ReceivedQuantity = ?,
                               Notes = ?
                               WHERE BackOrderID = ?";
            $stmt = $conn->prepare($updateBackorder);
            $stmt->bind_param("sdsi", $receivedDate, $receivedQuantity, $notes, $backOrderID);
            
            if ($stmt->execute()) {
                // Success - check if we need to update inventory
                if ($conn->affected_rows > 0) {
                    $success = true;
                    
                    // Log this as a separate operation - check if InventoryTransaction table exists
                    $checkTable = $conn->query("SHOW TABLES LIKE 'InventoryTransaction'");
                    if ($checkTable && $checkTable->num_rows > 0) {
                        // Table exists, try to add inventory transaction
                        $updateInventory = "INSERT INTO InventoryTransaction 
                                          (ItemID, TransactionType, Quantity, TransactionDate, ReferenceID, Notes)
                                          VALUES (?, 'Backorder Received', ?, ?, ?, ?)";
                        $referenceInfo = "Backorder #" . $backOrderID . " received";
                        
                        $invStmt = $conn->prepare($updateInventory);
                        if ($invStmt) {
                            $invStmt->bind_param("idsss", $backorder['ItemID'], $receivedQuantity, $receivedDate, $backOrderID, $referenceInfo);
                            $invStmt->execute();
                            $invStmt->close();
                        }
                    }
                } else {
                    $errorMessage = "No backorder was updated. It may already be marked as received.";
                }
            } else {
                $errorMessage = "Failed to update backorder: " . $stmt->error;
            }
            $stmt->close();
        } catch (Exception $e) {
            $errorMessage = "Error processing backorder: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receive Backorder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Receive Backorder</h1>
            </div>
            <div class="col-auto">
                <a href="backorder.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Backorders
                </a>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Backorder #<?php echo $backOrderID; ?> has been successfully received.
                <p class="mt-2">
                    <a href="backorder.php" class="btn btn-primary">Return to Backorder List</a>
                </p>
            </div>
        <?php elseif (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $errorMessage; ?>
                <p class="mt-2">
                    <a href="backorder.php" class="btn btn-primary">Return to Backorder List</a>
                </p>
            </div>
        <?php elseif ($backorder): ?>
            <?php if ($backorder['Status'] != 'Pending'): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> This backorder is already marked as <?php echo $backorder['Status']; ?>.
                    <p class="mt-2">
                        <a href="backorder.php" class="btn btn-primary">Return to Backorder List</a>
                    </p>
                </div>
            <?php else: ?>
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-info-circle me-2"></i>Backorder Details
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Backorder ID:</strong> <?php echo $backorder['BackOrderID']; ?></p>
                                <p><strong>Purchase Order:</strong> <?php echo $backorder['POID']; ?></p>
                                <p><strong>Item:</strong> <?php echo htmlspecialchars($backorder['ItemName']); ?></p>
                                <p><strong>Supplier:</strong> <?php echo htmlspecialchars($backorder['SupplierName']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Original Quantity:</strong> <?php echo $backorder['OriginalQuantity'] . ' ' . htmlspecialchars($backorder['UnitOfMeasure']); ?></p>
                                <p><strong>Backordered Quantity:</strong> <?php echo $backorder['QuantityBackOrdered'] . ' ' . htmlspecialchars($backorder['UnitOfMeasure']); ?></p>
                                <p><strong>Expected Delivery:</strong> <?php echo date('M d, Y', strtotime($backorder['ExpectedDeliveryDate'])); ?></p>
                                <p><strong>Unit Price:</strong> $<?php echo number_format($backorder['UnitPrice'], 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-check-circle me-2"></i>Receive Backorder
                    </div>
                    <div class="card-body">
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']) . '?action=receive&id=' . $backOrderID; ?>">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="received_date" class="form-label">Received Date</label>
                                    <input type="date" class="form-control" id="received_date" name="received_date" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="received_quantity" class="form-label">Received Quantity</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" class="form-control" id="received_quantity" name="received_quantity" 
                                               value="<?php echo $backorder['QuantityBackOrdered']; ?>" required min="0.01"
                                               max="<?php echo $backorder['QuantityBackOrdered']; ?>">
                                        <span class="input-group-text"><?php echo htmlspecialchars($backorder['UnitOfMeasure']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Enter any notes about this delivery"><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                            </div>
                            <div class="d-flex justify-content-end">
                                <a href="backorder.php" class="btn btn-secondary me-2">Cancel</a>
                                <button type="submit" name="confirm_receive" value="1" class="btn btn-success">
                                    <i class="fas fa-check me-2"></i>Confirm Receipt
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> Invalid backorder ID.
                <p class="mt-2">
                    <a href="backorder.php" class="btn btn-primary">Return to Backorder List</a>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
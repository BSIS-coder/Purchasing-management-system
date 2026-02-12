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
$backOrderID = $purchaseItemID = $quantityBackOrdered = $expectedDeliveryDate = $status = "";
$error = $success = "";
$suppliers = $items = $purchaseOrders = $purchaseItems = array();

// Check if we're editing an existing backorder
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $backOrderID = $_GET['id'];
    
    // Fetch the backorder details
    $sql = "SELECT bo.*, pi.POID, pi.ItemID, pi.Quantity as OriginalQuantity, pi.UnitPrice,
                   il.ItemName, il.UnitOfMeasure, po.OrderDate, po.SupplierID,
                   s.SupplierName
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
        $backOrder = $result->fetch_assoc();
        $purchaseItemID = $backOrder['PurchaseItemID'];
        $quantityBackOrdered = $backOrder['QuantityBackOrdered'];
        $expectedDeliveryDate = $backOrder['ExpectedDeliveryDate'];
        $status = $backOrder['Status'];
        
        // Store original backorder for comparison
        $originalBackOrder = $backOrder;
    } else {
        $error = "Backorder not found";
    }
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $backOrderID = isset($_POST['backOrderID']) ? $_POST['backOrderID'] : '';
    $purchaseItemID = isset($_POST['purchaseItemID']) ? $_POST['purchaseItemID'] : '';
    $quantityBackOrdered = isset($_POST['quantityBackOrdered']) ? $_POST['quantityBackOrdered'] : '';
    $expectedDeliveryDate = isset($_POST['expectedDeliveryDate']) ? $_POST['expectedDeliveryDate'] : '';
    $status = isset($_POST['status']) ? $_POST['status'] : '';
    
    // Validate required fields
    $errors = array();
    if (empty($purchaseItemID)) $errors[] = "Purchase item is required";
    if (empty($quantityBackOrdered) || !is_numeric($quantityBackOrdered) || $quantityBackOrdered <= 0) {
        $errors[] = "Valid quantity is required";
    }
    if (empty($expectedDeliveryDate)) $errors[] = "Expected delivery date is required";
    
    // If no errors, update the backorder
    if (empty($errors)) {
        if (!empty($backOrderID)) {
            // Update existing backorder - REMOVED LastUpdated field
            $sql = "UPDATE BackOrder SET 
                    PurchaseItemID = ?, 
                    QuantityBackOrdered = ?, 
                    ExpectedDeliveryDate = ?, 
                    Status = ?
                    WHERE BackOrderID = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iissi", $purchaseItemID, $quantityBackOrdered, $expectedDeliveryDate, $status, $backOrderID);
            
            if ($stmt->execute()) {
                $success = "Backorder updated successfully";
                
                // Refresh the backorder data
                header("Location: edit_backorder.php?action=edit&id=$backOrderID&success=1");
                exit;
            } else {
                $error = "Error updating backorder: " . $stmt->error;
            }
        } else {
            // Create new backorder - REMOVED LastUpdated field
            $sql = "INSERT INTO BackOrder (PurchaseItemID, QuantityBackOrdered, ExpectedDeliveryDate, Status, CreatedAt) 
                    VALUES (?, ?, ?, 'Pending', NOW())";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiss", $purchaseItemID, $quantityBackOrdered, $expectedDeliveryDate, $notes);
            
            if ($stmt->execute()) {
                $backOrderID = $conn->insert_id;
                $success = "Backorder created successfully";
                
                // Redirect to the edit page
                header("Location: edit_backorder.php?action=edit&id=$backOrderID&success=1");
                exit;
            } else {
                $error = "Error creating backorder: " . $stmt->error;
            }
        }
    } else {
        $error = "Please correct the following errors: " . implode(", ", $errors);
    }
}

// Get all suppliers for dropdown
$suppliersSql = "SELECT SupplierID, SupplierName FROM Supplier ORDER BY SupplierName";
$suppliersResult = $conn->query($suppliersSql);
while ($row = $suppliersResult->fetch_assoc()) {
    $suppliers[$row['SupplierID']] = $row['SupplierName'];
}

// Get all items for dropdown
$itemsSql = "SELECT ItemID, ItemName, UnitOfMeasure FROM ItemsList ORDER BY ItemName";
$itemsResult = $conn->query($itemsSql);
while ($row = $itemsResult->fetch_assoc()) {
    $items[$row['ItemID']] = $row['ItemName'] . " (" . $row['UnitOfMeasure'] . ")";
}

// Get purchase orders for the selected supplier
if (isset($backOrder['SupplierID']) && !empty($backOrder['SupplierID'])) {
    $poSql = "SELECT POID, OrderDate FROM PurchaseOrder WHERE SupplierID = ? ORDER BY OrderDate DESC";
    $poStmt = $conn->prepare($poSql);
    $poStmt->bind_param("i", $backOrder['SupplierID']);
    $poStmt->execute();
    $poResult = $poStmt->get_result();
    
    while ($row = $poResult->fetch_assoc()) {
        $purchaseOrders[$row['POID']] = "PO #" . $row['POID'] . " (" . date('M d, Y', strtotime($row['OrderDate'])) . ")";
    }
}

// Get purchase items for the selected PO
if (isset($backOrder['POID']) && !empty($backOrder['POID'])) {
    $piSql = "SELECT pi.PurchaseItemID, il.ItemName, il.UnitOfMeasure, pi.Quantity, pi.UnitPrice 
              FROM PurchaseItems pi
              JOIN ItemsList il ON pi.ItemID = il.ItemID
              WHERE pi.POID = ?";
    $piStmt = $conn->prepare($piSql);
    $piStmt->bind_param("i", $backOrder['POID']);
    $piStmt->execute();
    $piResult = $piStmt->get_result();
    
    while ($row = $piResult->fetch_assoc()) {
        $purchaseItems[$row['PurchaseItemID']] = $row['ItemName'] . " - " . $row['Quantity'] . " " . $row['UnitOfMeasure'] . " @ " . '$' . number_format($row['UnitPrice'], 2);
    }
}

// Success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Backorder updated successfully";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo empty($backOrderID) ? "Create Backorder" : "Edit Backorder #" . $backOrderID; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1><?php echo empty($backOrderID) ? "Create Backorder" : "Edit Backorder #" . $backOrderID; ?></h1>
            </div>
            <div class="col-auto">
                <a href="backorder.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Backorders
                </a>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <input type="hidden" name="backOrderID" value="<?php echo $backOrderID; ?>">
                    
                    <?php if (!empty($backOrderID)): ?>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="supplierID" class="form-label">Supplier</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($backOrder['SupplierName']); ?>" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="POID" class="form-label">Purchase Order</label>
                                    <input type="text" class="form-control" value="PO #<?php echo htmlspecialchars($backOrder['POID']); ?> (<?php echo date('M d, Y', strtotime($backOrder['OrderDate'])); ?>)" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="purchaseItemID" class="form-label">Item</label>
                                    <select name="purchaseItemID" id="purchaseItemID" class="form-select" required>
                                        <option value="">-- Select Item --</option>
                                        <?php foreach ($purchaseItems as $id => $name): ?>
                                            <option value="<?php echo $id; ?>" <?php if ($id == $purchaseItemID) echo "selected"; ?>>
                                                <?php echo htmlspecialchars($name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status" class="form-label">Status</label>
                                    <select name="status" id="status" class="form-select" required>
                                        <option value="Pending" <?php if ($status == "Pending") echo "selected"; ?>>Pending</option>
                                        <option value="Received" <?php if ($status == "Received") echo "selected"; ?>>Received</option>
                                        <option value="Cancelled" <?php if ($status == "Cancelled") echo "selected"; ?>>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Create new backorder fields -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="supplierID" class="form-label">Supplier</label>
                                    <select name="supplierID" id="supplierID" class="form-select" required>
                                        <option value="">-- Select Supplier --</option>
                                        <?php foreach ($suppliers as $id => $name): ?>
                                            <option value="<?php echo $id; ?>">
                                                <?php echo htmlspecialchars($name); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="POID" class="form-label">Purchase Order</label>
                                    <select name="POID" id="POID" class="form-select" disabled>
                                        <option value="">-- Select Purchase Order --</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="purchaseItemID" class="form-label">Item</label>
                                    <select name="purchaseItemID" id="purchaseItemID" class="form-select" disabled>
                                        <option value="">-- Select Item --</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status" class="form-label">Status</label>
                                    <select name="status" id="status" class="form-select" required>
                                        <option value="Pending" selected>Pending</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="quantityBackOrdered" class="form-label">Backordered Quantity</label>
                                <input type="number" class="form-control" id="quantityBackOrdered" name="quantityBackOrdered" 
                                       value="<?php echo htmlspecialchars($quantityBackOrdered); ?>" min="1" step="1" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="expectedDeliveryDate" class="form-label">Expected Delivery Date</label>
                                <input type="date" class="form-control" id="expectedDeliveryDate" name="expectedDeliveryDate" 
                                       value="<?php echo htmlspecialchars($expectedDeliveryDate); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?php echo empty($backOrderID) ? "Create Backorder" : "Update Backorder"; ?>
                            </button>
                            <a href="backorder.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <?php if (!empty($backOrderID) && $status == "Pending"): ?>
                                <a href="recieve_backorder.php?action=receive&id=<?php echo $backOrderID; ?>" class="btn btn-success">
                                    <i class="fas fa-check"></i> Mark as Received
                                </a>
                                <a href="cancel_backorder.php?action=cancel&id=<?php echo $backOrderID; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to cancel this backorder?')">
                                    <i class="fas fa-ban"></i> Cancel Backorder
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        $(document).ready(function() {
            // Supplier dropdown change event
            $('#supplierID').change(function() {
                var supplierID = $(this).val();
                if (supplierID) {
                    // Enable the PO dropdown
                    $('#POID').prop('disabled', false);
                    
                    // Clear existing options
                    $('#POID').html('<option value="">-- Select Purchase Order --</option>');
                    $('#purchaseItemID').html('<option value="">-- Select Item --</option>');
                    $('#purchaseItemID').prop('disabled', true);
                    
                    // Ajax request to get purchase orders
                    $.ajax({
                        url: 'get_purchase_orders.php',
                        type: 'POST',
                        data: {supplierID: supplierID},
                        dataType: 'json',
                        success: function(data) {
                            // Add new options
                            $.each(data, function(id, name) {
                                $('#POID').append('<option value="' + id + '">' + name + '</option>');
                            });
                        }
                    });
                } else {
                    // Disable dropdowns
                    $('#POID').prop('disabled', true);
                    $('#purchaseItemID').prop('disabled', true);
                }
            });
            
            // PO dropdown change event
            $('#POID').change(function() {
                var POID = $(this).val();
                if (POID) {
                    // Enable the item dropdown
                    $('#purchaseItemID').prop('disabled', false);
                    
                    // Clear existing options
                    $('#purchaseItemID').html('<option value="">-- Select Item --</option>');
                    
                    // Ajax request to get purchase items
                    $.ajax({
                        url: 'get_purchase_items.php',
                        type: 'POST',
                        data: {POID: POID},
                        dataType: 'json',
                        success: function(data) {
                            // Add new options
                            $.each(data, function(id, name) {
                                $('#purchaseItemID').append('<option value="' + id + '">' + name + '</option>');
                            });
                        }
                    });
                } else {
                    // Disable dropdown
                    $('#purchaseItemID').prop('disabled', true);
                }
            });
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
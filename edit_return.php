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
$returnID = 0;
$purchaseItemID = 0;
$quantityReturned = 0;
$reasonForReturn = "";
$returnDate = date("Y-m-d H:i:s");
$status = "Pending";
$returnedBy = 0;
$itemName = "";
$unitOfMeasure = "";
$originalQuantity = 0;
$unitPrice = 0;
$supplierName = "";
$poID = 0;
$errorMessage = "";
$successMessage = "";

// Check if id is provided in URL
if (isset($_GET['id'])) {
    $returnID = intval($_GET['id']);
    
    // Query to get return information
    $sql = "SELECT r.*, pi.POID, pi.UnitPrice, pi.Quantity as OriginalQuantity, 
                   il.ItemName, il.UnitOfMeasure, 
                   po.OrderDate, s.SupplierName, 
                   u.Username as ReturnedByUser, u.UserID
            FROM ReturnList r
            JOIN PurchaseItems pi ON r.PurchaseItemID = pi.PurchaseItemID
            JOIN ItemsList il ON pi.ItemID = il.ItemID
            JOIN PurchaseOrder po ON pi.POID = po.POID
            JOIN Supplier s ON po.SupplierID = s.SupplierID
            JOIN Users u ON r.ReturnedBy = u.UserID
            WHERE r.ReturnID = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $returnID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $purchaseItemID = $row["PurchaseItemID"];
        $quantityReturned = $row["QuantityReturned"];
        $reasonForReturn = $row["ReasonForReturn"];
        $returnDate = $row["ReturnDate"];
        $status = $row["Status"];
        $returnedBy = $row["ReturnedBy"];
        $itemName = $row["ItemName"];
        $unitOfMeasure = $row["UnitOfMeasure"];
        $originalQuantity = $row["OriginalQuantity"];
        $unitPrice = $row["UnitPrice"];
        $supplierName = $row["SupplierName"];
        $poID = $row["POID"];
        $returnedByUser = $row["ReturnedByUser"];
        
        // Check if return is editable (only pending returns can be edited)
        if ($status != "Pending") {
            $errorMessage = "Only pending returns can be edited.";
        }
    } else {
        $errorMessage = "Return not found.";
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get data from the form
    $returnID = isset($_POST["returnID"]) ? intval($_POST["returnID"]) : 0;
    $quantityReturned = isset($_POST["quantityReturned"]) ? floatval($_POST["quantityReturned"]) : 0;
    $reasonForReturn = isset($_POST["reasonForReturn"]) ? trim($_POST["reasonForReturn"]) : "";

    
    // Validate input
    if ($quantityReturned <= 0) {
        $errorMessage = "Quantity must be greater than zero.";
    } else if ($quantityReturned > $originalQuantity) {
        $errorMessage = "Return quantity cannot exceed original quantity.";
    } else if (empty($reasonForReturn)) {
        $errorMessage = "Reason for return is required.";
    } else {
        try {
            // Update return in database - FIXED UPDATE STATEMENT
            $updateSql = "UPDATE ReturnList SET QuantityReturned = ?, ReasonForReturn = ? WHERE ReturnID = ?";
            
            $stmt = $conn->prepare($updateSql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            // Bind parameters with correct types
            if (!$stmt->bind_param("dsi", $quantityReturned, $reasonForReturn, $returnID)) {
                throw new Exception("Binding parameters failed: " . $stmt->error);
            }
            
            // Execute the statement
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $successMessage = "Return updated successfully!";
            
            // Refresh the data to show updated values
            $sql = "SELECT r.*, pi.POID, pi.UnitPrice, pi.Quantity as OriginalQuantity, 
                   il.ItemName, il.UnitOfMeasure, 
                   po.OrderDate, s.SupplierName, 
                   u.Username as ReturnedByUser, u.UserID
                FROM ReturnList r
                JOIN PurchaseItems pi ON r.PurchaseItemID = pi.PurchaseItemID
                JOIN ItemsList il ON pi.ItemID = il.ItemID
                JOIN PurchaseOrder po ON pi.POID = po.POID
                JOIN Supplier s ON po.SupplierID = s.SupplierID
                JOIN Users u ON r.ReturnedBy = u.UserID
                WHERE r.ReturnID = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $returnID);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $purchaseItemID = $row["PurchaseItemID"];
                $quantityReturned = $row["QuantityReturned"];
                $reasonForReturn = $row["ReasonForReturn"];
                $returnDate = $row["ReturnDate"];
                $status = $row["Status"];
                $returnedBy = $row["ReturnedBy"];
                $itemName = $row["ItemName"];
                $unitOfMeasure = $row["UnitOfMeasure"];
                $originalQuantity = $row["OriginalQuantity"];
                $unitPrice = $row["UnitPrice"];
                $supplierName = $row["SupplierName"];
                $poID = $row["POID"];
                $returnedByUser = $row["ReturnedByUser"];
            }
            
        } catch (Exception $e) {
            $errorMessage = "Error updating return: " . $e->getMessage();
        }
    }
}

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Return</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Edit Return #<?php echo $returnID; ?></h1>
            </div>
            <div class="col-auto">
                <a href="return.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Returns
                </a>
            </div>
        </div>
        
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $successMessage; ?>
                <div class="mt-2">
                    <a href="return.php" class="btn btn-primary">Back to Returns List</a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (empty($errorMessage) || !empty($returnID)): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Return Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>PO Number:</strong> <a href="view_po.php?id=<?php echo $poID; ?>"><?php echo $poID; ?></a></p>
                            <p><strong>Item:</strong> <?php echo htmlspecialchars($itemName); ?></p>
                            <p><strong>Supplier:</strong> <?php echo htmlspecialchars($supplierName); ?></p>
                            <p><strong>Original Quantity:</strong> <?php echo $originalQuantity; ?> <?php echo htmlspecialchars($unitOfMeasure); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Unit Price:</strong> <?php echo formatCurrency($unitPrice); ?></p>
                            <p><strong>Return Date:</strong> <?php echo date('M d, Y h:i A', strtotime($returnDate)); ?></p>
                            <p><strong>Returned By:</strong> <?php echo htmlspecialchars($returnedByUser); ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-warning"><?php echo $status; ?></span></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $returnID); ?>">
                <input type="hidden" name="returnID" value="<?php echo $returnID; ?>">
                
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">Edit Return Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="quantityReturned" class="form-label">Quantity Returned</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="quantityReturned" name="quantityReturned" 
                                           step="0.01" value="<?php echo $quantityReturned; ?>" required>
                                    <span class="input-group-text"><?php echo htmlspecialchars($unitOfMeasure); ?></span>
                                </div>
                                <div class="form-text">Maximum allowed: <?php echo $originalQuantity; ?> <?php echo htmlspecialchars($unitOfMeasure); ?></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Return Value</label>
                                <input type="text" class="form-control" value="<?php echo formatCurrency($quantityReturned * $unitPrice); ?>" readonly>
                                <div class="form-text">Calculated based on unit price and quantity</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="reasonForReturn" class="form-label">Reason for Return</label>
                            <select class="form-select" id="reasonForReturn" name="reasonForReturn" required>
                                <option value="" disabled>Select a reason</option>
                                <option value="Damaged Product" <?php if ($reasonForReturn == "Damaged Product") echo "selected"; ?>>Damaged Product</option>
                                <option value="Wrong Item Delivered" <?php if ($reasonForReturn == "Wrong Item Delivered") echo "selected"; ?>>Wrong Item Delivered</option>
                                <option value="Defective Item" <?php if ($reasonForReturn == "Defective Item") echo "selected"; ?>>Defective Item</option>
                                <option value="Expired Product" <?php if ($reasonForReturn == "Expired Product") echo "selected"; ?>>Expired Product</option>
                                <option value="Incorrect Quantity" <?php if ($reasonForReturn == "Incorrect Quantity") echo "selected"; ?>>Incorrect Quantity</option>
                                <option value="Late Delivery" <?php if ($reasonForReturn == "Late Delivery") echo "selected"; ?>>Late Delivery</option>
                                <option value="Other" <?php if (!in_array($reasonForReturn, ["Damaged Product", "Wrong Item Delivered", "Defective Item", "Expired Product", "Incorrect Quantity", "Late Delivery"])) echo "selected"; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="return.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Calculate return value when quantity changes
        document.getElementById('quantityReturned').addEventListener('input', function() {
            const quantity = parseFloat(this.value) || 0;
            const unitPrice = <?php echo $unitPrice; ?>;
            const returnValue = quantity * unitPrice;
            
            // Format as currency
            const formatter = new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'USD'
            });
            
            document.querySelector('input[readonly]').value = formatter.format(returnValue);
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
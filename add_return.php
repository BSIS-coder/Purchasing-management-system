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
$errorMsg = "";
$successMsg = "";
$purchaseItems = [];

// Get all active purchase items that can be returned
$sqlItems = "SELECT pi.PurchaseItemID, pi.POID, pi.ItemID, pi.Quantity, pi.UnitPrice, 
                    il.ItemName, il.UnitOfMeasure, po.OrderDate, s.SupplierName
             FROM PurchaseItems pi
             JOIN ItemsList il ON pi.ItemID = il.ItemID
             JOIN PurchaseOrder po ON pi.POID = po.POID
             JOIN Supplier s ON po.SupplierID = s.SupplierID
             ORDER BY po.OrderDate DESC";
$itemsResult = $conn->query($sqlItems);

if ($itemsResult) {
    while($row = $itemsResult->fetch_assoc()) {
        $purchaseItems[] = $row;
    }
}

// Get all users for dropdown - FIXED: Removed the Active filter
$sqlUsers = "SELECT UserID, Username FROM Users ORDER BY Username";
$usersResult = $conn->query($sqlUsers);
$users = [];

if ($usersResult) {
    while($row = $usersResult->fetch_assoc()) {
        $users[] = $row;
    }
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $purchaseItemID = $_POST["purchase_item_id"];
    $returnedBy = $_POST["returned_by"];
    $quantityReturned = $_POST["quantity_returned"];
    $reasonForReturn = $_POST["reason_for_return"];
    $returnDate = date("Y-m-d H:i:s"); // Current date and time
    $status = "Pending";
    
    // Validate quantity being returned
    $sqlCheck = "SELECT Quantity FROM PurchaseItems WHERE PurchaseItemID = ?";
    $stmtCheck = $conn->prepare($sqlCheck);
    $stmtCheck->bind_param("i", $purchaseItemID);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();
    $rowCheck = $resultCheck->fetch_assoc();
    
    if ($quantityReturned <= 0 || $quantityReturned > $rowCheck["Quantity"]) {
        $errorMsg = "Invalid return quantity. Must be greater than 0 and not more than original quantity.";
    } else {
        // Insert the new return
        $sqlInsert = "INSERT INTO ReturnList (PurchaseItemID, ReturnedBy, QuantityReturned, ReasonForReturn, ReturnDate, Status) 
                      VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sqlInsert);
        $stmt->bind_param("iidsss", $purchaseItemID, $returnedBy, $quantityReturned, $reasonForReturn, $returnDate, $status);
        
        if ($stmt->execute()) {
            $successMsg = "Return #" . $stmt->insert_id . " has been created successfully.";
            // Redirect after short delay
            header("refresh:2;url=index.php");
        } else {
            $errorMsg = "Error creating return: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Return</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .required-field::after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add New Return</h1>
            </div>
            <div class="col-auto">
                <a href="return.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Returns List
                </a>
            </div>
        </div>
        
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $errorMsg; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $successMsg; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="purchase_item_id" class="form-label required-field">Select Item to Return</label>
                            <select name="purchase_item_id" id="purchase_item_id" class="form-select" required>
                                <option value="">-- Select Item --</option>
                                <?php foreach ($purchaseItems as $item): ?>
                                    <option value="<?php echo $item['PurchaseItemID']; ?>" 
                                            data-quantity="<?php echo $item['Quantity']; ?>"
                                            data-unit="<?php echo htmlspecialchars($item['UnitOfMeasure']); ?>">
                                        PO #<?php echo $item['POID']; ?> - 
                                        <?php echo htmlspecialchars($item['ItemName']); ?> - 
                                        <?php echo htmlspecialchars($item['SupplierName']); ?> - 
                                        Qty: <?php echo $item['Quantity'] . ' ' . htmlspecialchars($item['UnitOfMeasure']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="returned_by" class="form-label required-field">Returned By</label>
                            <select name="returned_by" id="returned_by" class="form-select" required>
                                <option value="">-- Select User --</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['UserID']; ?>">
                                        <?php echo htmlspecialchars($user['Username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="quantity_returned" class="form-label required-field">Quantity to Return</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="quantity_returned" name="quantity_returned" 
                                       min="0.01" step="0.01" required>
                                <span class="input-group-text" id="unit-display">Units</span>
                            </div>
                            <small class="text-muted" id="max-quantity-info">Please select an item first</small>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="reason_for_return" class="form-label required-field">Reason for Return</label>
                            <textarea class="form-control" id="reason_for_return" name="reason_for_return" rows="3" required></textarea>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Submit Return
                        </button>
                        <a href="return.php" class="btn btn-danger">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const purchaseItemSelect = document.getElementById('purchase_item_id');
            const quantityInput = document.getElementById('quantity_returned');
            const unitDisplay = document.getElementById('unit-display');
            const maxQuantityInfo = document.getElementById('max-quantity-info');
            
            purchaseItemSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption.value) {
                    const maxQuantity = selectedOption.dataset.quantity;
                    const unit = selectedOption.dataset.unit;
                    
                    quantityInput.max = maxQuantity;
                    unitDisplay.textContent = unit;
                    maxQuantityInfo.textContent = `Maximum available: ${maxQuantity} ${unit}`;
                } else {
                    unitDisplay.textContent = 'Units';
                    maxQuantityInfo.textContent = 'Please select an item first';
                }
            });
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
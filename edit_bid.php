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
$bidID = 0;
$errors = [];
$successMessage = '';
$bidData = null;

// Check if user is editing a bid
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $bidID = (int)$_GET['id'];
    
    // Get the bid details
    $sql = "SELECT b.*, s.SupplierName, i.ItemName 
            FROM Bidding b
            JOIN Supplier s ON b.SupplierID = s.SupplierID
            JOIN ItemsList i ON b.ItemID = i.ItemID
            WHERE b.BidID = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bidID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $bidData = $result->fetch_assoc();
    } else {
        $errors[] = "Bid not found.";
    }
    $stmt->close();
}

// Get all suppliers for dropdown
$suppliersQuery = "SELECT SupplierID, SupplierName FROM Supplier ORDER BY SupplierName";
$suppliersResult = $conn->query($suppliersQuery);
$suppliers = [];
if ($suppliersResult && $suppliersResult->num_rows > 0) {
    while ($row = $suppliersResult->fetch_assoc()) {
        $suppliers[] = $row;
    }
}

// Get all items for dropdown
$itemsQuery = "SELECT ItemID, ItemName, Description FROM ItemsList ORDER BY ItemName";
$itemsResult = $conn->query($itemsQuery);
$items = [];
if ($itemsResult && $itemsResult->num_rows > 0) {
    while ($row = $itemsResult->fetch_assoc()) {
        $items[] = $row;
    }
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_bid'])) {
    // Get form data
    $bidID = (int)$_POST['bid_id'];
    $supplierID = (int)$_POST['supplier_id'];
    $itemID = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    $unitPrice = (float)$_POST['unit_price'];
    $totalPrice = $quantity * $unitPrice;
    $dueDate = $_POST['due_date'];
    $deliveryTime = (int)$_POST['delivery_time'];
    $paymentTerms = $_POST['payment_terms'];
    $notes = $_POST['notes'];
    $bidStatus = $_POST['bid_status'];
    
    // Validate form data
    if ($supplierID <= 0) {
        $errors[] = "Please select a valid supplier.";
    }
    
    if ($itemID <= 0) {
        $errors[] = "Please select a valid item.";
    }
    
    if ($quantity <= 0) {
        $errors[] = "Quantity must be greater than zero.";
    }
    
    if ($unitPrice <= 0) {
        $errors[] = "Unit price must be greater than zero.";
    }
    
    if (empty($dueDate)) {
        $errors[] = "Due date is required.";
    }
    
    if ($deliveryTime <= 0) {
        $errors[] = "Delivery time must be greater than zero.";
    }
    
    if (empty($paymentTerms)) {
        $errors[] = "Payment terms are required.";
    }
    
    // If no errors, update the bid
    if (empty($errors)) {
        $updateSql = "UPDATE Bidding SET 
                      SupplierID = ?, 
                      ItemID = ?, 
                      Quantity = ?, 
                      UnitPrice = ?, 
                      TotalPrice = ?, 
                      DueDate = ?, 
                      DeliveryTimeInDays = ?,
                      PaymentTerms = ?, 
                      Notes = ?, 
                      BidStatus = ?
                      WHERE BidID = ?";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("iiiddsisisi", 
            $supplierID, 
            $itemID, 
            $quantity, 
            $unitPrice, 
            $totalPrice, 
            $dueDate, 
            $deliveryTime, 
            $paymentTerms, 
            $notes, 
            $bidStatus,
            $bidID
        );
        
        if ($updateStmt->execute()) {
            $successMessage = "Bid updated successfully!";
            
            // Refresh bid data
            $sql = "SELECT b.*, s.SupplierName, i.ItemName 
                    FROM Bidding b
                    JOIN Supplier s ON b.SupplierID = s.SupplierID
                    JOIN ItemsList i ON b.ItemID = i.ItemID
                    WHERE b.BidID = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $bidID);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $bidData = $result->fetch_assoc();
            }
            $stmt->close();
        } else {
            $errors[] = "Error updating bid: " . $updateStmt->error;
        }
        
        $updateStmt->close();
    }
}

// Get status options
$statusOptions = ['Pending', 'Accepted', 'Rejected'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Bid Request</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Edit Bid Request</h1>
            </div>
            <div class="col-auto">
                <a href="bidding.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Bids
                </a>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($bidData): ?>
            <div class="card">
                <div class="card-body">
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?action=edit&id=" . $bidID); ?>">
                        <input type="hidden" name="bid_id" value="<?php echo $bidID; ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="supplier_id" class="form-label">Supplier</label>
                                <select class="form-select" id="supplier_id" name="supplier_id" required>
                                    <option value="">Select Supplier</option>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <option value="<?php echo $supplier['SupplierID']; ?>" <?php echo ($supplier['SupplierID'] == $bidData['SupplierID']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($supplier['SupplierName']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="item_id" class="form-label">Item</label>
                                <select class="form-select" id="item_id" name="item_id" required>
                                    <option value="">Select Item</option>
                                    <?php foreach ($items as $item): ?>
                                        <option value="<?php echo $item['ItemID']; ?>" 
                                                <?php echo ($item['ItemID'] == $bidData['ItemID']) ? 'selected' : ''; ?>
                                                title="<?php echo htmlspecialchars($item['Description']); ?>">
                                            <?php echo htmlspecialchars($item['ItemName']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="quantity" class="form-label">Quantity</label>
                                <input type="number" class="form-control" id="quantity" name="quantity" min="1" required
                                       value="<?php echo $bidData['Quantity']; ?>" onchange="calculateTotal()">
                            </div>
                            <div class="col-md-4">
                                <label for="unit_price" class="form-label">Unit Price ($)</label>
                                <input type="number" class="form-control" id="unit_price" name="unit_price" min="0.01" step="0.01" required
                                       value="<?php echo $bidData['UnitPrice']; ?>" onchange="calculateTotal()">
                            </div>
                            <div class="col-md-4">
                                <label for="total_price" class="form-label">Total Price ($)</label>
                                <input type="number" class="form-control" id="total_price" readonly
                                       value="<?php echo $bidData['TotalPrice']; ?>">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="due_date" class="form-label">Due Date</label>
                                <input type="date" class="form-control" id="due_date" name="due_date" required
                                       value="<?php echo date('Y-m-d', strtotime($bidData['DueDate'])); ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="delivery_time" class="form-label">Delivery Time (days)</label>
                                <input type="number" class="form-control" id="delivery_time" name="delivery_time" min="1" required
                                       value="<?php echo $bidData['DeliveryTimeInDays']; ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="payment_terms" class="form-label">Payment Terms</label>
                                <select class="form-select" id="payment_terms" name="payment_terms" required>
                                    <option value="Net 30" <?php echo ($bidData['PaymentTerms'] == 'Net 30') ? 'selected' : ''; ?>>Net 30</option>
                                    <option value="Net 45" <?php echo ($bidData['PaymentTerms'] == 'Net 45') ? 'selected' : ''; ?>>Net 45</option>
                                    <option value="Net 60" <?php echo ($bidData['PaymentTerms'] == 'Net 60') ? 'selected' : ''; ?>>Net 60</option>
                                    <option value="Immediate" <?php echo ($bidData['PaymentTerms'] == 'Immediate') ? 'selected' : ''; ?>>Immediate</option>
                                    <option value="50% Advance" <?php echo ($bidData['PaymentTerms'] == '50% Advance') ? 'selected' : ''; ?>>50% Advance</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="bid_status" class="form-label">Bid Status</label>
                            <select class="form-select" id="bid_status" name="bid_status" required>
                                <?php foreach ($statusOptions as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo ($bidData['BidStatus'] == $status) ? 'selected' : ''; ?>>
                                        <?php echo $status; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($bidData['Notes'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Request Date:</strong> <?php echo date('M d, Y H:i', strtotime($bidData['RequestDate'])); ?></p>
                                <p><strong>Created By:</strong> <?php echo isset($bidData['CreatedByUser']) ? htmlspecialchars($bidData['CreatedByUser']) : 'N/A'; ?></p>
                            </div>
                            <div class="col-md-6">
                                <!-- Removed Last Modified field as it doesn't exist in the database -->
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="bidding.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" name="update_bid" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Bid
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> Invalid bid ID or bid not found.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function calculateTotal() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const totalPrice = quantity * unitPrice;
            
            document.getElementById('total_price').value = totalPrice.toFixed(2);
        }
        
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
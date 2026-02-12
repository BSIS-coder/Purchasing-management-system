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
$purchaseItemID = 0;
$itemID = "";
$poID = "";
$quantity = "";
$unitPrice = "";
$totalPrice = "";
$status = "";
$errorMessage = "";
$successMessage = "";

// Get all suppliers for dropdown
$suppliersQuery = "SELECT * FROM Supplier ORDER BY SupplierName ASC";
$suppliersResult = $conn->query($suppliersQuery);

// Get all purchase orders for dropdown
$poQuery = "SELECT * FROM PurchaseOrder ORDER BY OrderDate DESC";
$poResult = $conn->query($poQuery);

// Check if it's an edit operation (item id is provided)
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $purchaseItemID = $_GET['id'];
    
    // Fetch the existing purchase item data
    $sql = "SELECT pi.*, po.POID as OrderNumber, il.ItemName, il.Category, il.UnitOfMeasure, 
                   il.ItemID, il.SupplierID, s.SupplierName
            FROM PurchaseItems pi
            JOIN PurchaseOrder po ON pi.POID = po.POID
            JOIN ItemsList il ON pi.ItemID = il.ItemID
            JOIN Supplier s ON il.SupplierID = s.SupplierID
            WHERE pi.PurchaseItemID = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $purchaseItemID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $itemID = $row['ItemID'];
        $poID = $row['POID'];
        $quantity = $row['Quantity'];
        $unitPrice = $row['UnitPrice'];
        $totalPrice = $row['TotalPrice'];
        $status = $row['Status'];
        $supplierID = $row['SupplierID'];
        $itemName = $row['ItemName'];
        $category = $row['Category'];
        $unitOfMeasure = $row['UnitOfMeasure'];
    } else {
        $errorMessage = "Purchase item not found.";
    }
}

// Get items list for the selected supplier
$itemsQuery = "SELECT * FROM ItemsList ORDER BY ItemName ASC";
$itemsResult = $conn->query($itemsQuery);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $itemID = $_POST['itemID'];
    $poID = $_POST['poID'];
    $quantity = $_POST['quantity'];
    $unitPrice = $_POST['unitPrice'];
    $status = $_POST['status'];
    
    // Calculate total price
    $totalPrice = $quantity * $unitPrice;
    
    // Validation
    $isValid = true;
    
    if (empty($itemID) || empty($poID) || empty($quantity) || empty($unitPrice) || empty($status)) {
        $errorMessage = "All fields are required.";
        $isValid = false;
    }
    
    if (!is_numeric($quantity) || $quantity <= 0) {
        $errorMessage = "Quantity must be a positive number.";
        $isValid = false;
    }
    
    if (!is_numeric($unitPrice) || $unitPrice <= 0) {
        $errorMessage = "Unit price must be a positive number.";
        $isValid = false;
    }
    
    // If everything is valid, update the database
    if ($isValid) {
        // Prepare SQL statement
        $sql = "UPDATE PurchaseItems SET 
                ItemID = ?, 
                POID = ?, 
                Quantity = ?, 
                UnitPrice = ?, 
                TotalPrice = ?, 
                Status = ? 
                WHERE PurchaseItemID = ?";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iidddsi", $itemID, $poID, $quantity, $unitPrice, $totalPrice, $status, $purchaseItemID);
        
        // Execute query
        if ($stmt->execute()) {
            $successMessage = "Purchase item updated successfully!";
            
            // Reset form fields if successful
            // We don't reset them here because we want to keep showing the current values
            
            // Refresh the item data
            $stmt = $conn->prepare("SELECT pi.*, il.ItemName, il.SupplierID FROM PurchaseItems pi 
                                  JOIN ItemsList il ON pi.ItemID = il.ItemID 
                                  WHERE pi.PurchaseItemID = ?");
            $stmt->bind_param("i", $purchaseItemID);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                $itemID = $row['ItemID'];
                $poID = $row['POID'];
                $quantity = $row['Quantity'];
                $unitPrice = $row['UnitPrice'];
                $totalPrice = $row['TotalPrice'];
                $status = $row['Status'];
                $supplierID = $row['SupplierID'];
            }
        } else {
            $errorMessage = "Error updating purchase item: " . $conn->error;
        }
    }
}

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Get items based on selected supplier for AJAX
if (isset($_GET['getItems']) && isset($_GET['supplierID'])) {
    $supplierID = $_GET['supplierID'];
    $itemsQuery = "SELECT * FROM ItemsList WHERE SupplierID = ? ORDER BY ItemName ASC";
    $stmt = $conn->prepare($itemsQuery);
    $stmt->bind_param("i", $supplierID);
    $stmt->execute();
    $itemsResult = $stmt->get_result();
    
    $items = array();
    while ($item = $itemsResult->fetch_assoc()) {
        $items[] = $item;
    }
    
    header('Content-Type: application/json');
    echo json_encode($items);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Purchase Item</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .badge-pending { background-color: #f0ad4e; }
        .badge-received { background-color: #5cb85c; }
        .badge-backordered { background-color: #5bc0de; }
        .badge-returned { background-color: #d9534f; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Edit Purchase Item</h1>
            </div>
            <div class="col-auto">
                <a href="item.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
        
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $errorMessage; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $successMessage; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-edit"></i> Edit Purchase Item #<?php echo $purchaseItemID; ?>
            </div>
            <div class="card-body">
                <form method="post" id="editItemForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="poID" class="form-label">Purchase Order</label>
                            <select class="form-select" id="poID" name="poID" required>
                                <option value="">Select Purchase Order</option>
                                <?php while($po = $poResult->fetch_assoc()): ?>
                                    <option value="<?php echo $po['POID']; ?>" <?php if($po['POID'] == $poID) echo "selected"; ?>>
                                        #<?php echo $po['POID']; ?> - <?php echo date('M d, Y', strtotime($po['OrderDate'])); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="itemID" class="form-label">Item</label>
                            <select class="form-select" id="itemID" name="itemID" required>
                                <option value="">Select Item</option>
                                <?php while($item = $itemsResult->fetch_assoc()): ?>
                                    <option value="<?php echo $item['ItemID']; ?>" 
                                            data-price="<?php echo $item['StandardPrice']; ?>"
                                            data-uom="<?php echo $item['UnitOfMeasure']; ?>"
                                            <?php if($item['ItemID'] == $itemID) echo "selected"; ?>>
                                        <?php echo $item['ItemName']; ?> (<?php echo $item['Category']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" value="<?php echo $quantity; ?>" min="1" step="1" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="unitPrice" class="form-label">Unit Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="unitPrice" name="unitPrice" value="<?php echo $unitPrice; ?>" min="0.01" step="0.01" required>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="totalPrice" class="form-label">Total Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="text" class="form-control" id="totalPrice" value="<?php echo number_format($totalPrice, 2); ?>" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Pending" <?php if($status == "Pending") echo "selected"; ?>>Pending</option>
                                <option value="Received" <?php if($status == "Received") echo "selected"; ?>>Received</option>
                                <option value="Backordered" <?php if($status == "Backordered") echo "selected"; ?>>Backordered</option>
                                <option value="Returned" <?php if($status == "Returned") echo "selected"; ?>>Returned</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="unitOfMeasure" class="form-label">Unit of Measure</label>
                            <input type="text" class="form-control" id="unitOfMeasure" value="<?php echo $unitOfMeasure ?? ''; ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="item.php" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Calculate total price on quantity or unit price change
            $('#quantity, #unitPrice').on('input', function() {
                calculateTotal();
            });
            
            // Set unit price when item changes
            $('#itemID').on('change', function() {
                var selectedOption = $(this).find('option:selected');
                var price = selectedOption.data('price');
                var uom = selectedOption.data('uom');
                
                if (price) {
                    $('#unitPrice').val(price);
                }
                
                if (uom) {
                    $('#unitOfMeasure').val(uom);
                }
                
                calculateTotal();
            });
            
            // Calculate total function
            function calculateTotal() {
                var quantity = parseFloat($('#quantity').val()) || 0;
                var unitPrice = parseFloat($('#unitPrice').val()) || 0;
                var total = quantity * unitPrice;
                
                $('#totalPrice').val(total.toFixed(2));
            }
            
            // Initial calculation
            calculateTotal();
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
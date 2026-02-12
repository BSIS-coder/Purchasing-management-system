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
$itemName = $category = $supplierID = $quantity = $unitOfMeasure = $unitPrice = "";
$errors = [];
$success = false;
$poOptions = [];
$itemOptions = [];
$supplierOptions = [];

// Get purchase order options for dropdown
$poQuery = "SELECT POID, POID as OrderNumber, OrderDate FROM PurchaseOrder ORDER BY OrderDate DESC";
$poResult = $conn->query($poQuery);
if ($poResult->num_rows > 0) {
    while($row = $poResult->fetch_assoc()) {
        $poOptions[] = $row;
    }
}

// Get suppliers for dropdown
$supplierQuery = "SELECT SupplierID, SupplierName FROM Supplier ORDER BY SupplierName";
$supplierResult = $conn->query($supplierQuery);
if ($supplierResult->num_rows > 0) {
    while($row = $supplierResult->fetch_assoc()) {
        $supplierOptions[] = $row;
    }
}

// Get items for dropdown
$itemQuery = "SELECT ItemID, ItemName, Category, UnitOfMeasure, SupplierID FROM ItemsList ORDER BY ItemName";
$itemResult = $conn->query($itemQuery);
if ($itemResult->num_rows > 0) {
    while($row = $itemResult->fetch_assoc()) {
        $itemOptions[] = $row;
    }
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate form data
    if (empty($_POST["po_id"])) {
        $errors[] = "Purchase Order is required";
    }
    
    if (empty($_POST["item_id"])) {
        $errors[] = "Item is required";
    }
    
    if (empty($_POST["quantity"]) || !is_numeric($_POST["quantity"]) || $_POST["quantity"] <= 0) {
        $errors[] = "Valid quantity is required";
    }
    
    if (empty($_POST["unit_price"]) || !is_numeric($_POST["unit_price"]) || $_POST["unit_price"] <= 0) {
        $errors[] = "Valid unit price is required";
    }
    
    // If no errors, process the form
    if (empty($errors)) {
        $poID = $_POST["po_id"];
        $itemID = $_POST["item_id"];
        $quantity = $_POST["quantity"];
        $unitPrice = $_POST["unit_price"];
        $totalPrice = $quantity * $unitPrice;
        $status = $_POST["status"];
        
        // Insert new purchase item
        $insertSql = "INSERT INTO PurchaseItems (POID, ItemID, Quantity, UnitPrice, TotalPrice, Status) 
                     VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($insertSql);
        $stmt->bind_param("iiddds", $poID, $itemID, $quantity, $unitPrice, $totalPrice, $status);
        
        if ($stmt->execute()) {
            header("Location: item.php? success=added");
            exit();
        } else {
            $errors[] = "Error: " . $stmt->error;
        }
        
        $stmt->close();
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
    <title>Add Purchase Item</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add Purchase Item</h1>
            </div>
            <div class="col-auto">
                <a href="item.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Purchase item added successfully!
                <a href="item.php" class="btn btn-sm btn-success ms-3">Back to List</a>
                <a href="add_item.php" class="btn btn-sm btn-primary ms-2">Add Another Item</a>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> Please correct the following errors:
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="card shadow">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="po_id" class="form-label">Purchase Order</label>
                            <select class="form-select" id="po_id" name="po_id" required>
                                <option value="">-- Select Purchase Order --</option>
                                <?php foreach ($poOptions as $po): ?>
                                    <option value="<?php echo $po["POID"]; ?>"><?php echo $po["OrderNumber"] . " (" . date('M d, Y', strtotime($po["OrderDate"])) . ")"; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="item_id" class="form-label">Item</label>
                            <select class="form-select" id="item_id" name="item_id" required>
                                <option value="">-- Select Item --</option>
                                <?php foreach ($itemOptions as $item): ?>
                                    <option 
                                        value="<?php echo $item["ItemID"]; ?>"
                                        data-category="<?php echo $item["Category"]; ?>"
                                        data-unit="<?php echo $item["UnitOfMeasure"]; ?>"
                                        data-supplier="<?php echo $item["SupplierID"]; ?>"
                                    >
                                        <?php echo $item["ItemName"] . " (" . $item["Category"] . ")"; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="category" class="form-label">Category</label>
                            <input type="text" class="form-control" id="category" readonly>
                        </div>
                        <div class="col-md-4">
                            <label for="unit_of_measure" class="form-label">Unit of Measure</label>
                            <input type="text" class="form-control" id="unit_of_measure" readonly>
                        </div>
                        <div class="col-md-4">
                            <label for="supplier" class="form-label">Supplier</label>
                            <input type="text" class="form-control" id="supplier" readonly>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" step="1" required>
                        </div>
                        <div class="col-md-4">
                            <label for="unit_price" class="form-label">Unit Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="unit_price" name="unit_price" min="0.01" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="total_price" class="form-label">Total Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="text" class="form-control" id="total_price" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Pending" selected>Pending</option>
                            <option value="Received">Received</option>
                            <option value="Backordered">Backordered</option>
                            <option value="Returned">Returned</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="item.php" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Purchase Item
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle item selection to populate category, unit of measure, and supplier
        document.getElementById('item_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const categoryField = document.getElementById('category');
            const unitField = document.getElementById('unit_of_measure');
            const supplierField = document.getElementById('supplier');
            
            if (this.value) {
                categoryField.value = selectedOption.getAttribute('data-category');
                unitField.value = selectedOption.getAttribute('data-unit');
                
                // Find supplier name
                const supplierId = selectedOption.getAttribute('data-supplier');
                const supplierOptions = <?php echo json_encode($supplierOptions); ?>;
                const supplier = supplierOptions.find(s => s.SupplierID == supplierId);
                supplierField.value = supplier ? supplier.SupplierName : '';
            } else {
                categoryField.value = '';
                unitField.value = '';
                supplierField.value = '';
            }
        });
        
        // Calculate total price when quantity or unit price changes
        const calculateTotal = function() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const totalPrice = quantity * unitPrice;
            
            document.getElementById('total_price').value = '$' + totalPrice.toFixed(2);
        };
        
        document.getElementById('quantity').addEventListener('input', calculateTotal);
        document.getElementById('unit_price').addEventListener('input', calculateTotal);
    </script>
</body>
</html>

<?php $conn->close(); ?>
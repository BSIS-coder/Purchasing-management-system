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
$message = '';
$messageType = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $supplierID = $_POST['supplierID'];
    $itemID = $_POST['itemID'];
    $quantity = $_POST['quantity'];
    $unitPrice = $_POST['unitPrice'];
    $totalPrice = $quantity * $unitPrice;
    $dueDate = $_POST['dueDate'];
    $deliveryTime = $_POST['deliveryTime'];
    $paymentTerms = $_POST['paymentTerms'];
    $notes = $_POST['notes'];
    
    // Get current user ID (assuming user authentication is implemented)
    // For now, we'll use a placeholder
    $createdBy = isset($_SESSION['userID']) ? $_SESSION['userID'] : 1;
    
    // Insert data into the database
    $sql = "INSERT INTO Bidding (SupplierID, ItemID, Quantity, UnitPrice, TotalPrice, 
            RequestDate, DueDate, DeliveryTimeInDays, PaymentTerms, Notes, BidStatus, CreatedBy) 
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, 'Pending', ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiddsiisi", $supplierID, $itemID, $quantity, $unitPrice, $totalPrice, 
                       $dueDate, $deliveryTime, $paymentTerms, $notes, $createdBy);
    
    if ($stmt->execute()) {
        $message = "New bid request created successfully!";
        $messageType = "success";
        
        // Redirect after successful submission
        header("Location: bidding.php");
        exit();
    } else {
        $message = "Error: " . $stmt->error;
        $messageType = "danger";
    }
    
    $stmt->close();
}

// Get suppliers for dropdown
$supplierQuery = "SELECT SupplierID, SupplierName FROM Supplier ORDER BY SupplierName";
$supplierResult = $conn->query($supplierQuery);

// Get items for dropdown
$itemQuery = "SELECT ItemID, ItemName, Description FROM ItemsList ORDER BY ItemName";
$itemResult = $conn->query($itemQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Bid Request</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .required-field::after {
            content: "*";
            color: red;
            margin-left: 4px;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add New Bid Request</h1>
            </div>
            <div class="col-auto">
                <a href="bidding.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Bids
                </a>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="bidForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="supplierID" class="form-label required-field">Supplier</label>
                            <select class="form-select" id="supplierID" name="supplierID" required>
                                <option value="">Select Supplier</option>
                                <?php if ($supplierResult && $supplierResult->num_rows > 0): ?>
                                    <?php while($supplier = $supplierResult->fetch_assoc()): ?>
                                        <option value="<?php echo $supplier['SupplierID']; ?>">
                                            <?php echo htmlspecialchars($supplier['SupplierName']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="itemID" class="form-label required-field">Item</label>
                            <select class="form-select" id="itemID" name="itemID" required>
                                <option value="">Select Item</option>
                                <?php if ($itemResult && $itemResult->num_rows > 0): ?>
                                    <?php while($item = $itemResult->fetch_assoc()): ?>
                                        <option value="<?php echo $item['ItemID']; ?>" 
                                                data-description="<?php echo htmlspecialchars($item['Description']); ?>">
                                            <?php echo htmlspecialchars($item['ItemName']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                            <div id="itemDescription" class="form-text text-muted mt-2"></div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="quantity" class="form-label required-field">Quantity</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="unitPrice" class="form-label required-field">Unit Price ($)</label>
                            <input type="number" class="form-control" id="unitPrice" name="unitPrice" min="0.01" step="0.01" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="totalPrice" class="form-label">Total Price ($)</label>
                            <input type="text" class="form-control" id="totalPrice" name="totalPrice" readonly>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="dueDate" class="form-label required-field">Due Date</label>
                            <input type="date" class="form-control" id="dueDate" name="dueDate" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="deliveryTime" class="form-label required-field">Delivery Time (days)</label>
                            <input type="number" class="form-control" id="deliveryTime" name="deliveryTime" min="1" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="paymentTerms" class="form-label required-field">Payment Terms</label>
                            <select class="form-select" id="paymentTerms" name="paymentTerms" required>
                                <option value="">Select Payment Terms</option>
                                <option value="Net 30">Net 30</option>
                                <option value="Net 45">Net 45</option>
                                <option value="Net 60">Net 60</option>
                                <option value="Immediate">Immediate</option>
                                <option value="50% Advance">50% Advance</option>
                                <option value="Custom">Custom</option>
                            </select>
                            <div id="customPaymentTerms" class="mt-2 d-none">
                                <input type="text" class="form-control" id="customPaymentInput" placeholder="Enter custom payment terms">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-secondary me-2" onclick="window.location.href='bidding.php'">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Bid Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum due date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('dueDate').setAttribute('min', today);
        
        // Show item description when item is selected
        document.getElementById('itemID').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const description = selectedOption.getAttribute('data-description');
            document.getElementById('itemDescription').textContent = description || '';
        });
        
        // Calculate total price automatically
        function calculateTotal() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const unitPrice = parseFloat(document.getElementById('unitPrice').value) || 0;
            const total = quantity * unitPrice;
            document.getElementById('totalPrice').value = total.toFixed(2);
        }
        
        document.getElementById('quantity').addEventListener('input', calculateTotal);
        document.getElementById('unitPrice').addEventListener('input', calculateTotal);
        
        // Handle custom payment terms
        document.getElementById('paymentTerms').addEventListener('change', function() {
            const customDiv = document.getElementById('customPaymentTerms');
            const customInput = document.getElementById('customPaymentInput');
            
            if (this.value === 'Custom') {
                customDiv.classList.remove('d-none');
                customInput.setAttribute('name', 'paymentTerms');
                this.removeAttribute('name');
            } else {
                customDiv.classList.add('d-none');
                customInput.removeAttribute('name');
                this.setAttribute('name', 'paymentTerms');
            }
        });
        
        // Form validation before submit
        document.getElementById('bidForm').addEventListener('submit', function(event) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!isValid) {
                event.preventDefault();
                alert('Please fill in all required fields marked with *');
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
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

// Get suppliers for dropdown
$supplierQuery = "SELECT SupplierID, SupplierName FROM Supplier ORDER BY SupplierName";
$suppliers = $conn->query($supplierQuery);

// Get users for dropdown
$userQuery = "SELECT UserID, Username FROM Users ORDER BY Username";
$users = $conn->query($userQuery);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $supplierID = $_POST['supplierID'];
    $userID = $_POST['userID'];
    $orderDate = $_POST['orderDate'];
    $expectedDeliveryDate = $_POST['expectedDeliveryDate'];
    $status = $_POST['status'];
    $paymentStatus = $_POST['paymentStatus'];
    $totalAmount = $_POST['totalAmount'];
    $notes = $_POST['notes'];
    
    // Validate required fields
    if (empty($supplierID) || empty($userID) || empty($orderDate) || empty($expectedDeliveryDate) || empty($totalAmount)) {
        $errorMsg = "Please fill in all required fields.";
    } else {
        // Insert new purchase order
        $sql = "INSERT INTO PurchaseOrder (SupplierID, UserID, OrderDate, ExpectedDeliveryDate, Status, PaymentStatus, TotalAmount, Notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissssds", $supplierID, $userID, $orderDate, $expectedDeliveryDate, $status, $paymentStatus, $totalAmount, $notes);
        
        if ($stmt->execute()) {
            $newPOID = $conn->insert_id;
            $successMsg = "Purchase Order #" . $newPOID . " created successfully!";
            
            // Process line items if needed
            if (isset($_POST['itemDescription']) && is_array($_POST['itemDescription'])) {
                $itemCount = count($_POST['itemDescription']);
                
                for ($i = 0; $i < $itemCount; $i++) {
                    if (!empty($_POST['itemDescription'][$i]) && !empty($_POST['itemQuantity'][$i]) && !empty($_POST['itemPrice'][$i])) {
                        $description = $_POST['itemDescription'][$i];
                        $quantity = $_POST['itemQuantity'][$i];
                        $price = $_POST['itemPrice'][$i];
                        $itemTotal = $quantity * $price;
                        
                        $lineItemSql = "INSERT INTO PurchaseOrderItems (POID, Description, Quantity, UnitPrice, TotalPrice) 
                                        VALUES (?, ?, ?, ?, ?)";
                        $lineItemStmt = $conn->prepare($lineItemSql);
                        $lineItemStmt->bind_param("isidd", $newPOID, $description, $quantity, $price, $itemTotal);
                        $lineItemStmt->execute();
                    }
                }
            }
            
            // Redirect after successful submission
            header("Location: purchase_order.php?id=" . $newPOID);
            exit();
        } else {
            $errorMsg = "Error: " . $stmt->error;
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
    <title>Add New Purchase Order</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add New Purchase Order</h1>
            </div>
            <div class="col-auto">
                <a href="purchase_order.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Purchase Orders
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

        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="needs-validation" novalidate>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Purchase Order Details</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="supplierID" class="form-label">Supplier <span class="text-danger">*</span></label>
                            <select class="form-select" id="supplierID" name="supplierID" required>
                                <option value="">-- Select Supplier --</option>
                                <?php while($supplier = $suppliers->fetch_assoc()): ?>
                                    <option value="<?php echo $supplier['SupplierID']; ?>"><?php echo htmlspecialchars($supplier['SupplierName']); ?></option>
                                <?php endwhile; ?>
                            </select>
                            <div class="invalid-feedback">Please select a supplier.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="userID" class="form-label">Created By <span class="text-danger">*</span></label>
                            <select class="form-select" id="userID" name="userID" required>
                                <option value="">-- Select User --</option>
                                <?php while($user = $users->fetch_assoc()): ?>
                                    <option value="<?php echo $user['UserID']; ?>"><?php echo htmlspecialchars($user['Username']); ?></option>
                                <?php endwhile; ?>
                            </select>
                            <div class="invalid-feedback">Please select a user.</div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="orderDate" class="form-label">Order Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="orderDate" name="orderDate" value="<?php echo date('Y-m-d'); ?>" required>
                            <div class="invalid-feedback">Please provide an order date.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="expectedDeliveryDate" class="form-label">Expected Delivery Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="expectedDeliveryDate" name="expectedDeliveryDate" required>
                            <div class="invalid-feedback">Please provide an expected delivery date.</div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="Pending" selected>Pending</option>
                                <option value="Approved">Approved</option>
                                <option value="Delivered">Delivered</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="paymentStatus" class="form-label">Payment Status</label>
                            <select class="form-select" id="paymentStatus" name="paymentStatus">
                                <option value="Unpaid" selected>Unpaid</option>
                                <option value="Partial">Partial</option>
                                <option value="Paid">Paid</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="totalAmount" class="form-label">Total Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="0" class="form-control" id="totalAmount" name="totalAmount" required>
                                <div class="invalid-feedback">Please enter a valid amount.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Line Items</h5>
                    <button type="button" class="btn btn-light btn-sm" id="addItemBtn">
                        <i class="fas fa-plus"></i> Add Item
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="lineItemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th width="40%">Description</th>
                                    <th width="15%">Quantity</th>
                                    <th width="20%">Unit Price</th>
                                    <th width="20%">Total</th>
                                    <th width="5%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="item-row">
                                    <td>
                                        <input type="text" class="form-control" name="itemDescription[]" placeholder="Item description">
                                    </td>
                                    <td>
                                        <input type="number" min="1" class="form-control quantity" name="itemQuantity[]" value="1">
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" step="0.01" min="0" class="form-control price" name="itemPrice[]" value="0.00">
                                        </div>
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="text" class="form-control line-total" readonly value="0.00">
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-sm remove-item">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="d-grid gap-2 d-md-flex justify-content-md-end mb-4">
                <button type="reset" class="btn btn-secondary me-md-2">
                    <i class="fas fa-undo"></i> Reset
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Create Purchase Order
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Add new line item
        document.getElementById('addItemBtn').addEventListener('click', function() {
            var table = document.getElementById('lineItemsTable');
            var row = table.rows[1].cloneNode(true);
            
            // Clear values
            row.querySelectorAll('input').forEach(function(input) {
                if (input.type !== 'number') {
                    input.value = '';
                } else if (input.classList.contains('quantity')) {
                    input.value = 1;
                } else if (input.classList.contains('price')) {
                    input.value = '0.00';
                } else {
                    input.value = '0.00';
                }
            });
            
            // Add event listeners to new row
            addRowEventListeners(row);
            
            table.querySelector('tbody').appendChild(row);
        });

        // Remove line item
        document.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('remove-item') || 
                (e.target.parentElement && e.target.parentElement.classList.contains('remove-item'))) {
                var button = e.target.classList.contains('remove-item') ? e.target : e.target.parentElement;
                var row = button.closest('tr');
                
                // Don't remove if it's the only row
                if (document.querySelectorAll('.item-row').length > 1) {
                    row.remove();
                    calculateTotal();
                }
            }
        });

        // Calculate line item totals
        function calculateItemTotal(row) {
            var quantity = parseFloat(row.querySelector('.quantity').value) || 0;
            var price = parseFloat(row.querySelector('.price').value) || 0;
            var total = quantity * price;
            
            row.querySelector('.line-total').value = total.toFixed(2);
            return total;
        }

        // Calculate grand total
        function calculateTotal() {
            var total = 0;
            document.querySelectorAll('.item-row').forEach(function(row) {
                total += calculateItemTotal(row);
            });
            
            document.getElementById('totalAmount').value = total.toFixed(2);
        }

        // Add event listeners to row inputs
        function addRowEventListeners(row) {
            row.querySelector('.quantity').addEventListener('input', function() {
                calculateItemTotal(row);
                calculateTotal();
            });
            
            row.querySelector('.price').addEventListener('input', function() {
                calculateItemTotal(row);
                calculateTotal();
            });
            
            row.querySelector('.remove-item').addEventListener('click', function() {
                if (document.querySelectorAll('.item-row').length > 1) {
                    row.remove();
                    calculateTotal();
                }
            });
        }

        // Add event listeners to existing rows
        document.querySelectorAll('.item-row').forEach(function(row) {
            addRowEventListeners(row);
        });

        // Set minimum expected delivery date to today
        document.addEventListener('DOMContentLoaded', function() {
            var today = new Date().toISOString().split('T')[0];
            document.getElementById('orderDate').setAttribute('min', today);
            document.getElementById('expectedDeliveryDate').setAttribute('min', today);
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
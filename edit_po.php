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
$po_id = "";
$supplier_id = "";
$expected_delivery_date = "";
$notes = "";
$status = "";
$payment_status = "";
$error_message = "";
$success_message = "";

// Get list of suppliers for dropdown
$supplier_query = "SELECT SupplierID, SupplierName FROM Supplier ORDER BY SupplierName";
$suppliers = $conn->query($supplier_query);

// Get current user ID (in a real app, this would come from session)
$current_user_id = 1; // Placeholder - replace with actual session user ID

// Edit existing purchase order
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $po_id = $_GET['id'];
    
    // Fetch existing PO data
    $po_query = "SELECT * FROM PurchaseOrder WHERE POID = ?";
    $stmt = $conn->prepare($po_query);
    $stmt->bind_param("i", $po_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $po_data = $result->fetch_assoc();
        $supplier_id = $po_data['SupplierID'];
        $expected_delivery_date = $po_data['ExpectedDeliveryDate'];
        $notes = $po_data['Notes'];
        $status = $po_data['Status'];
        $payment_status = $po_data['PaymentStatus'];
    } else {
        $error_message = "Purchase order not found!";
    }
    $stmt->close();
    
    // Process form submission for edit
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $supplier_id = $_POST['supplier_id'];
        $expected_delivery_date = $_POST['expected_delivery_date'];
        $notes = $_POST['notes'];
        $status = $_POST['status'];
        $payment_status = $_POST['payment_status'];
        
        // Update the purchase order
        $update_query = "UPDATE PurchaseOrder SET 
        SupplierID = ?, 
        ExpectedDeliveryDate = ?, 
        Notes = ?, 
        Status = ?, 
        PaymentStatus = ?
        WHERE POID = ?";
        
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("issssi", $supplier_id, $expected_delivery_date, $notes, $status, $payment_status, $po_id);
        
        if ($stmt->execute()) {
            $success_message = "Purchase order updated successfully!";
        } else {
            $error_message = "Error updating purchase order: " . $conn->error;
        }
        $stmt->close();
    }
}

// Add new purchase order
if (isset($_GET['action']) && $_GET['action'] == 'add') {
    // Process form submission for add
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $supplier_id = $_POST['supplier_id'];
        $expected_delivery_date = $_POST['expected_delivery_date'];
        $notes = $_POST['notes'];
        $status = $_POST['status'];
        $payment_status = $_POST['payment_status'];
        
        // Set default total amount to 0, will be updated when line items are added
        $total_amount = 0;
        
        // Insert the purchase order
        $insert_query = "INSERT INTO PurchaseOrder 
                        (SupplierID, UserID, OrderDate, ExpectedDeliveryDate, 
                        TotalAmount, Status, PaymentStatus, Notes, CreatedAt) 
                        VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("iisdssss", $supplier_id, $current_user_id, $expected_delivery_date, 
                         $total_amount, $status, $payment_status, $notes);
        
        if ($stmt->execute()) {
            $new_po_id = $conn->insert_id;
            $success_message = "Purchase order created successfully!";
            // Redirect to add line items
            header("Location: purchase_order.php?id=" . $new_po_id);
            exit();
        } else {
            $error_message = "Error creating purchase order: " . $conn->error;
        }
        $stmt->close();
    }
}

// Function to format status badges
function getStatusBadgeClass($status) {
    switch(strtolower($status)) {
        case 'pending': return 'badge-pending';
        case 'approved': return 'badge-approved';
        case 'delivered': return 'badge-delivered';
        case 'completed': return 'badge-completed';
        case 'cancelled': return 'badge-cancelled';
        default: return 'badge-secondary';
    }
}

// Function to format payment status classes
function getPaymentStatusClass($status) {
    switch(strtolower($status)) {
        case 'unpaid': return 'payment-unpaid';
        case 'partial': return 'payment-partial';
        case 'paid': return 'payment-paid';
        default: return '';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($_GET['id']) ? 'Edit Purchase Order' : 'New Purchase Order'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .badge-pending { background-color: #f0ad4e; }
        .badge-approved { background-color: #5bc0de; }
        .badge-delivered { background-color: #5cb85c; }
        .badge-completed { background-color: #0275d8; }
        .badge-cancelled { background-color: #d9534f; }
        
        .payment-unpaid { color: #d9534f; }
        .payment-partial { color: #f0ad4e; }
        .payment-paid { color: #5cb85c; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1><?php echo isset($_GET['id']) ? 'Edit Purchase Order #' . $po_id : 'New Purchase Order'; ?></h1>
            </div>
            <div class="col-auto">
                <a href="purchase_order.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-file-invoice"></i> Purchase Order Details
            </div>
            <div class="card-body">
                <form method="post" action="">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="supplier_id" class="form-label">Supplier</label>
                            <select name="supplier_id" id="supplier_id" class="form-select" required>
                                <option value="">-- Select Supplier --</option>
                                <?php while($supplier = $suppliers->fetch_assoc()): ?>
                                    <option value="<?php echo $supplier['SupplierID']; ?>" 
                                            <?php if($supplier_id == $supplier['SupplierID']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($supplier['SupplierName']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="expected_delivery_date" class="form-label">Expected Delivery Date</label>
                            <input type="date" class="form-control" id="expected_delivery_date" 
                                   name="expected_delivery_date" value="<?php echo $expected_delivery_date; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="Pending" <?php if($status == 'Pending') echo 'selected'; ?>>Pending</option>
                                <option value="Approved" <?php if($status == 'Approved') echo 'selected'; ?>>Approved</option>
                                <option value="Delivered" <?php if($status == 'Delivered') echo 'selected'; ?>>Delivered</option>
                                <option value="Completed" <?php if($status == 'Completed') echo 'selected'; ?>>Completed</option>
                                <option value="Cancelled" <?php if($status == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="payment_status" class="form-label">Payment Status</label>
                            <select name="payment_status" id="payment_status" class="form-select" required>
                                <option value="Unpaid" <?php if($payment_status == 'Unpaid') echo 'selected'; ?>>Unpaid</option>
                                <option value="Partial" <?php if($payment_status == 'Partial') echo 'selected'; ?>>Partial</option>
                                <option value="Paid" <?php if($payment_status == 'Paid') echo 'selected'; ?>>Paid</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($notes); ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo isset($_GET['id']) ? 'Update Purchase Order' : 'Create Purchase Order'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
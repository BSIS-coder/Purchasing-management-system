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
$action = isset($_GET['action']) ? $_GET['action'] : '';
$error = '';
$success = '';
$purchaseOrders = [];
$users = [];

// Get all open purchase orders
$poQuery = "SELECT po.POID, po.OrderDate, s.SupplierName, po.TotalAmount 
            FROM PurchaseOrder po
            JOIN Supplier s ON po.SupplierID = s.SupplierID
            WHERE po.Status = 'Approved' OR po.Status = 'Partial'
            ORDER BY po.OrderDate DESC";
$poResult = $conn->query($poQuery);

if ($poResult) {
    while ($row = $poResult->fetch_assoc()) {
        $purchaseOrders[] = $row;
    }
}

// Get all users
$userQuery = "SELECT UserID, Username FROM Users ORDER BY Username";
$userResult = $conn->query($userQuery);

if ($userResult) {
    while ($row = $userResult->fetch_assoc()) {
        $users[] = $row;
    }
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $poid = isset($_POST['poid']) ? intval($_POST['poid']) : 0;
    $receivedBy = isset($_POST['receivedBy']) ? intval($_POST['receivedBy']) : 0;
    $receivedDate = isset($_POST['receivedDate']) ? $_POST['receivedDate'] : date('Y-m-d H:i:s');
    $invoiceNumber = isset($_POST['invoiceNumber']) ? $_POST['invoiceNumber'] : '';
    $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
    
    // Validate required fields
    if ($poid <= 0) {
        $error = "Please select a purchase order.";
    } elseif ($receivedBy <= 0) {
        $error = "Please select a user who received the order.";
    } else {
        // Insert new receiving record
        $stmt = $conn->prepare("INSERT INTO Receiving (POID, ReceivedBy, ReceivedDate, InvoiceNumber, Notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $poid, $receivedBy, $receivedDate, $invoiceNumber, $notes);
        
        if ($stmt->execute()) {
            $receivingId = $conn->insert_id;
            $success = "Receiving record created successfully!";
            
            // Redirect to receive items page
            header("Location: receiving.php?id=" . $receivingId);
            exit;
        } else {
            $error = "Error creating receiving record: " . $stmt->error;
        }
        
        $stmt->close();
    }
}

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Function to format datetime
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

// Function to format date for input fields
function formatDateForInput($datetime) {
    return date('Y-m-d\TH:i', strtotime($datetime));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Receiving Record</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add Receiving Record</h1>
            </div>
            <div class="col-auto">
                <a href="receiving.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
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
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="poid" class="form-label">Purchase Order</label>
                            <select name="poid" id="poid" class="form-select" required>
                                <option value="">-- Select Purchase Order --</option>
                                <?php foreach ($purchaseOrders as $po): ?>
                                    <option value="<?php echo $po['POID']; ?>">
                                        PO #<?php echo $po['POID']; ?> - 
                                        <?php echo htmlspecialchars($po['SupplierName']); ?> - 
                                        <?php echo formatDateTime($po['OrderDate']); ?> - 
                                        <?php echo formatCurrency($po['TotalAmount']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="receivedBy" class="form-label">Received By</label>
                            <select name="receivedBy" id="receivedBy" class="form-select" required>
                                <option value="">-- Select User --</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['UserID']; ?>">
                                        <?php echo htmlspecialchars($user['Username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="receivedDate" class="form-label">Received Date</label>
                            <input type="datetime-local" name="receivedDate" id="receivedDate" class="form-control" 
                                   value="<?php echo formatDateForInput(date('Y-m-d H:i:s')); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="invoiceNumber" class="form-label">Invoice Number</label>
                            <input type="text" name="invoiceNumber" id="invoiceNumber" class="form-control" placeholder="Enter supplier invoice number">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Enter any notes about this receiving record"></textarea>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="reset" class="btn btn-light">
                            <i class="fas fa-times"></i> Clear
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save & Continue to Receive Items
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($purchaseOrders)): ?>
            <div class="alert alert-warning mt-4">
                <i class="fas fa-exclamation-triangle"></i> No open purchase orders available for receiving. Please create and approve a purchase order first.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
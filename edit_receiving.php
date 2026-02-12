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
$receiving_id = 0;
$po_id = 0;
$invoice_number = "";
$received_date = date("Y-m-d H:i:s");
$received_by = 0;
$notes = "";
$action = "";
$errors = [];
$success_message = "";

// Get action type and ID if available
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    if ($action == "edit" && isset($_GET['id'])) {
        $receiving_id = intval($_GET['id']);
    }
}

// Load receiving data if in edit mode
if ($action == "edit" && $receiving_id > 0) {
    $sql = "SELECT * FROM Receiving WHERE ReceivingID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $receiving_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $po_id = $row['POID'];
        $invoice_number = $row['InvoiceNumber'];
        $received_date = $row['ReceivedDate'];
        $received_by = $row['ReceivedBy'];
        $notes = $row['Notes'];
    } else {
        // Redirect if receiving ID not found
        header("Location: receiving.php");
        exit();
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $po_id = isset($_POST['po_id']) ? intval($_POST['po_id']) : 0;
    $invoice_number = isset($_POST['invoice_number']) ? trim($_POST['invoice_number']) : "";
    $received_date = isset($_POST['received_date']) ? trim($_POST['received_date']) : date("Y-m-d H:i:s");
    $received_by = isset($_POST['received_by']) ? intval($_POST['received_by']) : 0;
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : "";
    
    // Validate PO ID
    if ($po_id <= 0) {
        $errors[] = "Please select a valid Purchase Order.";
    }
    
    // Validate invoice number
    if (empty($invoice_number)) {
        $errors[] = "Invoice Number is required.";
    }
    
    // Validate received by
    if ($received_by <= 0) {
        $errors[] = "Please select a valid user who received this shipment.";
    }
    
    // If no errors, update database
    if (empty($errors)) {
        if ($action == "edit" && $receiving_id > 0) {
            // Update existing record
            $sql = "UPDATE Receiving SET 
                    POID = ?, 
                    InvoiceNumber = ?, 
                    ReceivedDate = ?, 
                    ReceivedBy = ?, 
                    Notes = ? 
                    WHERE ReceivingID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issisi", $po_id, $invoice_number, $received_date, $received_by, $notes, $receiving_id);
            
            if ($stmt->execute()) {
                $success_message = "Receiving record updated successfully!";
            } else {
                $errors[] = "Error updating record: " . $conn->error;
            }
        } else {
            // Insert new record
            $sql = "INSERT INTO Receiving (POID, InvoiceNumber, ReceivedDate, ReceivedBy, Notes) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issis", $po_id, $invoice_number, $received_date, $received_by, $notes);
            
            if ($stmt->execute()) {
                $receiving_id = $conn->insert_id;
                $success_message = "New receiving record created successfully!";
                
                // Redirect to receive items page
                header("Location: receive_items.php?id=" . $receiving_id);
                exit();
            } else {
                $errors[] = "Error creating record: " . $conn->error;
            }
        }
        $stmt->close();
    }
}

// Get list of purchase orders for dropdown
$sql_po = "SELECT po.POID, po.POID as OrderNumber, s.SupplierName, po.OrderDate
           FROM PurchaseOrder po
           JOIN Supplier s ON po.SupplierID = s.SupplierID
           WHERE po.Status IN ('Approved', 'Partial')
           ORDER BY po.OrderDate DESC";
$result_po = $conn->query($sql_po);

// Get list of users for dropdown
$sql_users = "SELECT UserID, Username FROM Users ORDER BY Username";
$result_users = $conn->query($sql_users);

// Function to format datetime
function formatDateTime($datetime) {
    return date('Y-m-d\TH:i', strtotime($datetime));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($action == "edit") ? "Edit Receiving Record" : "Create Receiving Record"; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1><?php echo ($action == "edit") ? "Edit Receiving Record #" . $receiving_id : "Create New Receiving Record"; ?></h1>
            </div>
            <div class="col-auto">
                <a href="receiving.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong><i class="fas fa-exclamation-circle"></i> Please correct the following errors:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?action=" . $action . ($receiving_id > 0 ? "&id=" . $receiving_id : "")); ?>">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="po_id" class="form-label">Purchase Order <span class="text-danger">*</span></label>
                            <select class="form-select" id="po_id" name="po_id" required <?php echo ($action == "edit") ? "disabled" : ""; ?>>
                                <option value="">-- Select Purchase Order --</option>
                                <?php while ($row_po = $result_po->fetch_assoc()): ?>
                                    <option value="<?php echo $row_po['POID']; ?>" <?php echo ($po_id == $row_po['POID']) ? "selected" : ""; ?>>
                                        PO #<?php echo $row_po['OrderNumber']; ?> - <?php echo htmlspecialchars($row_po['SupplierName']); ?> (<?php echo date('M d, Y', strtotime($row_po['OrderDate'])); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <?php if ($action == "edit"): ?>
                                <input type="hidden" name="po_id" value="<?php echo $po_id; ?>">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="invoice_number" class="form-label">Invoice Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="invoice_number" name="invoice_number" value="<?php echo htmlspecialchars($invoice_number); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="received_date" class="form-label">Date Received <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="received_date" name="received_date" value="<?php echo formatDateTime($received_date); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="received_by" class="form-label">Received By <span class="text-danger">*</span></label>
                            <select class="form-select" id="received_by" name="received_by" required>
                                <option value="">-- Select User --</option>
                                <?php while ($row_user = $result_users->fetch_assoc()): ?>
                                    <option value="<?php echo $row_user['UserID']; ?>" <?php echo ($received_by == $row_user['UserID']) ? "selected" : ""; ?>>
                                        <?php echo htmlspecialchars($row_user['Username']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($notes); ?></textarea>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo ($action == "edit") ? "Update Record" : "Create Record"; ?>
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
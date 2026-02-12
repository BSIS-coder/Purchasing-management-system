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
$id = 0;
$action = "";
$error = "";
$success = "";
$receivingInfo = null;

// Get action and ID from URL parameters
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);
    
    // Get receiving info for confirmation
    $stmt = $conn->prepare("SELECT r.ReceivingID, r.POID, po.POID as OrderNumber, s.SupplierName, 
                            DATE_FORMAT(r.ReceivedDate, '%M %d, %Y') as FormattedDate,
                            (SELECT COUNT(*) FROM PurchaseItems WHERE POID = r.POID AND Status = 'Received') as ReceivedItems
                            FROM Receiving r
                            JOIN PurchaseOrder po ON r.POID = po.POID
                            JOIN Supplier s ON po.SupplierID = s.SupplierID
                            WHERE r.ReceivingID = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $receivingInfo = $result->fetch_assoc();
    } else {
        $error = "Receiving record not found.";
    }
    $stmt->close();
}

// Process deletion if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_confirmed'])) {
    $id = intval($_POST['receiving_id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Get the POID associated with this receiving record
        $stmt = $conn->prepare("SELECT POID FROM Receiving WHERE ReceivingID = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $poID = $row['POID'];
            
            // Update the status of related items back to 'Pending'
            $updateItemsStmt = $conn->prepare("UPDATE PurchaseItems SET Status = 'Pending' WHERE POID = ? AND Status = 'Received'");
            $updateItemsStmt->bind_param("i", $poID);
            $updateItemsStmt->execute();
            $updateItemsStmt->close();
            
            // Delete the receiving record
            $deleteStmt = $conn->prepare("DELETE FROM Receiving WHERE ReceivingID = ?");
            $deleteStmt->bind_param("i", $id);
            $deleteStmt->execute();
            
            if ($deleteStmt->affected_rows > 0) {
                $success = "Receiving record #" . $id . " has been successfully deleted.";
            } else {
                throw new Exception("Failed to delete the receiving record.");
            }
            
            $deleteStmt->close();
        } else {
            throw new Exception("Receiving record not found.");
        }
        
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Receiving Record</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Delete Receiving Record</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="receiving.php">Receiving Records</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Delete Record</li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <div class="mt-3">
                    <a href="receiving.php" class="btn btn-primary">Back to Receiving Records</a>
                </div>
            </div>
        <?php elseif (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <div class="mt-3">
                    <a href="receiving.php" class="btn btn-primary">Back to Receiving Records</a>
                </div>
            </div>
        <?php elseif ($action == 'delete' && $receivingInfo): ?>
            <div class="card border-danger">
                <div class="card-header bg-danger text-white">
                    <i class="fas fa-exclamation-triangle"></i> Delete Confirmation
                </div>
                <div class="card-body">
                    <h5 class="card-title">Are you sure you want to delete this receiving record?</h5>
                    <p class="card-text">This action cannot be undone. The following receiving record will be permanently deleted:</p>
                    
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered">
                            <tr>
                                <th style="width: 30%">Receiving ID:</th>
                                <td><?php echo $receivingInfo['ReceivingID']; ?></td>
                            </tr>
                            <tr>
                                <th>Purchase Order:</th>
                                <td>PO #<?php echo $receivingInfo['OrderNumber']; ?></td>
                            </tr>
                            <tr>
                                <th>Supplier:</th>
                                <td><?php echo htmlspecialchars($receivingInfo['SupplierName']); ?></td>
                            </tr>
                            <tr>
                                <th>Date Received:</th>
                                <td><?php echo $receivingInfo['FormattedDate']; ?></td>
                            </tr>
                            <tr>
                                <th>Received Items:</th>
                                <td><?php echo $receivingInfo['ReceivedItems']; ?> item(s)</td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i> <strong>Note:</strong> Deleting this receiving record will:
                        <ul>
                            <li>Remove all receiving information for this record</li>
                            <li>Change the status of all received items back to 'Pending'</li>
                            <li>Affect inventory levels if integrated with an inventory management system</li>
                        </ul>
                    </div>
                    
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <input type="hidden" name="receiving_id" value="<?php echo $id; ?>">
                        <div class="d-flex justify-content-end">
                            <a href="receiving.php" class="btn btn-secondary me-2">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" name="delete_confirmed" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Delete Receiving Record
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle"></i> Invalid request. Please select a receiving record to delete.
                <div class="mt-3">
                    <a href="receiving.php" class="btn btn-primary">Back to Receiving Records</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
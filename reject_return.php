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
$returnID = 0;
$rejectionReason = "";
$error = "";
$success = "";

// Check if we have a return ID to reject
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $returnID = $_GET['id'];
    
    // Check if the return exists and is in "Pending" status
    $checkSql = "SELECT ReturnID, Status FROM ReturnList WHERE ReturnID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $returnID);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows == 0) {
        $error = "Return with ID $returnID not found.";
    } else {
        $row = $result->fetch_assoc();
        if ($row['Status'] != "Pending") {
            $error = "Only pending returns can be rejected.";
        }
    }
    $checkStmt->close();
} else {
    $error = "Invalid Return ID.";
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reject'])) {
    $returnID = $_POST['returnID'];
    $rejectionReason = trim($_POST['rejectionReason']);
    
    // Validate input
    if (empty($rejectionReason)) {
        $error = "Rejection reason is required.";
    } else {
        // Check if ReturnList table has Notes column to store rejection reason
        $tableInfoSql = "SHOW COLUMNS FROM ReturnList LIKE 'Notes'";
        $tableInfoResult = $conn->query($tableInfoSql);
        $hasNotesColumn = $tableInfoResult->num_rows > 0;
        
        // Update the return status to "Rejected" and store rejection reason
        // based on table structure
        if ($hasNotesColumn) {
            // If Notes column exists, store rejection reason there
            $updateSql = "UPDATE ReturnList SET 
                         Status = 'Rejected', 
                         Notes = CONCAT(IFNULL(Notes,''), 'Rejection reason: ', ?)
                         WHERE ReturnID = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("si", $rejectionReason, $returnID);
        } else {
            // If no Notes column, just update the status
            $updateSql = "UPDATE ReturnList SET Status = 'Rejected' WHERE ReturnID = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("i", $returnID);
        }
        
        if ($updateStmt->execute()) {
            $success = "Return #$returnID has been rejected successfully.";
            
            // Check if ActivityLog table exists before trying to log
            $checkLogTableSql = "SHOW TABLES LIKE 'ActivityLog'";
            $logTableExists = $conn->query($checkLogTableSql)->num_rows > 0;
            
            if ($logTableExists) {
                // Get current user ID - using 1 as default if not available
                $userID = isset($_SESSION['userID']) ? $_SESSION['userID'] : 1;
                
                // Log the rejection action
                $logSql = "INSERT INTO ActivityLog (UserID, ActionType, RelatedID, Description, ActionDate) 
                          VALUES (?, 'Return Rejected', ?, ?, NOW())";
                $logDesc = "Return #$returnID was rejected. Reason: $rejectionReason";
                $logStmt = $conn->prepare($logSql);
                $logStmt->bind_param("iis", $userID, $returnID, $logDesc);
                $logStmt->execute();
                $logStmt->close();
            }
        } else {
            $error = "Error rejecting return: " . $conn->error;
        }
        $updateStmt->close();
    }
}

// Get return details for display
$returnDetails = null;
if ($returnID > 0 && empty($success)) {
    $detailSql = "SELECT r.*, pi.POID, pi.UnitPrice, pi.Quantity as OriginalQuantity, 
                    il.ItemName, il.UnitOfMeasure, 
                    po.OrderDate, s.SupplierName, 
                    u.Username as ReturnedByUser
                FROM ReturnList r
                JOIN PurchaseItems pi ON r.PurchaseItemID = pi.PurchaseItemID
                JOIN ItemsList il ON pi.ItemID = il.ItemID
                JOIN PurchaseOrder po ON pi.POID = po.POID
                JOIN Supplier s ON po.SupplierID = s.SupplierID
                JOIN Users u ON r.ReturnedBy = u.UserID
                WHERE r.ReturnID = ?";
    $detailStmt = $conn->prepare($detailSql);
    $detailStmt->bind_param("i", $returnID);
    $detailStmt->execute();
    $returnDetails = $detailStmt->get_result()->fetch_assoc();
    $detailStmt->close();
}

// Function to format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Function to format datetime
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reject Return</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Reject Return</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="returns.php">Returns</a></li>
                        <li class="breadcrumb-item active">Reject Return</li>
                    </ol>
                </nav>
            </div>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <br>
                <a href="return.php" class="btn btn-sm btn-outline-danger mt-2">Back to Returns</a>
            </div>
        <?php elseif (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <br>
                <a href="return.php" class="btn btn-sm btn-outline-success mt-2">Back to Returns</a>
            </div>
        <?php else: ?>
            <div class="card mb-4">
                <div class="card-header bg-danger text-white">
                    <i class="fas fa-times-circle"></i> Reject Return #<?php echo $returnID; ?>
                </div>
                <div class="card-body">
                    <?php if ($returnDetails): ?>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5>Return Details</h5>
                                <table class="table table-bordered table-sm">
                                    <tr>
                                        <th scope="row" width="35%">Return ID</th>
                                        <td><?php echo $returnDetails['ReturnID']; ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">PO Number</th>
                                        <td><?php echo $returnDetails['POID']; ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Item</th>
                                        <td><?php echo htmlspecialchars($returnDetails['ItemName']); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Quantity Returned</th>
                                        <td><?php echo $returnDetails['QuantityReturned'] . ' ' . htmlspecialchars($returnDetails['UnitOfMeasure']); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Return Value</th>
                                        <td><?php echo formatCurrency($returnDetails['QuantityReturned'] * $returnDetails['UnitPrice']); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h5>Additional Information</h5>
                                <table class="table table-bordered table-sm">
                                    <tr>
                                        <th scope="row" width="35%">Supplier</th>
                                        <td><?php echo htmlspecialchars($returnDetails['SupplierName']); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Return Date</th>
                                        <td><?php echo formatDateTime($returnDetails['ReturnDate']); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Returned By</th>
                                        <td><?php echo htmlspecialchars($returnDetails['ReturnedByUser']); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Reason For Return</th>
                                        <td><?php echo htmlspecialchars($returnDetails['ReasonForReturn']); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $returnID); ?>">
                            <input type="hidden" name="returnID" value="<?php echo $returnID; ?>">
                            
                            <div class="mb-3">
                                <label for="rejectionReason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="rejectionReason" name="rejectionReason" rows="4" required><?php echo htmlspecialchars($rejectionReason); ?></textarea>
                                <div class="form-text">Please provide a detailed explanation for rejecting this return request.</div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> Warning: Rejecting this return will notify the requester and cannot be undone.
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="return.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Cancel
                                </a>
                                <button type="submit" name="reject" class="btn btn-danger">
                                    <i class="fas fa-times-circle"></i> Confirm Rejection
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            Return details could not be loaded.
                            <br>
                            <a href="return.php" class="btn btn-sm btn-outline-danger mt-2">Back to Returns</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
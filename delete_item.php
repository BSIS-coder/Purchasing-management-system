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
$message = "";
$messageType = "";
$itemID = 0;

// Check if an ID is provided in the URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $itemID = intval($_GET['id']);
    
    // If confirmed deletion
    if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] == 'yes') {
        // First, get the item details for the confirmation message
        $getItemSql = "SELECT pi.*, il.ItemName, po.POID 
                       FROM PurchaseItems pi
                       JOIN ItemsList il ON pi.ItemID = il.ItemID
                       JOIN PurchaseOrder po ON pi.POID = po.POID
                       WHERE pi.PurchaseItemID = $itemID";
        $itemResult = $conn->query($getItemSql);
        
        if ($itemResult && $itemResult->num_rows > 0) {
            $itemData = $itemResult->fetch_assoc();
            
            // Begin transaction
            $conn->begin_transaction();
            
            try {
                // First, check if there are any related records in the returnlist table
                $checkReturnSql = "SELECT COUNT(*) as count FROM returnlist WHERE PurchaseItemID = $itemID";
                $returnResult = $conn->query($checkReturnSql);
                $returnData = $returnResult->fetch_assoc();
                
                if ($returnData['count'] > 0) {
                    // Option 1: Delete the related return records first
                    if (isset($_POST['delete_returns']) && $_POST['delete_returns'] == 'yes') {
                        $deleteReturnSql = "DELETE FROM returnlist WHERE PurchaseItemID = $itemID";
                        if (!$conn->query($deleteReturnSql)) {
                            throw new Exception("Error deleting related return records: " . $conn->error);
                        }
                    } else {
                        throw new Exception("Cannot delete this purchase item because it has related return records. Please delete those records first or check 'Delete related returns' option.");
                    }
                }
                
                // Now delete the purchase item
                $deleteSql = "DELETE FROM PurchaseItems WHERE PurchaseItemID = $itemID";
                if (!$conn->query($deleteSql)) {
                    throw new Exception("Error deleting purchase item: " . $conn->error);
                }
                
                // Commit transaction
                $conn->commit();
                
                $message = "Purchase item #" . $itemID . " (" . htmlspecialchars($itemData['ItemName']) . ") has been deleted successfully.";
                $messageType = "success";
                // Redirect after 2 seconds
                header("refresh:2;url=item.php");
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                
                $message = $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = "Item not found.";
            $messageType = "danger";
        }
    } else {
        // Fetch item details for confirmation
        $sql = "SELECT pi.*, il.ItemName, po.POID 
                FROM PurchaseItems pi
                JOIN ItemsList il ON pi.ItemID = il.ItemID
                JOIN PurchaseOrder po ON pi.POID = po.POID
                WHERE pi.PurchaseItemID = $itemID";
        $result = $conn->query($sql);
        
        // Check for related return records
        $returnSql = "SELECT COUNT(*) as count FROM returnlist WHERE PurchaseItemID = $itemID";
        $returnResult = $conn->query($returnSql);
        $hasReturns = false;
        $returnCount = 0;
        
        if ($returnResult) {
            $returnData = $returnResult->fetch_assoc();
            $returnCount = $returnData['count'];
            $hasReturns = ($returnCount > 0);
        }
        
        if ($result->num_rows == 0) {
            $message = "Item not found.";
            $messageType = "danger";
        }
    }
} else {
    $message = "Invalid item ID provided.";
    $messageType = "danger";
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
    <title>Delete Purchase Item</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Delete Purchase Item</h1>
            </div>
            <div class="col-auto">
                <a href="item.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?>" role="alert">
                <?php echo $message; ?>
            </div>
            <?php if ($messageType == "success"): ?>
                <p>Redirecting to item list...</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (empty($message) || $messageType != "success"): ?>
            <?php if (isset($result) && $result->num_rows > 0): 
                $item = $result->fetch_assoc(); ?>
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Confirm Deletion</h5>
                    </div>
                    <div class="card-body">
                        <p class="lead">Are you sure you want to delete the following purchase item?</p>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th style="width: 150px;">Item ID:</th>
                                    <td><?php echo $item["PurchaseItemID"]; ?></td>
                                </tr>
                                <tr>
                                    <th>Purchase Order:</th>
                                    <td>PO #<?php echo $item["POID"]; ?></td>
                                </tr>
                                <tr>
                                    <th>Item Name:</th>
                                    <td><?php echo htmlspecialchars($item["ItemName"]); ?></td>
                                </tr>
                                <tr>
                                    <th>Quantity:</th>
                                    <td><?php echo $item["Quantity"]; ?></td>
                                </tr>
                                <tr>
                                    <th>Unit Price:</th>
                                    <td><?php echo formatCurrency($item["UnitPrice"]); ?></td>
                                </tr>
                                <tr>
                                    <th>Total Price:</th>
                                    <td><?php echo formatCurrency($item["TotalPrice"]); ?></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td><?php echo $item["Status"]; ?></td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Warning:</strong> This action cannot be undone. Deleting this item will permanently remove it from the database.
                        </div>
                        
                        <form method="post" action="delete_item.php?id=<?php echo $itemID; ?>">
                            <?php if ($hasReturns): ?>
                            <div class="alert alert-info">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="delete_returns" value="yes" id="deleteReturns">
                                    <label class="form-check-label" for="deleteReturns">
                                        <strong>This item has <?php echo $returnCount; ?> related return record(s).</strong> Check this box to delete these related records as well.
                                    </label>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-end gap-2">
                                <a href="item.php" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i> Cancel
                                </a>
                                <button type="submit" name="confirm_delete" value="yes" class="btn btn-danger">
                                    <i class="fas fa-trash me-1"></i> Delete Permanently
                                </button>
                            </div>
                            <input type="hidden" name="item_id" value="<?php echo $itemID; ?>">
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
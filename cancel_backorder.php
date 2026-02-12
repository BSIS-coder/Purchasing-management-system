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
$backorderID = 0;
$message = "";
$messageType = "";

// Check if user is trying to cancel a backorder
if ($_GET['action'] == 'cancel' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $backorderID = intval($_GET['id']);
    
    // First check if the backorder exists and is in "Pending" status
    $checkSql = "SELECT BackOrderID, Status, QuantityBackOrdered, PurchaseItemID FROM BackOrder WHERE BackOrderID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $backorderID);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        if ($row['Status'] == "Pending") {
            try {
                // Update backorder status to "Cancelled"
                $updateSql = "UPDATE BackOrder SET Status = 'Cancelled' WHERE BackOrderID = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("i", $backorderID);
                
                if ($updateStmt->execute()) {
                    $message = "Backorder #" . $backorderID . " has been successfully cancelled.";
                    $messageType = "success";
                } else {
                    $message = "Error cancelling backorder: " . $conn->error;
                    $messageType = "danger";
                }
                
                $updateStmt->close();
            } catch (Exception $e) {
                $message = "Error cancelling backorder: " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = "Cannot cancel backorder. Only pending backorders can be cancelled.";
            $messageType = "warning";
        }
    } else {
        $message = "Backorder not found.";
        $messageType = "danger";
    }
    
    $checkStmt->close();
} else {
    // If no valid action is specified, redirect to the main page
    header("Location: backorder.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Backorder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Cancel Backorder</h1>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>" role="alert">
                <?php if ($messageType == "success"): ?>
                    <i class="fas fa-check-circle me-2"></i>
                <?php elseif ($messageType == "danger"): ?>
                    <i class="fas fa-exclamation-circle me-2"></i>
                <?php else: ?>
                    <i class="fas fa-info-circle me-2"></i>
                <?php endif; ?>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <div class="text-center mb-4">
                    <?php if ($messageType == "success"): ?>
                        <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                        <h3 class="mt-3">Backorder Cancelled</h3>
                    <?php elseif ($messageType == "danger"): ?>
                        <i class="fas fa-times-circle text-danger" style="font-size: 64px;"></i>
                        <h3 class="mt-3">Operation Failed</h3>
                    <?php else: ?>
                        <i class="fas fa-exclamation-triangle text-warning" style="font-size: 64px;"></i>
                        <h3 class="mt-3">Warning</h3>
                    <?php endif; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="backorder.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>Return to Backorders
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
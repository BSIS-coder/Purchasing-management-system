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
$bidID = null;
$message = "";
$messageType = "";

// Check if user is requesting to accept a bid
if (isset($_GET['action']) && $_GET['action'] == 'accept' && isset($_GET['id'])) {
    $bidID = intval($_GET['id']);
    
    // First get the current bid information
    $getBidSql = "SELECT b.*, i.ItemName, s.SupplierName 
                 FROM Bidding b
                 JOIN ItemsList i ON b.ItemID = i.ItemID
                 JOIN Supplier s ON b.SupplierID = s.SupplierID
                 WHERE b.BidID = ?";
    
    $stmt = $conn->prepare($getBidSql);
    $stmt->bind_param("i", $bidID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $bidInfo = $result->fetch_assoc();
        
        // Check if bid is already processed
        if ($bidInfo['BidStatus'] != 'Pending') {
            $message = "This bid has already been " . strtolower($bidInfo['BidStatus']) . "!";
            $messageType = "warning";
        } else {
            // Update the bid status to Accepted
            $updateSql = "UPDATE Bidding SET BidStatus = 'Accepted', 
                         ProcessedDate = NOW(), 
                         LastUpdatedBy = 1 
                         WHERE BidID = ?";
            
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("i", $bidID);
            
            if ($updateStmt->execute()) {
                // Create purchase order entry if needed
                $createPOSql = "INSERT INTO PurchaseOrders 
                              (BidID, PODate, ExpectedDeliveryDate, POStatus, CreatedDate, CreatedBy) 
                              VALUES (?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 'Created', NOW(), 1)";
                
                $poStmt = $conn->prepare($createPOSql);
                $poStmt->bind_param("ii", $bidID, $bidInfo['DeliveryTimeInDays']);
                $poStmt->execute();
                
                $message = "Bid #{$bidID} for {$bidInfo['ItemName']} from {$bidInfo['SupplierName']} has been accepted successfully!";
                $messageType = "success";
                
                // Optional: Log the acceptance
                $logSql = "INSERT INTO ActivityLog (ActivityType, RelatedID, Description, UserID, ActivityDate) 
                          VALUES ('Bid_Accept', ?, ?, 1, NOW())";
                $logStmt = $conn->prepare($logSql);
                $logDescription = "Accepted bid #{$bidID} for {$bidInfo['ItemName']} from {$bidInfo['SupplierName']}";
                $logStmt->bind_param("is", $bidID, $logDescription);
                $logStmt->execute();
            } else {
                $message = "Error accepting bid: " . $conn->error;
                $messageType = "danger";
            }
        }
    } else {
        $message = "Bid not found!";
        $messageType = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accept Bid</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Accept Bid</h1>
            </div>
            <div class="col-auto">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="bidding.php" class="btn btn-primary">
                    <i class="fas fa-list"></i> All Bids
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php if ($messageType == "success"): ?>
                    <i class="fas fa-check-circle me-2"></i>
                <?php elseif ($messageType == "warning"): ?>
                    <i class="fas fa-exclamation-triangle me-2"></i>
                <?php elseif ($messageType == "danger"): ?>
                    <i class="fas fa-times-circle me-2"></i>
                <?php endif; ?>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($bidID && $messageType == "success"): ?>
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-check me-2"></i> Bid Accepted Successfully
                </div>
                <div class="card-body">
                    <h5 class="card-title">Next Steps:</h5>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item">
                            <i class="fas fa-file-invoice me-2"></i> A Purchase Order has been automatically created
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-bell me-2"></i> The supplier will be notified about the accepted bid
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-truck me-2"></i> Track delivery in the Purchase Orders section
                        </li>
                    </ul>
                    
                    <div class="d-flex gap-2">
                        <a href="view_bid.php?id=<?php echo $bidID; ?>" class="btn btn-info">
                            <i class="fas fa-eye"></i> View Bid Details
                        </a>
                        <a href="purchase_orders.php" class="btn btn-primary">
                            <i class="fas fa-file-invoice"></i> View Purchase Orders
                        </a>
                    </div>
                </div>
            </div>
        <?php elseif ($messageType == "danger" || $messageType == "warning"): ?>
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <i class="fas fa-arrow-left me-2"></i> Return to Bidding
                </div>
                <div class="card-body">
                    <p>Return to the bidding page to view all available bids.</p>
                    <a href="bidding.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> Back to Bids
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-redirect after 5 seconds on success
        <?php if ($messageType == "success"): ?>
        setTimeout(function() {
            window.location.href = "bidding.php";
        }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>

<?php $conn->close(); ?>
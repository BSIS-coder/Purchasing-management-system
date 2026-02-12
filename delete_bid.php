<?php
// Start session if not already started
session_start();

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
$redirectUrl = "bidding.php"; // Default redirect URL

// Check if user is logged in (You may want to customize this based on your authentication system)
// if (!isset($_SESSION['user_id'])) {
//     header("Location: login.php");
//     exit();
// }

// Process deletion
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $bidID = intval($_GET['id']);
    
    // Check if the bid exists
    $checkSql = "SELECT BidID, BidStatus FROM Bidding WHERE BidID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $bidID);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $bidData = $checkResult->fetch_assoc();
        
        // Optional: Add additional checks here, e.g., prevent deletion of accepted bids
        // if ($bidData['BidStatus'] == 'Accepted') {
        //     $_SESSION['message'] = "Cannot delete accepted bids.";
        //     $_SESSION['message_type'] = "danger";
        //     header("Location: $redirectUrl");
        //     exit();
        // }
        
        // Proceed with deletion
        $deleteSql = "DELETE FROM Bidding WHERE BidID = ?";
        $deleteStmt = $conn->prepare($deleteSql);
        $deleteStmt->bind_param("i", $bidID);
        
        if ($deleteStmt->execute()) {
            // Success
            $message = "Bid #$bidID has been successfully deleted.";
            $messageType = "success";
        } else {
            // Error
            $message = "Error deleting bid: " . $conn->error;
            $messageType = "danger";
        }
        
        $deleteStmt->close();
    } else {
        // Bid not found
        $message = "Bid not found.";
        $messageType = "warning";
    }
    
    $checkStmt->close();
    
    // Store message in session for display after redirect
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $messageType;
    
    // Redirect back to bidding page
    header("Location: $redirectUrl");
    exit();
} else {
    // Invalid request
    $_SESSION['message'] = "Invalid request.";
    $_SESSION['message_type'] = "danger";
    header("Location: $redirectUrl");
    exit();
}

// Close connection
$conn->close();
?>
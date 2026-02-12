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

// Initialize response message variables
$messageType = "";
$message = "";

// Check if action and id parameters are set
if (isset($_GET['action']) && isset($_GET['id']) && $_GET['action'] == 'toggle') {
    // Get user ID
    $userID = intval($_GET['id']);
    
    // Validate user ID
    if ($userID <= 0) {
        $messageType = "danger";
        $message = "Invalid user ID.";
    } else {
        // First, check if user exists and get current status
        $checkSql = "SELECT Username, IsActive FROM Users WHERE UserID = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $userID);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $username = $row['Username'];
            $currentStatus = $row['IsActive'];
            
            // Don't allow deactivating the admin user
            if ($username === 'admin' && $currentStatus == 1) {
                $messageType = "warning";
                $message = "The admin user cannot be deactivated.";
            } else {
                // Toggle the user's status
                $newStatus = $currentStatus ? 0 : 1;
                $statusText = $newStatus ? "activated" : "deactivated";
                
                $updateSql = "UPDATE Users SET IsActive = ? WHERE UserID = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("ii", $newStatus, $userID);
                
                if ($updateStmt->execute()) {
                    $messageType = "success";
                    $message = "User has been $statusText successfully.";
                } else {
                    $messageType = "danger";
                    $message = "Error updating user status: " . $conn->error;
                }
                
                $updateStmt->close();
            }
        } else {
            $messageType = "danger";
            $message = "User not found.";
        }
        
        $checkStmt->close();
    }
} else {
    $messageType = "danger";
    $message = "Invalid request.";
}

// Close the database connection
$conn->close();

// Store message in session and redirect
session_start();
$_SESSION['message'] = $message;
$_SESSION['messageType'] = $messageType;

// Redirect back to the user management page
header("Location: user.php");
exit();
?>
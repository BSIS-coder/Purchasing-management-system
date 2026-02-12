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
$message = '';
$messageType = '';

// Check if user is trying to delete a user
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    
    // Check if trying to delete admin user
    $checkSql = "SELECT Username FROM Users WHERE UserID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $userData = $checkResult->fetch_assoc();
        
        // Prevent deletion of admin user
        if ($userData['Username'] === 'admin') {
            $message = "The admin user cannot be deleted.";
            $messageType = "danger";
        } else {
            // Prepare delete statement to prevent SQL injection
            $sql = "DELETE FROM Users WHERE UserID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $userId);
            
            // Execute delete operation
            if ($stmt->execute()) {
                $message = "User deleted successfully.";
                $messageType = "success";
            } else {
                $message = "Error deleting user: " . $conn->error;
                $messageType = "danger";
            }
            $stmt->close();
        }
    } else {
        $message = "User not found.";
        $messageType = "warning";
    }
    $checkStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete User</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>User Management</h1>
            </div>
            <div class="col-auto">
                <a href="user.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Users
                </a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="fas <?php echo $messageType == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>

            <div class="text-center mt-4">
                <a href="user.php" class="btn btn-primary">
                    <i class="fas fa-users"></i> Return to User List
                </a>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <i class="fas fa-exclamation-triangle me-2"></i> Delete User
                </div>
                <div class="card-body text-center">
                    <h5 class="card-title">User Not Found or No Action Specified</h5>
                    <p class="card-text">Invalid request or missing parameters. Please return to the user list and try again.</p>
                    <a href="user.php" class="btn btn-primary">
                        <i class="fas fa-users"></i> Return to User List
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
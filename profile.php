<?php
require_once 'config.php';
require_once 'db.php';

// Initialize database connection
$database = new Database();
$conn = $database->getConnection();

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$user_id = $_SESSION['user_id'];
$user_query = "SELECT * FROM Users WHERE UserID = ?";
$user = $database->querySingle($user_query, [$user_id]);

// Process form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);

    // Check if username already exists for another user
    $check_username_query = "SELECT UserID FROM Users WHERE Username = ? AND UserID != ?";
    $username_exists = $database->querySingle($check_username_query, [$username, $user_id]);
    
    // Check if email already exists for another user
    $check_email_query = "SELECT UserID FROM Users WHERE Email = ? AND UserID != ?";
    $email_exists = $database->querySingle($check_email_query, [$email, $user_id]);
    
    // Validate inputs
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif ($username_exists) {
        $errors[] = "Username already exists";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    } elseif ($email_exists) {
        $errors[] = "Email already exists";
    }
    
    // If no errors, update profile
    if (empty($errors)) {
        $update_query = "UPDATE Users SET 
                         Username = ?, 
                         Email = ?, 
                         FirstName = ?, 
                         LastName = ?, 
                         Phone = ? 
                         WHERE UserID = ?";
        
        $params = [$username, $email, $first_name, $last_name, $phone, $user_id];
        
        if ($database->execute($update_query, $params)) {
            $message = "Profile updated successfully";
            $messageType = "success";
            
            // Refresh user data
            $user = $database->querySingle($user_query, [$user_id]);
        } else {
            $message = "Failed to update profile";
            $messageType = "danger";
        }
    } else {
        $message = implode("<br>", $errors);
        $messageType = "danger";
    }
    
    // Handle password change if requested
    if (!empty($_POST['new_password']) && !empty($_POST['current_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (!password_verify($current_password, $user['Password'])) {
            $password_message = "Current password is incorrect";
            $password_message_type = "danger";
        } 
        // Check if new password matches confirmation
        elseif ($new_password !== $confirm_password) {
            $password_message = "New passwords do not match";
            $password_message_type = "danger";
        }
        // Check password strength
        elseif (strlen($new_password) < 8) {
            $password_message = "Password must be at least 8 characters long";
            $password_message_type = "danger";
        }
        else {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password in database
            $update_password_query = "UPDATE Users SET Password = ? WHERE UserID = ?";
            if ($database->execute($update_password_query, [$hashed_password, $user_id])) {
                $password_message = "Password updated successfully";
                $password_message_type = "success";
            } else {
                $password_message = "Failed to update password";
                $password_message_type = "danger";
            }
        }
    }
}

// Get user activity history
$activity_query = "SELECT 'PO Created' as ActivityType, po.POID as ID, po.OrderDate as ActivityDate, 
                  CONCAT('Purchase Order #', po.POID) as Description
                  FROM PurchaseOrder po 
                  WHERE po.UserID = ?
                  UNION 
                  SELECT 'Items Received' as ActivityType, r.ReceivingID as ID, r.ReceivedDate as ActivityDate, 
                  CONCAT('Received items for PO #', r.POID) as Description
                  FROM Receiving r 
                  WHERE r.ReceivedBy = ?
                  UNION 
                  SELECT 'Items Returned' as ActivityType, rl.ReturnID as ID, rl.ReturnDate as ActivityDate, 
                  CONCAT('Returned ', rl.QuantityReturned, ' items') as Description
                  FROM ReturnList rl 
                  WHERE rl.ReturnedBy = ?
                  ORDER BY ActivityDate DESC 
                  LIMIT 10";
                  
$user_activities = $database->query($activity_query, [$user_id, $user_id, $user_id]);

// Format user role for display
$role_display = "";
switch ($user['Role']) {
    case ROLE_ADMIN:
        $role_display = "Administrator";
        break;
    case ROLE_MANAGER:
        $role_display = "Manager";
        break;
    case ROLE_STAFF:
        $role_display = "Staff";
        break;
    default:
        $role_display = "User";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - User Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: calc(100vh - 56px);
            background-color: #343a40;
            color: #fff;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.75);
        }
        .sidebar .nav-link:hover {
            color: rgba(255, 255, 255, 1);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .profile-header {
            background-color: #f8f9fa;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0.5rem;
        }
        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #fff;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .table-scroll {
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark bg-primary navbar-expand-lg">
        <div class="container-fluid">
        <img src="image/brigino.jpg" alt=" Logo" class="img-fluid mb-3" style="max-height: 50px;">
            <a class="navbar-brand" href="index.php"><?php echo SITE_NAME; ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?php echo htmlspecialchars($user['Username']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse bg-dark">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="purchase_order.php">
                                <i class="fas fa-shopping-cart me-2"></i>Purchase Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="supplier.php">
                                <i class="fas fa-truck me-2"></i>Suppliers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="item.php">
                                <i class="fas fa-boxes me-2"></i>Items
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="bidding.php">
                                <i class="fas fa-gavel me-2"></i>Bidding
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="receiving.php">
                                <i class="fas fa-dolly me-2"></i>Receiving
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="return.php">
                                <i class="fas fa-undo me-2"></i>Returns
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="backorder.php">
                                <i class="fas fa-clock me-2"></i>Backorders
                            </a>
                        </li>
                        <?php if ($user['Role'] == ROLE_ADMIN): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="user.php">
                                <i class="fas fa-users me-2"></i>Users
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">User Profile</h1>
                </div>

                <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Profile Header -->
                <div class="profile-header text-center text-sm-start mb-4">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-sm-auto text-center mb-3 mb-sm-0">
                                <div class="position-relative">
                                    <?php if (!empty($user['ProfileImage'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['ProfileImage']); ?>" alt="Profile Image" class="profile-image">
                                    <?php else: ?>
                                    <div class="profile-image d-flex align-items-center justify-content-center bg-primary text-white">
                                        <span style="font-size: 3rem;">
                                            <?php 
                                            $initials = strtoupper(substr($user['FirstName'] ?? $user['Username'], 0, 1) . 
                                                                 substr($user['LastName'] ?? '', 0, 1));
                                            echo $initials;
                                            ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-sm text-center text-sm-start">
                                <h3 class="mb-1">
                                    <?php 
                                    if (!empty($user['FirstName']) || !empty($user['LastName'])) {
                                        echo htmlspecialchars($user['FirstName'] . ' ' . $user['LastName']);
                                    } else {
                                        echo htmlspecialchars($user['Username']);
                                    }
                                    ?>
                                </h3>
                                <p class="lead mb-1 text-muted"><?php echo $role_display; ?></p>
                                <p class="mb-2">
                                    <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['Email']); ?>
                                    <?php if (!empty($user['Phone'])): ?>
                                    <span class="ms-3"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($user['Phone']); ?></span>
                                    <?php endif; ?>
                                </p>
                                <p class="mb-0 text-muted">
                                    <small>Member since: <?php echo date('F j, Y', strtotime($user['CreatedAt'])); ?></small>
                                    <small class="ms-3">Last login: <?php echo date('F j, Y H:i', strtotime($user['LastLogin'] ?? $user['CreatedAt'])); ?></small>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">

                <!-- User Activity -->
                <div class="row">
                    <div class="col-12 mb-4">
                        <div class="card shadow">
                            <div class="card-header py-3">
                                <h5 class="mb-0 text-primary"><i class="fas fa-history me-2"></i>Activity History</h5>
                            </div>
                            <div class="card-body table-scroll">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Activity Type</th>
                                            <th>Description</th>
                                            <th>Date & Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($user_activities)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center">No activity found</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($user_activities as $activity): ?>
                                                <tr>
                                                    <td>
                                                        <?php 
                                                        $icon_class = 'fas fa-info-circle';
                                                        switch ($activity['ActivityType']) {
                                                            case 'PO Created':
                                                                $icon_class = 'fas fa-shopping-cart';
                                                                break;
                                                            case 'Items Received':
                                                                $icon_class = 'fas fa-dolly';
                                                                break;
                                                            case 'Items Returned':
                                                                $icon_class = 'fas fa-undo';
                                                                break;
                                                        }
                                                        ?>
                                                        <i class="<?php echo $icon_class; ?> me-2"></i>
                                                        <?php echo $activity['ActivityType']; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($activity['Description']); ?></td>
                                                    <td><?php echo date('Y-m-d H:i', strtotime($activity['ActivityDate'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light text-center py-3 mt-4">
        <div class="container">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
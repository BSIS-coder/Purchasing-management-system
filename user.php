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

// Query to get all users
$sql = "SELECT * FROM Users ORDER BY CreatedAt DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .role-administrator { background-color: #0275d8; }
        .role-manager { background-color: #5cb85c; }
        .role-buyer { background-color: #5bc0de; }
        .role-receiver { background-color: #f0ad4e; }
        .role-accountant { background-color: #6c757d; }
        
        .status-active { color: #5cb85c; }
        .status-inactive { color: #d9534f; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>User Management</h1>
            </div>
            <div class="col-auto">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
            <div class="col-auto">
                <a href="add_user.php?action=add" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add New User
                </a>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-users me-2"></i> System Users
            </div>
            <div class="card-body">
                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Department</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row["UserID"]; ?></td>
                                        <td><?php echo htmlspecialchars($row["Username"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["FullName"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["Email"]); ?></td>
                                        <td><?php echo htmlspecialchars($row["Department"]); ?></td>
                                        <td>
                                            <?php 
                                            $roleClass = 'role-' . strtolower($row["Role"]);
                                            echo "<span class='badge rounded-pill {$roleClass}'>" . htmlspecialchars($row["Role"]) . "</span>"; 
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $statusClass = $row["IsActive"] ? 'status-active' : 'status-inactive';
                                            $statusText = $row["IsActive"] ? 'Active' : 'Inactive';
                                            echo "<span class='{$statusClass}'><i class='fas fa-circle me-1'></i>{$statusText}</span>"; 
                                            ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($row["CreatedAt"])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit_user.php?action=edit&id=<?php echo $row["UserID"]; ?>" class="btn btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="status_user.php?action=toggle&id=<?php echo $row["UserID"]; ?>" class="btn btn-secondary" title="<?php echo $row["IsActive"] ? 'Deactivate' : 'Activate'; ?>">
                                                    <i class="fas <?php echo $row["IsActive"] ? 'fa-user-slash' : 'fa-user-check'; ?>"></i>
                                                </a>
                                                <?php if ($row["Username"] !== 'admin'): ?>
                                                <a href="delete_user.php?action=delete&id=<?php echo $row["UserID"]; ?>" class="btn btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this user?')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No users found.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-secondary text-white">
                <i class="fas fa-chart-pie me-2"></i> User Statistics
            </div>
            <div class="card-body">
                <div class="row">
                    <?php
                    // Reset the result pointer
                    $result = $conn->query($sql);
                    
                    // Count stats
                    $totalUsers = $result->num_rows;
                    $activeUsers = 0;
                    $departmentCounts = [];
                    $roleCounts = [];
                    
                    while($row = $result->fetch_assoc()) {
                        if ($row["IsActive"]) $activeUsers++;
                        
                        $dept = $row["Department"] ?: "Unassigned";
                        if (!isset($departmentCounts[$dept])) $departmentCounts[$dept] = 0;
                        $departmentCounts[$dept]++;
                        
                        $role = $row["Role"];
                        if (!isset($roleCounts[$role])) $roleCounts[$role] = 0;
                        $roleCounts[$role]++;
                    }
                    ?>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Total Users</h5>
                                <h2 class="card-text"><?php echo $totalUsers; ?></h2>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Active Users</h5>
                                <h2 class="card-text"><?php echo $activeUsers; ?></h2>
                                <p class="text-muted"><?php echo round(($activeUsers/$totalUsers)*100); ?>% of total</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Departments</h5>
                                <h2 class="card-text"><?php echo count($departmentCounts); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-6 mb-3">
                        <h5>Users by Department</h5>
                        <ul class="list-group">
                            <?php foreach($departmentCounts as $dept => $count): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($dept); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $count; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <h5>Users by Role</h5>
                        <ul class="list-group">
                            <?php foreach($roleCounts as $role => $count): ?>
                                <?php $roleClass = 'bg-' . strtolower(str_replace('role-', '', 'role-' . strtolower($role))); ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($role); ?>
                                    <span class="badge <?php echo $roleClass; ?> rounded-pill"><?php echo $count; ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
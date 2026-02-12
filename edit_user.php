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
$userId = 0;
$userData = [
    'Username' => '',
    'FullName' => '',
    'Email' => '',
    'Department' => '',
    'Role' => '',
    'IsActive' => 1,
    'Password' => ''
];
$errors = [];
$success = false;

// Check if we're editing an existing user
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $userId = (int)$_GET['id'];
    
    // Get user data
    $stmt = $conn->prepare("SELECT * FROM Users WHERE UserID = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $userData = $result->fetch_assoc();
    } else {
        // User not found
        header("Location: index.php");
        exit;
    }
    $stmt->close();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate input
    $userData['Username'] = trim($_POST['username']);
    $userData['FullName'] = trim($_POST['fullname']);
    $userData['Email'] = trim($_POST['email']);
    $userData['Department'] = trim($_POST['department']);
    $userData['Role'] = $_POST['role'];
    $userData['IsActive'] = isset($_POST['isactive']) ? 1 : 0;
    
    // Validation checks
    if (empty($userData['Username'])) {
        $errors[] = "Username is required";
    }
    
    if (empty($userData['FullName'])) {
        $errors[] = "Full Name is required";
    }
    
    if (empty($userData['Email'])) {
        $errors[] = "Email is required";
    } elseif (!filter_var($userData['Email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($userData['Role'])) {
        $errors[] = "Role is required";
    }
    
    // Check if username already exists (for new users or username changes)
    if ($userId == 0 || $userData['Username'] != $_POST['original_username']) {
        $stmt = $conn->prepare("SELECT UserID FROM Users WHERE Username = ?");
        $stmt->bind_param("s", $userData['Username']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $errors[] = "Username already exists. Please choose another one.";
        }
        $stmt->close();
    }
    
    // If no errors, proceed with update/insert
    if (empty($errors)) {
        if ($userId > 0) {
            // Update existing user
            $query = "UPDATE Users SET Username = ?, FullName = ?, Email = ?, Department = ?, Role = ?, IsActive = ?";
            $params = "sssssi";
            $paramValues = [$userData['Username'], $userData['FullName'], $userData['Email'], $userData['Department'], $userData['Role'], $userData['IsActive']];
            
            // Only update password if a new one is provided
            if (!empty($_POST['password'])) {
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $query .= ", Password = ?";
                $params .= "s";
                $paramValues[] = $hashedPassword;
            }
            
            $query .= " WHERE UserID = ?";
            $params .= "i";
            $paramValues[] = $userId;
            
            $stmt = $conn->prepare($query);
            $stmt->bind_param($params, ...$paramValues);
            
            if ($stmt->execute()) {
                $success = true;
                $_SESSION['message'] = "User updated successfully!";
                $_SESSION['message_type'] = "success";
                
                // Redirect after a short delay
                header("refresh:2;url=index.php");
            } else {
                $errors[] = "Error updating user: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Insert new user
            if (empty($_POST['password'])) {
                $errors[] = "Password is required for new users";
            } else {
                $hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("INSERT INTO Users (Username, FullName, Email, Department, Role, IsActive, Password, CreatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssssss", $userData['Username'], $userData['FullName'], $userData['Email'], $userData['Department'], $userData['Role'], $userData['IsActive'], $hashedPassword);
                
                if ($stmt->execute()) {
                    $success = true;
                    $_SESSION['message'] = "New user created successfully!";
                    $_SESSION['message_type'] = "success";
                    
                    // Redirect after a short delay
                    header("refresh:2;url=index.php");
                } else {
                    $errors[] = "Error creating user: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// Get available roles
$roles = ['Administrator', 'Manager', 'Buyer', 'Receiver', 'Accountant'];

// Get departments
$departments = [];
$deptResult = $conn->query("SELECT DISTINCT Department FROM Users WHERE Department != '' ORDER BY Department");
if ($deptResult->num_rows > 0) {
    while($row = $deptResult->fetch_assoc()) {
        $departments[] = $row['Department'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $userId > 0 ? 'Edit' : 'Add'; ?> User</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1><?php echo $userId > 0 ? 'Edit' : 'Add New'; ?> User</h1>
            </div>
            <div class="col-auto">
                <a href="user.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Users
                </a>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> User information saved successfully! Redirecting...
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-user-edit me-2"></i> User Information
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . ($userId > 0 ? "?action=edit&id=$userId" : "")); ?>">
                    <input type="hidden" name="original_username" value="<?php echo htmlspecialchars($userData['Username']); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username*</label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($userData['Username']); ?>" required
                                   <?php echo ($userId > 0 && $userData['Username'] === 'admin') ? 'readonly' : ''; ?>>
                            <div class="form-text">Choose a unique username.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label"><?php echo $userId > 0 ? 'New Password (leave blank to keep current)' : 'Password*'; ?></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password" 
                                       <?php echo $userId == 0 ? 'required' : ''; ?>>
                                <button class="btn btn-outline-secondary" type="button" id="toggle-password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Strong passwords are recommended.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fullname" class="form-label">Full Name*</label>
                            <input type="text" class="form-control" id="fullname" name="fullname" 
                                   value="<?php echo htmlspecialchars($userData['FullName']); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email*</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($userData['Email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="department" class="form-label">Department</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="department" name="department" 
                                       list="department-list" value="<?php echo htmlspecialchars($userData['Department']); ?>">
                                <datalist id="department-list">
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="form-text">Enter existing or create a new department.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Role*</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="" disabled <?php echo empty($userData['Role']) ? 'selected' : ''; ?>>Select a role</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo $role; ?>" <?php echo $userData['Role'] === $role ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($role); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="isactive" name="isactive" 
                               <?php echo $userData['IsActive'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="isactive">Active User</label>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <button type="reset" class="btn btn-outline-secondary me-md-2">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Save User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password visibility toggle
        document.getElementById('toggle-password').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
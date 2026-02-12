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
$username = $fullname = $email = $department = $role = $password = $confirmPassword = "";
$errors = [];

// Define available roles
$availableRoles = ["Administrator", "Manager", "Buyer", "Receiver", "Accountant"];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate inputs
    if (empty($_POST["username"])) {
        $errors[] = "Username is required";
    } else {
        $username = trim($_POST["username"]);
        
        // Check if username already exists
        $checkUsername = $conn->prepare("SELECT UserID FROM Users WHERE Username = ?");
        $checkUsername->bind_param("s", $username);
        $checkUsername->execute();
        $checkResult = $checkUsername->get_result();
        
        if ($checkResult->num_rows > 0) {
            $errors[] = "Username already exists";
        }
        $checkUsername->close();
    }
    
    if (empty($_POST["fullname"])) {
        $errors[] = "Full name is required";
    } else {
        $fullname = trim($_POST["fullname"]);
    }
    
    if (empty($_POST["email"])) {
        $errors[] = "Email is required";
    } else {
        $email = trim($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format";
        } else {
            // Check if email already exists
            $checkEmail = $conn->prepare("SELECT UserID FROM Users WHERE Email = ?");
            $checkEmail->bind_param("s", $email);
            $checkEmail->execute();
            $checkResult = $checkEmail->get_result();
            
            if ($checkResult->num_rows > 0) {
                $errors[] = "Email already registered";
            }
            $checkEmail->close();
        }
    }
    
    $department = !empty($_POST["department"]) ? trim($_POST["department"]) : "";
    
    if (empty($_POST["role"]) || !in_array($_POST["role"], $availableRoles)) {
        $errors[] = "Valid role is required";
    } else {
        $role = $_POST["role"];
    }
    
    if (empty($_POST["password"])) {
        $errors[] = "Password is required";
    } else if (strlen($_POST["password"]) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    } else {
        $password = $_POST["password"];
    }
    
    if (empty($_POST["confirmPassword"])) {
        $errors[] = "Please confirm password";
    } else {
        $confirmPassword = $_POST["confirmPassword"];
        if ($password !== $confirmPassword) {
            $errors[] = "Passwords do not match";
        }
    }
    
    // If no errors, proceed with adding the user
    if (empty($errors)) {
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Prepare SQL statement
        $stmt = $conn->prepare("INSERT INTO Users (Username, FullName, Email, Department, Role, Password, IsActive, CreatedAt) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssssss", $username, $fullname, $email, $department, $role, $hashedPassword);
        
        // Execute the statement
        if ($stmt->execute()) {
            // Redirect to user management page with success message
            header("Location: user.php?msg=user_added");
            exit();
        } else {
            $errors[] = "Error: " . $stmt->error;
        }
        
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New User</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add New User</h1>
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
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-user-plus me-2"></i> User Details
            </div>
            <div class="card-body">
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                            <div class="form-text">Username must be unique</div>
                        </div>
                        <div class="col-md-6">
                            <label for="fullname" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" name="department" value="<?php echo htmlspecialchars($department); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label">User Role *</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="" disabled <?php echo empty($role) ? 'selected' : ''; ?>>Select a role</option>
                            <?php foreach ($availableRoles as $availableRole): ?>
                                <option value="<?php echo $availableRole; ?>" <?php echo ($role === $availableRole) ? 'selected' : ''; ?>>
                                    <?php echo $availableRole; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Minimum 8 characters</div>
                        </div>
                        <div class="col-md-6">
                            <label for="confirmPassword" class="form-label">Confirm Password *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="reset" class="btn btn-light me-md-2">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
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
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const icon = this.querySelector('i');
            
            if (confirmPasswordInput.type === 'password') {
                confirmPasswordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                confirmPasswordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
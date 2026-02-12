<?php
require_once 'config.php';
require_once 'db.php';

// Initialize database connection
$database = new Database();
$conn = $database->getConnection();

// Initialize variables
$username = $password = "";
$username_err = $password_err = $login_err = "";

// Process form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate username
    if (empty(trim($_POST["username"]))) {
        $username_err = "Please enter your username.";
    } else {
        $username = trim($_POST["username"]);
    }
    
    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // Check input errors before attempting login
    if (empty($username_err) && empty($password_err)) {
        // Prepare a select statement
        $sql = "SELECT UserID, Username, Password, FullName, Role FROM Users WHERE Username = ? AND IsActive = TRUE";
        
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute([$username]);
            
            // Check if username exists
            if ($stmt->rowCount() == 1) {
                if ($row = $stmt->fetch()) {
                    $id = $row["UserID"];
                    $username = $row["Username"];
                    $hashed_password = $row["Password"];
                    $fullname = $row["FullName"];
                    $role = $row["Role"];
                    
                    // In a real application, use password_verify() to check password
                    // For now, direct comparison for demo purposes
                    if ($password === $hashed_password || password_verify($password, $hashed_password)) {
                        // Password is correct, start a new session
                        session_start();
                        
                        // Store data in session variables
                        $_SESSION["loggedin"] = true;
                        $_SESSION["user_id"] = $id;
                        $_SESSION["username"] = $username;
                        $_SESSION["fullname"] = $fullname;
                        $_SESSION["role"] = $role;
                        
                        // Record login activity (optional)
                        $ip_address = $_SERVER['REMOTE_ADDR'];
                        $user_agent = $_SERVER['HTTP_USER_AGENT'];
                        $login_time = date('Y-m-d H:i:s');
                        
                        // Update last login time (if you have this column in your Users table)
                        // $update_sql = "UPDATE Users SET LastLogin = ? WHERE UserID = ?";
                        // $conn->prepare($update_sql)->execute([$login_time, $id]);
                        
                        // Redirect user to dashboard
                        header("location: index.php");
                    } else {
                        // Password is incorrect
                        $login_err = "Invalid username or password.";
                    }
                }
            } else {
                // Username doesn't exist
                $login_err = "Invalid username or password.";
            }
        } catch(PDOException $e) {
            $login_err = "Oops! Something went wrong. Please try again later.";
            // For debugging: echo "Error: " . $e->getMessage();
        }
    }
    
    // Close connection
    $database->closeConnection();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html, body {
            height: 100%;
        }
        
        body {
            display: flex;
            align-items: center;
            padding-top: 40px;
            padding-bottom: 40px;
            background-color:rgb(26, 248, 52);
        }
        
        .form-signin {
            width: 100%;
            max-width: 400px;
            padding: 15px;
            margin: auto;
        }
        
        .form-signin .form-floating:focus-within {
            z-index: 2;
        }
        
        .form-signin input[type="text"] {
            margin-bottom: -1px;
            border-bottom-right-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .form-signin input[type="password"] {
            margin-bottom: 10px;
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }
        
        .system-logo {
            font-size: 2rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body class="text-center">
    <main class="form-signin">
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="system-logo">
                <img src="image/brigino.jpg" alt="<?php echo SITE_NAME; ?> Logo" class="img-fluid mb-3" style="max-height: 80px;">
            </div>
            <h1 class="h3 mb-3 fw-normal"><?php echo SITE_NAME; ?></h1>
            <h2 class="h5 mb-3 fw-normal">Please sign in</h2>
            
            <?php 
            if(!empty($login_err)) {
                echo '<div class="alert alert-danger">' . $login_err . '</div>';
            }
            ?>
            
            <div class="form-floating">
                <input type="text" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" id="username" name="username" placeholder="Username" value="<?php echo $username; ?>">
                <label for="username">Username</label>
                <span class="invalid-feedback"><?php echo $username_err; ?></span>
            </div>
            
            <div class="form-floating">
                <input type="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" id="password" name="password" placeholder="Password">
                <label for="password">Password</label>
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            
            <div class="checkbox mb-3">
                <label>
                    <input type="checkbox" value="remember-me"> Remember me
                </label>
            </div>
            
            <button class="w-100 btn btn-lg btn-primary" type="submit">Sign in</button>
            
            <p class="mt-4 mb-3 text-muted">
                <small>For demo purposes, you can login with:</small><br>
                <small>Username: admin | Password: hashedpassword123</small><br>
                <small>Username: jsmith | Password: hashedpassword456</small>
            </p>
            
            <p class="mt-5 mb-3 text-muted">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?></p>
        </form>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
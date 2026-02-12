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
$error = '';
$success = '';
$supplier = null;

// Check if supplier ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: supplier.php?error=no_supplier_selected");
    exit();
}

$supplier_id = (int)$_GET['id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    if (empty($_POST['supplier_name']) || empty($_POST['email'])) {
        $error = "Supplier name and email are required fields.";
    } else {
        // Sanitize and prepare data
        $supplier_name = $_POST['supplier_name'];
        $contact_person = $_POST['contact_person'] ?? '';
        $email = $_POST['email'];
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $city = $_POST['city'] ?? '';
        $state = $_POST['state'] ?? '';
        $postal_code = $_POST['postal_code'] ?? '';
        $country = $_POST['country'] ?? '';
        $payment_terms = $_POST['payment_terms'] ?? '';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Prepare SQL statement
        $stmt = $conn->prepare("UPDATE Supplier SET 
        SupplierName = ?, 
        ContactPerson = ?, 
        Email = ?, 
        Phone = ?, 
        Address = ?, 
        City = ?, 
        State = ?, 
        PostalCode = ?, 
        Country = ?, 
        PaymentTerms = ?, 
        IsActive = ?
        WHERE SupplierID = ?");
        
        $stmt->bind_param("ssssssssssii", 
            $supplier_name, 
            $contact_person, 
            $email, 
            $phone, 
            $address, 
            $city, 
            $state, 
            $postal_code, 
            $country, 
            $payment_terms, 
            $is_active,
            $supplier_id
        );
        
        if ($stmt->execute()) {
            header("Location: supplier.php?success=updated");
            exit();
        } else {
            $error = "Error updating supplier: " . $conn->error;
        }
        
        $stmt->close();
    }
}

// Get supplier data
$stmt = $conn->prepare("SELECT * FROM Supplier WHERE SupplierID = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: supplier.php?error=supplier_not_found");
    exit();
}

$supplier = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Supplier</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Edit Supplier</h1>
            </div>
            <div class="col-auto">
                <a href="supplier.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Suppliers
                </a>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="post" action="">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="supplier_name" class="form-label">Supplier Name *</label>
                            <input type="text" class="form-control" id="supplier_name" name="supplier_name" 
                                value="<?php echo htmlspecialchars($supplier['SupplierName']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_person" class="form-label">Contact Person</label>
                            <input type="text" class="form-control" id="contact_person" name="contact_person" 
                                value="<?php echo htmlspecialchars($supplier['ContactPerson'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                value="<?php echo htmlspecialchars($supplier['Email']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                value="<?php echo htmlspecialchars($supplier['Phone'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="address" name="address" 
                            value="<?php echo htmlspecialchars($supplier['Address'] ?? ''); ?>">
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" 
                                value="<?php echo htmlspecialchars($supplier['City'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="state" class="form-label">State/Province</label>
                            <input type="text" class="form-control" id="state" name="state" 
                                value="<?php echo htmlspecialchars($supplier['State'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="postal_code" class="form-label">Postal Code</label>
                            <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                value="<?php echo htmlspecialchars($supplier['PostalCode'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control" id="country" name="country" 
                                value="<?php echo htmlspecialchars($supplier['Country'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="payment_terms" class="form-label">Payment Terms</label>
                        <input type="text" class="form-control" id="payment_terms" name="payment_terms" 
                            value="<?php echo htmlspecialchars($supplier['PaymentTerms'] ?? ''); ?>" 
                            placeholder="e.g., Net 30, COD">
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" 
                            <?php echo ($supplier['IsActive'] == 1) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Supplier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

$error_message = "";
$success_message = "";
$debug_info = "";

// First, let's check the structure of the BackOrder table
$table_info_query = "DESCRIBE BackOrder";
$table_info_result = $conn->query($table_info_query);

$backorder_columns = array();
if ($table_info_result) {
    while ($column = $table_info_result->fetch_assoc()) {
        $backorder_columns[] = $column['Field'];
    }
    $debug_info .= "BackOrder table columns: " . implode(", ", $backorder_columns) . "<br>";
} else {
    $debug_info .= "Error getting BackOrder table structure: " . $conn->error . "<br>";
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $purchase_item_id = $_POST['purchase_item_id'];
    $quantity_backordered = $_POST['quantity_backordered'];
    $expected_delivery_date = $_POST['expected_delivery_date'];
    $backorder_notes = isset($_POST['backorder_notes']) ? $_POST['backorder_notes'] : '';
    
    $debug_info .= "Form data received: PurchaseItemID=$purchase_item_id, Quantity=$quantity_backordered, Date=$expected_delivery_date<br>";
    
    // Validate data
    if (empty($purchase_item_id) || empty($quantity_backordered) || empty($expected_delivery_date)) {
        $error_message = "All required fields must be filled out";
    } else {
        // Check if purchase item exists
        $check_sql = "SELECT * FROM PurchaseItems WHERE PurchaseItemID = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $purchase_item_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Try to insert new backorder with minimal fields
            try {
                // Build a flexible insert query based on the available columns
                $columns = array("PurchaseItemID", "QuantityBackOrdered", "ExpectedDeliveryDate");
                $values = array($purchase_item_id, $quantity_backordered, $expected_delivery_date);
                $types = "ids"; // integer, double, string
                
                // Add optional columns if they exist in the table
                if (in_array("BackOrderNotes", $backorder_columns) && !empty($backorder_notes)) {
                    $columns[] = "BackOrderNotes";
                    $values[] = $backorder_notes;
                    $types .= "s";
                }
                
                if (in_array("Status", $backorder_columns)) {
                    $columns[] = "Status";
                    $values[] = "Pending";
                    $types .= "s";
                }
                
                if (in_array("CreatedDate", $backorder_columns)) {
                    $columns[] = "CreatedDate";
                    $values[] = date("Y-m-d H:i:s");
                    $types .= "s";
                }
                
                $insert_sql = "INSERT INTO BackOrder (" . implode(", ", $columns) . ") VALUES (" . str_repeat("?,", count($values) - 1) . "?)";
                $debug_info .= "Insert SQL: $insert_sql<br>";
                
                $insert_stmt = $conn->prepare($insert_sql);
                
                // Create the parameter binding
                $param_values = array();
                $param_values[] = $types;
                foreach ($values as $value) {
                    $param_values[] = $value;
                }
                
                // Convert array of parameters to references as required by bind_param
                $refs = array();
                foreach($param_values as $key => $value) {
                    $refs[$key] = &$param_values[$key];
                }
                
                call_user_func_array(array($insert_stmt, 'bind_param'), $refs);
                
                if ($insert_stmt->execute()) {
                    $success_message = "Backorder added successfully!";
                    // Redirect after a few seconds - commenting out for debugging
                    // header("refresh:5;url=index.php");
                } else {
                    $error_message = "Error adding backorder: " . $insert_stmt->error;
                    $debug_info .= "Execute error: " . $insert_stmt->error . "<br>";
                }
                
                $insert_stmt->close();
            } catch (Exception $e) {
                $error_message = "Exception occurred: " . $e->getMessage();
                $debug_info .= "Exception: " . $e->getMessage() . "<br>";
            }
        } else {
            $error_message = "Invalid purchase item selected";
            $debug_info .= "Purchase item not found with ID: $purchase_item_id<br>";
        }
        
        $check_stmt->close();
    }
}

// Simple query to get purchase items
$items_sql = "SELECT pi.PurchaseItemID, pi.POID, pi.ItemID, pi.Quantity, pi.UnitPrice, 
                   il.ItemName, il.UnitOfMeasure, po.OrderDate, s.SupplierName
            FROM PurchaseItems pi
            JOIN PurchaseOrder po ON pi.POID = po.POID
            JOIN ItemsList il ON pi.ItemID = il.ItemID
            JOIN Supplier s ON po.SupplierID = s.SupplierID
            ORDER BY po.OrderDate DESC";
$items_result = $conn->query($items_sql);

// If there was an error in the query, display it
if (!$items_result) {
    $error_message = "Database query error: " . $conn->error;
    $debug_info .= "Items query error: " . $conn->error . "<br>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Backorder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col">
                <h1>Add New Backorder</h1>
            </div>
            <div class="col-auto">
                <a href="backorder.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Backorders
                </a>
            </div>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-plus-circle"></i> Create Backorder
            </div>
            <div class="card-body">
                <?php if ($items_result && $items_result->num_rows > 0): ?>
                    <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <div class="mb-3">
                            <label for="purchase_item_id" class="form-label">Select Purchase Item</label>
                            <select class="form-select" id="purchase_item_id" name="purchase_item_id" required>
                                <option value="">-- Select Item --</option>
                                <?php while($item = $items_result->fetch_assoc()): ?>
                                    <?php 
                                        $pending_qty = $item["Quantity"];
                                        $item_details = "PO #" . $item["POID"] . " - " . htmlspecialchars($item["ItemName"]) . 
                                                      " (" . htmlspecialchars($item["SupplierName"]) . ") - " . 
                                                      $pending_qty . " " . htmlspecialchars($item["UnitOfMeasure"]) . " total";
                                    ?>
                                    <option value="<?php echo $item["PurchaseItemID"]; ?>" 
                                            data-max="<?php echo $pending_qty; ?>"
                                            data-uom="<?php echo htmlspecialchars($item["UnitOfMeasure"]); ?>">
                                        <?php echo $item_details; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="quantity_backordered" class="form-label">Quantity Backordered</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" class="form-control" id="quantity_backordered" 
                                               name="quantity_backordered" required min="0.01">
                                        <span class="input-group-text" id="uom_display">UOM</span>
                                    </div>
                                    <small class="form-text text-muted">Max available: <span id="max_qty">-</span></small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="expected_delivery_date" class="form-label">Expected Delivery Date</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control datepicker" id="expected_delivery_date" 
                                               name="expected_delivery_date" required autocomplete="off">
                                        <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="backorder_notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="backorder_notes" name="backorder_notes" rows="3"></textarea>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Create Backorder
                            </button>
                            <a href="backorder.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No purchase items found or there was a database issue.
                    </div>
                    <div class="text-center">
                        <a href="backorder.php" class="btn btn-primary">Return to Backorders</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize datepicker
            $('.datepicker').datepicker({
                format: 'yyyy-mm-dd',
                startDate: 'today',
                autoclose: true
            });
            
            // Set min date to today
            var today = new Date();
            var dd = String(today.getDate()).padStart(2, '0');
            var mm = String(today.getMonth() + 1).padStart(2, '0');
            var yyyy = today.getFullYear();
            today = yyyy + '-' + mm + '-' + dd;
            $('#expected_delivery_date').attr('min', today);
            
            // Update max quantity and UOM when item selection changes
            $('#purchase_item_id').change(function() {
                var selectedOption = $(this).find('option:selected');
                var maxQty = selectedOption.data('max');
                var uom = selectedOption.data('uom');
                
                $('#max_qty').text(maxQty + ' ' + uom);
                $('#uom_display').text(uom);
                
                // Set the max attribute on quantity input
                $('#quantity_backordered').attr('max', maxQty);
            });
            
            // Validate quantity doesn't exceed max
            $('#quantity_backordered').on('input change', function() {
                var max = parseFloat($(this).attr('max')) || 0;
                var val = parseFloat($(this).val()) || 0;
                
                if (val > max) {
                    $(this).val(max);
                }
            });
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
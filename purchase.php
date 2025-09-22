<?php
// Include the database connection file
include 'config.php';

// Handle form submission to add new purchase
if (isset($_POST['add_purchase'])) {
    $purchase_date = $_POST['purchase_date'];
    $supplier_name = $conn->real_escape_string($_POST['supplier_name']);
    $item_name = $conn->real_escape_string($_POST['item_name']);
    $quantity = floatval($_POST['quantity']);
    $unit_price = floatval($_POST['unit_price']);
    $total_price = $quantity * $unit_price;
    
    // Using prepared statements for security
    $stmt = $conn->prepare("INSERT INTO purchases (purchase_date, supplier_name, item_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssddd", $purchase_date, $supplier_name, $item_name, $quantity, $unit_price, $total_price);
    
    if ($stmt->execute()) {
        $success_message = "Purchase recorded successfully!";
        
        // Optional: Update stock quantity automatically
        $stmt_stock = $conn->prepare("UPDATE stocks SET quantity = quantity + ? WHERE item_name = ?");
        $stmt_stock->bind_param("ds", $quantity, $item_name);
        
        if ($stmt_stock->execute()) {
            $success_message .= " Stock updated automatically!";
        } else {
            // If item doesn't exist in stock, add it
            $stmt_add_stock = $conn->prepare("INSERT INTO stocks (item_name, quantity, unit) VALUES (?, ?, 'kg')");
            $stmt_add_stock->bind_param("sd", $item_name, $quantity);
            $stmt_add_stock->execute();
            $stmt_add_stock->close();
            $success_message .= " New item added to stock!";
        }
        $stmt_stock->close();
    } else {
        $error_message = "Error recording purchase: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Records - Restaurant Management</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 20px;
            background-color: #f8f9fa; 
        }
        .container { 
            max-width: 1200px; 
            margin: auto; 
            background-color: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
        }
        h2, h3 { 
            color: #2c3e50; 
            border-bottom: 2px solid #e74c3c;
            padding-bottom: 10px;
        }
        h2 {
            text-align: center;
            font-size: 2.2em;
            margin-bottom: 30px;
        }
        .form-container {
            background-color: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #e74c3c;
        }
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group {
            flex: 1;
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        input[type=text], input[type=number], input[type=date] { 
            padding: 12px 15px; 
            width: 100%; 
            box-sizing: border-box; 
            border: 2px solid #e0e0e0; 
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        input[type=text]:focus, input[type=number]:focus, input[type=date]:focus {
            outline: none;
            border-color: #e74c3c;
        }
        .btn-primary { 
            background-color: #e74c3c; 
            color: white; 
            padding: 12px 25px; 
            border: none; 
            cursor: pointer; 
            border-radius: 6px; 
            font-size: 16px;
            font-weight: 600;
            transition: background-color 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn-primary:hover { 
            background-color: #c0392b; 
            transform: translateY(-1px);
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        th, td { 
            padding: 12px 15px; 
            text-align: left; 
            border-bottom: 1px solid #ddd;
        }
        th { 
            background-color: #e74c3c; 
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) { 
            background-color: #f8f9fa; 
        }
        tr:hover {
            background-color: #ffeaea;
        }
        .message { 
            padding: 15px; 
            margin: 20px 0; 
            border-radius: 6px; 
            font-weight: 500;
        }
        .success { 
            background-color: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb; 
        }
        .error { 
            background-color: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb; 
        }
        .price {
            font-weight: bold;
            color: #27ae60;
        }
        .total-price {
            font-weight: bold;
            color: #e74c3c;
            font-size: 1.1em;
        }
        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 30px;
        }
        #total_display {
            font-size: 1.2em;
            font-weight: bold;
            color: #e74c3c;
            margin-top: 10px;
        }
    </style>
    <script>
        function calculateTotal() {
            const quantity = parseFloat(document.getElementById('quantity').value) || 0;
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const total = quantity * unitPrice;
            document.getElementById('total_display').textContent = 'Total: ৳' + total.toFixed(2);
        }
    </script>
</head>
<body>

<div class="container">
    <h2>🛒 Purchase Records Management</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="message success">✅ <?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="message error">❌ <?php echo $error_message; ?></div>
    <?php endif; ?>

    <div class="form-container">
        <h3>📝 Record New Purchase</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="purchase_date">📅 Purchase Date:</label>
                    <input type="date" id="purchase_date" name="purchase_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="supplier_name">🏪 Supplier Name:</label>
                    <input type="text" id="supplier_name" name="supplier_name" placeholder="e.g., ABC Food Suppliers" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="item_name">🥘 Item Name:</label>
                    <input type="text" id="item_name" name="item_name" placeholder="e.g., Chicken Breast, Rice, Tomatoes" required>
                </div>
                <div class="form-group">
                    <label for="quantity">📊 Quantity:</label>
                    <input type="number" id="quantity" name="quantity" step="0.01" min="0" placeholder="e.g., 10.5" onchange="calculateTotal()" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="unit_price">💰 Unit Price (৳):</label>
                    <input type="number" step="0.01" id="unit_price" name="unit_price" min="0" placeholder="e.g., 12.50" onchange="calculateTotal()" required>
                </div>
                <div class="form-group">
                    <div id="total_display" style="margin-top: 25px;">Total: ৳0.00</div>
                </div>
            </div>
            
            <button type="submit" name="add_purchase" class="btn-primary">💾 Record Purchase</button>
        </form>
    </div>

    <h3>📋 Recent Purchases (Last 10)</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Supplier</th>
                <th>Item</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Fetch and display purchase data
            $sql = "SELECT purchase_date, supplier_name, item_name, quantity, unit_price, total_price FROM purchases ORDER BY purchase_date DESC, id DESC LIMIT 10";
            $result = $conn->query($sql);
            
            if ($result && $result->num_rows > 0) {
                $grandTotal = 0;
                while($row = $result->fetch_assoc()) {
                    $grandTotal += $row["total_price"];
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars(date('M d, Y', strtotime($row["purchase_date"]))) . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row["supplier_name"]) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row["item_name"]) . "</td>";
                    echo "<td>" . htmlspecialchars(number_format($row["quantity"], 2)) . "</td>";
                    echo "<td class='price'>৳" . htmlspecialchars(number_format($row["unit_price"], 2)) . "</td>";
                    echo "<td class='total-price'>৳" . htmlspecialchars(number_format($row["total_price"], 2)) . "</td>";
                    echo "</tr>";
                }
                echo "<tr style='background-color: #e8f5e8; border-top: 2px solid #27ae60;'>"; 
                echo "<td colspan='5' style='text-align: right; font-weight: bold; color: #27ae60;'>TOTAL OF RECENT PURCHASES:</td>";
                echo "<td class='total-price' style='color: #27ae60; font-size: 1.2em;'>৳" . number_format($grandTotal, 2) . "</td>";
                echo "</tr>";
            } else {
                echo "<tr><td colspan='6' class='no-data'>📭 No purchase records found. Record your first purchase above!</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

</body>
</html>

<?php
// Close the database connection
if (isset($conn)) {
    $conn->close();
}
?> 

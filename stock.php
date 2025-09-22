<?php
// Include the database connection file
include 'config.php';

// Handle form submission to add new stock
if (isset($_POST['add_stock'])) {
    $item_name = $conn->real_escape_string($_POST['item_name']);
    $quantity = intval($_POST['quantity']);
    $unit = $conn->real_escape_string($_POST['unit']);
    
    // Using prepared statements for security
    $stmt = $conn->prepare("INSERT INTO stocks (item_name, quantity, unit) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $item_name, $quantity, $unit);
    
    if ($stmt->execute()) {
        $success_message = "New item added successfully!";
    } else {
        $error_message = "Error: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Stock Management</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 20px;
            background-color: #f8f9fa; 
        }
        .container { 
            max-width: 1000px; 
            margin: auto; 
            background-color: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
        }
        h2 { 
            color: #2c3e50; 
            text-align: center; 
            margin-bottom: 30px;
            font-size: 2.2em;
        }
        h3 { 
            color: #34495e; 
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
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
            padding: 15px 12px; 
            text-align: left; 
            border-bottom: 1px solid #ddd;
        }
        th { 
            background-color: #3498db; 
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) { 
            background-color: #f8f9fa; 
        }
        tr:hover {
            background-color: #e3f2fd;
        }
        .form-container {
            background-color: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
            border-left: 4px solid #3498db;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        input[type=text], input[type=number] { 
            padding: 12px 15px; 
            width: 100%; 
            box-sizing: border-box; 
            border: 2px solid #e0e0e0; 
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        input[type=text]:focus, input[type=number]:focus {
            outline: none;
            border-color: #3498db;
        }
        .btn-primary { 
            background-color: #27ae60; 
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
            background-color: #219a52; 
            transform: translateY(-1px);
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
        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 30px;
        }
        .stock-count {
            background-color: #3498db;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>🍽️ Restaurant Stock Management</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="message success">✅ <?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="message error">❌ <?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <h3>📦 Current Stock Inventory</h3>
    
    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Fetch stock data
            $sql = "SELECT item_name, quantity, unit FROM stocks ORDER BY item_name";
            $result = $conn->query($sql);
            
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Determine stock status
                    $status = '';
                    $quantity = intval($row["quantity"]);
                    if ($quantity <= 5) {
                        $status = '<span style="color: #e74c3c; font-weight: bold;">⚠️ Low Stock</span>';
                    } elseif ($quantity <= 15) {
                        $status = '<span style="color: #f39c12; font-weight: bold;">⚡ Medium</span>';
                    } else {
                        $status = '<span style="color: #27ae60; font-weight: bold;">✅ Good</span>';
                    }
                    
                    echo "<tr>";
                    echo "<td><strong>" . htmlspecialchars($row["item_name"]) . "</strong></td>";
                    echo "<td><span class='stock-count'>" . htmlspecialchars($row["quantity"]) . "</span></td>";
                    echo "<td>" . htmlspecialchars($row["unit"]) . "</td>";
                    echo "<td>" . $status . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4' class='no-data'>📭 No stock items found. Add some items to get started!</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <div class="form-container">
        <h3>➕ Add New Stock Item</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
            <div class="form-group">
                <label for="item_name">📝 Item Name:</label>
                <input type="text" id="item_name" name="item_name" placeholder="e.g., Tomatoes, Chicken Breast, Rice" required>
            </div>
            
            <div class="form-group">
                <label for="quantity">📊 Quantity:</label>
                <input type="number" id="quantity" name="quantity" min="0" step="0.01" placeholder="e.g., 50" required>
            </div>
            
            <div class="form-group">
                <label for="unit">📏 Unit:</label>
                <input type="text" id="unit" name="unit" placeholder="e.g., kg, pieces, liters, boxes" required>
            </div>
            
            <button type="submit" name="add_stock" class="btn-primary">Add to Inventory</button>
        </form>
    </div>
</div>

</body>
</html>

<?php
// Close the database connection
if (isset($conn)) {
    $conn->close();
}
?>
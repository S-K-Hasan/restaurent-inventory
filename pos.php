<?php
// Include the database connection file
include 'config.php';

if (isset($_POST['complete_sale'])) {
    $sale_date = date("Y-m-d H:i:s");
    $sale_id = 'SALE' . date('YmdHis'); // Unique sale ID
    $total_sale_price = 0;
    $success = true;
    $error_message = '';
    
    if (!empty($_POST['items'])) {
        foreach ($_POST['items'] as $item) {
            if (!empty($item['name']) && !empty($item['quantity'])) {
                $item_name = $conn->real_escape_string($item['name']);
                $quantity = floatval($item['quantity']);
                
                // Check if item exists and has enough stock
                $stmt_check = $conn->prepare("SELECT quantity, price FROM stocks WHERE item_name = ?");
                $stmt_check->bind_param("s", $item_name);
                $stmt_check->execute();
                $result = $stmt_check->get_result();
                
                if ($result->num_rows > 0) {
                    $stock_data = $result->fetch_assoc();
                    $available_stock = floatval($stock_data['quantity']);
                    $price_per_unit = floatval($stock_data['price']);
                    
                    if ($quantity > $available_stock) {
                        $error_message .= "Insufficient stock for {$item_name}. Available: {$available_stock}\\n";
                        $success = false;
                    } elseif ($price_per_unit <= 0) {
                        $error_message .= "Price not set for {$item_name}\\n";
                        $success = false;
                    } else {
                        $item_total = $price_per_unit * $quantity;
                        $total_sale_price += $item_total;
                        
                        // Insert sale record
                        $stmt_insert = $conn->prepare("INSERT INTO sales (sale_date, item_name, quantity, price, item_total, sale_id) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt_insert->bind_param("ssddds", $sale_date, $item_name, $quantity, $price_per_unit, $item_total, $sale_id);
                        
                        if (!$stmt_insert->execute()) {
                            $error_message .= "Error recording sale for {$item_name}\\n";
                            $success = false;
                        }
                        $stmt_insert->close();
                        
                        // Update stock quantity
                        $stmt_update = $conn->prepare("UPDATE stocks SET quantity = quantity - ? WHERE item_name = ?");
                        $stmt_update->bind_param("ds", $quantity, $item_name);
                        
                        if (!$stmt_update->execute()) {
                            $error_message .= "Error updating stock for {$item_name}\\n";
                            $success = false;
                        }
                        $stmt_update->close();
                    }
                } else {
                    $error_message .= "Item '{$item_name}' not found in stock\\n";
                    $success = false;
                }
                $stmt_check->close();
            }
        }
        
        if ($success && $total_sale_price > 0) {
            $success_message = "Sale completed successfully! Total: ৳" . number_format($total_sale_price, 2);
        } elseif ($total_sale_price <= 0) {
            $error_message = "No valid items to sell";
        }
    } else {
        $error_message = "Please add at least one item";
    }
}

// Get available items for dropdown
$items_query = "SELECT item_name, quantity, price FROM stocks WHERE quantity > 0 ORDER BY item_name";
$items_result = $conn->query($items_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant POS System</title>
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
        h2, h3 { 
            color: #2c3e50; 
            border-bottom: 2px solid #f39c12;
            padding-bottom: 10px;
        }
        .form-container {
            background-color: #fff8f0;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #f39c12;
        }
        .item-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            align-items: end;
        }
        .form-group {
            flex: 1;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        select, input[type=number] {
            padding: 12px 15px;
            width: 100%;
            box-sizing: border-box;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
        }
        .btn-add {
            background-color: #27ae60;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-remove {
            background-color: #e74c3c;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-primary {
            background-color: #f39c12;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-transform: uppercase;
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
            background-color: #f39c12; 
            color: white;
            font-weight: 600;
            text-transform: uppercase;
        }
        tr:nth-child(even) { 
            background-color: #f8f9fa; 
        }
        tr:hover {
            background-color: #fff3cd;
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
            white-space: pre-line;
        }
        .total-display {
            font-size: 1.3em;
            font-weight: bold;
            color: #f39c12;
            text-align: right;
            margin-top: 15px;
        }
        .stock-info {
            font-size: 0.9em;
            color: #6c757d;
            margin-top: 3px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>🛒 Restaurant Point of Sale System</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="message success">✅ <?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message) && !empty($error_message)): ?>
        <div class="message error">❌ <?php echo $error_message; ?></div>
    <?php endif; ?>

    <div class="form-container">
        <h3>💰 New Sale Transaction</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post" id="saleForm">
            <div id="itemsContainer">
                <div class="item-row">
                    <div class="form-group">
                        <label>Item:</label>
                        <select name="items[0][name]" onchange="updatePrice(this, 0)" required>
                            <option value="">Select an item</option>
                            <?php
                            if ($items_result->num_rows > 0) {
                                while($item = $items_result->fetch_assoc()) {
                                    echo "<option value='" . htmlspecialchars($item['item_name']) . "' 
                                          data-price='" . $item['price'] . "' 
                                          data-stock='" . $item['quantity'] . "'>" 
                                          . htmlspecialchars($item['item_name']) . "</option>";
                                }
                            }
                            ?>
                        </select>
                        <div class="stock-info" id="stock-info-0"></div>
                    </div>
                    <div class="form-group">
                        <label>Quantity:</label>
                        <input type="number" step="0.01" min="0.01" name="items[0][quantity]" onchange="calculateTotal()" required>
                    </div>
                    <div class="form-group">
                        <label>Unit Price (৳):</label>
                        <input type="text" id="price-0" readonly style="background-color: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="button" class="btn-remove" onclick="removeItem(this)" disabled>Remove</button>
                    </div>
                </div>
            </div>
            
            <button type="button" class="btn-add" onclick="addItem()">+ Add Item</button>
            <div class="total-display" id="totalDisplay">Total: ৳0.00</div>
            <br><br>
            <button type="submit" name="complete_sale" class="btn-primary">🎯 Complete Sale</button>
        </form>
    </div>

    <h3>📋 Recent Sales (Last 10 Transactions)</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Sale ID</th>
                <th>Item</th>
                <th>Quantity</th>
                <th>Unit Price (৳)</th>
                <th>Total (৳)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT * FROM sales ORDER BY sale_date DESC LIMIT 10");
            if ($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars(date('M d, Y H:i', strtotime($row['sale_date']))) . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['sale_id']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['item_name']) . "</td>";
                    echo "<td>" . htmlspecialchars(number_format($row['quantity'], 2)) . "</td>";
                    echo "<td>৳" . number_format($row['price'], 2) . "</td>";
                    echo "<td><strong>৳" . number_format($row['item_total'], 2) . "</strong></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' style='text-align: center; color: #6c757d;'>📭 No sales recorded yet</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script>
let itemCount = 1;

function addItem() {
    const container = document.getElementById('itemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'item-row';
    newRow.innerHTML = `
        <div class="form-group">
            <label>Item:</label>
            <select name="items[${itemCount}][name]" onchange="updatePrice(this, ${itemCount})" required>
                <option value="">Select an item</option>
                <?php
                mysqli_data_seek($items_result, 0);
                while($item = $items_result->fetch_assoc()) {
                    echo "<option value='" . htmlspecialchars($item['item_name']) . "' 
                          data-price='" . $item['price'] . "' 
                          data-stock='" . $item['quantity'] . "'>" 
                          . htmlspecialchars($item['item_name']) . "</option>";
                }
                ?>
            </select>
            <div class="stock-info" id="stock-info-${itemCount}"></div>
        </div>
        <div class="form-group">
            <label>Quantity:</label>
            <input type="number" step="0.01" min="0.01" name="items[${itemCount}][quantity]" onchange="calculateTotal()" required>
        </div>
        <div class="form-group">
            <label>Unit Price (৳):</label>
            <input type="text" id="price-${itemCount}" readonly style="background-color: #f8f9fa;">
        </div>
        <div class="form-group">
            <label>&nbsp;</label>
            <button type="button" class="btn-remove" onclick="removeItem(this)">Remove</button>
        </div>
    `;
    container.appendChild(newRow);
    itemCount++;
    updateRemoveButtons();
}

function removeItem(button) {
    button.closest('.item-row').remove();
    updateRemoveButtons();
    calculateTotal();
}

function updateRemoveButtons() {
    const removeButtons = document.querySelectorAll('.btn-remove');
    removeButtons.forEach((btn, index) => {
        btn.disabled = removeButtons.length === 1;
    });
}

function updatePrice(select, index) {
    const selectedOption = select.options[select.selectedIndex];
    const price = selectedOption.getAttribute('data-price');
    const stock = selectedOption.getAttribute('data-stock');
    
    document.getElementById(`price-${index}`).value = price ? '৳' + parseFloat(price).toFixed(2) : '';
    
    const stockInfo = document.getElementById(`stock-info-${index}`);
    if (stock) {
        stockInfo.textContent = `Available stock: ${parseFloat(stock).toFixed(2)}`;
        stockInfo.style.color = parseFloat(stock) > 10 ? '#28a745' : '#dc3545';
    } else {
        stockInfo.textContent = '';
    }
    
    calculateTotal();
}

function calculateTotal() {
    let total = 0;
    const rows = document.querySelectorAll('.item-row');
    
    rows.forEach((row, index) => {
        const select = row.querySelector('select');
        const quantityInput = row.querySelector('input[type="number"]');
        
        if (select.value && quantityInput.value) {
            const selectedOption = select.options[select.selectedIndex];
            const price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            const quantity = parseFloat(quantityInput.value) || 0;
            total += price * quantity;
        }
    });
    
    document.getElementById('totalDisplay').textContent = 'Total: ৳' + total.toFixed(2);
}
</script>

</body>
</html>

<?php
if (isset($conn)) {
    $conn->close();
}
?>
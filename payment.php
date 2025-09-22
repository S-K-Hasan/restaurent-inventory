<?php

include 'config.php';

if (isset($_POST['add_payment'])) {
    $payment_date = $_POST['payment_date'];
    $payee = $conn->real_escape_string($_POST['payee']);
    $description = $conn->real_escape_string($_POST['description']);
    $amount = floatval($_POST['amount']);
    $payment_type = $conn->real_escape_string($_POST['payment_type']);
    $payment_method = $conn->real_escape_string($_POST['payment_method']);
    $reference_number = $conn->real_escape_string($_POST['reference_number']);
    
    $stmt = $conn->prepare("INSERT INTO payments (payment_date, payee, description, amount, payment_type, payment_method, reference_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdiss", $payment_date, $payee, $description, $amount, $payment_type, $payment_method, $reference_number);
    
    if ($stmt->execute()) {
        $success_message = "Payment recorded successfully!";
    } else {
        $error_message = "Error recording payment: " . $conn->error;
    }
    $stmt->close();
}


$current_month = date('Y-m');
$monthly_sql = "SELECT 
    SUM(amount) as total_amount,
    COUNT(*) as total_payments,
    payment_type,
    SUM(CASE WHEN payment_type = 'salary' THEN amount ELSE 0 END) as salary_payments,
    SUM(CASE WHEN payment_type = 'supplier' THEN amount ELSE 0 END) as supplier_payments,
    SUM(CASE WHEN payment_type = 'utility' THEN amount ELSE 0 END) as utility_payments,
    SUM(CASE WHEN payment_type = 'rent' THEN amount ELSE 0 END) as rent_payments
FROM payments 
WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?";

$monthly_stmt = $conn->prepare($monthly_sql);
$monthly_stmt->bind_param("s", $current_month);
$monthly_stmt->execute();
$monthly_result = $monthly_stmt->get_result();
$monthly_stats = $monthly_result->fetch_assoc();
$monthly_stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Payment Records</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .payment-type-badge {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 600;
      color: white;
      text-transform: uppercase;
    }
    .type-salary { background: #28a745; }
    .type-supplier { background: #007bff; }
    .type-utility { background: #ffc107; color: #212529; }
    .type-rent { background: #6f42c1; }
    .type-maintenance { background: #fd7e14; }
    .type-other { background: #6c757d; }
    
    .method-badge {
      padding: 3px 6px;
      border-radius: 8px;
      font-size: 11px;
      font-weight: 500;
      background: #f8f9fa;
      color: #495057;
      border: 1px solid #dee2e6;
    }
  </style>
</head>
<body>
  <div class="titlebar">Restaurant Management System</div>
  
  <nav class="menubar">
    <a href="#">File</a>
    <a href="admin.php">Home</a>
    <a href="management.html">Management</a>
    <a href="stock.php">Stock</a>
    <a href="purchase.php">Purchase</a>
    <a href="pos.php">POS</a>
    <a href="expense.php">Expense</a>
    <a href="payment.php" class="active">Payment</a>
    <a href="records.html">Records</a>
    <a href="reports.html">Reports</a>
    <div class="searchbar">
      <input placeholder="Search payments..." />
      <button class="btn">Search</button>
    </div>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">All Payments</div>
      <div class="chip">This Month</div>
      <div class="chip">Pending</div>
    </div>
  </section>

  <main>
    <?php if (isset($success_message)): ?>
        <div class="message success">✅ <?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="message error">❌ <?php echo $error_message; ?></div>
    <?php endif; ?>

  
    <div class="summary-cards">
        <div class="card">
            <h4>💰 Total Payments</h4>
            <p class="amount">৳<?php echo number_format($monthly_stats['total_amount'] ?? 0, 2); ?></p>
        </div>
        <div class="card">
            <h4>👥 Salary Payments</h4>
            <p class="amount">৳<?php echo number_format($monthly_stats['salary_payments'] ?? 0, 2); ?></p>
        </div>
        <div class="card">
            <h4>🏪 Supplier Payments</h4>
            <p class="amount">৳<?php echo number_format($monthly_stats['supplier_payments'] ?? 0, 2); ?></p>
        </div>
        <div class="card">
            <h4>🏠 Utilities & Rent</h4>
            <p class="amount">৳<?php echo number_format(($monthly_stats['utility_payments'] ?? 0) + ($monthly_stats['rent_payments'] ?? 0), 2); ?></p>
        </div>
    </div>

    <div class="form-container">
        <h3>💸 Record New Payment</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="payment_date">📅 Payment Date:</label>
                    <input type="date" id="payment_date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="payment_type">🏷️ Payment Type:</label>
                    <select id="payment_type" name="payment_type" required>
                        <option value="">Select Type</option>
                        <option value="salary">👥 Salary</option>
                        <option value="supplier">🏪 Supplier</option>
                        <option value="utility">⚡ Utility Bills</option>
                        <option value="rent">🏠 Rent</option>
                        <option value="maintenance">🔧 Maintenance</option>
                        <option value="other">📦 Other</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="payee">👤 Payee Name:</label>
                    <input type="text" id="payee" name="payee" placeholder="e.g., Ahmed Hassan, Fresh Foods Ltd" required>
                </div>
                <div class="form-group">
                    <label for="amount">💰 Amount (৳):</label>
                    <input type="number" step="0.01" min="0" id="amount" name="amount" placeholder="0.00" required>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label for="description">📄 Description:</label>
                <textarea id="description" name="description" placeholder="Payment description, invoice details, etc..." required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="payment_method">💳 Payment Method:</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cash">💵 Cash</option>
                        <option value="bank_transfer">🏦 Bank Transfer</option>
                        <option value="check">📝 Check</option>
                        <option value="mobile_banking">📱 Mobile Banking</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reference_number">🔗 Reference Number:</label>
                    <input type="text" id="reference_number" name="reference_number" placeholder="Transaction ID, Check Number, etc.">
                </div>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" name="add_payment" class="btn btn-primary">💾 Record Payment</button>
            </div>
        </form>
    </div>

    <h3>📋 Recent Payment Records</h3>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Payee</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Method</th>
                    <th>Amount (৳)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT payment_date, payee, description, amount, payment_type, payment_method, reference_number 
                        FROM payments 
                        ORDER BY payment_date DESC, id DESC 
                        LIMIT 15";
                $result = $conn->query($sql);
                
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $typeClass = 'type-' . str_replace(' ', '_', strtolower($row['payment_type']));
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars(date('M d, Y', strtotime($row['payment_date']))) . "</td>";
                        echo "<td><strong>" . htmlspecialchars($row['payee']) . "</strong></td>";
                        echo "<td><span class='payment-type-badge {$typeClass}'>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $row['payment_type']))) . "</span></td>";
                        echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                        echo "<td><span class='method-badge'>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $row['payment_method']))) . "</span></td>";
                        echo "<td style='font-weight: bold; color: #dc3545;'>৳" . number_format($row['amount'], 2) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align: center; color: #6c757d; padding: 2rem;'>📭 No payment records found. Record your first payment above!</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">Payment System</span>
  </footer>

</body>
</html>

<?php
// Close the database connection
if (isset($conn)) {
    $conn->close();
}
?>
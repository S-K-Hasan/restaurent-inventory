<?php
// Include the database connection file
include 'config.php';

// Get filter parameters
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Calculate summary statistics
function getSummaryStats($conn, $date_from, $date_to) {
    $stats = [
        'total_sales' => 0,
        'total_purchases' => 0, 
        'total_expenses' => 0,
        'total_payments' => 0,
        'sales_count' => 0,
        'profit' => 0
    ];
    
    // Sales summary
    $sales_sql = "SELECT COUNT(DISTINCT sale_id) as count, SUM(item_total) as total FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?";
    $stmt = $conn->prepare($sales_sql);
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stats['sales_count'] = $result['count'] ?? 0;
    $stats['total_sales'] = $result['total'] ?? 0;
    $stmt->close();
    
    // Purchases summary
    $purchases_sql = "SELECT SUM(total_price) as total FROM purchases WHERE purchase_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($purchases_sql);
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stats['total_purchases'] = $result['total'] ?? 0;
    $stmt->close();
    
    // Expenses summary
    $expenses_sql = "SELECT SUM(amount) as total FROM expenses WHERE expense_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($expenses_sql);
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stats['total_expenses'] = $result['total'] ?? 0;
    $stmt->close();
    
    // Payments summary
    $payments_sql = "SELECT SUM(amount) as total FROM payments WHERE payment_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($payments_sql);
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stats['total_payments'] = $result['total'] ?? 0;
    $stmt->close();
    
    // Calculate rough profit (sales - purchases - expenses)
    $stats['profit'] = $stats['total_sales'] - $stats['total_purchases'] - $stats['total_expenses'];
    
    return $stats;
}

$summary_stats = getSummaryStats($conn, $date_from, $date_to);
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — All Records</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .records-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }
    
    .record-section {
      background: white;
      border: 1px solid #e1e5e9;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .record-section h3 {
      background: #f8f9fa;
      margin: 0;
      padding: 15px 20px;
      border-bottom: 1px solid #e1e5e9;
      color: #495057;
      font-size: 1.1rem;
    }
    
    .record-table {
      width: 100%;
      font-size: 13px;
    }
    
    .record-table th,
    .record-table td {
      padding: 10px 15px;
      text-align: left;
      border-bottom: 1px solid #f1f3f4;
    }
    
    .record-table th {
      background: #f8f9fa;
      font-weight: 600;
      color: #495057;
      font-size: 12px;
      text-transform: uppercase;
    }
    
    .record-table tr:hover {
      background: #f8f9fa;
    }
    
    .amount-positive { color: #28a745; font-weight: 600; }
    .amount-negative { color: #dc3545; font-weight: 600; }
    .amount-neutral { color: #6c757d; font-weight: 600; }
    
    .filter-bar {
      background: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 2rem;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .filter-row {
      display: flex;
      gap: 15px;
      align-items: end;
      flex-wrap: wrap;
    }
    
    .filter-group {
      flex: 1;
      min-width: 150px;
    }
    
    .no-records {
      padding: 30px;
      text-align: center;
      color: #6c757d;
      font-style: italic;
    }
    
    .print-link {
      font-size: 11px;
      color: #007bff;
      text-decoration: none;
      margin-left: 8px;
    }
    
    .print-link:hover {
      text-decoration: underline;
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
    <a href="payment.php">Payment</a>
    <a href="deal.php">Deals</a>
    <a href="records.php" class="active">Records</a>
    <div class="searchbar">
      <input placeholder="Search records..." />
      <button class="btn">Search</button>
    </div>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip <?php echo $filter_type === 'all' ? 'active' : ''; ?>">
        <a href="?filter=all&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" style="color: inherit; text-decoration: none;">All Records</a>
      </div>
      <div class="chip <?php echo $filter_type === 'sales' ? 'active' : ''; ?>">
        <a href="?filter=sales&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" style="color: inherit; text-decoration: none;">Sales Only</a>
      </div>
      <div class="chip <?php echo $filter_type === 'purchases' ? 'active' : ''; ?>">
        <a href="?filter=purchases&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" style="color: inherit; text-decoration: none;">Purchases Only</a>
      </div>
      <div class="chip <?php echo $filter_type === 'expenses' ? 'active' : ''; ?>">
        <a href="?filter=expenses&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" style="color: inherit; text-decoration: none;">Expenses Only</a>
      </div>
    </div>
  </section>

  <main>
    <!-- Summary Statistics -->
    <div class="summary-cards">
        <div class="card">
            <h4>💰 Total Sales</h4>
            <p class="amount" style="color: #28a745;">৳<?php echo number_format($summary_stats['total_sales'], 2); ?></p>
        </div>
        <div class="card">
            <h4>🛒 Total Purchases</h4>
            <p class="amount" style="color: #dc3545;">৳<?php echo number_format($summary_stats['total_purchases'], 2); ?></p>
        </div>
        <div class="card">
            <h4>💸 Total Expenses</h4>
            <p class="amount" style="color: #fd7e14;">৳<?php echo number_format($summary_stats['total_expenses'], 2); ?></p>
        </div>
        <div class="card">
            <h4>📊 Net Profit</h4>
            <p class="amount" style="color: <?php echo $summary_stats['profit'] >= 0 ? '#28a745' : '#dc3545'; ?>;">৳<?php echo number_format($summary_stats['profit'], 2); ?></p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <form method="GET" action="">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="date_from">From Date:</label>
                    <input type="date" name="date_from" id="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="filter-group">
                    <label for="date_to">To Date:</label>
                    <input type="date" name="date_to" id="date_to" value="<?php echo $date_to; ?>">
                </div>
                <div class="filter-group">
                    <label for="filter">Record Type:</label>
                    <select name="filter" id="filter">
                        <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>All Records</option>
                        <option value="sales" <?php echo $filter_type === 'sales' ? 'selected' : ''; ?>>Sales Only</option>
                        <option value="purchases" <?php echo $filter_type === 'purchases' ? 'selected' : ''; ?>>Purchases Only</option>
                        <option value="expenses" <?php echo $filter_type === 'expenses' ? 'selected' : ''; ?>>Expenses Only</option>
                        <option value="payments" <?php echo $filter_type === 'payments' ? 'selected' : ''; ?>>Payments Only</option>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">Filter Records</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Records Grid -->
    <div class="records-grid">
        
        <?php if ($filter_type === 'all' || $filter_type === 'sales'): ?>
        <!-- Sales Records -->
        <div class="record-section">
            <h3>💰 Recent Sales</h3>
            <?php
            $sql_sales = "SELECT s.id, s.sale_id, s.sale_date, s.item_name, s.quantity, s.item_total 
                         FROM sales s 
                         WHERE DATE(s.sale_date) BETWEEN ? AND ?
                         ORDER BY s.sale_date DESC, s.id DESC 
                         LIMIT 10";
            $stmt = $conn->prepare($sql_sales);
            $stmt->bind_param("ss", $date_from, $date_to);
            $stmt->execute();
            $result_sales = $stmt->get_result();
            
            if ($result_sales->num_rows > 0) {
                echo '<table class="record-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>';
                while($row = $result_sales->fetch_assoc()) {
                    echo "<tr>
                            <td>" . date('M d', strtotime($row['sale_date'])) . "</td>
                            <td>" . htmlspecialchars($row['item_name']) . "</td>
                            <td>" . number_format($row['quantity'], 1) . "</td>
                            <td class='amount-positive'>৳" . number_format($row['item_total'], 2) . "</td>
                            <td><a href='receipt.php?type=sale&id=" . $row['id'] . "' target='_blank' class='print-link'>Print</a></td>
                          </tr>";
                }
                echo '</tbody></table>';
            } else {
                echo '<div class="no-records">No sales records found for this period.</div>';
            }
            $stmt->close();
            ?>
        </div>
        <?php endif; ?>

        <?php if ($filter_type === 'all' || $filter_type === 'purchases'): ?>
        <!-- Purchase Records -->
        <div class="record-section">
            <h3>🛒 Recent Purchases</h3>
            <?php
            $sql_purchases = "SELECT id, purchase_date, supplier_name, item_name, total_price 
                             FROM purchases 
                             WHERE purchase_date BETWEEN ? AND ?
                             ORDER BY purchase_date DESC, id DESC 
                             LIMIT 10";
            $stmt = $conn->prepare($sql_purchases);
            $stmt->bind_param("ss", $date_from, $date_to);
            $stmt->execute();
            $result_purchases = $stmt->get_result();
            
            if ($result_purchases->num_rows > 0) {
                echo '<table class="record-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>Item</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>';
                while($row = $result_purchases->fetch_assoc()) {
                    echo "<tr>
                            <td>" . date('M d', strtotime($row['purchase_date'])) . "</td>
                            <td>" . htmlspecialchars($row['supplier_name']) . "</td>
                            <td>" . htmlspecialchars($row['item_name']) . "</td>
                            <td class='amount-negative'>৳" . number_format($row['total_price'], 2) . "</td>
                            <td><a href='receipt.php?type=purchase&id=" . $row['id'] . "' target='_blank' class='print-link'>Print</a></td>
                          </tr>";
                }
                echo '</tbody></table>';
            } else {
                echo '<div class="no-records">No purchase records found for this period.</div>';
            }
            $stmt->close();
            ?>
        </div>
        <?php endif; ?>

        <?php if ($filter_type === 'all' || $filter_type === 'expenses'): ?>
        <!-- Expense Records -->
        <div class="record-section">
            <h3>💸 Recent Expenses</h3>
            <?php
            $sql_expenses = "SELECT id, expense_date, category, description, amount 
                            FROM expenses 
                            WHERE expense_date BETWEEN ? AND ?
                            ORDER BY expense_date DESC, id DESC 
                            LIMIT 10";
            $stmt = $conn->prepare($sql_expenses);
            $stmt->bind_param("ss", $date_from, $date_to);
            $stmt->execute();
            $result_expenses = $stmt->get_result();
            
            if ($result_expenses->num_rows > 0) {
                echo '<table class="record-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>';
                while($row = $result_expenses->fetch_assoc()) {
                    echo "<tr>
                            <td>" . date('M d', strtotime($row['expense_date'])) . "</td>
                            <td>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $row['category']))) . "</td>
                            <td>" . htmlspecialchars(substr($row['description'], 0, 30)) . "...</td>
                            <td class='amount-negative'>৳" . number_format($row['amount'], 2) . "</td>
                            <td><a href='receipt.php?type=expense&id=" . $row['id'] . "' target='_blank' class='print-link'>Print</a></td>
                          </tr>";
                }
                echo '</tbody></table>';
            } else {
                echo '<div class="no-records">No expense records found for this period.</div>';
            }
            $stmt->close();
            ?>
        </div>
        <?php endif; ?>

        <?php if ($filter_type === 'all' || $filter_type === 'payments'): ?>
        <!-- Payment Records -->
        <div class="record-section">
            <h3>💳 Recent Payments</h3>
            <?php
            $sql_payments = "SELECT id, payment_date, payee, payment_type, amount 
                            FROM payments 
                            WHERE payment_date BETWEEN ? AND ?
                            ORDER BY payment_date DESC, id DESC 
                            LIMIT 10";
            $stmt = $conn->prepare($sql_payments);
            $stmt->bind_param("ss", $date_from, $date_to);
            $stmt->execute();
            $result_payments = $stmt->get_result();
            
            if ($result_payments && $result_payments->num_rows > 0) {
                echo '<table class="record-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Payee</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>';
                while($row = $result_payments->fetch_assoc()) {
                    echo "<tr>
                            <td>" . date('M d', strtotime($row['payment_date'])) . "</td>
                            <td>" . htmlspecialchars($row['payee']) . "</td>
                            <td>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $row['payment_type']))) . "</td>
                            <td class='amount-negative'>৳" . number_format($row['amount'], 2) . "</td>
                            <td><a href='receipt.php?type=payment&id=" . $row['id'] . "' target='_blank' class='print-link'>Print</a></td>
                          </tr>";
                }
                echo '</tbody></table>';
            } else {
                echo '<div class="no-records">No payment records found for this period.</div>';
            }
            $stmt->close();
            ?>
        </div>
        <?php endif; ?>
        
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">All Records</span>
  </footer>

</body>
</html>

<?php

if (isset($conn)) {
    $conn->close();
}
?>
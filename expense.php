

<?php

include 'config.php';


if (isset($_POST['add_expense'])) {
    $expense_date = $_POST['expense_date'];
    $category = $conn->real_escape_string($_POST['category']);
    $description = $conn->real_escape_string($_POST['description']);
    $amount = floatval($_POST['amount']);
    
   
    $stmt = $conn->prepare("INSERT INTO expenses (expense_date, category, description, amount) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $expense_date, $category, $description, $amount);
    
    if ($stmt->execute()) {
        $success_message = "Expense recorded successfully!";
    } else {
        $error_message = "Error recording expense: " . $conn->error;
    }
    $stmt->close();
}

$current_month = date('Y-m');
$monthly_sql = "SELECT category, SUM(amount) as total FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = ? GROUP BY category";
$monthly_stmt = $conn->prepare($monthly_sql);
$monthly_stmt->bind_param("s", $current_month);
$monthly_stmt->execute();
$monthly_result = $monthly_stmt->get_result();

$monthly_total = 0;
$category_totals = [];
while ($row = $monthly_result->fetch_assoc()) {
    $category_totals[$row['category']] = $row['total'];
    $monthly_total += $row['total'];
}
$monthly_stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Expense Tracker</title>
  <link rel="stylesheet" href="styles.css" />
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
    <a href="expense.php" class="active">Expense</a>
    <a href="records.html">Records</a>
    <a href="reports.html">Reports</a>
    <a href="about.html">About</a>
    <div class="searchbar">
      <input placeholder="Search expenses..." />
      <button class="btn">Search</button>
    </div>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">All Expenses</div>
      <div class="chip">This Month</div>
      <div class="chip">This Week</div>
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
            <h4>📊 This Month's Total</h4>
            <p class="amount">৳<?php echo number_format($monthly_total, 2); ?></p>
        </div>
        <div class="card">
            <h4>🏠 Rent & Utilities</h4>
            <p class="amount">৳<?php echo number_format(($category_totals['rent'] ?? 0) + ($category_totals['utilities'] ?? 0), 2); ?></p>
        </div>
        <div class="card">
            <h4>👥 Salaries</h4>
            <p class="amount">৳<?php echo number_format($category_totals['salaries'] ?? 0, 2); ?></p>
        </div>
        <div class="card">
            <h4>📅 Daily Average</h4>
            <p class="amount">৳<?php echo number_format($monthly_total / max(1, date('j')), 2); ?></p>
        </div>
    </div>

    <div class="form-container">
        <h3>📝 Record New Expense</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="expense_date">📅 Date:</label>
                    <input type="date" id="expense_date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="category">🏷️ Category:</label>
                    <select id="category" name="category" required>
                        <option value="">Select Category</option>
                        <option value="rent">🏠 Rent</option>
                        <option value="utilities">⚡ Utilities (Electric/Gas/Water)</option>
                        <option value="salaries">👥 Salaries</option>
                        <option value="kitchen_supplies">🍴 Kitchen Supplies</option>
                        <option value="maintenance">🔧 Maintenance & Repairs</option>
                        <option value="marketing">📢 Marketing & Advertisement</option>
                        <option value="transportation">🚗 Transportation</option>
                        <option value="cleaning_supplies">🧹 Cleaning Supplies</option>
                        <option value="other">📦 Other</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label for="description">📄 Description:</label>
                <textarea id="description" name="description" placeholder="Detailed description of the expense..." required></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="amount">💰 Amount (৳):</label>
                    <input type="number" step="0.01" min="0" id="amount" name="amount" placeholder="0.00" required>
                </div>
                <div class="form-group" style="display: flex; align-items: end;">
                    <button type="submit" name="add_expense" class="btn btn-primary">💾 Record Expense</button>
                </div>
            </div>
        </form>
    </div>

    <h3>📋 Recent Expenses</h3>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Amount (৳)</th>
                </tr>
            </thead>
            <tbody>
                <?php
               
                $sql = "SELECT expense_date, category, description, amount FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 15";
                $result = $conn->query($sql);
                
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $categoryClass = 'category-' . str_replace(' ', '_', strtolower($row['category']));
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars(date('M d, Y', strtotime($row['expense_date']))) . "</td>";
                        echo "<td><span class='category-badge {$categoryClass}'>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $row['category']))) . "</span></td>";
                        echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                        echo "<td style='font-weight: bold; color: #ff636e;'>৳" . number_format($row['amount'], 2) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' style='text-align: center; color: #6c757d; padding: 2rem;'>📭 No expenses recorded yet. Add your first expense above!</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">Expense Tracker</span>
  </footer>

</body>
</html>

<?php

if (isset($conn)) {
    $conn->close();
}
?>
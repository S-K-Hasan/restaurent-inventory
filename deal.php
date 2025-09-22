<?php

include 'config.php';


if (isset($_POST['add_deal'])) {
    $deal_name = $conn->real_escape_string($_POST['deal_name']);
    $description = $conn->real_escape_string($_POST['description']);
    $deal_type = $conn->real_escape_string($_POST['deal_type']);
    $discount_percentage = floatval($_POST['discount_percentage']);
    $discount_amount = floatval($_POST['discount_amount']);
    $minimum_order = floatval($_POST['minimum_order']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $usage_limit = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
    
    
    $stmt = $conn->prepare("INSERT INTO deals (deal_name, description, deal_type, discount_percentage, discount_amount, minimum_order, start_date, end_date, usage_limit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdddssi", $deal_name, $description, $deal_type, $discount_percentage, $discount_amount, $minimum_order, $start_date, $end_date, $usage_limit);
    
    if ($stmt->execute()) {
        $success_message = "Deal created successfully!";
    } else {
        $error_message = "Error creating deal: " . $conn->error;
    }
    $stmt->close();
}


$stats_sql = "SELECT 
    COUNT(*) as total_deals,
    COUNT(CASE WHEN status = 'active' AND CURDATE() BETWEEN start_date AND end_date THEN 1 END) as active_deals,
    COUNT(CASE WHEN end_date < CURDATE() THEN 1 END) as expired_deals,
    SUM(times_used) as total_usage
FROM deals";

$stats_result = $conn->query($stats_sql);
$deal_stats = $stats_result->fetch_assoc();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Deals & Promotions</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .deal-type-badge {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 600;
      color: white;
      text-transform: uppercase;
    }
    .type-percentage { background: #28a745; }
    .type-fixed_amount { background: #007bff; }
    .type-buy_one_get_one { background: #ffc107; color: #212529; }
    .type-combo { background: #6f42c1; }
    
    .status-badge {
      padding: 4px 8px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 500;
    }
    .status-active { background: #d4edda; color: #155724; }
    .status-expired { background: #f8d7da; color: #721c24; }
    .status-inactive { background: #f8f9fa; color: #6c757d; }
    
    .discount-display {
      font-weight: bold;
      color: #ff636e;
      font-size: 1.1em;
    }
    
    .form-section {
      border: 1px solid #e1e5e9;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
      background: #f8f9fa;
    }
    
    .form-section h4 {
      margin-top: 0;
      color: #495057;
    }
  </style>
  <script>
    function toggleDiscountFields() {
      const dealType = document.getElementById('deal_type').value;
      const percentageGroup = document.getElementById('percentage_group');
      const amountGroup = document.getElementById('amount_group');
      
      if (dealType === 'percentage') {
        percentageGroup.style.display = 'block';
        amountGroup.style.display = 'none';
        document.getElementById('discount_amount').required = false;
        document.getElementById('discount_percentage').required = true;
      } else if (dealType === 'fixed_amount') {
        percentageGroup.style.display = 'none';
        amountGroup.style.display = 'block';
        document.getElementById('discount_percentage').required = false;
        document.getElementById('discount_amount').required = true;
      } else {
        percentageGroup.style.display = 'none';
        amountGroup.style.display = 'none';
        document.getElementById('discount_percentage').required = false;
        document.getElementById('discount_amount').required = false;
      }
    }
  </script>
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
    <a href="deal.php" class="active">Deals</a>
    <a href="records.html">Records</a>
    <div class="searchbar">
      <input placeholder="Search deals..." />
      <button class="btn">Search</button>
    </div>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">All Deals</div>
      <div class="chip">Active Deals</div>
      <div class="chip">Expired</div>
    </div>
  </section>

  <main>
    <?php if (isset($success_message)): ?>
        <div class="message success">✅ <?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="message error">❌ <?php echo $error_message; ?></div>
    <?php endif; ?>

    <!-- Deal Statistics Cards -->
    <div class="summary-cards">
        <div class="card">
            <h4>🎯 Total Deals</h4>
            <p class="amount"><?php echo $deal_stats['total_deals'] ?? 0; ?></p>
        </div>
        <div class="card">
            <h4>🔥 Active Deals</h4>
            <p class="amount" style="color: #28a745;"><?php echo $deal_stats['active_deals'] ?? 0; ?></p>
        </div>
        <div class="card">
            <h4>⏰ Expired Deals</h4>
            <p class="amount" style="color: #dc3545;"><?php echo $deal_stats['expired_deals'] ?? 0; ?></p>
        </div>
        <div class="card">
            <h4>📊 Total Usage</h4>
            <p class="amount"><?php echo $deal_stats['total_usage'] ?? 0; ?></p>
        </div>
    </div>

    <div class="form-container">
        <h3>🎁 Create New Deal/Promotion</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
            <div class="form-section">
                <h4>Basic Information</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="deal_name">🏷️ Deal Name:</label>
                        <input type="text" id="deal_name" name="deal_name" placeholder="e.g., Weekend Special, Happy Hour" required>
                    </div>
                    <div class="form-group">
                        <label for="deal_type">📋 Deal Type:</label>
                        <select id="deal_type" name="deal_type" onchange="toggleDiscountFields()" required>
                            <option value="">Select Deal Type</option>
                            <option value="percentage">📈 Percentage Discount</option>
                            <option value="fixed_amount">💰 Fixed Amount Off</option>
                            <option value="buy_one_get_one">🎁 Buy One Get One</option>
                            <option value="combo">🍽️ Combo Deal</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label for="description">📄 Description:</label>
                    <textarea id="description" name="description" placeholder="Detailed description of the deal..." required></textarea>
                </div>
            </div>
            
            <div class="form-section">
                <h4>Discount Details</h4>
                <div class="form-row">
                    <div class="form-group" id="percentage_group" style="display: none;">
                        <label for="discount_percentage">📈 Discount Percentage (%):</label>
                        <input type="number" step="0.01" min="0" max="100" id="discount_percentage" name="discount_percentage" placeholder="e.g., 15.00">
                    </div>
                    <div class="form-group" id="amount_group" style="display: none;">
                        <label for="discount_amount">💰 Discount Amount (৳):</label>
                        <input type="number" step="0.01" min="0" id="discount_amount" name="discount_amount" placeholder="e.g., 100.00">
                    </div>
                    <div class="form-group">
                        <label for="minimum_order">🛒 Minimum Order (৳):</label>
                        <input type="number" step="0.01" min="0" id="minimum_order" name="minimum_order" placeholder="e.g., 500.00" value="0">
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h4>Validity & Limits</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">📅 Start Date:</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">📅 End Date:</label>
                        <input type="date" id="end_date" name="end_date" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="usage_limit">🔢 Usage Limit (Optional):</label>
                    <input type="number" min="1" id="usage_limit" name="usage_limit" placeholder="Leave empty for unlimited usage">
                </div>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" name="add_deal" class="btn btn-primary">🎯 Create Deal</button>
            </div>
        </form>
    </div>

    <h3>🔥 All Deals & Promotions</h3>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Deal Name</th>
                    <th>Type</th>
                    <th>Discount</th>
                    <th>Min. Order</th>
                    <th>Valid Period</th>
                    <th>Usage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                
                $sql = "SELECT deal_name, description, deal_type, discount_percentage, discount_amount, 
                               minimum_order, start_date, end_date, usage_limit, times_used, status,
                               CASE 
                                   WHEN CURDATE() < start_date THEN 'upcoming'
                                   WHEN CURDATE() > end_date THEN 'expired' 
                                   ELSE 'active' 
                               END as current_status
                        FROM deals 
                        ORDER BY 
                            CASE 
                                WHEN CURDATE() BETWEEN start_date AND end_date THEN 1
                                WHEN CURDATE() < start_date THEN 2
                                ELSE 3
                            END,
                            start_date DESC";
                $result = $conn->query($sql);
                
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $typeClass = 'type-' . str_replace(' ', '_', strtolower($row['deal_type']));
                        $statusClass = 'status-' . $row['current_status'];
                        
                        
                        $discountDisplay = '';
                        if ($row['deal_type'] === 'percentage' && $row['discount_percentage'] > 0) {
                            $discountDisplay = $row['discount_percentage'] . '%';
                        } elseif ($row['deal_type'] === 'fixed_amount' && $row['discount_amount'] > 0) {
                            $discountDisplay = '৳' . number_format($row['discount_amount'], 0);
                        } else {
                            $discountDisplay = 'Special';
                        }
                        
                       
                        $usageDisplay = $row['times_used'];
                        if ($row['usage_limit']) {
                            $usageDisplay .= '/' . $row['usage_limit'];
                        }
                        
                        echo "<tr>";
                        echo "<td><strong>" . htmlspecialchars($row['deal_name']) . "</strong><br><small>" . htmlspecialchars($row['description']) . "</small></td>";
                        echo "<td><span class='deal-type-badge {$typeClass}'>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $row['deal_type']))) . "</span></td>";
                        echo "<td><span class='discount-display'>" . $discountDisplay . "</span></td>";
                        echo "<td>৳" . number_format($row['minimum_order'], 0) . "</td>";
                        echo "<td>" . date('M d', strtotime($row['start_date'])) . " - " . date('M d, Y', strtotime($row['end_date'])) . "</td>";
                        echo "<td>" . $usageDisplay . "</td>";
                        echo "<td><span class='status-badge {$statusClass}'>" . htmlspecialchars(ucfirst($row['current_status'])) . "</span></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' style='text-align: center; color: #6c757d; padding: 2rem;'>🎁 No deals created yet. Create your first deal above!</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">Deals & Promotions</span>
  </footer>

</body>
</html>

<?php

if (isset($conn)) {
    $conn->close();
}
?>
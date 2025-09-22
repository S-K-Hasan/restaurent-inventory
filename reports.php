<?php
// Include the database connection file
include 'config.php';

// Get date parameters
$report_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$report_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Daily Reports Function
function getDailyReport($conn, $date) {
    $report = [];
    
    // Daily Sales
    $sql = "SELECT COUNT(DISTINCT sale_id) as sales_count, SUM(item_total) as total_sales FROM sales WHERE DATE(sale_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $report['sales'] = $result;
    $stmt->close();
    
    // Daily Expenses
    $sql = "SELECT COUNT(*) as expense_count, SUM(amount) as total_expenses FROM expenses WHERE expense_date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $report['expenses'] = $result;
    $stmt->close();
    
    // Daily Purchases
    $sql = "SELECT COUNT(*) as purchase_count, SUM(total_price) as total_purchases FROM purchases WHERE purchase_date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $report['purchases'] = $result;
    $stmt->close();
    
    return $report;
}

// Monthly Reports Function
function getMonthlyReport($conn, $month) {
    $report = [];
    $year_month = explode('-', $month);
    
    // Monthly totals
    $sql = "SELECT 
                COUNT(DISTINCT sale_id) as sales_count, 
                SUM(item_total) as total_sales,
                AVG(item_total) as avg_sale
            FROM sales 
            WHERE YEAR(sale_date) = ? AND MONTH(sale_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $year_month[0], $year_month[1]);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $report['sales'] = $result;
    $stmt->close();
    
    // Monthly expenses
    $sql = "SELECT SUM(amount) as total_expenses FROM expenses WHERE YEAR(expense_date) = ? AND MONTH(expense_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $year_month[0], $year_month[1]);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $report['expenses'] = $result;
    $stmt->close();
    
    // Monthly purchases
    $sql = "SELECT SUM(total_price) as total_purchases FROM purchases WHERE YEAR(purchase_date) = ? AND MONTH(purchase_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $year_month[0], $year_month[1]);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $report['purchases'] = $result;
    $stmt->close();
    
    // Top selling items
    $sql = "SELECT item_name, SUM(quantity) as total_quantity, SUM(item_total) as total_revenue 
            FROM sales 
            WHERE YEAR(sale_date) = ? AND MONTH(sale_date) = ?
            GROUP BY item_name 
            ORDER BY total_revenue DESC 
            LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $year_month[0], $year_month[1]);
    $stmt->execute();
    $result = $stmt->get_result();
    $report['top_items'] = [];
    while($row = $result->fetch_assoc()) {
        $report['top_items'][] = $row;
    }
    $stmt->close();
    
    return $report;
}

// Get reports
$daily_report = getDailyReport($conn, $report_date);
$monthly_report = getMonthlyReport($conn, $report_month);

// Calculate profit/loss
$total_revenue = $monthly_report['sales']['total_sales'] ?? 0;
$total_costs = ($monthly_report['expenses']['total_expenses'] ?? 0) + ($monthly_report['purchases']['total_purchases'] ?? 0);
$net_profit = $total_revenue - $total_costs;
$profit_margin = $total_revenue > 0 ? ($net_profit / $total_revenue) * 100 : 0;
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Business Reports</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .reports-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }
    
    .report-card {
      background: white;
      border: 1px solid #e1e5e9;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .report-card h3 {
      margin-top: 0;
      color: #495057;
      border-bottom: 2px solid #ff636e;
      padding-bottom: 10px;
      margin-bottom: 15px;
    }
    
    .metric-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 10px;
      padding: 8px 0;
      border-bottom: 1px dotted #e9ecef;
    }
    
    .metric-label {
      font-weight: 600;
      color: #6c757d;
    }
    
    .metric-value {
      font-weight: bold;
    }
    
    .positive { color: #28a745; }
    .negative { color: #dc3545; }
    .neutral { color: #6c757d; }
    
    .profit-card {
      background: linear-gradient(135deg, #28a745, #20c997);
      color: white;
    }
    
    .profit-card.loss {
      background: linear-gradient(135deg, #dc3545, #fd7e14);
    }
    
    .profit-card h3 {
      border-bottom-color: rgba(255,255,255,0.3);
      color: white;
    }
    
    .top-items-list {
      list-style: none;
      padding: 0;
    }
    
    .top-items-list li {
      display: flex;
      justify-content: space-between;
      padding: 8px 12px;
      margin-bottom: 8px;
      background: #f8f9fa;
      border-radius: 6px;
      border-left: 4px solid #ff636e;
    }
    
    .item-name {
      font-weight: 600;
    }
    
    .item-stats {
      text-align: right;
      font-size: 0.9em;
    }
    
    .filter-controls {
      background: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 2rem;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .controls-row {
      display: flex;
      gap: 15px;
      align-items: end;
      flex-wrap: wrap;
    }
    
    .control-group {
      flex: 1;
      min-width: 150px;
    }
    
    .big-number {
      font-size: 2rem;
      font-weight: bold;
      margin: 10px 0;
    }
    
    .comparison-badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 12px;
      font-size: 12px;
      font-weight: 600;
      margin-left: 8px;
    }
    
    .trend-up {
      background: #d4edda;
      color: #155724;
    }
    
    .trend-down {
      background: #f8d7da;
      color: #721c24;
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
    <a href="records.php">Records</a>
    <a href="reports.php" class="active">Reports</a>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">Business Reports</div>
      <div class="chip">Financial Analysis</div>
      <div class="chip">Performance Metrics</div>
    </div>
  </section>

  <main>
    <h2 style="text-align: center; margin-bottom: 2rem;">📊 Business Intelligence Dashboard</h2>

    <!-- Filter Controls -->
    <div class="filter-controls">
        <form method="GET" action="">
            <div class="controls-row">
                <div class="control-group">
                    <label for="report_date">Daily Report Date:</label>
                    <input type="date" name="date" id="report_date" value="<?php echo $report_date; ?>">
                </div>
                <div class="control-group">
                    <label for="report_month">Monthly Report:</label>
                    <input type="month" name="month" id="report_month" value="<?php echo $report_month; ?>">
                </div>
                <div class="control-group">
                    <button type="submit" class="btn btn-primary">Update Reports</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Key Performance Indicators -->
    <div class="summary-cards">
        <div class="card">
            <h4>💰 Today's Sales</h4>
            <p class="amount positive">৳<?php echo number_format($daily_report['sales']['total_sales'] ?? 0, 2); ?></p>
            <small><?php echo $daily_report['sales']['sales_count'] ?? 0; ?> transactions</small>
        </div>
        <div class="card">
            <h4>📈 Monthly Revenue</h4>
            <p class="amount positive">৳<?php echo number_format($total_revenue, 2); ?></p>
            <small><?php echo $monthly_report['sales']['sales_count'] ?? 0; ?> total sales</small>
        </div>
        <div class="card <?php echo $net_profit >= 0 ? 'profit-card' : 'profit-card loss'; ?>">
            <h4>🎯 Net Profit</h4>
            <p class="amount">৳<?php echo number_format($net_profit, 2); ?></p>
            <small>Margin: <?php echo number_format($profit_margin, 1); ?>%</small>
        </div>
        <div class="card">
            <h4>📊 Avg. Sale Value</h4>
            <p class="amount neutral">৳<?php echo number_format($monthly_report['sales']['avg_sale'] ?? 0, 2); ?></p>
            <small>Per transaction</small>
        </div>
    </div>

    <!-- Detailed Reports Grid -->
    <div class="reports-grid">
        
        <!-- Daily Report -->
        <div class="report-card">
            <h3>📅 Daily Report - <?php echo date('F d, Y', strtotime($report_date)); ?></h3>
            
            <div class="metric-row">
                <span class="metric-label">Sales Revenue:</span>
                <span class="metric-value positive">৳<?php echo number_format($daily_report['sales']['total_sales'] ?? 0, 2); ?></span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Number of Sales:</span>
                <span class="metric-value neutral"><?php echo $daily_report['sales']['sales_count'] ?? 0; ?> transactions</span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Daily Expenses:</span>
                <span class="metric-value negative">৳<?php echo number_format($daily_report['expenses']['total_expenses'] ?? 0, 2); ?></span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Daily Purchases:</span>
                <span class="metric-value negative">৳<?php echo number_format($daily_report['purchases']['total_purchases'] ?? 0, 2); ?></span>
            </div>
            
            <?php 
            $daily_profit = ($daily_report['sales']['total_sales'] ?? 0) - ($daily_report['expenses']['total_expenses'] ?? 0) - ($daily_report['purchases']['total_purchases'] ?? 0);
            ?>
            <div class="metric-row" style="border-top: 2px solid #dee2e6; padding-top: 10px; margin-top: 10px;">
                <span class="metric-label"><strong>Daily Profit:</strong></span>
                <span class="metric-value <?php echo $daily_profit >= 0 ? 'positive' : 'negative'; ?>">
                    <strong>৳<?php echo number_format($daily_profit, 2); ?></strong>
                </span>
            </div>
        </div>

        <!-- Monthly Financial Summary -->
        <div class="report-card">
            <h3>📊 Monthly Summary - <?php echo date('F Y', strtotime($report_month . '-01')); ?></h3>
            
            <div class="metric-row">
                <span class="metric-label">Total Revenue:</span>
                <span class="metric-value positive">৳<?php echo number_format($total_revenue, 2); ?></span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Total Expenses:</span>
                <span class="metric-value negative">৳<?php echo number_format($monthly_report['expenses']['total_expenses'] ?? 0, 2); ?></span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Total Purchases:</span>
                <span class="metric-value negative">৳<?php echo number_format($monthly_report['purchases']['total_purchases'] ?? 0, 2); ?></span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Total Costs:</span>
                <span class="metric-value negative">৳<?php echo number_format($total_costs, 2); ?></span>
            </div>
            
            <div class="metric-row" style="border-top: 2px solid #dee2e6; padding-top: 10px; margin-top: 10px;">
                <span class="metric-label"><strong>Net Profit/Loss:</strong></span>
                <span class="metric-value <?php echo $net_profit >= 0 ? 'positive' : 'negative'; ?>">
                    <strong>৳<?php echo number_format($net_profit, 2); ?></strong>
                </span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Profit Margin:</span>
                <span class="metric-value neutral"><?php echo number_format($profit_margin, 1); ?>%</span>
            </div>
        </div>

        <!-- Top Selling Items -->
        <div class="report-card">
            <h3>🔥 Top Selling Items</h3>
            
            <?php if (!empty($monthly_report['top_items'])): ?>
                <ul class="top-items-list">
                    <?php foreach ($monthly_report['top_items'] as $index => $item): ?>
                        <li>
                            <div>
                                <span class="item-name"><?php echo ($index + 1) . '. ' . htmlspecialchars($item['item_name']); ?></span>
                            </div>
                            <div class="item-stats">
                                <div><?php echo number_format($item['total_quantity'], 0); ?> sold</div>
                                <div style="color: #28a745; font-weight: 600;">৳<?php echo number_format($item['total_revenue'], 2); ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p style="text-align: center; color: #6c757d; font-style: italic; padding: 20px;">No sales data available for this period.</p>
            <?php endif; ?>
        </div>

        <!-- Performance Insights -->
        <div class="report-card">
            <h3>🎯 Performance Insights</h3>
            
            <?php
            $avg_daily_sales = $monthly_report['sales']['sales_count'] > 0 ? $total_revenue / date('j') : 0;
            $cost_percentage = $total_revenue > 0 ? ($total_costs / $total_revenue) * 100 : 0;
            ?>
            
            <div class="metric-row">
                <span class="metric-label">Average Daily Sales:</span>
                <span class="metric-value positive">৳<?php echo number_format($avg_daily_sales, 2); ?></span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Cost Percentage:</span>
                <span class="metric-value <?php echo $cost_percentage > 70 ? 'negative' : ($cost_percentage > 50 ? 'neutral' : 'positive'); ?>">
                    <?php echo number_format($cost_percentage, 1); ?>%
                </span>
            </div>
            
            <div class="metric-row">
                <span class="metric-label">Break-even Point:</span>
                <span class="metric-value neutral">৳<?php echo number_format($total_costs, 2); ?></span>
            </div>
            
            <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 6px; font-size: 0.9em;">
                <?php if ($profit_margin > 15): ?>
                    <strong style="color: #28a745;">✅ Excellent Performance!</strong><br>
                    Your profit margin is healthy at <?php echo number_format($profit_margin, 1); ?>%.
                <?php elseif ($profit_margin > 5): ?>
                    <strong style="color: #ffc107;">⚠️ Moderate Performance</strong><br>
                    Consider optimizing costs to improve the <?php echo number_format($profit_margin, 1); ?>% margin.
                <?php elseif ($profit_margin > 0): ?>
                    <strong style="color: #fd7e14;">📉 Low Profitability</strong><br>
                    Focus on reducing costs or increasing sales volume.
                <?php else: ?>
                    <strong style="color: #dc3545;">🚨 Operating at Loss</strong><br>
                    Immediate action needed to reduce costs or boost revenue.
                <?php endif; ?>
            </div>
        </div>
        
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">Business Reports</span>
  </footer>

</body>
</html>

<?php
// Close the database connection
if (isset($conn)) {
    $conn->close();
}
?>
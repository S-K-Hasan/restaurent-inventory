<?php

include 'config.php';


$table_name = isset($_GET['table_name']) ? $_GET['table_name'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;


$allowed_tables = [
    'stocks' => [
        'name' => 'Stock Inventory',
        'icon' => '📦',
        'search_columns' => ['item_name'],
        'currency_columns' => ['price']
    ],
    'purchases' => [
        'name' => 'Purchase Records', 
        'icon' => '🛒',
        'search_columns' => ['supplier_name', 'item_name'],
        'currency_columns' => ['unit_price', 'total_price']
    ],
    'sales' => [
        'name' => 'Sales Transactions',
        'icon' => '💰',
        'search_columns' => ['item_name', 'sale_id'],
        'currency_columns' => ['price', 'item_total']
    ],
    'expenses' => [
        'name' => 'Expense Records',
        'icon' => '💸',
        'search_columns' => ['category', 'description'],
        'currency_columns' => ['amount']
    ],
    'attendance' => [
        'name' => 'Employee Attendance',
        'icon' => '👥',
        'search_columns' => ['employee_name'],
        'currency_columns' => []
    ],
    'payments' => [
        'name' => 'Payment Records',
        'icon' => '💳',
        'search_columns' => ['payee', 'description'],
        'currency_columns' => ['amount']
    ],
    'deals' => [
        'name' => 'Deals & Promotions',
        'icon' => '🎁',
        'search_columns' => ['deal_name', 'description'],
        'currency_columns' => ['discount_amount', 'minimum_order']
    ],
    'employees' => [
        'name' => 'Employees',
        'icon' => '👤',
        'search_columns' => ['employee_name', 'position'],
        'currency_columns' => ['salary']
    ]
];

$table_data = null;
$total_records = 0;
$columns = [];

if ($table_name && array_key_exists($table_name, $allowed_tables)) {
    // Build search condition
    $search_condition = '';
    $search_params = [];
    $param_types = '';
    
    if ($search && !empty($allowed_tables[$table_name]['search_columns'])) {
        $search_parts = [];
        foreach ($allowed_tables[$table_name]['search_columns'] as $column) {
            $search_parts[] = "$column LIKE ?";
            $search_params[] = "%$search%";
            $param_types .= 's';
        }
        $search_condition = 'WHERE ' . implode(' OR ', $search_parts);
    }
    
    
    $count_sql = "SELECT COUNT(*) as total FROM `$table_name` $search_condition";
    if ($search_params) {
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->bind_param($param_types, ...$search_params);
        $count_stmt->execute();
        $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
        $count_stmt->close();
    } else {
        $total_records = $conn->query($count_sql)->fetch_assoc()['total'];
    }
    
    
    $sql = "SELECT * FROM `$table_name` $search_condition ORDER BY id DESC LIMIT ? OFFSET ?";
    $all_params = array_merge($search_params, [$limit, $offset]);
    $all_param_types = $param_types . 'ii';
    
    if ($search_params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($all_param_types, ...$all_params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $stmt = $conn->prepare("SELECT * FROM `$table_name` ORDER BY id DESC LIMIT ? OFFSET ?");
        $stmt->bind_param('ii', $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
    }
    
    if ($result && $result->num_rows > 0) {
        
        $field_info = $result->fetch_fields();
        foreach ($field_info as $field) {
            $columns[] = $field->name;
        }
        
        
        $table_data = [];
        while($row = $result->fetch_assoc()) {
            $table_data[] = $row;
        }
    }
    
    if (isset($stmt)) {
        $stmt->close();
    }
}


$total_pages = $total_records > 0 ? ceil($total_records / $limit) : 0;
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Table Data Lookup</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .lookup-controls {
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
    
    .table-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 2rem;
    }
    
    .table-option {
      background: white;
      border: 2px solid #e1e5e9;
      border-radius: 8px;
      padding: 15px;
      text-align: center;
      text-decoration: none;
      color: #495057;
      transition: all 0.2s ease;
      cursor: pointer;
    }
    
    .table-option:hover {
      border-color: #ff636e;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(255, 99, 110, 0.15);
      color: #ff636e;
    }
    
    .table-option.active {
      border-color: #ff636e;
      background: #fff5f5;
      color: #ff636e;
    }
    
    .table-option .icon {
      font-size: 2rem;
      margin-bottom: 8px;
      display: block;
    }
    
    .data-table-container {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .table-header {
      background: #f8f9fa;
      padding: 15px 20px;
      border-bottom: 1px solid #e1e5e9;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .data-table {
      width: 100%;
      font-size: 13px;
    }
    
    .data-table th,
    .data-table td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #f1f3f4;
      max-width: 200px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    
    .data-table th {
      background: #f8f9fa;
      font-weight: 600;
      color: #495057;
      font-size: 12px;
      text-transform: uppercase;
      position: sticky;
      top: 0;
    }
    
    .data-table tr:hover {
      background: #f8f9fa;
    }
    
    .currency-value {
      font-weight: 600;
      color: #ff636e;
    }
    
    .pagination {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 10px;
      margin-top: 20px;
      padding: 20px;
    }
    
    .pagination a,
    .pagination span {
      padding: 8px 12px;
      border: 1px solid #dee2e6;
      color: #495057;
      text-decoration: none;
      border-radius: 4px;
    }
    
    .pagination a:hover {
      background: #e9ecef;
    }
    
    .pagination .active {
      background: #ff636e;
      color: white;
      border-color: #ff636e;
    }
    
    .no-data {
      text-align: center;
      padding: 40px;
      color: #6c757d;
      font-style: italic;
    }
    
    .record-count {
      font-size: 0.9em;
      color: #6c757d;
    }
    
    .export-btn {
      background: #28a745;
      color: white;
      padding: 8px 15px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      text-decoration: none;
      font-size: 12px;
    }
    
    .export-btn:hover {
      background: #218838;
      color: white;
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
    <a href="reports.php">Reports</a>
    <a href="tables.php" class="active">Tables</a>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">Data Tables</div>
      <div class="chip">Database Lookup</div>
      <div class="chip">Export Data</div>
    </div>
  </section>

  <main>
    <h2 style="text-align: center; margin-bottom: 2rem;">🗂️ Database Table Lookup</h2>

    <?php if (!$table_name): ?>
    <div class="table-grid">
        <?php foreach ($allowed_tables as $table => $info): ?>
            <a href="?table_name=<?php echo $table; ?>" class="table-option">
                <span class="icon"><?php echo $info['icon']; ?></span>
                <strong><?php echo $info['name']; ?></strong>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

 
    <?php if ($table_name && array_key_exists($table_name, $allowed_tables)): ?>
    <div class="lookup-controls">
        <form method="GET" action="">
            <input type="hidden" name="table_name" value="<?php echo htmlspecialchars($table_name); ?>">
            <div class="controls-row">
                <div class="control-group">
                    <label>Selected Table:</label>
                    <select name="table_name" onchange="this.form.submit()">
                        <?php foreach ($allowed_tables as $table => $info): ?>
                            <option value="<?php echo $table; ?>" <?php echo $table === $table_name ? 'selected' : ''; ?>>
                                <?php echo $info['icon'] . ' ' . $info['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="control-group">
                    <label for="search">Search:</label>
                    <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search in table...">
                </div>
                <div class="control-group">
                    <label for="limit">Show:</label>
                    <select name="limit" id="limit">
                        <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25 records</option>
                        <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50 records</option>
                        <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100 records</option>
                        <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200 records</option>
                    </select>
                </div>
                <div class="control-group">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="data-table-container">
        <div class="table-header">
            <h3><?php echo $allowed_tables[$table_name]['icon'] . ' ' . $allowed_tables[$table_name]['name']; ?></h3>
            <div>
                <span class="record-count">
                    Showing <?php echo min($limit, $total_records); ?> of <?php echo $total_records; ?> records
                </span>
            </div>
        </div>

        <?php if ($table_data && count($table_data) > 0): ?>
        <div style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php foreach ($columns as $column): ?>
                            <th><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $column))); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($table_data as $row): ?>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <td>
                                    <?php 
                                    $value = $row[$column] ?? '';
                                    
                                    
                                    if (in_array($column, $allowed_tables[$table_name]['currency_columns']) && is_numeric($value) && $value > 0) {
                                        echo '<span class="currency-value">৳' . number_format($value, 2) . '</span>';
                                    }
                                   
                                    elseif (strpos($column, 'date') !== false && $value) {
                                        echo date('M d, Y', strtotime($value));
                                    }
                                    
                                    elseif (strpos($column, 'time') !== false && $value && $value !== '00:00:00') {
                                        echo date('H:i', strtotime($value));
                                    }
                                    
                                    elseif (in_array($column, ['status']) && $value) {
                                        echo '<span style="padding: 2px 6px; background: #e9ecef; border-radius: 3px; font-size: 11px;">' . htmlspecialchars(ucfirst($value)) . '</span>';
                                    }
                                   
                                    else {
                                        echo htmlspecialchars($value);
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?table_name=<?php echo $table_name; ?>&search=<?php echo urlencode($search); ?>&limit=<?php echo $limit; ?>&page=<?php echo $page-1; ?>">Previous</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="active"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?table_name=<?php echo $table_name; ?>&search=<?php echo urlencode($search); ?>&limit=<?php echo $limit; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?table_name=<?php echo $table_name; ?>&search=<?php echo urlencode($search); ?>&limit=<?php echo $limit; ?>&page=<?php echo $page+1; ?>">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php elseif ($table_name): ?>
            <div class="no-data">
                <?php if ($search): ?>
                    No records found matching "<?php echo htmlspecialchars($search); ?>"
                <?php else: ?>
                    No data available in this table.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">Table Lookup</span>
  </footer>

</body>
</html>

<?php

if (isset($conn)) {
    $conn->close();
}
?>
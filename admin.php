<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Dashboard</title>
  <link rel="stylesheet" href="styles.css" />
    <style>
 .menubar .btn {
  background: #ffffff;
  border: none;
  padding: 6px 12px;
  cursor: pointer;
  display:inline-flex; align-items:center; justify-content:center;
  height:36px; padding:0 .9rem; border-radius:.45rem;
  border:1px solid #d0d4db; background:#fff; cursor:pointer;
  font-weight:600;
} 
 
.menubar .btn:hover {
  background: rgba(255, 99, 110, 1);
  color: #fff; 
}

  </style>
</head>
<body>
  <div class="titlebar">Restaurant Management System</div>
  <nav class="menubar">
    <a href="#">File</a><a href="admin.php" class="active">Home</a>
     <!--  <a href="management.html">Management</a>  -->
    <a href="stock.php">Stock</a>
    <a href="purchase.php">Purchase</a>
    <a href="pos.php">POS</a>
    <a href="expense.php">Expense</a>
    <a href="records.php">Records</a>
    <a href="reports.php">Reports</a>
    <a href="about.html">About</a>
    <div class="searchbar right">
      <input placeholder="Search..." /></div>
    <button class="btn">Search</button>

  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">Pick Up</div>
      <div class="chip">Dine In</div>
      <div class="chip">Delivery</div>
    </div>
  </section>

  <main style="padding:1rem 1rem 4rem">
    <h2 style="text-align:center; letter-spacing:.03em">QUICK LINKS</h2>
    <div class="quick-links">
      <a class="quick-card" href="stock.php"><div class="icon">📦</div>Stock</a>
      <a class="quick-card" href="purchase.php"><div class="icon">🧺</div>Purchase</a>
      <a class="quick-card" href="pos.php"><div class="icon">🛒</div>Sale (POS)</a>
      <a class="quick-card" href="attendence.php"><div class="icon">🗓️</div>Attendance</a>
      <a class="quick-card" href="payment.php"><div class="icon">💵</div>Payment</a>
      <a class="quick-card" href="deal.php"><div class="icon">🍔</div>Deal</a>
      <a class="quick-card" href="receipt.php"><div class="icon">🧾</div>Print Preview</a>
      <a class="quick-card" href="tables.php"><div class="icon">🗂️</div>Table Lookup</a>
      <a class="quick-card" href="records.php"><div class="icon">🗂️</div>Records</a>
      <a class="quick-card" href="reports.php"><div class="icon">📈</div>Reports</a>
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">…Safe</span>
  </footer>
</body>
</html>

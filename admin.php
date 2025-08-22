<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Dashboard</title>
  <link rel="stylesheet" href="styles.css" />
</head>
<body>
  <div class="titlebar">Restaurant Management System</div>
  <nav class="menubar">
    <a href="#">File</a><a href="admin.php" class="active">Home</a><a href="management.html">Management</a>
    <a href="stock.html">Stock</a><a href="purchase.html">Purchase</a><a href="pos.html">POS</a>
    <a href="expense.html">Expense</a><a href="records.html">Records</a><a href="reports.html">Reports</a><a href="about.html">About</a>
    <div class="searchbar right"><input placeholder="Search..." /></div>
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
      <a class="quick-card" href="stock.html"><div class="icon">📦</div>Stock</a>
      <a class="quick-card" href="purchase.html"><div class="icon">🧺</div>Purchase</a>
      <a class="quick-card" href="pos.html"><div class="icon">🛒</div>Sale (POS)</a>
      <a class="quick-card" href="attendance.html"><div class="icon">🗓️</div>Attendance</a>
      <a class="quick-card" href="payment.html"><div class="icon">💵</div>Payment</a>
      <a class="quick-card" href="deal.html"><div class="icon">🍔</div>Deal</a>
      <a class="quick-card" href="receipt.html"><div class="icon">🧾</div>Print Preview</a>
      <a class="quick-card" href="tables.html"><div class="icon">🪑</div>Table Lookup</a>
      <a class="quick-card" href="records.html"><div class="icon">🗂️</div>Records</a>
      <a class="quick-card" href="reports.html"><div class="icon">📈</div>Reports</a>
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">…Safe</span>
  </footer>
</body>
</html>

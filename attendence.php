<?php

include 'config.php';

if (isset($_POST['record_attendance'])) {
    $employee_name = $conn->real_escape_string($_POST['employee_name']);
    $attendance_date = $_POST['attendance_date'];
    $time_in = $_POST['time_in'];
    $time_out = !empty($_POST['time_out']) ? $_POST['time_out'] : null;
    $notes = $conn->real_escape_string($_POST['notes']);
    
 
    $check_sql = "SELECT id FROM attendance WHERE employee_name = ? AND attendance_date = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ss", $employee_name, $attendance_date);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
       
        if ($time_out) {
            $update_sql = "UPDATE attendance SET time_out = ?, notes = ? WHERE employee_name = ? AND attendance_date = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssss", $time_out, $notes, $employee_name, $attendance_date);
            
            if ($update_stmt->execute()) {
                $success_message = "Attendance updated successfully!";
            } else {
                $error_message = "Error updating attendance: " . $conn->error;
            }
            $update_stmt->close();
        } else {
            $error_message = "Attendance already recorded for this employee on this date!";
        }
    } else {
       
        $stmt = $conn->prepare("INSERT INTO attendance (employee_name, attendance_date, time_in, time_out, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $employee_name, $attendance_date, $time_in, $time_out, $notes);
        
        if ($stmt->execute()) {
            $success_message = "Attendance recorded successfully!";
        } else {
            $error_message = "Error recording attendance: " . $conn->error;
        }
        $stmt->close();
    }
    $check_stmt->close();
}


$today = date('Y-m-d');
$today_stats_sql = "SELECT 
    COUNT(*) as total_employees,
    COUNT(CASE WHEN time_in IS NOT NULL THEN 1 END) as present_count,
    COUNT(CASE WHEN time_in > '09:30:00' THEN 1 END) as late_count,
    AVG(working_hours) as avg_hours
FROM attendance 
WHERE attendance_date = ?";

$today_stmt = $conn->prepare($today_stats_sql);
$today_stmt->bind_param("s", $today);
$today_stmt->execute();
$today_result = $today_stmt->get_result();
$today_stats = $today_result->fetch_assoc();
$today_stmt->close();


$employees_sql = "SELECT employee_name, position FROM employees WHERE status = 'active' ORDER BY employee_name";
$employees_result = $conn->query($employees_sql);
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Restaurant Management System — Attendance</title>
  <link rel="stylesheet" href="styles.css" />
  <style>
    .time-display {
      background: #f8f9fa;
      padding: 1rem;
      border-radius: 8px;
      text-align: center;
      font-family: 'Courier New', monospace;
      font-size: 1.2rem;
      font-weight: bold;
      color: #495057;
      margin-bottom: 1rem;
    }
    .status-present { color: #28a745; }
    .status-late { color: #fd7e14; }
    .status-absent { color: #dc3545; }
  </style>
  <script>
    function updateClock() {
      const now = new Date();
      const timeString = now.toLocaleTimeString();
      const dateString = now.toLocaleDateString('en-GB', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
      });
      document.getElementById('currentDateTime').innerHTML = 
        `${dateString}<br><span style="font-size: 1.5em; color: #ff636e;">${timeString}</span>`;
    }
    
    function setCurrentTime(field) {
      const now = new Date();
      const timeString = now.toTimeString().slice(0, 5);
      document.getElementById(field).value = timeString;
    }
    
    setInterval(updateClock, 1000);
    window.onload = updateClock;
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
    <a href="records.html">Records</a>
    <a href="reports.html">Reports</a>
    <a href="attendance.php" class="active">Attendance</a>
    <div class="searchbar">
      <input placeholder="Search employees..." />
      <button class="btn">Search</button>
    </div>
  </nav>

  <section class="strip">
    <div class="chips">
      <div class="chip active">Today's Attendance</div>
      <div class="chip">This Week</div>
      <div class="chip">This Month</div>
    </div>
  </section>

  <main>
    <?php if (isset($success_message)): ?>
        <div class="message success">✅ <?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="message error">❌ <?php echo $error_message; ?></div>
    <?php endif; ?>

  
    <div class="time-display" id="currentDateTime"></div>

    <div class="summary-cards">
        <div class="card">
            <h4>👥 Total Employees</h4>
            <p class="amount"><?php echo $today_stats['total_employees'] ?? 0; ?></p>
        </div>
        <div class="card">
            <h4>✅ Present Today</h4>
            <p class="amount" style="color: #28a745;"><?php echo $today_stats['present_count'] ?? 0; ?></p>
        </div>
        <div class="card">
            <h4>⏰ Late Arrivals</h4>
            <p class="amount" style="color: #fd7e14;"><?php echo $today_stats['late_count'] ?? 0; ?></p>
        </div>
        <div class="card">
            <h4>📊 Avg Working Hours</h4>
            <p class="amount"><?php echo number_format($today_stats['avg_hours'] ?? 0, 1); ?>h</p>
        </div>
    </div>

    <div class="form-container">
        <h3>📝 Record Employee Attendance</h3>
        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="employee_name">👤 Employee Name:</label>
                    <select id="employee_name" name="employee_name" required>
                        <option value="">Select Employee</option>
                        <?php
                        if ($employees_result && $employees_result->num_rows > 0) {
                            while($employee = $employees_result->fetch_assoc()) {
                                echo "<option value='" . htmlspecialchars($employee['employee_name']) . "'>" 
                                     . htmlspecialchars($employee['employee_name']) . " (" . htmlspecialchars($employee['position']) . ")</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="attendance_date">📅 Date:</label>
                    <input type="date" id="attendance_date" name="attendance_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="time_in">🕘 Time In:</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="time" id="time_in" name="time_in" required style="flex: 1;">
                        <button type="button" class="btn" onclick="setCurrentTime('time_in')">Now</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="time_out">🕔 Time Out:</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="time" id="time_out" name="time_out" style="flex: 1;">
                        <button type="button" class="btn" onclick="setCurrentTime('time_out')">Now</button>
                    </div>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label for="notes">📄 Notes (Optional):</label>
                <textarea id="notes" name="notes" placeholder="Any additional notes about attendance..."></textarea>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" name="record_attendance" class="btn btn-primary">✏️ Record Attendance</button>
            </div>
        </form>
    </div>

    <h3>📋 Recent Attendance Records</h3>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Employee</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>Working Hours</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                
                $sql = "SELECT attendance_date, employee_name, time_in, time_out, working_hours, status, notes 
                        FROM attendance 
                        ORDER BY attendance_date DESC, time_in ASC 
                        LIMIT 15";
                $result = $conn->query($sql);
                
                if ($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $statusClass = '';
                        $statusText = ucfirst($row['status']);
                        
                        if ($row['status'] === 'late') {
                            $statusClass = 'status-late';
                        } elseif ($row['status'] === 'present') {
                            $statusClass = 'status-present';
                        } elseif ($row['status'] === 'absent') {
                            $statusClass = 'status-absent';
                        }
                        
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars(date('M d, Y', strtotime($row['attendance_date']))) . "</td>";
                        echo "<td><strong>" . htmlspecialchars($row['employee_name']) . "</strong></td>";
                        echo "<td>" . htmlspecialchars($row['time_in'] ? date('H:i', strtotime($row['time_in'])) : '-') . "</td>";
                        echo "<td>" . htmlspecialchars($row['time_out'] ? date('H:i', strtotime($row['time_out'])) : '-') . "</td>";
                        echo "<td>" . htmlspecialchars(number_format($row['working_hours'], 1)) . "h</td>";
                        echo "<td><span class='{$statusClass}'>" . htmlspecialchars($statusText) . "</span></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align: center; color: #6c757d; padding: 2rem;'>📭 No attendance records found. Record the first attendance above!</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
  </main>

  <footer class="statusbar">
    <span class="small">User: admin</span>
    <span class="small">Attendance System</span>
  </footer>

</body>
</html>

<?php

if (isset($conn)) {
    $conn->close();
}
?>
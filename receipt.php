<?php
// Include the database connection file
include 'config.php';

$printContent = '';
$documentTitle = 'Print Preview';

// Check if a record ID and type are passed via URL
if (isset($_GET['type']) && isset($_GET['id'])) {
    $type = $conn->real_escape_string($_GET['type']);
    $id = intval($_GET['id']);
    
    switch ($type) {
        case 'sale':
            // Get sale details with grouped items by sale_id
            $stmt = $conn->prepare("SELECT sale_id, sale_date, item_name, quantity, price, item_total FROM sales WHERE sale_id = (SELECT sale_id FROM sales WHERE id = ?) ORDER BY id");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $saleData = [];
                $totalAmount = 0;
                $saleInfo = null;
                
                while($row = $result->fetch_assoc()) {
                    $saleData[] = $row;
                    $totalAmount += $row['item_total'];
                    if (!$saleInfo) {
                        $saleInfo = $row;
                    }
                }
                
                $documentTitle = 'Sale Receipt - ' . $saleInfo['sale_id'];
                $printContent = generateSaleReceipt($saleData, $totalAmount, $saleInfo);
            } else {
                $printContent = '<p>Sale record not found.</p>';
            }
            $stmt->close();
            break;
            
        case 'purchase':
            $stmt = $conn->prepare("SELECT * FROM purchases WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $documentTitle = 'Purchase Receipt - ' . $row['id'];
                $printContent = generatePurchaseReceipt($row);
            } else {
                $printContent = '<p>Purchase record not found.</p>';
            }
            $stmt->close();
            break;
            
        case 'expense':
            $stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $documentTitle = 'Expense Receipt - ' . $row['id'];
                $printContent = generateExpenseReceipt($row);
            } else {
                $printContent = '<p>Expense record not found.</p>';
            }
            $stmt->close();
            break;
            
        case 'payment':
            $stmt = $conn->prepare("SELECT * FROM payments WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $documentTitle = 'Payment Receipt - ' . $row['id'];
                $printContent = generatePaymentReceipt($row);
            } else {
                $printContent = '<p>Payment record not found.</p>';
            }
            $stmt->close();
            break;
            
        default:
            $printContent = '<p>Invalid record type.</p>';
    }
} else {
    $printContent = '<p>No record selected for printing. Please select a record from the appropriate page.</p>';
}

function generateSaleReceipt($saleData, $totalAmount, $saleInfo) {
    $receipt = '
    <div class="receipt-header">
        <h1>RESTAURANT RECEIPT</h1>
        <div class="restaurant-info">
            <strong>Your Restaurant Name</strong><br>
            123 Main Street, Dhaka<br>
            Phone: 01711234567<br>
            Email: info@yourrestaurant.com
        </div>
    </div>
    
    <div class="receipt-details">
        <div class="detail-row">
            <span>Receipt #:</span>
            <span>' . htmlspecialchars($saleInfo['sale_id']) . '</span>
        </div>
        <div class="detail-row">
            <span>Date:</span>
            <span>' . date('F d, Y H:i', strtotime($saleInfo['sale_date'])) . '</span>
        </div>
        <div class="detail-row">
            <span>Cashier:</span>
            <span>Admin</span>
        </div>
    </div>
    
    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>';
    
    foreach ($saleData as $item) {
        $receipt .= '
            <tr>
                <td>' . htmlspecialchars($item['item_name']) . '</td>
                <td>' . number_format($item['quantity'], 1) . '</td>
                <td>৳' . number_format($item['price'], 2) . '</td>
                <td>৳' . number_format($item['item_total'], 2) . '</td>
            </tr>';
    }
    
    $receipt .= '
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="3"><strong>TOTAL AMOUNT:</strong></td>
                <td><strong>৳' . number_format($totalAmount, 2) . '</strong></td>
            </tr>
        </tfoot>
    </table>
    
    <div class="receipt-footer">
        <p>Thank you for dining with us!</p>
        <p>Please visit us again</p>
        <div class="barcode">|||||| |||| | |||| ||||||</div>
    </div>';
    
    return $receipt;
}

function generatePurchaseReceipt($data) {
    return '
    <div class="receipt-header">
        <h1>PURCHASE ORDER</h1>
        <div class="restaurant-info">
            <strong>Your Restaurant Name</strong><br>
            Internal Purchase Record
        </div>
    </div>
    
    <div class="receipt-details">
        <div class="detail-row">
            <span>Purchase ID:</span>
            <span>#' . $data['id'] . '</span>
        </div>
        <div class="detail-row">
            <span>Date:</span>
            <span>' . date('F d, Y', strtotime($data['purchase_date'])) . '</span>
        </div>
        <div class="detail-row">
            <span>Supplier:</span>
            <span>' . htmlspecialchars($data['supplier_name']) . '</span>
        </div>
        <div class="detail-row">
            <span>Item:</span>
            <span>' . htmlspecialchars($data['item_name']) . '</span>
        </div>
        <div class="detail-row">
            <span>Quantity:</span>
            <span>' . number_format($data['quantity'], 2) . '</span>
        </div>
        <div class="detail-row">
            <span>Unit Price:</span>
            <span>৳' . number_format($data['unit_price'], 2) . '</span>
        </div>
        <div class="detail-row total-row">
            <span><strong>Total Amount:</strong></span>
            <span><strong>৳' . number_format($data['total_price'], 2) . '</strong></span>
        </div>
    </div>';
}

function generateExpenseReceipt($data) {
    return '
    <div class="receipt-header">
        <h1>EXPENSE RECEIPT</h1>
        <div class="restaurant-info">
            <strong>Your Restaurant Name</strong><br>
            Internal Expense Record
        </div>
    </div>
    
    <div class="receipt-details">
        <div class="detail-row">
            <span>Expense ID:</span>
            <span>#' . $data['id'] . '</span>
        </div>
        <div class="detail-row">
            <span>Date:</span>
            <span>' . date('F d, Y', strtotime($data['expense_date'])) . '</span>
        </div>
        <div class="detail-row">
            <span>Category:</span>
            <span>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $data['category']))) . '</span>
        </div>
        <div class="detail-row">
            <span>Description:</span>
            <span>' . htmlspecialchars($data['description']) . '</span>
        </div>
        <div class="detail-row total-row">
            <span><strong>Amount:</strong></span>
            <span><strong>৳' . number_format($data['amount'], 2) . '</strong></span>
        </div>
    </div>';
}

function generatePaymentReceipt($data) {
    return '
    <div class="receipt-header">
        <h1>PAYMENT RECEIPT</h1>
        <div class="restaurant-info">
            <strong>Your Restaurant Name</strong><br>
            Payment Confirmation
        </div>
    </div>
    
    <div class="receipt-details">
        <div class="detail-row">
            <span>Payment ID:</span>
            <span>#' . $data['id'] . '</span>
        </div>
        <div class="detail-row">
            <span>Date:</span>
            <span>' . date('F d, Y', strtotime($data['payment_date'])) . '</span>
        </div>
        <div class="detail-row">
            <span>Paid To:</span>
            <span>' . htmlspecialchars($data['payee']) . '</span>
        </div>
        <div class="detail-row">
            <span>Payment Type:</span>
            <span>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $data['payment_type']))) . '</span>
        </div>
        <div class="detail-row">
            <span>Method:</span>
            <span>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $data['payment_method']))) . '</span>
        </div>
        ' . ($data['reference_number'] ? '<div class="detail-row"><span>Reference:</span><span>' . htmlspecialchars($data['reference_number']) . '</span></div>' : '') . '
        <div class="detail-row">
            <span>Description:</span>
            <span>' . htmlspecialchars($data['description']) . '</span>
        </div>
        <div class="detail-row total-row">
            <span><strong>Amount Paid:</strong></span>
            <span><strong>৳' . number_format($data['amount'], 2) . '</strong></span>
        </div>
    </div>';
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo $documentTitle; ?></title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Courier New', monospace;
      background-color: #f5f5f5;
      padding: 20px;
    }
    
    .print-container {
      max-width: 400px;
      margin: 0 auto;
      background: white;
      padding: 20px;
      border: 1px solid #ddd;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    
    .receipt-header {
      text-align: center;
      border-bottom: 2px dashed #333;
      padding-bottom: 15px;
      margin-bottom: 15px;
    }
    
    .receipt-header h1 {
      font-size: 18px;
      margin-bottom: 8px;
      letter-spacing: 2px;
    }
    
    .restaurant-info {
      font-size: 12px;
      line-height: 1.4;
    }
    
    .receipt-details {
      margin-bottom: 15px;
    }
    
    .detail-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 5px;
      font-size: 12px;
    }
    
    .detail-row.total-row {
      border-top: 1px dashed #333;
      padding-top: 5px;
      margin-top: 10px;
      font-size: 14px;
    }
    
    .items-table {
      width: 100%;
      border-collapse: collapse;
      margin: 15px 0;
      font-size: 11px;
    }
    
    .items-table th,
    .items-table td {
      padding: 5px 2px;
      text-align: left;
      border-bottom: 1px dotted #ccc;
    }
    
    .items-table th {
      border-bottom: 1px solid #333;
      font-weight: bold;
    }
    
    .items-table .total-row td {
      border-top: 2px solid #333;
      padding-top: 8px;
      font-size: 13px;
    }
    
    .receipt-footer {
      text-align: center;
      border-top: 2px dashed #333;
      padding-top: 15px;
      margin-top: 15px;
      font-size: 12px;
    }
    
    .receipt-footer p {
      margin-bottom: 5px;
    }
    
    .barcode {
      font-family: 'Courier New', monospace;
      font-size: 16px;
      letter-spacing: 1px;
      margin-top: 10px;
    }
    
    .no-print {
      margin: 20px auto;
      display: block;
      padding: 10px 20px;
      background: #007bff;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }
    
    .no-print:hover {
      background: #0056b3;
    }
    
    @media print {
      body {
        background: white;
        padding: 0;
      }
      
      .print-container {
        box-shadow: none;
        border: none;
        max-width: none;
      }
      
      .no-print {
        display: none !important;
      }
    }
    
    @media screen and (max-width: 500px) {
      .print-container {
        max-width: 350px;
        padding: 15px;
      }
    }
  </style>
</head>
<body>

<div class="print-container">
    <?php echo $printContent; ?>
    
    <button onclick="window.print()" class="no-print">🖨️ Print Receipt</button>
    <button onclick="window.close()" class="no-print" style="background: #6c757d; margin-left: 10px;">❌ Close</button>
</div>

</body>
</html>

<?php

if (isset($conn)) {
    $conn->close();
}
?>
<?php
// admin/export_sales.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
requireLogin();
if (!isAdmin()) {
    die('Access denied. Admin only.');
}

$currency = getSetting($conn, 'currency') ?? 'Ks';

// Get parameters with fallbacks
$type = isset($_GET['type']) ? $_GET['type'] : 'csv';

// Get date range - if not provided, use default (last 30 days)
$start_date = isset($_GET['start_date']) && !empty($_GET['start_date']) 
    ? $_GET['start_date'] 
    : date('Y-m-d', strtotime('-30 days'));
    
$end_date = isset($_GET['end_date']) && !empty($_GET['end_date']) 
    ? $_GET['end_date'] 
    : date('Y-m-d');

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// If using filter_date from sales_history, convert to date range
if (isset($_GET['filter_date'])) {
    $filter_date = $_GET['filter_date'];
    switch ($filter_date) {
        case 'today':
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d');
            break;
        case 'yesterday':
            $start_date = date('Y-m-d', strtotime('-1 day'));
            $end_date = date('Y-m-d', strtotime('-1 day'));
            break;
        case 'week':
            $start_date = date('Y-m-d', strtotime('monday this week'));
            $end_date = date('Y-m-d');
            break;
        case 'month':
            $start_date = date('Y-m-01');
            $end_date = date('Y-m-d');
            break;
        default:
            break;
    }
}

// Build search condition
$search_condition = '';
if (!empty($search)) {
    $search_condition = "AND (s.sale_no LIKE '%$search%' OR u.full_name LIKE '%$search%')";
}

// Get ALL sales data (NO LIMIT)
$sql = "
    SELECT 
        s.sale_id,
        s.sale_no,
        u.full_name as cashier,
        s.total_amount,
        s.paid_amount,
        s.change_amount,
        s.payment_method,
        s.sale_date,
        (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
    FROM sales s
    LEFT JOIN users u ON s.user_id = u.user_id
    WHERE s.status = 'completed' 
    AND DATE(s.sale_date) BETWEEN ? AND ?
    $search_condition
    ORDER BY s.sale_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$sales = $stmt->fetchAll();

// If no sales found, try getting all sales without date filter
if (empty($sales)) {
    $sql = "
        SELECT 
            s.sale_id,
            s.sale_no,
            u.full_name as cashier,
            s.total_amount,
            s.paid_amount,
            s.change_amount,
            s.payment_method,
            s.sale_date,
            (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.sale_id) as item_count
        FROM sales s
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.status = 'completed' 
        $search_condition
        ORDER BY s.sale_date DESC
        LIMIT 100
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $sales = $stmt->fetchAll();
}

if ($type === 'csv') {
    exportCSV($sales, $start_date, $end_date);
} else {
    exportPDF($sales, $start_date, $end_date);
}

function exportCSV($sales, $start_date, $end_date) {
    global $currency;
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . $start_date . '_to_' . $end_date . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add header with report info
    fputcsv($output, ['Sales Report']);
    fputcsv($output, ['Period:', $start_date . ' to ' . $end_date]);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, ['Total Records:', count($sales)]);
    fputcsv($output, ['']);
    
    // Column headers
    fputcsv($output, [
        'Sale No.',
        'Cashier',
        'Items',
        'Total (' . $currency . ')',
        'Paid (' . $currency . ')',
        'Change (' . $currency . ')',
        'Payment Method',
        'Date'
    ]);
    
    // Data rows
    if (empty($sales)) {
        fputcsv($output, ['No sales data found for this period']);
    } else {
        foreach ($sales as $sale) {
            fputcsv($output, [
                $sale['sale_no'],
                $sale['cashier'],
                $sale['item_count'],
                number_format($sale['total_amount'], 0),
                number_format($sale['paid_amount'], 0),
                number_format($sale['change_amount'], 0),
                ucfirst($sale['payment_method']),
                date('Y-m-d H:i', strtotime($sale['sale_date']))
            ]);
        }
    }
    
    // Add summary
    fputcsv($output, ['']);
    fputcsv($output, ['Summary']);
    fputcsv($output, ['Total Sales:', count($sales)]);
    
    $total_revenue = array_sum(array_column($sales, 'total_amount'));
    fputcsv($output, ['Total Revenue:', $currency . ' ' . number_format($total_revenue, 0)]);
    
    fclose($output);
    exit();
}

function exportPDF($sales, $start_date, $end_date) {
    global $currency;
    
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Sales Report</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 40px; }
            .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
            .header h1 { margin: 0; font-size: 24px; }
            .header p { margin: 5px 0; color: #666; font-size: 14px; }
            .header .total-records { font-size: 16px; font-weight: bold; color: #667eea; }
            table { width: 100%; border-collapse: collapse; font-size: 13px; }
            th { background: #f5f5f5; text-align: left; padding: 10px 8px; border-bottom: 2px solid #ddd; }
            td { padding: 8px; border-bottom: 1px solid #eee; }
            .text-end { text-align: right; }
            .text-center { text-align: center; }
            .summary { margin-top: 30px; padding: 20px; background: #f9f9f9; border: 1px solid #eee; border-radius: 8px; }
            .summary table { width: auto; }
            .footer { margin-top: 40px; text-align: center; font-size: 12px; color: #999; border-top: 1px solid #ddd; padding-top: 20px; }
            .no-data { text-align: center; padding: 40px; color: #999; }
            @media print {
                body { padding: 20px; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Sales Report</h1>
            <p>Period: <?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?></p>
            <p>Generated: <?php echo date('M d, Y H:i:s'); ?></p>
            <p class="total-records">Total Records: <?php echo count($sales); ?></p>
        </div>
        
        <?php if (empty($sales)): ?>
            <div class="no-data">
                <h3>No sales data found for this period</h3>
                <p>Try adjusting your date range.</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Sale No.</th>
                    <th>Cashier</th>
                    <th class="text-center">Items</th>
                    <th class="text-end">Total (<?php echo $currency; ?>)</th>
                    <th class="text-end">Paid (<?php echo $currency; ?>)</th>
                    <th class="text-end">Change (<?php echo $currency; ?>)</th>
                    <th>Payment</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?php echo $sale['sale_no']; ?></td>
                        <td><?php echo $sale['cashier']; ?></td>
                        <td class="text-center"><?php echo $sale['item_count']; ?></td>
                        <td class="text-end"><?php echo number_format($sale['total_amount'], 0); ?></td>
                        <td class="text-end"><?php echo number_format($sale['paid_amount'], 0); ?></td>
                        <td class="text-end"><?php echo number_format($sale['change_amount'], 0); ?></td>
                        <td><?php echo ucfirst($sale['payment_method']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($sale['sale_date'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php 
        $total_revenue = array_sum(array_column($sales, 'total_amount'));
        $total_transactions = count($sales);
        ?>
        <div class="summary">
            <h3>Summary</h3>
            <table>
                <tr><td style="padding:5px 20px 5px 0;">Total Transactions:</td><td style="padding:5px 0;"><strong><?php echo $total_transactions; ?></strong></td></tr>
                <tr><td style="padding:5px 20px 5px 0;">Total Revenue:</td><td style="padding:5px 0;"><strong><?php echo $currency; ?> <?php echo number_format($total_revenue, 0); ?></strong></td></tr>
                <tr><td style="padding:5px 20px 5px 0;">Average Sale:</td><td style="padding:5px 0;"><strong><?php echo $total_transactions > 0 ? $currency . ' ' . number_format($total_revenue / $total_transactions, 0) : $currency . ' 0'; ?></strong></td></tr>
            </table>
        </div>
        <?php endif; ?>
        
        <div class="footer">
            <p>Generated by Family Store POS System</p>
        </div>
        
        <div class="no-print" style="margin-top:20px; text-align:center;">
            <button onclick="window.print()" style="padding:10px 30px; margin:5px; cursor:pointer; background:#667eea; color:white; border:none; border-radius:5px;">
                Print / Save as PDF
            </button>
            <button onclick="window.close()" style="padding:10px 30px; margin:5px; cursor:pointer; background:#6c757d; color:white; border:none; border-radius:5px;">
                Close
            </button>
        </div>
        
        <script>
            // Auto print on load (uncomment if needed)
            // window.onload = function() { window.print(); };
        </script>
    </body>
    </html>
    <?php
    exit();
}
?>
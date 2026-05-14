<?php
session_start();
require_once "db.php";

if(!isset($_GET['order_id']) || !isset($_SESSION['user_id'])){
    die("Invalid Request");
}

$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Order aur Customer ki detail fetch kar
$order_query = mysqli_query($conn, "
    SELECT o.*, c.name, c.email, c.phone 
    FROM orders o 
    JOIN customers c ON o.user_id = c.id 
    WHERE o.id = $order_id AND o.user_id = $user_id
");

if(mysqli_num_rows($order_query) == 0){
    die("Order not found!");
}
$order = mysqli_fetch_assoc($order_query);

// Order items fetch kar
$items_query = mysqli_query($conn, "
    SELECT oi.*, b.title 
    FROM order_items oi 
    JOIN books b ON oi.book_id = b.id 
    WHERE oi.order_id = $order_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?= $order['id'] ?></title>
    <style>
        body { font-family: 'Arial', sans-serif; background-color: #f4f4f4; color: #333; margin: 0; padding: 20px; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; background: #fff; box-shadow: 0 0 10px rgba(0, 0, 0, 0.15); }
        
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #C2A85A; padding-bottom: 20px; margin-bottom: 20px; }
        .header h1 { margin: 0; color: #C2A85A; font-family: serif; font-size: 2.5rem; }
        .header .details { text-align: right; color: #555; }
        
        .billing-info { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .billing-info div { width: 48%; }
        .billing-info h3 { margin-bottom: 5px; color: #000; border-bottom: 1px solid #eee; padding-bottom: 5px; }
        
        table { width: 100%; line-height: inherit; text-align: left; border-collapse: collapse; }
        table th { background: #f9f9f9; padding: 12px; border-bottom: 2px solid #ddd; color: #000; }
        table td { padding: 12px; border-bottom: 1px solid #eee; }
        
        .totals { margin-top: 20px; text-align: right; }
        .totals p { margin: 5px 0; font-size: 1.1rem; }
        .totals .grand-total { font-size: 1.4rem; font-weight: bold; color: #C2A85A; border-top: 2px solid #eee; padding-top: 10px; }
        
        .footer { margin-top: 40px; text-align: center; color: #888; font-size: 0.9rem; }
        
        /* Print Button Style */
        .btn-print { display: block; width: 200px; margin: 20px auto; padding: 12px; background: #C2A85A; color: #000; text-align: center; text-decoration: none; font-weight: bold; border-radius: 5px; cursor: pointer; border: none; font-size: 1rem; }
        .btn-print:hover { background: #b0964a; }

        /* Print karte time button hide karne ka magic */
        @media print {
            body { background-color: #fff; padding: 0; }
            .invoice-box { box-shadow: none; border: none; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<button onclick="window.print()" class="btn-print no-print">🖨️ Download / Print PDF</button>

<div class="invoice-box">
    <div class="header">
        <div>
            <h1>BookNest</h1>
            <p>Official Order Invoice</p>
        </div>
        <div class="details">
            <b>Invoice ID:</b> #BN-<?= $order['id'] ?><br>
            <b>Date:</b> <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?><br>
            <b>Payment Method:</b> <?= ucfirst($order['payment_method']) ?><br>
            <b>Status:</b> <span style="color:green; font-weight:bold;"><?= strtoupper($order['payment_status']) ?></span>
        </div>
    </div>

    <div class="billing-info">
        <div>
            <h3>Billed To:</h3>
            <b><?= htmlspecialchars($order['name']) ?></b><br>
            <?= htmlspecialchars($order['phone']) ?><br>
            <?= htmlspecialchars($order['email']) ?>
        </div>
        <div style="text-align: right;">
            <h3>Delivery Address:</h3>
            <?= nl2br(htmlspecialchars($order['address'])) ?>
        </div>
    </div>

    <table>
        <tr>
            <th>Item / Book Title</th>
            <th>Type</th>
            <th style="text-align: center;">Qty</th>
            <th>Price</th>
            <th style="text-align: right;">Total</th>
        </tr>
        
        <?php 
        $subtotal = 0;
        while($item = mysqli_fetch_assoc($items_query)): 
            $type_label = ucfirst($item['type']);
            if($item['type'] == 'rent') { $type_label .= ' (' . $item['rent_days'] . ' Days)'; }
            $item_total = $item['price'] * $item['quantity'];
            $subtotal += $item_total;
        ?>
        <tr>
            <td><?= htmlspecialchars($item['title']) ?></td>
            <td><?= $type_label ?></td>
            <td style="text-align: center;"><?= $item['quantity'] ?></td>
            <td>₹<?= number_format($item['price'], 2) ?></td>
            <td style="text-align: right;">₹<?= number_format($item_total, 2) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <div class="totals">
        <p>Subtotal: ₹<?= number_format($subtotal, 2) ?></p>
        
        <?php 
        $delivery_fee = $order['total_amount'] - $subtotal;
        if($delivery_fee > 0): 
        ?>
            <p>Logistics/Delivery Fee: ₹<?= number_format($delivery_fee, 2) ?></p>
        <?php endif; ?>
        
        <p class="grand-total">Grand Total: ₹<?= number_format($order['total_amount'], 2) ?></p>
    </div>

    <div class="footer">
        Thank you for choosing BookNest.<br>
        This is a system-generated invoice and does not require a physical signature.
    </div>
</div>

</body>
</html>
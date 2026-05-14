<?php
session_start();
require_once "db.php";

// Check seller login
if(!isset($_SESSION['seller_id'])){
    die("❌ Please login as seller");
}

$seller_id = $_SESSION['seller_id'];

// Fetch all orders related to this seller's books
$orders = mysqli_query($conn,"
    SELECT oi.*, o.status as order_status, o.created_at as order_date, b.title, b.stock
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN books b ON oi.book_id = b.id
    WHERE b.seller_id=$seller_id
    ORDER BY o.id DESC
");

// Low stock alert threshold
$low_stock_threshold = 5;
$low_stock_books = mysqli_query($conn,"SELECT * FROM books WHERE seller_id=$seller_id AND stock <= $low_stock_threshold");
?>

<!DOCTYPE html>
<html>
<head>
<title>Seller - Orders & Stock</title>
<style>
body{font-family:Poppins,sans-serif;background:#111;color:white;padding:20px;}
h2,h3{color:#00bfff;}
table{border-collapse:collapse;width:100%;margin-top:20px;}
table, th, td{border:1px solid #ccc;padding:10px;text-align:center;}
th{background:#222;}
.alert{color:#f44336;font-weight:bold;}
</style>
</head>
<body>

<h2>Seller - Orders</h2>

<table>
<tr>
<th>Order ID</th>
<th>Book Title</th>
<th>Quantity</th>
<th>Order Status</th>
<th>Order Date</th>
<th>Book Stock</th>
</tr>

<?php while($o=mysqli_fetch_assoc($orders)): ?>
<tr>
<td><?php echo $o['order_id']; ?></td>
<td><?php echo htmlspecialchars($o['title']); ?></td>
<td><?php echo $o['quantity']; ?></td>
<td><?php echo $o['order_status']; ?></td>
<td><?php echo date('d M Y', strtotime($o['order_date'])); ?></td>
<td <?php if($o['stock'] <= $low_stock_threshold) echo "class='alert'"; ?>>
<?php echo $o['stock']; ?>
</td>
</tr>
<?php endwhile; ?>
</table>

<h3>Low Stock Alerts</h3>
<?php if(mysqli_num_rows($low_stock_books) > 0): ?>
<ul>
<?php while($b=mysqli_fetch_assoc($low_stock_books)): ?>
<li class="alert"><?php echo htmlspecialchars($b['title']); ?> stock is low (<?php echo $b['stock']; ?> left)</li>
<?php endwhile; ?>
</ul>
<?php else: ?>
<p>No low stock items.</p>
<?php endif; ?>

</body>
</html>
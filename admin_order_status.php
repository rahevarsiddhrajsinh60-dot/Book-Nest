<?php
require_once "db.php";
session_start();
if(!isset($_SESSION['admin_id'])) die("❌ Please login as admin");

// Update status
$success_msg = '';
if(isset($_POST['update'])){
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    mysqli_query($conn,"UPDATE orders SET status='$status' WHERE id=$order_id");
    $success_msg = "✅ Status Updated for Order #$order_id";
}

// Show orders
$orders = mysqli_query($conn,"SELECT * FROM orders ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Update Order Status</title>
    <style>
        body { font-family: Poppins, sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; }
        table, th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background-color: #f2f2f2; }
        select { padding: 5px; }
        button { padding: 5px 10px; cursor: pointer; }
        .success { color: green; margin-bottom: 15px; }
    </style>
</head>
<body>

<h2>Admin - Update Order Status</h2>

<?php if($success_msg): ?>
<p class="success"><?php echo $success_msg; ?></p>
<?php endif; ?>

<table>
<tr>
<th>Order ID</th>
<th>User ID</th>
<th>Total</th>
<th>Status</th>
<th>Update</th>
</tr>

<?php while($o = mysqli_fetch_assoc($orders)): ?>
<tr>
<td><?php echo $o['id']; ?></td>
<td><?php echo $o['user_id']; ?></td>
<td>₹ <?php echo number_format($o['total_amount'],2); ?></td>
<td><?php echo $o['status']; ?></td>
<td>
<form method="POST">
<input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
<select name="status">
<option value="Placed" <?php if($o['status']=='Placed') echo 'selected'; ?>>Placed</option>
<option value="Packed" <?php if($o['status']=='Packed') echo 'selected'; ?>>Packed</option>
<option value="Shipped" <?php if($o['status']=='Shipped') echo 'selected'; ?>>Shipped</option>
<option value="Out for Delivery" <?php if($o['status']=='Out for Delivery') echo 'selected'; ?>>Out for Delivery</option>
<option value="Delivered" <?php if($o['status']=='Delivered') echo 'selected'; ?>>Delivered</option>
</select>
<button type="submit" name="update">Update</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
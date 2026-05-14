<?php
session_start();
require_once "db.php";

if(!isset($_POST['order_id'])){
    die("Order not found");
}

$order_id = $_POST['order_id'];

mysqli_query($conn,"
UPDATE orders 
SET status='Returned' 
WHERE id=$order_id
");

echo "<h2>Book Returned Successfully</h2>";
echo "<a href='my_orders.php'>Back to Orders</a>";
?>
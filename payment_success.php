<?php
session_start();
require_once "db.php";

if(!isset($_GET['order_id']) || !isset($_SESSION['user_id'])){
    header("Location: home.php");
    exit;
}

$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// ✅ PAYMENT SUCCESSFUL: Update Database
mysqli_query($conn,"
    UPDATE orders 
    SET payment_status='Paid', status='Confirmed' 
    WHERE id=$order_id AND user_id=$user_id
");

// Redirect the user back to the bill page which will now show "Acquisition Secured"
header("Location: order_confirmation.php?order_id=$order_id");
exit;
?>
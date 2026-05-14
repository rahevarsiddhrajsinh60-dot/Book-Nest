<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit;
}

if(isset($_POST['order_id']) && isset($_POST['status'])){
    $id = $_POST['order_id'];
    $status = $_POST['status'];

    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE id=$id");
}

header("Location: admin_orders.php");
?>
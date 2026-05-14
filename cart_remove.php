<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])) exit;

$id=(int)$_POST['cart_id'];

mysqli_query($conn,"DELETE FROM cart WHERE id=$id");

header("Location: cart.php");
exit;
?>
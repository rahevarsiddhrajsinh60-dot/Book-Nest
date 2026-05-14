<?php
session_start();
require_once "db.php";
if(!isset($_SESSION['seller_id'])) die("❌ Please login as seller");

$id = (int)$_GET['id'];
mysqli_query($conn,"DELETE FROM books WHERE id=$id AND seller_id=".$_SESSION['seller_id']);
header("Location: seller_dashboard.php");
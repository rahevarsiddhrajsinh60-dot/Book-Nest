<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])) die("Please login first");

if(isset($_POST['wishlist_id'])){
    $id = (int)$_POST['wishlist_id'];
    mysqli_query($conn,"DELETE FROM wishlists WHERE id=$id AND user_id=".$_SESSION['user_id']);
    header("Location: wishlist.php");
}
?>
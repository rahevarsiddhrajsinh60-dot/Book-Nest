<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit;
}

if(isset($_GET['id'])){
    $id = $_GET['id'];
    mysqli_query($conn,"DELETE FROM books WHERE id=$id");
}

header("Location: admin_books.php");
?>

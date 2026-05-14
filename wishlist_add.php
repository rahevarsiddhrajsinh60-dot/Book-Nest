<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$user_id = $_SESSION['user_id'];
$book_id = $_POST['book_id'] ?? 0;

if(!$book_id) exit("Invalid book");

$check = mysqli_query($conn, "SELECT * FROM wishlists WHERE user_id=$user_id AND book_id=$book_id");
if(mysqli_num_rows($check) > 0){
    echo "Already in wishlist";
} else {
    mysqli_query($conn, "INSERT INTO wishlists(user_id, book_id) VALUES($user_id, $book_id)");
    echo "Added to wishlist";
}
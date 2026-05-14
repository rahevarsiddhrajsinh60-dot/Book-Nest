<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    echo "Please login first.";
    exit;
}

$user_id = $_SESSION['user_id'];
$book_id = $_POST['book_id'];

$check = mysqli_query($conn,"
    SELECT * FROM my_nest 
    WHERE user_id='$user_id' AND book_id='$book_id'
");

if(mysqli_num_rows($check) > 0){
    echo "Already in your Nest.";
} else {
    mysqli_query($conn,"
        INSERT INTO my_nest (user_id, book_id) 
        VALUES ('$user_id', '$book_id')
    ");
    echo "Saved to your Nest!";
}
?>
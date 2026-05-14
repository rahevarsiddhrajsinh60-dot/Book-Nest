<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$book_id = (int)($_POST['book_id'] ?? 0);
$type = $_POST['type'] ?? 'buy'; // 'buy', 'rent', or 'ebook'
$quantity = max(1,(int)($_POST['quantity'] ?? 1));
$rent_days = max(1,(int)($_POST['rent_days'] ?? 1));

if($book_id <= 0) exit;

// Check if item already exists in cart with the same type
$check = mysqli_query($conn,"
    SELECT * FROM cart 
    WHERE user_id=$user_id AND book_id=$book_id AND type='$type'
");

if(mysqli_num_rows($check)){
    $row = mysqli_fetch_assoc($check);
    if($type == 'buy' || $type == 'ebook'){
        $newQty = $row['quantity'] + $quantity;
        mysqli_query($conn,"UPDATE cart SET quantity=$newQty WHERE id=".$row['id']);
    } else {
        // For rent, we just update days
        $newDays = $row['rent_days'] + $rent_days;
        mysqli_query($conn,"UPDATE cart SET rent_days=$newDays WHERE id=".$row['id']);
    }
} else {
    // 🔥 FIX: Saving the 'type' correctly so cart.php knows it's an ebook
    mysqli_query($conn,"
        INSERT INTO cart(user_id, book_id, type, quantity, rent_days)
        VALUES($user_id, $book_id, '$type', $quantity, $rent_days)
    ");
}

header("Location: cart.php");
exit;
?>
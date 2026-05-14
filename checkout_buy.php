<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$user_id = $_SESSION['user_id'];

/* Get cart items */
$cart = mysqli_query($conn,"
    SELECT cart.book_id, cart.quantity, books.price
    FROM cart
    JOIN books ON cart.book_id = books.id
    WHERE cart.user_id = $user_id
");

if(mysqli_num_rows($cart) == 0){
    die("Cart is empty");
}

/* Calculate total */
$total = 0;
while($row = mysqli_fetch_assoc($cart)){
    $total += $row['price'] * $row['quantity'];
}

/* Create order */
mysqli_query($conn,"
INSERT INTO orders(user_id, total_amount, status, created_at)
VALUES($user_id, $total, 'Placed', NOW())
");

$order_id = mysqli_insert_id($conn);

/* Insert order items */
$cart = mysqli_query($conn,"
    SELECT cart.book_id, cart.quantity, books.price
    FROM cart
    JOIN books ON cart.book_id = books.id
    WHERE cart.user_id = $user_id
");

while($row = mysqli_fetch_assoc($cart)){
    $price = $row['price'];
    $qty = $row['quantity'];

    mysqli_query($conn,"
    INSERT INTO order_items(order_id, book_id, quantity, price)
    VALUES($order_id, ".$row['book_id'].", $qty, $price)
    ");
}

/* Clear cart */
mysqli_query($conn,"DELETE FROM cart WHERE user_id=$user_id");

/* Redirect properly */
header("Location: order_confirmation.php?order_id=".$order_id);
exit;
?>
<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

if(!isset($_POST['book_id']) || !isset($_POST['days'])){
    die("Invalid rent request");
}

$user_id = $_SESSION['user_id'];
$book_id = (int)$_POST['book_id'];
$days    = (int)$_POST['days'];

/* Get rent info */
$book = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT rent_price, deposit, stock 
    FROM books 
    WHERE id=$book_id
"));

if(!$book){
    die("Book not found");
}

if($book['stock'] <= 0){
    die("❌ Book out of stock");
}

/* Calculations */
$rent_total  = $book['rent_price'] * $days;
$grand_total = $rent_total + $book['deposit'];

/* Create order */
mysqli_query($conn,"
INSERT INTO orders(
    user_id,
    total_amount,
    payment_method,
    payment_status,
    status,
    created_at
) VALUES (
    $user_id,
    $grand_total,
    'UPI',
    'Pending',
    'Pending',
    NOW()
)
");

$order_id = mysqli_insert_id($conn);

/* Save rented item */
mysqli_query($conn,"
INSERT INTO order_items(
    order_id,
    book_id,
    type,
    rent_days,
    rent_price,
    deposit,
    quantity
) VALUES (
    $order_id,
    $book_id,
    'rent',
    $days,
    {$book['rent_price']},
    {$book['deposit']},
    1
)
");

/* Reduce stock */
mysqli_query($conn,"
UPDATE books 
SET stock = stock - 1 
WHERE id = $book_id
");

/* Redirect to payment page */
header("Location: order_payment.php?order_id=$order_id");
exit;
?>
<?php
session_start();
require_once "db.php";

$user_type = $_POST['user_type'] ?? '';
$feedback = trim($_POST['feedback'] ?? '');
$user_id = 0;

if($user_type == 'customer' && isset($_SESSION['customer_id'])){
    $user_id = $_SESSION['customer_id'];
} elseif($user_type == 'seller' && isset($_SESSION['seller_id'])){
    $user_id = $_SESSION['seller_id'];
} else {
    die("Unauthorized user.");
}

if(empty($feedback)){
    die("Feedback cannot be empty.");
}

$stmt = $conn->prepare("INSERT INTO feedback (user_type, user_id, feedback_text) VALUES (?, ?, ?)");
$stmt->bind_param("sis", $user_type, $user_id, $feedback);
if($stmt->execute()){
    echo "Feedback submitted successfully!";
} else {
    echo "Error submitting feedback.";
}
$stmt->close();
?>
<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['seller_id'] ?? 0;
$user_type = 'seller';

if(isset($_POST['submit'])){
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    mysqli_query($conn, "INSERT INTO feedback (user_id, user_type, feedback) VALUES ('$user_id','$user_type','$feedback')");
    $msg = "Feedback submitted successfully!";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Seller Feedback</title>
<style>
/* Same CSS as customer page */
body{font-family:'Inter',sans-serif;background:#fdf6e3;color:#333;margin:0;padding:20px}
.container{max-width:600px;margin:auto;background:#fff7ed;padding:20px;border-radius:12px;box-shadow:0 4px 8px rgba(0,0,0,0.1)}
textarea{width:100%;padding:10px;border-radius:8px;border:1px solid #ccc;margin-bottom:10px;resize:none}
button{padding:10px 20px;border:none;border-radius:5px;background:#a65f1b;color:white;cursor:pointer}
.msg{color:green;margin-bottom:10px;font-weight:bold}
</style>
</head>
<body>
<div class="container">
    <h2>Submit Your Feedback</h2>
    <?php if(isset($msg)) echo "<div class='msg'>$msg</div>"; ?>
    <form method="POST">
        <textarea name="feedback" rows="5" placeholder="Write your feedback here..." required></textarea>
        <button type="submit" name="submit">Submit Feedback</button>
    </form>
</div>
</body>
</html>
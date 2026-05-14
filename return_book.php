<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$success = false;
$show_form = false;
$error_msg = "";

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'], $_POST['book_id'])){
    $order_id = (int)$_POST['order_id'];
    $book_id = (int)$_POST['book_id'];
    $user_id = $_SESSION['user_id'];

    // Ensure order belongs to user
    $check = mysqli_query($conn, "SELECT status FROM orders WHERE id=$order_id AND user_id=$user_id");
    
    if(mysqli_num_rows($check) > 0) {
        
        // 🚀 CONDITION 1: Jab form SUBMIT ho jaye (For Physical Book)
        if(isset($_POST['confirm_return'])) {
            $reason = mysqli_real_escape_string($conn, $_POST['return_reason']);
            
            // Photo Upload Handle karna
            $img_name = "";
            if(isset($_FILES['return_image']) && $_FILES['return_image']['error'] == 0){
                $img_name = time().'_return_'.$_FILES['return_image']['name'];
                move_uploaded_file($_FILES['return_image']['tmp_name'], "uploads/$img_name");
            }

            // DB me Return Info Update karna
            mysqli_query($conn, "UPDATE order_items SET return_reason='$reason', return_image='$img_name', return_status='Requested' WHERE order_id=$order_id AND book_id=$book_id");
            mysqli_query($conn, "UPDATE orders SET status='Return Requested' WHERE id=$order_id");
            
            $success = true;
        } 
        // 🚀 CONDITION 2: Agar RENT wali book hai (Direct Process, No form needed)
        elseif(isset($_POST['return_type']) && $_POST['return_type'] == 'rent') {
            $refund = isset($_POST['refund_amount']) ? (float)$_POST['refund_amount'] : 0;
            
            mysqli_query($conn, "UPDATE order_items SET refund_amount=$refund, return_status='Requested' WHERE order_id=$order_id AND book_id=$book_id");
            mysqli_query($conn, "UPDATE orders SET status='Return Requested' WHERE id=$order_id");
            
            $success = true;
        }
        // 🚀 CONDITION 3: Agar BUY wali physical book hai (Pehle Form Dikhayenge)
        elseif(isset($_POST['return_type']) && $_POST['return_type'] == 'buy') {
            $show_form = true;
        } 
        // 🚀 SAFE FALLBACK (Agar kuch miss ho gaya ho)
        else {
            mysqli_query($conn, "UPDATE orders SET status='Return Requested' WHERE id=$order_id");
            $success = true;
        }

    } else {
        $error_msg = "Order validation failed.";
    }
} else {
    // Agar direct URL open karega koi, toh wapas my_orders.php par bhejenge
    header("Location: my_orders.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manuscript Return Initiated | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --border-subtle: rgba(194, 168, 90, 0.15); }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px;}
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        
        .card { background: rgba(255, 255, 255, 0.02); padding: 50px; border: 1px solid var(--border-subtle); max-width: 500px; width: 100%; position: relative; z-index: 2; backdrop-filter: blur(10px); animation: fade-up 0.8s forwards; text-align: center;}
        @keyframes fade-up { from { opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }

        h1 { font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-top: 0; color: var(--accent-gold); margin-bottom: 10px;}
        p { color: var(--text-primary); font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; font-style: italic; margin-bottom: 40px;}

        .btn-gold { display: inline-block; background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; border: none; padding: 14px 30px; font-family: 'Inter', sans-serif; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; transition: 0.3s; text-decoration: none; border-radius: 2px;}
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(194, 168, 90, 0.3); }
        
        /* 🚀 NAYA: FORM STYLING (Bina purani CSS chhede) */
        .form-group { margin-bottom: 25px; text-align: left; }
        .form-group label { display: block; font-size: 0.85rem; color: var(--accent-gold); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;}
        .input-field { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid var(--border-subtle); padding: 15px; color: var(--text-primary); font-family: 'Inter'; font-size: 1rem; border-radius: 4px; outline: none; box-sizing: border-box; transition: 0.3s;}
        .input-field:focus { border-color: var(--accent-gold); }
    </style>
</head>
<body>

<div class="card">
    <?php if($show_form): ?>
        <h1>Request Return</h1>
        <p style="font-size: 1.1rem; margin-bottom: 30px;">Please state your reason and provide visual proof of the book's condition.</p>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="order_id" value="<?= $order_id ?>">
            <input type="hidden" name="book_id" value="<?= $book_id ?>">
            
            <div class="form-group">
                <label>Reason for Return</label>
                <textarea name="return_reason" class="input-field" rows="3" placeholder="e.g. Pages are torn, Cover is damaged..." required></textarea>
            </div>
            
            <div class="form-group">
                <label>Upload Photo Proof</label>
                <input type="file" name="return_image" class="input-field" accept="image/*" required>
            </div>
            
            <button type="submit" name="confirm_return" class="btn-gold" style="width: 100%; margin-top: 10px;">Submit Request</button>
            <a href="my_orders.php" style="display: block; margin-top: 20px; color: var(--text-muted); font-size: 0.85rem; text-decoration: none;">Cancel</a>
        </form>

    <?php elseif($success): ?>
        <h1>Return Initiated</h1>
        <p>"Your request has been logged. A courier will be assigned shortly to retrieve the manuscript from your location."</p>
        <a href="my_orders.php" class="btn-gold">Return to Ledger</a>
        
    <?php else: ?>
        <h1 style="color: #d49a9f;">Error</h1>
        <p><?= $error_msg != "" ? $error_msg : "Something went wrong with the return process." ?></p>
        <a href="my_orders.php" class="btn-gold">Return to Ledger</a>
    <?php endif; ?>
</div>

</body>
</html>
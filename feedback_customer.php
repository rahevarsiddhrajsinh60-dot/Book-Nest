<?php
session_start();
require_once "db.php";

$user_id = $_SESSION['user_id'] ?? 0;
$user_type = $_SESSION['role'] ?? 'customer';

if(isset($_POST['submit'])){
    // Your DB uses 'message' for the content and has a 'subject' column
    $message = mysqli_real_escape_string($conn, $_POST['feedback']);
    $subject = "Customer Reflection"; // Default subject since your table requires it
    
    // Updated query to use 'subject' and 'message' columns from your Screenshot
    $query = "INSERT INTO feedback (user_id, user_type, subject, message, status) 
              VALUES ('$user_id', '$user_type', '$subject', '$message', 'pending')";
    
    if(mysqli_query($conn, $query)){
        $msg = "Your reflection has been archived successfully.";
    } else {
        $error_msg = "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Share Thoughts | Book Nest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Lora:ital,wght@0,400;1,400&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --border-subtle: rgba(194, 168, 90, 0.15); --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; flex-direction: column; align-items: center; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        .minimal-nav { width: 100%; padding: 32px 5%; margin-bottom: 60px; }
        .back-link { color: var(--text-muted); text-decoration: none; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: 0.3s; }
        .back-link:hover { color: var(--accent-gold); }
        .feedback-container { width: 100%; max-width: 700px; padding: 0 5% 60px; animation: fade-up 1s var(--ease-calm) forwards; }
        @keyframes fade-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .page-title { font-family: 'Playfair Display', serif; font-size: 3rem; text-align: center; margin-bottom: 16px; }
        .page-subtitle { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--text-muted); font-style: italic; text-align: center; margin-bottom: 60px; }
        .feedback-box { background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 40px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); }
        textarea { width: 100%; background: transparent; border: none; border-bottom: 1px dashed var(--text-muted); color: var(--text-primary); font-family: 'Lora', serif; font-size: 1.2rem; padding: 10px 0; margin-bottom: 40px; resize: none; outline: none; transition: 0.3s; }
        textarea:focus { border-bottom-color: var(--accent-gold); }
        .btn-submit { position: relative; overflow: hidden; background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: var(--bg-base); width: 100%; padding: 16px; border: none; font-family: 'Inter', sans-serif; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; transition: 0.4s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(194, 168, 90, 0.3); }
        .success-msg { color: var(--accent-gold); border: 1px solid var(--accent-gold); background: rgba(194, 168, 90, 0.05); padding: 16px; text-align: center; margin-bottom: 32px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.1em; }
        .error-msg { color: #d49a9f; border: 1px solid #d49a9f; background: rgba(212, 154, 159, 0.05); padding: 16px; text-align: center; margin-bottom: 32px; }
    </style>
</head>
<body>
    <nav class="minimal-nav"><a href="home.php" class="back-link">← Return to Gallery</a></nav>
    <div class="feedback-container">
        <h1 class="page-title">Share Your Thoughts</h1>
        <p class="page-subtitle">The readers' circle values your reflections.</p>

        <?php if(isset($msg)) echo "<div class='success-msg'>$msg</div>"; ?>
        <?php if(isset($error_msg)) echo "<div class='error-msg'>$error_msg</div>"; ?>
        
        <div class="feedback-box">
            <form method="POST">
                <textarea name="feedback" rows="6" placeholder="What did you feel while wandering through our shelves today...?" required></textarea>
                <button type="submit" name="submit" class="btn-submit">Seal Reflection</button>
            </form>
        </div>
    </div>
</body>
</html>
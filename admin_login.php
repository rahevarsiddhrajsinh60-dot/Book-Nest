<?php
session_start();
require_once "db.php";

$msg = "";
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // 🚀 FIX: 'users' ki jagah 'admins' table se data nikal rahe hain
    $stmt = mysqli_prepare($conn, "SELECT id, name, password FROM admins WHERE email=?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($admin = mysqli_fetch_assoc($result)) {
        // Password verify kar rahe hain
        if (password_verify($password, $admin['password'])) {
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['name'] = $admin['name'];
            $_SESSION['role'] = 'admin';
            // Agar extra security ke liye admin_id bhi chahiye ho
            $_SESSION['admin_id'] = $admin['id']; 
            
            header("Location: admin_dashboard.php");
            exit;
        } else {
            $msg = "<div style='color:#ef4444; text-align:center; padding: 10px;'>Incorrect password!</div>";
        }
    } else {
        $msg = "<div style='color:#ef4444; text-align:center; padding: 10px;'>Admin not found with this email!</div>";
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #020617; --accent-gold: #C2A85A; --text-primary: #F4EFE6; --border-subtle: rgba(194, 168, 90, 0.15); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; height: 100vh; display: flex; justify-content: center; align-items: center; }
        .login-card { background: rgba(15, 23, 42, 0.8); padding: 50px; border: 1px solid var(--accent-gold); width: 100%; max-width: 400px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.8); }
        h2 { font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--accent-gold); text-align: center; margin-bottom: 25px; }
        input { width: 100%; background: transparent; border: none; border-bottom: 1px solid var(--border-subtle); padding: 12px 0; color: white; margin-bottom: 25px; outline: none; font-size: 1rem; transition: 0.3s; }
        input:focus { border-bottom-color: var(--accent-gold); }
        button { width: 100%; padding: 15px; background: var(--accent-gold); color: #020617; font-weight: bold; border: none; cursor: pointer; text-transform: uppercase; border-radius: 4px; transition: 0.3s; }
        button:hover { background: #e8d08f; }
        .error { color: #f87171; text-align: center; margin-bottom: 15px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Admin Portal</h2>
        <?php if($error) echo "<div class='error'>$error</div>"; ?>
        <form method="post">
            <input type="email" name="email" placeholder="Admin Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button name="login">Authorize Access</button>
        </form>
    </div>
</body>
</html>
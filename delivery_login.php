<?php
session_start();
require_once "db.php";

$msg = "";
if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if(empty($email) || empty($password)){
        $msg = "❌ All fields are required!";
    } else {
        // Secure query checking ONLY the delivery_agents table
        $stmt = mysqli_prepare($conn, "SELECT * FROM delivery_agents WHERE email=? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if($agent = mysqli_fetch_assoc($result)){
            // Verifying password
            if(password_verify($password, $agent['password'])){
                if($agent['status'] == 'inactive'){
                    $msg = "⏳ Your account is currently inactive. Contact Admin.";
                } else {
                    // Start a specific session for delivery agents
                    $_SESSION['delivery_id'] = $agent['id'];
                    $_SESSION['delivery_name'] = $agent['name'];
                    
                    // Redirect to their specific dashboard
                    header("Location: delivery_dashboard.php");
                    exit;
                }
            } else {
                $msg = "❌ Incorrect password!";
            }
        } else {
            $msg = "❌ Agent account not found!";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transport Portal | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #020617; --accent-gold: #C2A85A; --text-primary: #F4EFE6; --border-subtle: rgba(194, 168, 90, 0.15); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            background-color: var(--bg-base); color: var(--text-primary); 
            font-family: 'Inter', sans-serif; height: 100vh; display: flex; 
            justify-content: center; align-items: center; overflow: hidden; 
        }
        
        body::after { 
            content: ""; position: fixed; inset: 0; 
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); 
            opacity: 0.04; pointer-events: none; mix-blend-mode: overlay; z-index: -1; 
        }

        .login-card { 
            background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(20px); 
            padding: 50px 40px; border: 1px solid var(--accent-gold); 
            width: 100%; max-width: 400px; border-radius: 12px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.6); 
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        h2 { 
            font-family: 'Playfair Display', serif; font-size: 2.2rem; 
            color: var(--accent-gold); text-align: center; margin-bottom: 30px; 
        }

        .input-group { position: relative; margin-bottom: 20px; }
        
        .input-field { 
            width: 100%; background: rgba(0,0,0,0.3); border: 1px solid var(--border-subtle); 
            padding: 14px 15px; color: var(--text-primary); font-size: 0.95rem; 
            border-radius: 8px; outline: none; transition: 0.3s; 
            font-family: 'Inter', sans-serif;
        }
        
        .input-field:focus { border-color: var(--accent-gold); box-shadow: 0 0 10px rgba(194, 168, 90, 0.2); }

        .btn-portal { 
            width: 100%; padding: 15px; border: none; 
            background: linear-gradient(135deg, var(--accent-gold), #e8d08f); 
            color: #020617; font-weight: 700; text-transform: uppercase; 
            letter-spacing: 1.5px; cursor: pointer; border-radius: 8px; 
            transition: 0.3s; margin-top: 15px; 
        }
        
        .btn-portal:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(194, 168, 90, 0.3); }

        .msg { 
            color: #f87171; text-align: center; font-size: 0.85rem; margin-bottom: 20px; 
            background: rgba(248, 113, 113, 0.1); padding: 10px; border-radius: 6px; 
            border: 1px solid rgba(248, 113, 113, 0.2); 
        }

        .badge { 
            display: block; text-align: center; background: rgba(194, 168, 90, 0.1); 
            color: var(--accent-gold); padding: 5px 12px; border-radius: 20px; 
            font-size: 0.7rem; font-weight: bold; margin-bottom: 15px; 
            letter-spacing: 1.5px; width: fit-content; margin: 0 auto 20px auto; 
        }
    </style>
</head>
<body>
    <div class="login-card">
        <span class="badge">LOGISTICS PORTAL</span>
        <h2>Agent Access</h2>
        
        <?php if($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="input-group">
                <input type="email" name="email" class="input-field" placeholder="Agent Email" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" class="input-field" placeholder="Security PIN / Password" required>
            </div>
            <button name="login" class="btn-portal">Begin Shift</button>
        </form>
    </div>
</body>
</html>
<?php
session_start();
require_once "db.php";

$role_get = isset($_GET['role']) ? $_GET['role'] : (isset($_POST['role']) ? $_POST['role'] : 'customer');
$msg = "";

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password']; 
    $role = $_POST['role'];

   
    if ($role == 'agent') {
        $query = "SELECT * FROM delivery_agents WHERE email='$email' AND status='active'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
           
            if ($password === $row['password'] || password_verify($password, $row['password'])) {
                $_SESSION['delivery_id'] = $row['id'];
                $_SESSION['delivery_name'] = $row['name'];
                header("Location: delivery_dashboard.php");
                exit;
            } else {
                $msg = "<div class='msg' style='color:#ef4444;'>Incorrect Password!</div>";
            }
        } else {
            $msg = "<div class='msg' style='color:#ef4444;'>Agent email not found or inactive!</div>";
        }

   
    } elseif ($role == 'admin') {
        $query = "SELECT * FROM admins WHERE email='$email'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if ($password === $row['password'] || password_verify($password, $row['password'])) {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['name'] = $row['name'];
                header("Location: admin_dashboard.php");
                exit;
            } else {
                $msg = "<div class='msg' style='color:#ef4444;'>Incorrect Password!</div>";
            }
        } else {
            $msg = "<div class='msg' style='color:#ef4444;'>Admin email not found!</div>";
        }

    // 🚀 3. SELLER LOGIN
    } elseif ($role == 'seller') {
        $query = "SELECT * FROM sellers WHERE email='$email' AND status='approved'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if ($password === $row['password'] || password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id']; // Dashboard yehi id use karta hai
                $_SESSION['role'] = 'seller';
                $_SESSION['name'] = $row['name'];
                header("Location: seller_dashboard.php");
                exit;
            } else {
                $msg = "<div class='msg' style='color:#ef4444;'>Incorrect Password!</div>";
            }
        } else {
            $msg = "<div class='msg' style='color:#ef4444;'>Seller account not found or suspended!</div>";
        }

    // 🚀 4. CUSTOMER LOGIN
    } else {
        $query = "SELECT * FROM customers WHERE email='$email' AND status='active'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if ($password === $row['password'] || password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = 'customer';
                $_SESSION['name'] = $row['name'];
                header("Location: home.php");
                exit;
            } else {
                $msg = "<div class='msg' style='color:#ef4444;'>Incorrect Password!</div>";
            }
        } else {
            $msg = "<div class='msg' style='color:#ef4444;'>Customer account not found or suspended!</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($role_get) ?> Login | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* --- Base Theme (100% Original) --- */
        :root {
            --bg-base: #020617;
            --bg-card: rgba(15, 23, 42, 0.6);
            --accent-gold: #C2A85A;
            --accent-hover: #d4bc72;
            --text-primary: #F4EFE6;
            --border-subtle: rgba(194, 168, 90, 0.15);
            --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94);
            --danger: #EF4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--bg-base);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
            position: relative;
        }

        body::after {
            content: ""; position: fixed; inset: 0;
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png");
            opacity: 0.04; pointer-events: none; z-index: -1; mix-blend-mode: overlay;
        }

        .cursor-glow {
            position: absolute; width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(194, 168, 90, 0.05) 0%, transparent 70%);
            border-radius: 50%; pointer-events: none; z-index: 0;
            transform: translate(-50%, -50%); transition: opacity 0.3s;
        }

        .auth-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            padding: 50px;
            width: 100%;
            max-width: 440px;
            z-index: 1;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            animation: fadeIn 0.8s ease forwards;
            opacity: 0; transform: translateY(20px);
        }

        @keyframes fadeIn {
            to { opacity: 1; transform: translateY(0); }
        }

        .auth-header { text-align: center; margin-bottom: 40px; }
        .auth-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem; color: var(--accent-gold); margin-bottom: 10px;
        }

        .input-group { position: relative; margin-bottom: 30px; }
        
        .input-field {
            width: 100%;
            background: rgba(0, 0, 0, 0.2);
            border: none; border-bottom: 1px solid rgba(244, 239, 230, 0.2);
            padding: 15px 40px 15px 15px; 
            color: var(--text-primary);
            font-family: 'Inter', sans-serif; font-size: 1rem;
            outline: none; transition: 0.3s var(--ease-calm);
            border-radius: 4px 4px 0 0;
        }

        .input-label {
            position: absolute; left: 15px; top: 15px;
            color: rgba(244, 239, 230, 0.5); font-size: 1rem;
            pointer-events: none; transition: 0.3s var(--ease-calm);
        }

        .input-field:focus ~ .input-label,
        .input-field:not(:placeholder-shown) ~ .input-label,
        .input-field:-webkit-autofill ~ .input-label {
            top: -12px; left: 0; font-size: 0.75rem; color: var(--accent-gold);
        }

        .input-field:focus { border-bottom-color: var(--accent-gold); }

        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 30px #080c17 inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .icon-btn {
            position: absolute; right: 15px; top: 15px;
            cursor: pointer; color: rgba(244, 239, 230, 0.5);
            font-size: 1.1rem; user-select: none;
            transition: 0.3s; z-index: 10;
        }
        .icon-btn:hover { color: var(--accent-gold); }
        
        #clearEmailBtn { display: none; font-size: 0.9rem; top: 17px;}

        .auth-options {
            display: flex; justify-content: flex-start;
            align-items: center;
            font-size: 0.85rem; margin-bottom: 30px; color: var(--text-muted);
        }

        .auth-options label { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .auth-options input[type="checkbox"] { accent-color: var(--accent-gold); cursor: pointer;}

        .btn-submit {
            width: 100%; background: linear-gradient(135deg, var(--accent-gold), #e8d08f);
            color: #020617; border: none; padding: 16px; font-family: 'Inter', sans-serif;
            font-weight: 700; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 2px;
            cursor: pointer; border-radius: 4px; transition: 0.4s var(--ease-calm);
            box-shadow: 0 5px 15px rgba(194, 168, 90, 0.2);
        }

        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(194, 168, 90, 0.4); }

        .auth-footer { text-align: center; margin-top: 30px; font-size: 0.9rem; color: var(--text-muted); }
        .auth-footer a { color: var(--accent-gold); text-decoration: none; font-weight: 600; transition: 0.3s; }
        .auth-footer a:hover { text-decoration: underline; }

        .msg { text-align: center; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500; }
    </style>
</head>
<body>
    <div class="cursor-glow" id="glow"></div>

    <div class="auth-card">
        <div class="auth-header">
            <h1>Welcome</h1>
            <p style="color: var(--accent-gold); text-transform: uppercase; letter-spacing: 2px; font-size: 0.8rem; font-weight: bold;">
                <?= htmlspecialchars($role_get) ?> PORTAL
            </p>
        </div>

        <?= $msg ?>

        <form method="POST">
            <input type="hidden" name="role" value="<?= htmlspecialchars($role_get) ?>">

            <div class="input-group">
                <input type="email" name="email" id="email" class="input-field" required placeholder=" " autocomplete="username">
                <label for="email" class="input-label">Email Address</label>
                <span class="icon-btn" id="clearEmailBtn" onclick="clearEmailField()">✖</span>
            </div>
            
            <div class="input-group">
                <input type="password" name="password" id="password" class="input-field" required placeholder=" " autocomplete="current-password">
                <label for="password" class="input-label">Password</label>
                <span class="icon-btn" id="togglePasswordBtn" onclick="togglePassword()">👁️</span>
            </div>

            <div class="auth-options">
                <label><input type="checkbox" name="remember_me"> Remember Me</label>
            </div>

            <button type="submit" name="login" class="btn-submit">Sign In to Account</button>
        </form>

        <div style="text-align: center; margin-top: 20px; font-size: 0.8rem;">
            <a href="index.php" style="color: var(--text-muted); text-decoration: none;">← Back to Selection</a>
        </div>
    </div>

    <script>
        const glow = document.getElementById('glow');
        document.addEventListener('mousemove', (e) => {
            glow.style.left = e.clientX + 'px';
            glow.style.top = e.clientY + 'px';
        });

        const emailInput = document.getElementById('email');
        const clearEmailBtn = document.getElementById('clearEmailBtn');

        function checkEmailContent() {
            if (emailInput.value.length > 0) { clearEmailBtn.style.display = "block"; } 
            else { clearEmailBtn.style.display = "none"; }
        }
        
        emailInput.addEventListener('input', checkEmailContent);
        setTimeout(checkEmailContent, 100);

        function clearEmailField() {
            emailInput.value = "";
            clearEmailBtn.style.display = "none";
            emailInput.focus();
        }

        function togglePassword() {
            const pwdField = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            if (pwdField.type === "password") {
                pwdField.type = "text";
                toggleBtn.textContent = "🙈"; 
            } else {
                pwdField.type = "password";
                toggleBtn.textContent = "👁️"; 
            }
        }
    </script>
</body>
</html>
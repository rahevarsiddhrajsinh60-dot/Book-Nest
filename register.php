<?php
session_start();
require_once "db.php";

$msg = ""; $errors = [];
// URL se role uthao
$role_get = $_GET['role'] ?? 'customer'; 

if(isset($_POST['register'])){
    $name = trim($_POST['name']); 
    $email = trim($_POST['email']);
    $password = $_POST['password']; 
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role']; // Hidden input se aayega

    if(!in_array($role, ['customer', 'seller'])){
        $errors[] = "Invalid role selected.";
    }
    
    if($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    } else {
        // 🚀 Strong Password Validation
        $uppercase = preg_match('@[A-Z]@', $password);
        $lowercase = preg_match('@[a-z]@', $password);
        $number    = preg_match('@[0-9]@', $password);
        $specialChars = preg_match('@[^\w]@', $password);

        if(!$uppercase || !$lowercase || !$number || !$specialChars || strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long and include an uppercase letter, a lowercase letter, a number, and a special character.";
        }
    }

    // Pehle check karo ki Email pehle se toh nahi hai taaki "Fatal Error" na aaye
    if(empty($errors)){
        $table = ($role == 'seller') ? 'sellers' : 'customers';
        $check_email = mysqli_query($conn, "SELECT id FROM $table WHERE email='$email'");
        if(mysqli_num_rows($check_email) > 0){
            $errors[] = "Email already exists in our system.";
        }
    }

    if(empty($errors)){
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        
        // Seedha specific table me insert
        if($role == 'seller') {
            $id_proof = ""; 
            if(isset($_FILES['id_file']) && $_FILES['id_file']['error'] == 0){
                $id_proof = time() . "_" . basename($_FILES["id_file"]["name"]);
                // Directory create kar lena agar nahi hai toh
                @move_uploaded_file($_FILES["id_file"]["tmp_name"], "uploads/docs/" . $id_proof);
            }
            $stmt = mysqli_prepare($conn, "INSERT INTO sellers(name, email, password, status, id_proof) VALUES(?,?,?,?,?)");
            $status = 'pending';
            mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $hashed, $status, $id_proof);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO customers(name, email, password) VALUES(?,?,?)");
            mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashed);
        }
        
        if(mysqli_stmt_execute($stmt)){
            $msg = "✅ Registration Successful!";
            // Redirect wapas sahi login page par
            header("refresh:2;url=login.php?role=" . $role);
        } else {
            $errors[] = "Database Error: Could not register.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title><?= ucfirst($role_get) ?> Register | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #020617; --accent-gold: #C2A85A; --text-primary: #F4EFE6; --border-subtle: rgba(194, 168, 90, 0.15); --text-muted: #94a3b8; }
        * { box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; height: 100vh; display: flex; justify-content: center; align-items: center; margin: 0; }
        .register-card { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(20px); padding: 40px; border: 1px solid var(--border-subtle); width: 100%; max-width: 480px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        input { width: 100%; background: transparent; border: none; border-bottom: 1px solid var(--border-subtle); padding: 12px 0; color: white; margin-bottom: 25px; outline: none; font-size: 1rem; transition: 0.3s; }
        input:focus { border-bottom-color: var(--accent-gold); }
        
        /* 🚀 Autofill fix taaki white background na aaye */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px #0f172a inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .btn-portal { width: 100%; padding: 16px; background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #020617; font-weight: 700; border: none; cursor: pointer; text-transform: uppercase; margin-top: 10px; border-radius: 4px; transition: 0.3s; }
        .btn-portal:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(194, 168, 90, 0.2); }
        .error-text { color: #f87171; font-size: 0.85rem; margin-bottom: 5px; text-align: center; }
        .success-text { color: #4ade80; text-align: center; margin-bottom: 15px; }
        .link-area { text-align: center; margin-top: 25px; font-size: 0.85rem; color: #94a3b8; }
        .link-area a { color: var(--accent-gold); text-decoration: none; transition: 0.3s; }
        .link-area a:hover { text-decoration: underline; }

        /* Icon styling for password toggle */
        .pwd-toggle-icon {
            position: absolute;
            right: 10px;
            top: 12px;
            cursor: pointer;
            font-size: 1.1rem;
            user-select: none;
            color: var(--text-muted);
            transition: 0.3s;
        }
        .pwd-toggle-icon:hover { color: var(--accent-gold); }
    </style>
</head>
<body>
    <div class="register-card">
        <h2 style="font-family: 'Playfair Display'; color: var(--accent-gold); text-align: center; margin-bottom: 10px;">Create Account</h2>
        <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 30px;">
            JOINING AS: <b style="color: var(--accent-gold);"><?= htmlspecialchars($role_get) ?></b>
        </p>
        
        <?php if($msg) echo "<div class='success-text'>$msg</div>"; ?>
        <?php if(!empty($errors)) foreach($errors as $e) echo "<p class='error-text'>❌ $e</p>"; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="role" value="<?= htmlspecialchars($role_get) ?>">

            <input type="text" name="name" placeholder="Full Name" autocomplete="name" required>
            <input type="email" name="email" placeholder="Email Address" autocomplete="username" required>
            
            <div style="position: relative;">
                <input type="password" id="reg_password" name="password" placeholder="Password" autocomplete="new-password" style="margin-bottom: 5px; padding-right: 40px;" required>
                <span class="pwd-toggle-icon" id="icon_pass" onclick="toggleVisibility('reg_password', 'icon_pass')">👁️</span>
            </div>
            
            <div style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 20px; line-height: 1.4;">
                * Password needs: 8+ chars, 1 Uppercase, 1 Lowercase, 1 Number, 1 Special Char.
            </div>

            <input type="password" name="confirm_password" placeholder="Confirm Password" autocomplete="new-password" required>
            
            <?php if($role_get == 'seller'): ?>
            <div id="docs" style="padding: 15px; border: 1px dashed var(--border-subtle); margin-bottom: 20px; border-radius: 4px;">
                <p style="font-size: 0.8rem; color: var(--accent-gold); margin-bottom: 10px;">Upload ID Proof (JPG, PNG, PDF)</p>
                <input type="file" name="id_file" style="margin-bottom: 0; padding: 0; border: none;" required>
            </div>
            <?php endif; ?>
            
            <button name="register" class="btn-portal">Register</button>
        </form>
        <div class="link-area">Already have an account? <a href="login.php?role=<?= htmlspecialchars($role_get) ?>">Login here</a></div>
    </div>

    <script>
        function toggleVisibility(inputId, iconId) {
            const inputField = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (inputField.type === "password") {
                inputField.type = "text";
                icon.textContent = "🙈"; // Hide icon
            } else {
                inputField.type = "password";
                icon.textContent = "👁️"; // Show icon
            }
        }
    </script>
</body>
</html>
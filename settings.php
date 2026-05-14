<?php
session_start();
require_once "db.php";

// Agar koi bhi login nahi hai, toh login pe bhejo
if (!isset($_SESSION['user_id']) && !isset($_SESSION['delivery_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$table_name = "";
$current_user_id = 0;

// 🚀 ASLI FIX: Role ke hisaab se table ka naam pata lagana
if (isset($_SESSION['role'])) {
    $table_name = ($_SESSION['role'] == 'seller') ? "sellers" : "customers";
    $current_user_id = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['delivery_id'])) {
    $table_name = "delivery_agents";
    $current_user_id = (int)$_SESSION['delivery_id'];
} elseif (isset($_SESSION['admin_id'])) {
    $table_name = "admins";
    $current_user_id = (int)$_SESSION['admin_id'];
}

// Handle Form Submission (Settings Update karna)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($table_name)) {
    $new_name = mysqli_real_escape_string($conn, $_POST['name']);
    $new_password = $_POST['password'];

    // Update Name in exact table
    $update_query = "UPDATE $table_name SET name = '$new_name' WHERE id = $current_user_id";
    
    // If password is provided, update it too
    if (!empty($new_password)) {
        // Using plain password as requested by your original code setup
        $update_query = "UPDATE $table_name SET name = '$new_name', password = '$new_password' WHERE id = $current_user_id";
    }

    if (mysqli_query($conn, $update_query)) {
        $_SESSION['name'] = $new_name; // Update session
        if(isset($_SESSION['delivery_name'])) $_SESSION['delivery_name'] = $new_name;
        $message = "<div class='msg success'>Your archives have been successfully updated.</div>";
    } else {
        $message = "<div class='msg error'>Error updating profile. The archives are locked.</div>";
    }
}

// Fetch current details for the form
$current_name = "";
$current_email = "";

if (!empty($table_name)) {
    $user_query = mysqli_query($conn, "SELECT * FROM $table_name WHERE id = $current_user_id");
    if ($user_data = mysqli_fetch_assoc($user_query)) {
        $current_name = $user_data['name'] ?? "";
        $current_email = $user_data['email'] ?? "";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings | Book Nest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-base: #080604; 
            --text-primary: #F4EFE6; 
            --text-muted: rgba(244, 239, 230, 0.6);
            --accent-gold: #D4AF37; 
            --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; overflow-x: hidden; }
        
        .library-background { position: fixed; top: -10%; left: -10%; width: 120%; height: 120%; background: url('https://images.unsplash.com/photo-1541963463532-d68292c34b19?q=80&w=2500&auto=format&fit=crop') center/cover no-repeat; z-index: -3; filter: brightness(0.18) sepia(0.3) contrast(1.25) blur(5px); pointer-events: none; }
        .library-overlay { position: fixed; inset: 0; z-index: -2; background: radial-gradient(circle at center, rgba(10, 6, 4, 0.6) 0%, rgba(3, 2, 1, 0.98) 100%); pointer-events: none; }

        .premium-nav { padding: 24px 5%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(212, 175, 55, 0.15); background: rgba(10, 8, 6, 0.95); backdrop-filter: blur(12px); }
        .nav-logo { font-family: 'Playfair Display', serif; font-size: 1.5rem; color: var(--text-primary); text-decoration: none; text-shadow: 0 0 15px rgba(212, 175, 55, 0.3);}
        .nav-link { font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-primary); text-decoration: none; transition: 0.3s; }
        .nav-link:hover { color: var(--accent-gold); }

        .form-wrapper { display: flex; justify-content: center; align-items: center; min-height: 80vh; padding: 50px 5%; animation: cascade-up 1s var(--ease-calm) forwards; opacity: 0; transform: translateY(40px); }
        
        .settings-glass {
            background: rgba(18, 14, 10, 0.85); backdrop-filter: blur(20px);
            border: 1px solid rgba(212, 175, 55, 0.15); border-radius: 12px;
            width: 100%; max-width: 600px; padding: 50px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.9);
        }

        .settings-header { margin-bottom: 40px; text-align: center; }
        .settings-header h1 { font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-bottom: 10px; color: var(--accent-gold); }
        .settings-header p { color: var(--text-muted); }

        .form-group { margin-bottom: 30px; position: relative; }
        .form-label { display: block; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 8px; }
        .form-input { 
            width: 100%; background: transparent; border: none; border-bottom: 1px solid rgba(244, 239, 230, 0.2); 
            color: var(--text-primary); font-family: 'Inter', sans-serif; font-size: 1.1rem; padding: 10px 0; outline: none; transition: 0.3s; 
        }
        .form-input:focus { border-bottom-color: var(--accent-gold); }
        .form-input:disabled { color: rgba(244, 239, 230, 0.3); border-bottom-style: dashed; cursor: not-allowed; }

        .btn-submit { 
            width: 100%; background: var(--accent-gold); color: #000; border: none; padding: 16px; 
            font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; 
            border-radius: 4px; cursor: pointer; transition: 0.4s; margin-top: 20px; box-shadow: 0 10px 20px rgba(212, 175, 55, 0.2);
        }
        .btn-submit:hover { background: #E5C354; transform: translateY(-3px); box-shadow: 0 15px 30px rgba(212, 175, 55, 0.4); }

        .msg { padding: 15px; border-radius: 4px; margin-bottom: 30px; font-size: 0.9rem; text-align: center; }
        .msg.success { background: rgba(46, 204, 113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; }
        .msg.error { background: rgba(231, 76, 60, 0.1); border: 1px solid #e74c3c; color: #e74c3c; }

        @keyframes cascade-up { to { opacity: 1; transform: translateY(0); } }

        .page-flip-overlay { position: fixed; top: 0; left: 100%; width: 100vw; height: 100vh; background: url("https://www.transparenttextures.com/patterns/aged-paper.png"), #e8dcc4; z-index: 999999; pointer-events: none; transform-origin: left center; transform: rotateY(90deg); box-shadow: -40px 0 80px rgba(0,0,0,0.8) inset, -15px 0 50px rgba(0,0,0,0.6); transition: transform 0.6s cubic-bezier(0.64, 0.04, 0.35, 1), left 0s 0.6s; }
        .page-flip-overlay.is-flipping { left: 0; transform: rotateY(0deg); transition: transform 0.6s cubic-bezier(0.64, 0.04, 0.35, 1), left 0s; }
    </style>
</head>
<body>

    <div class="library-background"></div>
    <div class="library-overlay"></div>
    <div class="page-flip-overlay" id="pageFlipOverlay"></div>

    <nav class="premium-nav">
        <a href="home.php" class="nav-logo">Book Nest</a>
        <a href="profile.php" class="nav-link">← Back to Profile</a>
    </nav>

    <div class="form-wrapper">
        <div class="settings-glass">
            <div class="settings-header">
                <h1>Profile Settings</h1>
                <p>Modify your records in the library.</p>
            </div>

            <?= $message ?>

            <form action="settings.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-input" value="<?= htmlspecialchars($current_name) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address (Immutable Archive)</label>
                    <input type="email" class="form-input" value="<?= htmlspecialchars($current_email) ?>" disabled title="Email cannot be changed">
                </div>

                <div class="form-group" style="margin-top: 50px;">
                    <label class="form-label">New Password (Leave blank to keep current)</label>
                    <input type="password" name="password" class="form-input" placeholder="••••••••">
                </div>

                <button type="submit" class="btn-submit">Save Changes to Archives</button>
            </form>
        </div>
    </div>

    <script>
        // Page Flip Logic
        window.addEventListener('pageshow', function(event) { if (event.persisted) document.getElementById('pageFlipOverlay').classList.remove('is-flipping'); });
        document.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function(e) {
                const target = this.href;
                if (!target || target.includes('javascript:') || this.target === '_blank') return;
                e.preventDefault();
                document.getElementById('pageFlipOverlay').classList.add('is-flipping');
                setTimeout(() => { window.location.href = target; }, 600);
            });
        });
    </script>
</body>
</html>
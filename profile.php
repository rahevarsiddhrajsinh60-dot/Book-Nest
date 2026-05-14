<?php
session_start();
require_once "db.php";

// Agar koi bhi login nahi hai, toh login pe bhejo
if (!isset($_SESSION['user_id']) && !isset($_SESSION['delivery_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$user_name = $_SESSION['name'] ?? ($_SESSION['delivery_name'] ?? "Reader");
$user_data = [];

// 🚀 ASLI FIX: Role ke hisaab se sahi table se data nikalna
if (isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    $user_id = (int)$_SESSION['user_id'];
    if ($role == 'customer') {
        $query = mysqli_query($conn, "SELECT * FROM customers WHERE id = $user_id");
    } else {
        $query = mysqli_query($conn, "SELECT * FROM sellers WHERE id = $user_id");
    }
    $user_data = mysqli_fetch_assoc($query);
} elseif (isset($_SESSION['delivery_id'])) {
    $agent_id = (int)$_SESSION['delivery_id'];
    $query = mysqli_query($conn, "SELECT * FROM delivery_agents WHERE id = $agent_id");
    $user_data = mysqli_fetch_assoc($query);
} elseif (isset($_SESSION['admin_id'])) {
    $admin_id = (int)$_SESSION['admin_id'];
    $query = mysqli_query($conn, "SELECT * FROM admins WHERE id = $admin_id");
    $user_data = mysqli_fetch_assoc($query);
}

$user_email = $user_data['email'] ?? "Email not found";
$join_date = isset($user_data['created_at']) ? date('F Y', strtotime($user_data['created_at'])) : "Just Started";

// Dummy stats for premium look (you can replace with actual DB queries later)
$books_owned = 12; // Placeholder
$active_rentals = 2; // Placeholder
$wishlist_count = 5; // Placeholder
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Book Nest</title>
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
        
        /* Premium Background */
        .library-background {
            position: fixed; top: -10%; left: -10%; width: 120%; height: 120%; 
            background: url('https://images.unsplash.com/photo-1541963463532-d68292c34b19?q=80&w=2500&auto=format&fit=crop') center/cover no-repeat;
            z-index: -3; filter: brightness(0.18) sepia(0.3) contrast(1.25) blur(5px);
            pointer-events: none;
        }
        .library-overlay {
            position: fixed; inset: 0; z-index: -2;
            background: radial-gradient(circle at center, rgba(10, 6, 4, 0.6) 0%, rgba(3, 2, 1, 0.98) 100%);
            pointer-events: none;
        }

        /* Nav */
        .premium-nav { padding: 24px 5%; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(212, 175, 55, 0.15); background: rgba(10, 8, 6, 0.95); backdrop-filter: blur(12px); }
        .nav-logo { font-family: 'Playfair Display', serif; font-size: 1.5rem; color: var(--text-primary); text-decoration: none; text-shadow: 0 0 15px rgba(212, 175, 55, 0.3);}
        .nav-link { font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-primary); text-decoration: none; transition: 0.3s; }
        .nav-link:hover { color: var(--accent-gold); }

        /* Dashboard Container */
        .dashboard-wrapper { display: flex; justify-content: center; align-items: center; min-height: 80vh; padding: 50px 5%; animation: cascade-up 1s var(--ease-calm) forwards; opacity: 0; transform: translateY(40px); }
        
        .profile-glass {
            background: rgba(18, 14, 10, 0.65); backdrop-filter: blur(20px);
            border: 1px solid rgba(212, 175, 55, 0.2); border-radius: 16px;
            width: 100%; max-width: 800px; padding: 60px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.8), inset 0 0 40px rgba(212, 175, 55, 0.05);
            position: relative; overflow: hidden;
        }
        
        .profile-glass::before {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 5px;
            background: linear-gradient(to right, transparent, var(--accent-gold), transparent);
        }

        .profile-header { display: flex; align-items: center; gap: 30px; margin-bottom: 50px; border-bottom: 1px solid rgba(212, 175, 55, 0.1); padding-bottom: 40px; }
        
        .avatar-lg {
            width: 120px; height: 120px; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-gold), #8A6D3B);
            color: var(--bg-base); display: flex; align-items: center; justify-content: center;
            font-family: 'Playfair Display', serif; font-size: 4rem; font-weight: 700;
            box-shadow: 0 15px 35px rgba(212, 175, 55, 0.3);
        }

        .user-info h1 { font-family: 'Playfair Display', serif; font-size: 2.5rem; margin-bottom: 5px; text-shadow: 0 5px 15px rgba(0,0,0,0.8);}
        .user-info p { color: var(--text-muted); font-size: 1rem; margin-bottom: 10px; }
        .badge { display: inline-block; padding: 6px 16px; background: rgba(212, 175, 55, 0.1); border: 1px solid var(--accent-gold); color: var(--accent-gold); border-radius: 30px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; }

        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: rgba(0,0,0,0.4); border: 1px solid rgba(244, 239, 230, 0.1); padding: 30px 20px; border-radius: 8px; text-align: center; transition: 0.4s; }
        .stat-card:hover { transform: translateY(-5px); border-color: rgba(212, 175, 55, 0.4); background: rgba(212, 175, 55, 0.05); }
        .stat-val { font-family: 'Playfair Display', serif; font-size: 2.5rem; color: var(--accent-gold); margin-bottom: 5px; }
        .stat-label { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); }

        .actions { display: flex; gap: 20px; justify-content: center; }
        .btn-gold { background: var(--accent-gold); color: #000; border: 1px solid var(--accent-gold); padding: 12px 30px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; border-radius: 4px; text-decoration: none; transition: 0.3s; box-shadow: 0 10px 20px rgba(212, 175, 55, 0.2);}
        .btn-gold:hover { background: transparent; color: var(--accent-gold); }
        .btn-outline { background: transparent; color: var(--text-primary); border: 1px solid rgba(244, 239, 230, 0.3); padding: 12px 30px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.1em; border-radius: 4px; text-decoration: none; transition: 0.3s; }
        .btn-outline:hover { border-color: var(--accent-gold); color: var(--accent-gold); }

        @keyframes cascade-up { to { opacity: 1; transform: translateY(0); } }

        /* Page Flip */
        .page-flip-overlay { position: fixed; top: 0; left: 100%; width: 100vw; height: 100vh; background: url("https://www.transparenttextures.com/patterns/aged-paper.png"), #e8dcc4; z-index: 999999; pointer-events: none; transform-origin: left center; transform: rotateY(90deg); box-shadow: -40px 0 80px rgba(0,0,0,0.8) inset, -15px 0 50px rgba(0,0,0,0.6); transition: transform 0.6s cubic-bezier(0.64, 0.04, 0.35, 1), left 0s 0.6s; }
        .page-flip-overlay.is-flipping { left: 0; transform: rotateY(0deg); transition: transform 0.6s cubic-bezier(0.64, 0.04, 0.35, 1), left 0s; }

        @media (max-width: 768px) {
            .profile-header { flex-direction: column; text-align: center; }
            .stats-grid { grid-template-columns: 1fr; }
            .actions { flex-direction: column; }
        }
    </style>
</head>
<body>

    <div class="library-background"></div>
    <div class="library-overlay"></div>
    <div class="page-flip-overlay" id="pageFlipOverlay"></div>

    <nav class="premium-nav">
        <a href="home.php" class="nav-logo">Book Nest</a>
        <a href="home.php" class="nav-link">← Return to Archives</a>
    </nav>

    <div class="dashboard-wrapper">
        <div class="profile-glass">
            <div class="profile-header">
                <div class="avatar-lg"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                <div class="user-info">
                    <h1><?= htmlspecialchars($user_name) ?></h1>
                    <p><?= htmlspecialchars($user_email) ?></p>
                    <span class="badge">Reader since <?= $join_date ?></span>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-val"><?= $books_owned ?></div>
                    <div class="stat-label">Books Owned</div>
                </div>
                <div class="stat-card">
                    <div class="stat-val"><?= $active_rentals ?></div>
                    <div class="stat-label">Active Rentals</div>
                </div>
                <div class="stat-card">
                    <div class="stat-val"><?= $wishlist_count ?></div>
                    <div class="stat-label">In Wishlist</div>
                </div>
            </div>

            <div class="actions">
                <a href="settings.php" class="btn-gold">Edit Profile Settings</a>
                <a href="logout.php" class="btn-outline" style="border-color: rgba(200, 50, 50, 0.5); color: #ff6b6b;">Sign Out</a>
            </div>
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
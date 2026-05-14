<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if(!isset($_SESSION['admin_id'])){ header("Location: admin_login.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&family=Cormorant+Garamond:ital,wght@1,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base: #020617;
            --bg-card: rgba(15, 23, 42, 0.6);
            --accent-gold: #C2A85A;
            --text-primary: #F4EFE6;
            --text-muted: rgba(244, 239, 230, 0.5);
            --border-subtle: rgba(194, 168, 90, 0.15);
            --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background-color: var(--bg-base); color: var(--text-primary); 
            font-family: 'Inter', sans-serif; display: flex; height: 100vh; overflow: hidden; 
        }
        
        body::after {
            content: ""; position: fixed; inset: 0;
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png");
            opacity: 0.04; pointer-events: none; z-index: 9999; mix-blend-mode: overlay;
        }

        .sidebar { 
            width: 280px; background: rgba(10, 15, 28, 0.95); 
            border-right: 1px solid var(--border-subtle); padding: 40px 25px; 
            display: flex; flex-direction: column; z-index: 100; backdrop-filter: blur(15px);
        }
        .sidebar h2 { 
            font-family: 'Playfair Display', serif; color: var(--accent-gold); 
            font-size: 1.8rem; margin-bottom: 50px; text-align: center;
        }
        .sidebar a { 
            display: block; padding: 14px 20px; color: var(--text-muted); 
            text-decoration: none; font-size: 0.85rem; font-weight: 500; 
            text-transform: uppercase; letter-spacing: 0.1em; border-radius: 4px; 
            margin-bottom: 10px; transition: 0.4s var(--ease-calm);
        }
        .sidebar a:hover, .sidebar a.active { 
            color: var(--text-primary); background: rgba(194, 168, 90, 0.08);
            border-left: 3px solid var(--accent-gold); transform: translateX(8px);
        }
        .logout-link { margin-top: auto; color: #ef4444 !important; border-left: none !important; }

        .main-wrapper { flex: 1; overflow-y: auto; padding: 60px 6%; position: relative; z-index: 2; }
        .main-header h1 { 
            font-family: 'Playfair Display', serif; font-size: 2.8rem; 
            margin-bottom: 40px; border-bottom: 1px solid var(--border-subtle); padding-bottom: 20px;
        }

        .cursor-glow {
            position: fixed; top: 0; left: 0; width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(194, 168, 90, 0.03) 0%, transparent 70%);
            border-radius: 50%; pointer-events: none; z-index: 1; transform: translate(-50%, -50%);
        }

        /* Top Navbar ki styling (Sidebar se alag) */
        .top-navbar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .top-navbar a { color: #f87171; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="cursor-glow" id="glow"></div>
    
    <div class="sidebar">
        <h2>Book Nest<br><span style="font-size: 0.7rem; letter-spacing: 3px; color: var(--text-muted);">ADMIN</span></h2>
        <a href="admin_dashboard.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_dashboard.php'?'active':'' ?>">Control Center</a>
        <a href="admin_sellers.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_sellers.php'?'active':'' ?>">Curators</a>
        <a href="admin_users.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_users.php'?'active':'' ?>">Readers</a>
        <a href="admin_book.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_book.php'?'active':'' ?>">The Archives</a>
        <a href="admin_orders.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_orders.php'?'active':'' ?>">Transaction Log</a>
        <a href="admin_feedback.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_feedback.php'?'active':'' ?>">Reflections</a>
        <a href="admin_agents.php" class="<?= basename($_SERVER['PHP_SELF'])=='admin_agents.php'?'active':'' ?>">Logistics Fleet</a>
        
        <a href="logout.php" class="logout-link">Exit Session</a>
    </div>

    <div class="main-wrapper">
        
        <div class="top-navbar">
            <span style="color: var(--text-muted); margin-right: 15px;">
                Welcome, <?php echo $_SESSION['name'] ?? 'Admin'; ?>!
            </span>
            <a href="logout.php">Logout</a>
        </div>

    <script>
        const glow = document.getElementById('glow');
        document.addEventListener('mousemove', (e) => {
            glow.style.left = e.clientX + 'px';
            glow.style.top = e.clientY + 'px';
        });
    </script>
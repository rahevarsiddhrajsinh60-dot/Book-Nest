<?php
session_start();
require_once "db.php";

// ✅ Guest Access Fix
$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['name'] ?? "Reader";

// ✅ Fetch Wallet Balance for Logged-in User
$buyer_wallet = 0;
if($user_id){
    $wallet_q = mysqli_query($conn, "SELECT wallet_balance FROM customers WHERE id=".(int)$user_id);
    if($wallet_q && mysqli_num_rows($wallet_q) > 0){
        $wallet_row = mysqli_fetch_assoc($wallet_q);
        $buyer_wallet = (float)($wallet_row['wallet_balance'] ?? 0);
    }
}

/* The Living Library Greeting */
date_default_timezone_set('Asia/Kolkata'); 
$hour = date('H');
if ($hour >= 5 && $hour < 12) {
    $greeting = "Good morning, " . htmlspecialchars($user_name) . ". A new day for a new story.";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good afternoon, " . htmlspecialchars($user_name) . ". Find your midday escape.";
} elseif ($hour >= 17 && $hour < 22) {
    $greeting = "Good evening, " . htmlspecialchars($user_name) . ". The lamps are lit.";
} else {
    $greeting = "Late night reading, " . htmlspecialchars($user_name) . "? The archives are quiet tonight.";
}

/* 1. Fetch Physical Books to BUY */
$buy_books = mysqli_query($conn,"
    SELECT * FROM books 
    WHERE status='approved' AND type='physical' AND price > 0 
    ORDER BY id DESC LIMIT 4
");

/* 2. Fetch Books to RENT */
$rent_books = mysqli_query($conn,"
    SELECT * FROM books 
    WHERE status='approved' AND rent_price > 0 
    ORDER BY id DESC LIMIT 4
"); 

/* 3. Fetch E-BOOKS */
$ebooks = mysqli_query($conn,"
    SELECT * FROM books 
    WHERE status='approved' AND type='ebook'
    ORDER BY id DESC LIMIT 4
");

/* Random featured book for Spotlight */
$featured = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT * FROM books 
    WHERE status='approved'
    ORDER BY RAND() LIMIT 1
"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>BookNest | A Living Library</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Lora:ital,wght@0,400;1,400&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

    <style>
        /* COLOR PSYCHOLOGY & SYSTEM - PREMIUM DARK MODE */
        :root {
            --bg-base: #05070a;
            --bg-card: rgba(15, 23, 42, 0.4);
            --text-primary: #F8FAFC; 
            --text-muted: #94A3B8;
            --accent-gold: #D4AF37;
            --accent-plum: #8A6D3B; 
            --border-light: rgba(255, 255, 255, 0.08);
            --border-gold: rgba(212, 175, 55, 0.2);
            --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: rgba(212, 175, 55, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent-gold); }

        body {
            background-color: var(--bg-base);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif; font-weight: 300;
            line-height: 1.6; overflow-x: hidden; position: relative;
        }

        /* 🌟 Subtle Premium Background Glow 🌟 */
        .ambient-glow {
            position: fixed; top: -10%; left: 50%; transform: translateX(-50%);
            width: 70vw; height: 70vw;
            background: radial-gradient(circle, rgba(212, 175, 55, 0.08) 0%, transparent 60%);
            border-radius: 50%; z-index: -1; pointer-events: none;
            animation: breathe 10s infinite alternate ease-in-out;
        }
        @keyframes breathe { 0% { opacity: 0.5; transform: translateX(-50%) scale(0.95); } 100% { opacity: 1; transform: translateX(-50%) scale(1.05); } }

        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/stardust.png"); opacity: 0.15; pointer-events: none; z-index: -1; }
        
        h1, h2, h3, h4 { font-family: 'Playfair Display', serif; font-weight: 600; letter-spacing: 0.5px; }
        .handwritten { font-family: 'Lora', serif; font-style: italic; color: var(--accent-gold); }
        .scroll-progress { position: fixed; top: 0; left: 0; height: 3px; background: linear-gradient(to right, transparent, var(--accent-gold)); width: 0%; z-index: 10000; pointer-events: none; }

        /* --- Navbar Styles --- */
        .premium-nav { position: fixed; top: 0; width: 100%; padding: 20px 5%; display: flex; justify-content: space-between; align-items: center; z-index: 1000; transition: all 0.4s var(--ease-calm); }
        .premium-nav.scrolled { padding: 15px 5%; background: rgba(5, 7, 10, 0.9); backdrop-filter: blur(15px); border-bottom: 1px solid var(--border-gold); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        
        /* 🔥 FIX: BookNest text with no space and Golden glow 🔥 */
        .nav-logo { font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--accent-gold); text-decoration: none; font-weight: 700; letter-spacing: 1px; text-shadow: 0 0 15px rgba(212, 175, 55, 0.5); transition: 0.3s;}
        .nav-logo:hover { text-shadow: 0 0 25px rgba(212, 175, 55, 0.8); transform: scale(1.02); }
        
        .nav-actions { display: flex; gap: 25px; align-items: center; position: relative; z-index: 10;}
        .nav-link { font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-primary); background: transparent; border: none; cursor: pointer; text-decoration: none; transition: 0.3s; font-weight: 500;}
        .nav-link:hover { color: var(--accent-gold); text-shadow: 0 0 10px rgba(212, 175, 55, 0.3);}

        /* Search Overlay */
        .search-overlay { position: fixed; inset: 0; background: rgba(5, 7, 10, 0.95); backdrop-filter: blur(10px); z-index: 2000; display: flex; flex-direction: column; justify-content: center; align-items: center; opacity: 0; visibility: hidden; transition: all 0.4s; }
        .search-overlay.active { opacity: 1; visibility: visible; }
        .search-close { position: absolute; top: 30px; right: 5%; background: none; border: none; color: var(--text-muted); font-size: 2.5rem; cursor: pointer; transition: color 0.3s;}
        .search-close:hover { color: var(--accent-gold); }
        .search-form { width: 90%; max-width: 800px; transform: translateY(30px); transition: all 0.5s ease; }
        .search-overlay.active .search-form { transform: translateY(0); }
        .massive-input { width: 100%; background: transparent; border: none; border-bottom: 1px solid var(--text-muted); color: var(--text-primary); font-family: 'Playfair Display', serif; font-size: clamp(2rem, 4vw, 3rem); padding-bottom: 10px; margin-bottom: 40px; outline: none; transition: 0.3s;}
        .massive-input:focus { border-bottom-color: var(--accent-gold); box-shadow: 0 10px 0 -9px var(--accent-gold); }
        
        .filter-section { margin-bottom: 30px; }
        .filter-title { font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--accent-gold); margin-bottom: 12px; display: block; }
        .chip-group { display: flex; gap: 12px; flex-wrap: wrap; }
        .chip-group input[type="radio"] { display: none; }
        .chip-label { padding: 8px 18px; border: 1px solid var(--border-light); border-radius: 30px; font-family: 'Inter', sans-serif; font-size: 0.85rem; color: var(--text-muted); cursor: pointer; transition: all 0.3s; }
        .chip-group input[type="radio"]:checked + .chip-label { background: var(--accent-gold); border-color: var(--accent-gold); color: #000; font-weight: 600; box-shadow: 0 0 15px rgba(212, 175, 55, 0.4);}

        /* Drawer Menu */
        .drawer-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(5px); z-index: 1001; opacity: 0; visibility: hidden; transition: 0.4s; }
        .drawer-overlay.active { opacity: 1; visibility: visible; }
        .reading-room-drawer {
            position: fixed; top: 0; right: 0; width: 100%; max-width: 380px; height: 100vh;
            background: linear-gradient(145deg, #0f172a, #05070a); border-left: 1px solid var(--border-gold); z-index: 1002;
            padding: 40px; transform: translateX(100%); transition: transform 0.5s var(--ease-calm);
            display: flex; flex-direction: column; box-shadow: -15px 0 40px rgba(0,0,0,0.8); overflow-y: auto;
        }
        .reading-room-drawer.active { transform: translateX(0); }
        .drawer-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-bottom: 16px; border-bottom: 1px solid var(--border-light); }
        .drawer-menu { list-style: none; display: flex; flex-direction: column; gap: 20px; }
        .drawer-menu a { display: block; text-decoration: none; color: var(--text-primary); font-size: 1.1rem; transition: 0.3s; }
        .drawer-menu a:hover { color: var(--accent-gold); transform: translateX(5px); }

        /* Profile Card in Drawer */
        .user-profile-card { background: rgba(255, 255, 255, 0.03); border: 1px solid var(--border-gold); border-radius: 12px; padding: 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 16px; box-shadow: inset 0 0 20px rgba(212,175,55,0.05); transition: 0.3s;}
        .user-profile-card:hover { background: rgba(212,175,55,0.05); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3), inset 0 0 20px rgba(212,175,55,0.1);}
        .profile-avatar { width: 55px; height: 55px; min-width: 55px; border-radius: 50%; background: linear-gradient(135deg, var(--accent-gold), #8A6D3B); color: #000; display: flex; align-items: center; justify-content: center; font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 700; box-shadow: 0 0 15px rgba(212,175,55,0.4); }
        .profile-info h4 { font-size: 1.2rem; margin-bottom: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px;}
        .profile-badge { font-size: 0.75rem; color: var(--accent-gold); text-transform: uppercase; letter-spacing: 1px; display: block;}
        .profile-actions { display: flex; gap: 12px; margin-top: 10px; }
        .btn-profile-link { font-family: 'Inter', sans-serif; font-size: 0.75rem; color: var(--text-muted); text-decoration: none; transition: 0.3s; text-transform: uppercase; border-bottom: 1px solid transparent;}
        .btn-profile-link:hover { color: var(--accent-gold); border-color: var(--accent-gold); }

        /* Premium Hero Section */
        .immersive-entry { height: 75vh; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; position: relative; padding: 0 5%; z-index: 2;}
        .immersive-entry h1 { font-size: clamp(2.8rem, 6vw, 4.5rem); line-height: 1.2; margin-bottom: 20px; max-width: 900px; text-shadow: 0 10px 30px rgba(0,0,0,0.8); }
        .greeting-text { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; color: var(--accent-gold); font-style: italic; text-shadow: 0 5px 15px rgba(212,175,55,0.3); }

        /* Standard Product Section */
        .product-section { padding: 80px 5%; position: relative; z-index: 2;}
        .product-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px; border-bottom: 1px solid var(--border-gold); padding-bottom: 15px; }
        .product-title { font-size: 2.2rem; text-shadow: 0 5px 15px rgba(0,0,0,0.5); }
        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 40px 30px; }
        
        /* ✨ Premium 2D Book Cards with Glassmorphism ✨ */
        .book-card { display: flex; flex-direction: column; text-decoration: none; color: var(--text-primary); transition: all 0.4s var(--ease-calm); background: var(--bg-card); padding: 15px; border-radius: 12px; border: 1px solid var(--border-light); backdrop-filter: blur(10px); }
        .book-card:hover { transform: translateY(-8px); border-color: var(--accent-gold); box-shadow: 0 15px 35px rgba(0,0,0,0.6), 0 0 20px rgba(212, 175, 55, 0.15); }
        
        .cover-wrapper { position: relative; width: 100%; aspect-ratio: 2/3; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.5); margin-bottom: 20px; overflow: hidden; background: #1a1510;}
        .cover-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s var(--ease-calm); }
        .book-card:hover .cover-wrapper img { transform: scale(1.05); }
        
        .book-peek { position: absolute; inset: 0; background: rgba(5, 7, 10, 0.85); color: var(--accent-gold); font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: 1.1rem; padding: 20px; display: flex; align-items: center; justify-content: center; text-align: center; opacity: 0; transition: opacity 0.4s ease; border: 1px solid rgba(212, 175, 55, 0.3); border-radius: 8px;}
        .book-card:hover .book-peek { opacity: 1; }
        
        .book-title-grid { font-family: 'Playfair Display', serif; font-size: 1.25rem; margin-bottom: 5px; line-height: 1.3; transition: color 0.3s; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;}
        .book-card:hover .book-title-grid { color: var(--accent-gold); }
        .book-author-grid { font-family: 'Inter', sans-serif; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px;}
        .book-price-grid { font-family: 'Inter', sans-serif; font-size: 1.15rem; color: var(--accent-gold); font-weight: 600; margin-top: auto;}
        .sub-tag { font-size: 0.8rem; color: var(--accent-plum); text-transform: uppercase; letter-spacing: 1px; display: inline-block; margin-left: 12px; font-family: 'Inter', sans-serif;}

        /* Emotion Grid */
        .emotion-discovery { padding: 80px 10%; position: relative; z-index: 2;}
        .section-title { text-align: center; font-size: 2.5rem; margin-bottom: 50px; text-shadow: 0 5px 15px rgba(0,0,0,0.5); }
        .emotion-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; }
        .emotion-tile { height: 160px; border: 1px solid var(--border-light); display: flex; align-items: center; justify-content: center; text-decoration: none; color: var(--text-primary); font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; transition: all 0.4s var(--ease-calm); background: var(--bg-card); border-radius: 12px; backdrop-filter: blur(8px); }
        .emotion-tile:hover { background: rgba(212, 175, 55, 0.08); border-color: var(--accent-gold); transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.4); letter-spacing: 1px;}

        /* Simple Spotlight */
        .story-spotlight { padding: 100px 10%; display: flex; align-items: center; gap: 60px; background: linear-gradient(90deg, rgba(15,23,42,0.8), rgba(5,7,10,0.9)); border-top: 1px solid var(--border-gold); border-bottom: 1px solid var(--border-gold); position: relative; z-index: 2;}
        .spotlight-left { flex: 1; display: flex; justify-content: center; }
        .book-3d-wrapper img { width: 320px; max-width: 100%; box-shadow: 0 15px 35px rgba(0,0,0,0.8); border-radius: 8px; transition: transform 0.4s ease; border-left: 2px solid rgba(255,255,255,0.2);}
        .book-3d-wrapper:hover img { transform: scale(1.03) translateY(-10px); box-shadow: 0 25px 50px rgba(0,0,0,0.9), 0 0 30px rgba(212,175,55,0.2);}
        .spotlight-right { flex: 1.5; }
        .spotlight-right h2 { font-size: 3.2rem; margin-bottom: 12px; text-shadow: 0 5px 15px rgba(0,0,0,0.5);}
        .author-text { font-size: 1rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 25px; display: block; }
        .pull-quote { font-size: 1.4rem; line-height: 1.7; margin-bottom: 35px; border-left: 3px solid var(--accent-gold); padding-left: 25px; font-style: italic; color: rgba(255,255,255,0.9);}
        
        .btn-gold-solid { background: linear-gradient(135deg, var(--accent-gold), #8A6D3B); color: #000; padding: 15px 35px; font-family: 'Inter', sans-serif; font-size: 1rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; border-radius: 6px; text-decoration: none; display: inline-block; transition: all 0.3s; box-shadow: 0 5px 15px rgba(212,175,55,0.3); border: none;}
        .btn-gold-solid:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(212,175,55,0.5); background: linear-gradient(135deg, #e8d08f, var(--accent-gold));}

        /* Simple Readers Circle */
        .readers-circle { padding: 100px 10%; position: relative; z-index: 2;}
        .polaroid-grid { display: flex; gap: 35px; justify-content: center; flex-wrap: wrap; margin-top: 50px; }
        .polaroid { background: #f4efe6; padding: 15px 15px 35px 15px; box-shadow: 0 15px 30px rgba(0,0,0,0.6); width: 260px; transition: all 0.4s var(--ease-calm); border-radius: 4px;}
        .polaroid:hover { transform: translateY(-15px) scale(1.05) rotate(2deg); z-index: 10; box-shadow: 0 25px 40px rgba(0,0,0,0.8), 0 0 20px rgba(212,175,55,0.3);}
        .polaroid-img { width: 100%; height: 220px; background: #ccc; margin-bottom: 15px; object-fit: cover; border-radius: 2px;}
        .polaroid-text { color: #120e0a; font-family: 'Lora', serif; font-size: 1rem; text-align: center; font-weight: bold;}
        .polaroid-reader { display: block; margin-top: 10px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: #666; text-align: center;}

        /* Footer */
        .editorial-footer { padding: 80px 5% 40px; background: #020305; border-top: 1px solid var(--border-gold); position: relative; z-index: 2; }
        .footer-content { display: flex; justify-content: space-between; max-width: 1200px; margin: 0 auto; flex-wrap: wrap; gap: 40px; }
        .footer-heading { font-size: 2.2rem; color: var(--accent-gold); margin-bottom: 15px; }
        .footer-text { color: var(--text-muted); font-size: 1rem; margin-bottom: 20px; max-width: 300px; }
        .footer-links { display: flex; flex-direction: column; gap: 15px; }
        .footer-links a { color: var(--text-muted); text-decoration: none; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; transition: color 0.3s; }
        .footer-links a:hover { color: var(--accent-gold); }

        @media (max-width: 900px) {
            .story-spotlight { flex-direction: column; text-align: center; padding: 60px 5%;}
            .pull-quote { border-left: none; padding-left: 0; }
            .book-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 25px;}
            .footer-content { flex-direction: column; }
        }
    </style>
</head>
<body>

    <div class="ambient-glow"></div>

    <div class="scroll-progress" id="scrollProgress"></div>

    <nav class="premium-nav" id="mainNav">
        <a href="home.php" class="nav-logo">BookNest</a>
        <div class="nav-actions">
            <button class="nav-link" onclick="toggleSearch()">Search</button>

            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="cart.php" class="nav-link">My Shelf</a>
                <button class="nav-link" onclick="toggleDrawer()" style="border: 1px solid var(--border-gold); padding: 8px 16px; border-radius: 6px;">Menu</button>
            <?php else: ?>
                <a href="login.php" class="nav-link" style="color: var(--accent-gold);">Sign In</a>
                <a href="register.php" class="nav-link" style="border: 1px solid var(--accent-gold); padding: 8px 18px; border-radius: 6px; font-weight: 600;">Join Nest</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="search-overlay" id="searchOverlay">
        <button class="search-close" onclick="toggleSearch()">&times;</button>
        <form action="explore.php" method="GET" class="search-form">
            <input type="text" name="query" class="massive-input" placeholder="Search titles, authors, genres..." autocomplete="off">
            
            <div style="display: flex; flex-wrap: wrap; gap: 40px;">
                <div class="filter-section">
                    <span class="filter-title">Book Format</span>
                    <div class="chip-group">
                        <input type="radio" id="fmt_all" name="format" value="all" checked>
                        <label for="fmt_all" class="chip-label">All Formats</label>
                        <input type="radio" id="fmt_physical" name="format" value="physical">
                        <label for="fmt_physical" class="chip-label">Physical</label>
                        <input type="radio" id="fmt_rent" name="format" value="rent">
                        <label for="fmt_rent" class="chip-label">Rent</label>
                        <input type="radio" id="fmt_ebook" name="format" value="ebook">
                        <label for="fmt_ebook" class="chip-label">E-Book</label>
                    </div>
                </div>

                <div class="filter-section">
                    <span class="filter-title">Language</span>
                    <div class="chip-group">
                        <input type="radio" id="lang_all" name="language" value="all" checked>
                        <label for="lang_all" class="chip-label">All</label>
                        <input type="radio" id="lang_en" name="language" value="English">
                        <label for="lang_en" class="chip-label">English</label>
                        <input type="radio" id="lang_gu" name="language" value="Gujarati">
                        <label for="lang_gu" class="chip-label">Gujarati</label>
                        <input type="radio" id="lang_hi" name="language" value="Hindi">
                        <label for="lang_hi" class="chip-label">Hindi</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-gold-solid" style="margin-top: 20px;">Search Collection</button>
        </form>
    </div>

    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
    <div class="reading-room-drawer" id="readingRoom">
        <div class="drawer-header">
            <h3 style="color: var(--accent-gold);">Your Space</h3>
            <button style="background:none;border:none;color:var(--text-muted);font-size:2rem;cursor:pointer;line-height:1;" onclick="toggleDrawer()">&times;</button>
        </div>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <div class="user-profile-card">
                <div class="profile-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
                <div class="profile-info">
                    <h4><?= htmlspecialchars($user_name) ?></h4>
                    <span class="profile-badge">Student Access</span>
                    <div class="profile-actions">
                        <a href="profile.php" class="btn-profile-link">Profile</a>
                        <a href="settings.php" class="btn-profile-link">Settings</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <ul class="drawer-menu">
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="my_orders.php">My Orders</a></li>
                <li><a href="my_ebook.php">My E-Books</a></li>
                <li><a href="cart.php">Shopping Cart</a></li>
                <li><a href="wishlist.php">Wishlist</a></li>
                <li><a href="feedback_customer.php">Provide Feedback</a></li>
                
                <li>
                    <a href="#" style="color: var(--accent-gold); font-weight: 600; cursor: default; border-left: 2px solid var(--accent-gold); padding-left: 10px;">
                        Wallet Balance: ₹<?= number_format($buyer_wallet, 2) ?>
                    </a>
                </li>

                <li style="margin-top: 25px; border-top: 1px solid var(--border-light); padding-top: 20px;">
                    <a href="logout.php" style="color: #ef4444; font-weight: 500;">Logout</a>
                </li>
            <?php else: ?>
                <li><a href="login.php" style="color: var(--accent-gold);">Sign In</a></li>
                <li><a href="register.php">Create Account</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <header class="immersive-entry">
        <h1>Some stories change your life.<br>Others remind you who you are.</h1>
        <p class="greeting-text"><?= $greeting ?></p>
    </header>

    <?php if(mysqli_num_rows($buy_books) > 0): ?>
    <section class="product-section" id="collection-buy">
        <div class="product-header">
            <h2 class="product-title">The Physical Archives <span class="sub-tag">To Keep</span></h2>
            <a href="explore.php?format=physical" class="nav-link" style="color: var(--accent-gold);">View All →</a>
        </div>
        
        <div class="book-grid">
            <?php while($b = mysqli_fetch_assoc($buy_books)): 
                $desc = !empty($b['description']) ? $b['description'] : 'A quiet journey awaits within these pages.';
            ?>
            <a href="book_details.php?id=<?= $b['id'] ?>" class="book-card">
                <div class="cover-wrapper">
                    <img src="uploads/<?= htmlspecialchars($b['image']) ?>" alt="Cover">
                    <div class="book-peek">"<?= htmlspecialchars(substr(strip_tags($desc), 0, 70)) ?>..."</div>
                </div>
                <div class="book-title-grid"><?= htmlspecialchars($b['title']) ?></div>
                <div class="book-author-grid"><?= htmlspecialchars($b['author'] ?? 'Unknown') ?></div>
                <div class="book-price-grid">₹<?= htmlspecialchars($b['price']) ?></div>
            </a>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="product-section" id="collection-rent">
        <div class="product-header">
            <h2 class="product-title">The Borrowing Shelf <span class="sub-tag">To Rent</span></h2>
            <a href="explore.php?format=rent" class="nav-link" style="color: var(--accent-gold);">View All →</a>
        </div>
        <div class="book-grid">
            <?php if(mysqli_num_rows($rent_books) > 0): ?>
                <?php while($b = mysqli_fetch_assoc($rent_books)): ?>
                <a href="book_details.php?id=<?= $b['id'] ?>" class="book-card">
                    <div class="cover-wrapper"><img src="uploads/<?= htmlspecialchars($b['image']) ?>" alt="Cover"></div>
                    <div class="book-title-grid"><?= htmlspecialchars($b['title']) ?></div>
                    <div class="book-price-grid">₹<?= htmlspecialchars($b['rent_price']) ?> <span style="font-size: 0.8rem; font-weight: 400; color: var(--text-muted);">/ day</span></div>
                </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="color: var(--text-muted); font-style: italic; grid-column: 1 / -1; padding: 20px; background: var(--bg-card); border-radius: 8px; text-align: center; border: 1px dashed var(--border-gold);">New titles arriving soon to the borrowing shelf.</div>
            <?php endif; ?>
        </div>
    </section>

    <?php if(mysqli_num_rows($ebooks) > 0): ?>
    <section class="product-section" id="collection-ebook">
        <div class="product-header">
            <h2 class="product-title">Digital Reading Room <span class="sub-tag">E-Books</span></h2>
            <a href="explore.php?format=ebook" class="nav-link" style="color: var(--accent-gold);">View All →</a>
        </div>
        <div class="book-grid">
            <?php while($b = mysqli_fetch_assoc($ebooks)): ?>
            <a href="book_details.php?id=<?= $b['id'] ?>" class="book-card">
                <div class="cover-wrapper"><img src="uploads/<?= htmlspecialchars($b['image']) ?>" alt="Cover"></div>
                <div class="book-title-grid"><?= htmlspecialchars($b['title']) ?></div>
                <div class="book-price-grid">Digital Access</div>
            </a>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="emotion-discovery" id="discover">
        <h2 class="section-title">Browse by Mood</h2>
        <div class="emotion-grid">
            <a href="explore.php?mood=mystery" class="emotion-tile"><span>Mystery</span></a>
            <a href="explore.php?mood=ambition" class="emotion-tile"><span>Ambition</span></a>
            <a href="explore.php?mood=romance" class="emotion-tile"><span>Romance</span></a>
            <a href="explore.php?mood=thrills" class="emotion-tile"><span>Thriller</span></a>
        </div>
    </section>

    <?php if($featured): ?>
    <section class="story-spotlight">
        <div class="spotlight-left">
            <div class="book-3d-wrapper">
                <img src="uploads/<?= htmlspecialchars($featured['image']) ?>" alt="Featured">
            </div>
        </div>
        <div class="spotlight-right">
            <h2><?= htmlspecialchars($featured['title']) ?></h2>
            <span class="author-text">By <?= htmlspecialchars($featured['author'] ?? 'Unknown Author') ?></span>
            <p class="pull-quote">"<?= htmlspecialchars(substr(strip_tags(!empty($featured['description']) ? $featured['description'] : 'A quiet journey awaits.'), 0, 150)) ?>..."</p>
            <a href="book_details.php?id=<?= $featured['id'] ?>" class="btn-gold-solid">
                <?= isset($_SESSION['user_id']) ? "View Details" : "Login to Explore" ?>
            </a>
        </div>
    </section>
    <?php endif; ?>

    <section class="readers-circle">
        <h2 class="section-title">Community Reviews</h2>
        <div class="polaroid-grid">
            <div class="polaroid"><img src="https://images.unsplash.com/photo-1544928147-79a2dbc1f389?q=80&w=400&auto=format&fit=crop" class="polaroid-img" alt="Reader"><p class="polaroid-text">"Found a quiet place in my mind again."</p><span class="polaroid-reader">— User Review</span></div>
            <div class="polaroid"><img src="https://images.unsplash.com/photo-1511895426328-dc8714191300?q=80&w=400&auto=format&fit=crop" class="polaroid-img" alt="Reader"><p class="polaroid-text">"Exactly what I needed for my exams."</p><span class="polaroid-reader">— Student Feedback</span></div>
            <div class="polaroid"><img src="https://images.unsplash.com/photo-1525114704381-805178b668d2?q=80&w=400&auto=format&fit=crop" class="polaroid-img" alt="Reader"><p class="polaroid-text">"Great collection of rare textbooks."</p><span class="polaroid-reader">— Verified Buyer</span></div>
        </div>
    </section>

    <footer class="editorial-footer">
        <div class="footer-content">
            <div>
                <h3 class="footer-heading" style="font-family: 'Playfair Display', serif; font-weight: 700; letter-spacing: 1px;">BookNest</h3>
                <p class="footer-text">Connecting readers and sellers across the campus with a premium literary experience.</p>
            </div>
            <div class="footer-links">
                <a href="feedback_customer.php">Contact Support</a> 
                <a href="<?= isset($_SESSION['user_id']) ? 'logout.php' : 'login.php' ?>"><?= isset($_SESSION['user_id']) ? 'Logout' : 'Sign In' ?></a>
            </div>
        </div>
    </footer>

    <script>
        // Smooth Scroll Progress & Navbar Effect
        window.addEventListener('scroll', () => { 
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop; 
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight; 
            const scrolled = (winScroll / height) * 100; 
            document.getElementById("scrollProgress").style.width = scrolled + "%";
            
            const nav = document.getElementById('mainNav'); 
            if (window.scrollY > 50) nav.classList.add('scrolled'); else nav.classList.remove('scrolled');
        });

        // Search & Menu Toggles
        function toggleSearch() { 
            const overlay = document.getElementById('searchOverlay'); 
            overlay.classList.toggle('active'); 
            if(overlay.classList.contains('active')){ setTimeout(() => { document.querySelector('.massive-input').focus(); }, 100); } 
        }
        function toggleDrawer() { 
            document.getElementById('readingRoom').classList.toggle('active'); 
            document.getElementById('drawerOverlay').classList.toggle('active'); 
        }
    </script>
</body>
</html>
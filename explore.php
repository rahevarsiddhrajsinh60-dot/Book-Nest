<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? "Reader";

/* =========================================
   DYNAMIC SEARCH & FILTER LOGIC
   ========================================= */
$sql = "SELECT * FROM books WHERE status='approved'";
$filters_applied = [];

// 1. Keyword Search
$query_string = isset($_GET['query']) ? trim($_GET['query']) : '';
if ($query_string !== '') {
    $safe_query = mysqli_real_escape_string($conn, $query_string);
    $sql .= " AND (title LIKE '%$safe_query%' OR author LIKE '%$safe_query%' OR category LIKE '%$safe_query%')";
    $filters_applied[] = "Search: '" . htmlspecialchars($query_string) . "'";
}

// 2. Format Filter
$format = isset($_GET['format']) ? $_GET['format'] : 'all';
if ($format === 'physical') {
    $sql .= " AND price > 0";
    $filters_applied[] = "Format: Physical";
} elseif ($format === 'rent') {
    $sql .= " AND rent_price > 0";
    $filters_applied[] = "Format: Rent";
} elseif ($format === 'ebook') {
    // Checking for ebook type or existence of pdf_file based on your DB
    $sql .= " AND (type='ebook' OR (pdf_file IS NOT NULL AND pdf_file != ''))";
    $filters_applied[] = "Format: E-Book";
}

// 3. Language Filter
$language = isset($_GET['language']) ? $_GET['language'] : 'all';
if ($language !== 'all') {
    $safe_lang = mysqli_real_escape_string($conn, $language);
    $sql .= " AND language = '$safe_lang'";
    $filters_applied[] = "Language: " . htmlspecialchars($language);
}

// 4. Mood/Category Filter (From the Homepage tiles)
$mood = isset($_GET['mood']) ? $_GET['mood'] : '';
if ($mood !== '') {
    $safe_mood = mysqli_real_escape_string($conn, $mood);
    // You can adjust this to match your actual database categories
    $sql .= " AND category LIKE '%$safe_mood%'";
    $filters_applied[] = "Mood: " . ucfirst(htmlspecialchars($mood));
}

$sql .= " ORDER BY id DESC";
$results = mysqli_query($conn, $sql);
$result_count = mysqli_num_rows($results);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>The Archives | Book Nest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Lora:ital,wght@0,400;1,400&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">

    <style>
        /* COLOR PSYCHOLOGY & SYSTEM */
        :root {
            --bg-base: #121826; 
            --bg-drawer: #0f141f; 
            --text-primary: #F4EFE6; 
            --text-muted: rgba(244, 239, 230, 0.6);
            --accent-gold: #C2A85A; 
            --accent-plum: #6D597A; 
            --spacing-unit: 8px;
            --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            background-color: var(--bg-base); color: var(--text-primary);
            font-family: 'Inter', sans-serif; font-weight: 300;
            line-height: 1.6; overflow-x: hidden; position: relative; min-height: 100vh;
            display: flex; flex-direction: column;
        }

        body::after {
            content: ""; position: fixed; inset: 0;
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png");
            opacity: 0.04; pointer-events: none; z-index: 9999; mix-blend-mode: overlay;
        }

        h1, h2, h3, h4 { font-family: 'Playfair Display', serif; font-weight: 500; letter-spacing: -0.02em; }

        /* =========================================
           TOP NAVIGATION BAR
           ========================================= */
        .premium-nav {
            position: fixed; top: 0; width: 100%; padding: 24px 5%;
            display: flex; justify-content: space-between; align-items: center;
            z-index: 1000; transition: all 0.5s var(--ease-calm);
            background: rgba(18, 24, 38, 0.9); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(194, 168, 90, 0.1);
        }
        .nav-logo { font-family: 'Playfair Display', serif; font-size: 1.5rem; color: var(--text-primary); text-decoration: none; }
        .nav-actions { display: flex; gap: 32px; align-items: center; }
        .nav-link {
            font-family: 'Inter', sans-serif; font-size: 0.75rem; text-transform: uppercase;
            letter-spacing: 0.1em; color: var(--text-primary); background: transparent;
            border: none; cursor: pointer; text-decoration: none; transition: color 0.3s;
        }
        .nav-link:hover { color: var(--accent-gold); }

        /* =========================================
           "READING ROOM" DRAWER (Side Menu)
           ========================================= */
        .drawer-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 1001; opacity: 0; visibility: hidden; transition: 0.4s; }
        .drawer-overlay.active { opacity: 1; visibility: visible; }
        .reading-room-drawer {
            position: fixed; top: 0; right: 0; width: 100%; max-width: 350px; height: 100vh;
            background: var(--bg-drawer); border-left: 1px solid rgba(194, 168, 90, 0.1); z-index: 1002;
            padding: 40px; transform: translateX(100%); transition: transform 0.5s var(--ease-calm);
            display: flex; flex-direction: column;
        }
        .reading-room-drawer.active { transform: translateX(0); }
        .drawer-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; padding-bottom: 16px; border-bottom: 1px solid rgba(244, 239, 230, 0.1); }
        .drawer-menu { list-style: none; display: flex; flex-direction: column; gap: 20px; }
        .drawer-menu a { display: block; text-decoration: none; color: var(--text-primary); font-size: 1.1rem; transition: 0.3s; }
        .drawer-menu a:hover { color: var(--accent-gold); transform: translateX(5px); }

        /* =========================================
           EXPLORE HEADER
           ========================================= */
        .explore-header {
            padding: 140px 5% 40px;
            text-align: center;
            border-bottom: 1px solid rgba(194, 168, 90, 0.1);
        }
        .explore-title {
            font-size: clamp(2.5rem, 4vw, 4rem);
            margin-bottom: 16px;
        }
        .explore-meta {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.2rem;
            color: var(--text-muted);
            font-style: italic;
            margin-bottom: 24px;
        }
        .active-filters {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .filter-tag {
            background: rgba(194, 168, 90, 0.1);
            color: var(--accent-gold);
            padding: 6px 16px;
            border-radius: 30px;
            font-family: 'Inter', sans-serif;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            border: 1px solid rgba(194, 168, 90, 0.3);
        }
        .clear-filters {
            color: var(--accent-plum);
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            display: flex;
            align-items: center;
            margin-left: 8px;
            transition: color 0.3s;
        }
        .clear-filters:hover { color: #d49a9f; }

        /* =========================================
           RESULTS GRID
           ========================================= */
        .results-container { padding: 60px 5% 100px; flex: 1; }
        
        .empty-state {
            text-align: center;
            padding: 80px 0;
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            color: var(--text-muted);
            font-style: italic;
        }

        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 40px; }
        .book-card { display: flex; flex-direction: column; text-decoration: none; color: var(--text-primary); transition: transform 0.3s; }
        .book-card:hover { transform: translateY(-8px); }
        .book-cover { width: 100%; aspect-ratio: 2/3; object-fit: cover; border-radius: 4px; box-shadow: 0 10px 20px rgba(0,0,0,0.5); margin-bottom: 16px; transition: 0.3s; }
        .book-card:hover .book-cover { box-shadow: 0 15px 30px rgba(194, 168, 90, 0.2); }
        .book-title-grid { font-family: 'Playfair Display', serif; font-size: 1.2rem; margin-bottom: 4px; line-height: 1.2; }
        .book-author-grid { font-family: 'Inter', sans-serif; font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px; }
        
        .book-pricing-tags {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: auto;
        }
        .price-tag {
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            color: var(--accent-gold);
            background: rgba(194, 168, 90, 0.05);
            padding: 4px 8px;
            border-radius: 2px;
            display: inline-block;
            width: fit-content;
        }
        .rent-tag { color: var(--accent-plum); background: rgba(109, 89, 122, 0.1); }
        .digital-tag { color: #818cf8; background: rgba(129, 140, 248, 0.1); }

        .reveal { opacity: 0; transform: translateY(20px); transition: 0.8s ease-out; }
        .reveal.active { opacity: 1; transform: translateY(0); }

        @media (max-width: 900px) {
            .book-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 24px;}
        }
    </style>
</head>
<body>

    <nav class="premium-nav">
        <a href="home.php" class="nav-logo">Book Nest</a>
        <div class="nav-actions">
            <a href="home.php" class="nav-link">Search</a> 
            <a href="cart.php" class="nav-link">My Shelf</a>
            <button class="nav-link" onclick="toggleDrawer()">My Reading Room</button>
        </div>
    </nav>

    <div class="drawer-overlay" id="drawerOverlay" onclick="toggleDrawer()"></div>
    <div class="reading-room-drawer" id="readingRoom">
        <div class="drawer-header">
            <h3>Your Space</h3>
            <button class="close-btn" onclick="toggleDrawer()">&times;</button>
        </div>
        <ul class="drawer-menu">
            <li><a href="my_orders.php">My Orders</a></li>
            <li><a href="cart.php">My Shelf (Cart)</a></li>
            <li><a href="wishlist.php">My Nest (Wishlist)</a></li>
            <li><a href="feedback_customer.php">Share Thoughts</a></li>
            <li style="margin-top: 24px; border-top: 1px solid rgba(244, 239, 230, 0.1); padding-top: 16px;">
                <a href="logout.php" style="color: var(--accent-plum);">Logout</a>
            </li>
        </ul>
    </div>

    <header class="explore-header reveal">
        <h1 class="explore-title">The Archives</h1>
        <p class="explore-meta">Found <?= $result_count ?> stories matching your desires.</p>
        
        <?php if(!empty($filters_applied)): ?>
        <div class="active-filters">
            <?php foreach($filters_applied as $filter): ?>
                <span class="filter-tag"><?= $filter ?></span>
            <?php endforeach; ?>
            <a href="explore.php" class="clear-filters">✕ Clear All</a>
        </div>
        <?php endif; ?>
    </header>

    <main class="results-container reveal">
        <?php if($result_count == 0): ?>
            <div class="empty-state">
                We couldn't find any manuscripts matching this exact description.<br>
                <a href="explore.php" style="color: var(--accent-gold); text-decoration: none; font-size: 1.1rem; display: block; margin-top: 24px;">Return to the full collection</a>
            </div>
        <?php else: ?>
            <div class="book-grid">
                <?php while($b = mysqli_fetch_assoc($results)): ?>
                <a href="book_details.php?id=<?= $b['id'] ?>" class="book-card">
                    <img src="uploads/<?= htmlspecialchars($b['image']) ?>" alt="Cover" class="book-cover">
                    <div class="book-title-grid"><?= htmlspecialchars($b['title']) ?></div>
                    <div class="book-author-grid"><?= htmlspecialchars($b['author'] ?? 'Unknown') ?></div>
                    
                    <div class="book-pricing-tags">
                        <?php if(!empty($b['price']) && $b['price'] > 0): ?>
                            <span class="price-tag">Buy: ₹<?= htmlspecialchars($b['price']) ?></span>
                        <?php endif; ?>

                        <?php if(!empty($b['rent_price']) && $b['rent_price'] > 0): ?>
                            <span class="price-tag rent-tag">Rent: ₹<?= htmlspecialchars($b['rent_price']) ?>/day</span>
                        <?php endif; ?>

                        <?php if($b['type'] == 'ebook' || !empty($b['pdf_file'])): ?>
                            <span class="price-tag digital-tag">Digital Copy Available</span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function toggleDrawer() {
            document.getElementById('readingRoom').classList.toggle('active');
            document.getElementById('drawerOverlay').classList.toggle('active');
        }

        const observerOptions = { root: null, rootMargin: '0px', threshold: 0.1 };
        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.reveal').forEach((element) => { observer.observe(element); });
    </script>

</body>
</html>
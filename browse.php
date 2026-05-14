<?php
session_start();
require_once "db.php";

// Fetch all active books from the database
$books_query = mysqli_query($conn, "SELECT * FROM books WHERE status='active' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Explore Library | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #020617; --bg-card: rgba(15, 23, 42, 0.6); --accent-gold: #C2A85A; --text-main: #F8FAFC; --text-muted: #94A3B8; --border-light: rgba(194, 168, 90, 0.2); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-base); color: var(--text-main); padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid var(--border-light); padding-bottom: 20px; }
        .logo { font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--accent-gold); text-decoration: none; font-weight: 700; }
        .nav-btn { background: transparent; color: var(--text-main); border: 1px solid var(--border-light); padding: 8px 16px; border-radius: 6px; text-decoration: none; transition: 0.3s; }
        .nav-btn:hover { border-color: var(--accent-gold); color: var(--accent-gold); }
        .page-title { font-family: 'Playfair Display', serif; color: var(--accent-gold); font-size: 2.5rem; margin-bottom: 30px; text-align: center; }
        .books-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto; }
        .book-card { background: var(--bg-card); border: 1px solid var(--border-light); border-radius: 12px; overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; }
        .book-card:hover { transform: translateY(-5px); border-color: var(--accent-gold); box-shadow: 0 10px 20px rgba(0,0,0,0.5); }
        .book-img { width: 100%; height: 300px; object-fit: cover; border-bottom: 1px solid var(--border-light); }
        .book-info { padding: 20px; display: flex; flex-direction: column; flex-grow: 1; }
        .book-title { font-family: 'Playfair Display', serif; font-size: 1.2rem; color: #fff; margin-bottom: 5px; }
        .book-author { font-size: 0.85rem; color: var(--text-muted); margin-bottom: 15px; }
        .book-price { font-size: 1.1rem; color: var(--accent-gold); font-weight: 600; margin-bottom: 20px; }
        .book-type { font-size: 0.7rem; background: rgba(194, 168, 90, 0.1); padding: 3px 8px; border-radius: 4px; border: 1px solid var(--border-light); display: inline-block; margin-bottom: 10px; text-transform: uppercase; color: var(--accent-gold); width: fit-content;}
        .buy-btn { text-align: center; background: var(--accent-gold); color: #000; padding: 10px; text-decoration: none; font-weight: 600; border-radius: 6px; transition: 0.3s; margin-top: auto; }
        .buy-btn:hover { background: #d4bc72; box-shadow: 0 0 10px rgba(194, 168, 90, 0.4); }
    </style>
</head>
<body>
    <div class="header">
        <a href="index.php" class="logo">BookNest</a>
        <div>
            <a href="index.php" class="nav-btn">Back to Home</a>
            <a href="login.php" class="nav-btn" style="margin-left: 10px; background: rgba(194, 168, 90, 0.1); border-color: var(--accent-gold); color: var(--accent-gold);">Login to Buy</a>
        </div>
    </div>

    <h1 class="page-title">The Grand Library</h1>

    <div class="books-grid">
        <?php if($books_query && mysqli_num_rows($books_query) > 0): ?>
            <?php while($book = mysqli_fetch_assoc($books_query)): ?>
                <div class="book-card">
                    <img src="uploads/<?= htmlspecialchars($book['image']) ?>" alt="Cover" class="book-img" onerror="this.src='https://via.placeholder.com/220x300?text=No+Cover'">
                    <div class="book-info">
                        <span class="book-type"><?= htmlspecialchars($book['type']) ?></span>
                        <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                        <p class="book-author">By <?= htmlspecialchars($book['author']) ?></p>
                        
                        <?php if($book['type'] == 'rent'): ?>
                            <div class="book-price">Rs.<?= number_format($book['rent_price'], 2) ?> <span style="font-size:0.8rem; color:var(--text-muted); font-weight:normal;">/day</span></div>
                        <?php else: ?>
                            <div class="book-price">Rs.<?= number_format($book['price'], 2) ?></div>
                        <?php endif; ?>
                        
                        <a href="login.php" class="buy-btn">Login to Procure</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; grid-column: 1/-1; color: var(--text-muted);">The library is currently updating its archives. Check back soon.</p>
        <?php endif; ?>
    </div>
</body>
</html>
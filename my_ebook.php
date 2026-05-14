<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 🔥 FIX: Improved SQL Query to fetch both old and new E-Book purchases 🔥
$query = mysqli_query($conn, "
    SELECT b.id as book_id, b.title, b.author, b.image, b.pdf_file, MAX(o.created_at) as purchased_at
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN books b ON oi.book_id = b.id
    WHERE o.user_id = $user_id 
    AND o.payment_status = 'Paid' 
    AND (oi.type = 'ebook' OR b.type = 'ebook')
    GROUP BY b.id, b.title, b.author, b.image, b.pdf_file
    ORDER BY purchased_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Digital Archives | Book Nest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --accent-plum: #6D597A; --border-subtle: rgba(194, 168, 90, 0.15); --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: rgba(194, 168, 90, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent-gold); }

        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        
        .minimal-nav { padding: 32px 5%; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 2; }
        .back-link { color: var(--text-muted); text-decoration: none; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: color 0.3s ease; }
        .back-link:hover { color: var(--accent-gold); }

        .container { max-width: 1200px; margin: 0 auto; padding: 60px 5% 120px; width: 100%; position: relative; z-index: 2; animation: fade-up 1s forwards; opacity: 0; transform: translateY(20px); }
        @keyframes fade-up { to { opacity: 1; transform: translateY(0); } }

        .page-title { font-family: 'Playfair Display', serif; font-size: clamp(2.5rem, 4vw, 3.5rem); font-weight: 500; margin-bottom: 8px; color: var(--accent-gold); }
        .page-subtitle { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--text-muted); font-style: italic; margin-bottom: 60px; }

        .ebook-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 40px; }
        
        .ebook-card { display: flex; flex-direction: column; background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 20px; border-radius: 4px; transition: all 0.4s var(--ease-calm); backdrop-filter: blur(10px); }
        .ebook-card:hover { transform: translateY(-10px); border-color: rgba(194, 168, 90, 0.3); box-shadow: 0 15px 30px rgba(0,0,0,0.4); }
        
        .book-cover { width: 100%; aspect-ratio: 2/3; object-fit: cover; border-radius: 2px; margin-bottom: 20px; box-shadow: 0 10px 20px rgba(0,0,0,0.5); }
        .book-title { font-family: 'Playfair Display', serif; font-size: 1.2rem; margin-bottom: 4px; line-height: 1.2; color: var(--text-primary); }
        .book-author { font-family: 'Inter', sans-serif; font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 20px; }

        .btn-read { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; border: none; padding: 12px; font-family: 'Inter', sans-serif; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; border-radius: 2px; transition: 0.4s; text-decoration: none; text-align: center; margin-top: auto;}
        .btn-read:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(194, 168, 90, 0.3); }

        .empty-state { text-align: center; font-family: 'Lora', serif; font-style: italic; font-size: 1.2rem; color: var(--text-muted); padding: 80px 0; }
    </style>
</head>
<body>

    <nav class="minimal-nav">
        <a href="home.php" class="back-link">← Return to Gallery</a>
    </nav>

    <div class="container">
        <h1 class="page-title">Digital Archives</h1>
        <p class="page-subtitle">Your personal collection of acquired e-manuscripts, available anytime.</p>

        <?php if(mysqli_num_rows($query) == 0): ?>
            <div class="empty-state">Your digital collection is currently empty. Explore the archives to acquire stories.</div>
        <?php else: ?>
            <div class="ebook-grid">
                <?php while($book = mysqli_fetch_assoc($query)): 
                    $cover = !empty($book['image']) ? $book['image'] : 'default_cover.jpg';
                ?>
                    <div class="ebook-card">
                        <img src="uploads/<?= htmlspecialchars($cover) ?>" class="book-cover" alt="Cover">
                        <div class="book-title"><?= htmlspecialchars($book['title']) ?></div>
                        <div class="book-author">By <?= htmlspecialchars($book['author'] ?? 'Unknown') ?></div>
                        
                        <a href="read_ebook.php?id=<?= $book['book_id'] ?>" class="btn-read" target="_blank">Open Manuscript</a>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>
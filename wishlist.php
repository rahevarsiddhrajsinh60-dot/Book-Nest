<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$user_id = $_SESSION['user_id'];

// Fetch wishlist items from the correct table `wishlists`
$result = mysqli_query($conn, "
    SELECT w.id AS wishlist_id, b.id AS book_id, b.title, b.author, b.price, b.rent_price, b.deposit, b.image
    FROM wishlists w
    JOIN books b ON w.book_id = b.id
    WHERE w.user_id = $user_id
    ORDER BY w.id DESC
");

// Check for wishlist notification
$wishlist_msg = $_SESSION['wishlist_msg'] ?? null;
unset($_SESSION['wishlist_msg']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Nest | Book Nest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Lora:ital,wght@0,400;1,400&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">

    <style>
        /* COLOR PSYCHOLOGY & SYSTEM */
        :root {
            --bg-base: #121826; 
            --text-primary: #F4EFE6; 
            --text-muted: rgba(244, 239, 230, 0.5);
            --accent-gold: #C2A85A; 
            --accent-plum: #6D597A; 
            --border-subtle: rgba(194, 168, 90, 0.15);
            --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background-color: var(--bg-base);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            font-weight: 300;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Soft paper grain */
        body::after {
            content: ""; position: fixed; inset: 0;
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png");
            opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay;
        }

        /* Minimal Nav */
        .minimal-nav {
            padding: 32px 5%;
            border-bottom: 1px solid var(--border-subtle);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .back-link {
            color: var(--text-muted); text-decoration: none;
            font-family: 'Inter', sans-serif; font-size: 0.85rem;
            text-transform: uppercase; letter-spacing: 0.1em;
            transition: color 0.3s ease;
        }
        .back-link:hover { color: var(--accent-gold); }

        .page-container {
            padding: 60px 5% 120px;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
            flex: 1;
        }

        .page-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.5rem, 4vw, 3.5rem);
            font-weight: 500;
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .page-subtitle {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.2rem;
            color: var(--text-muted);
            font-style: italic;
            margin-bottom: 60px;
        }

        /* THE GRID */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 40px;
        }

        .card {
            display: flex;
            flex-direction: column;
            animation: soft-fade-in 1s var(--ease-calm) forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        @keyframes soft-fade-in {
            to { opacity: 1; transform: translateY(0); }
        }

        .card img {
            width: 100%;
            aspect-ratio: 2/3;
            object-fit: cover;
            border-radius: 4px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            margin-bottom: 20px;
            transition: transform 0.4s var(--ease-calm), box-shadow 0.4s;
        }
        .card:hover img {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(194, 168, 90, 0.15);
        }

        .card-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: var(--text-primary);
            line-height: 1.2;
            margin-bottom: 4px;
        }

        .card-author {
            font-family: 'Inter', sans-serif;
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
        }

        .card-price {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.2rem;
            color: var(--accent-gold);
            margin-bottom: 20px;
        }

        /* Actions */
        .action-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: auto;
        }

        .btn-gold {
            background: var(--accent-gold);
            color: var(--bg-base);
            border: none;
            padding: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            cursor: pointer;
            border-radius: 2px;
            transition: all 0.3s var(--ease-calm);
            width: 100%;
        }
        .btn-gold:hover {
            background: transparent;
            color: var(--accent-gold);
            box-shadow: inset 0 0 0 1px var(--accent-gold);
        }

        .btn-remove {
            background: transparent;
            color: var(--accent-plum);
            border: none;
            padding: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            cursor: pointer;
            transition: color 0.3s;
            width: 100%;
            text-align: center;
        }
        .btn-remove:hover { color: #d49a9f; }

        /* Toast */
        #toast {
            position: fixed; top: 30px; right: 5%;
            background: rgba(18, 24, 38, 0.95);
            border: 1px solid var(--accent-gold);
            color: var(--accent-gold);
            padding: 16px 24px; border-radius: 4px;
            font-family: 'Inter', sans-serif; font-size: 0.85rem; letter-spacing: 0.05em;
            display: none; z-index: 9999; backdrop-filter: blur(10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .empty-state {
            font-family: 'Lora', serif; font-style: italic;
            font-size: 1.2rem; color: var(--text-muted);
            padding: 40px 0;
        }
    </style>
</head>
<body>

    <nav class="minimal-nav">
        <a href="home.php" class="back-link">← Return to Gallery</a>
        <a href="cart.php" class="back-link" style="color: var(--text-primary);">View Shelf →</a>
    </nav>

    <div class="page-container">
        <h2 class="page-title">My Nest</h2>
        <p class="page-subtitle">Stories you are waiting to dive into.</p>

        <?php if(mysqli_num_rows($result) == 0): ?>
            <p class="empty-state">Your nest is currently empty. The right story is out there.</p>
        <?php else: ?>
            <div class="grid">
            <?php 
            $delay = 0;
            while($row = mysqli_fetch_assoc($result)):
                $cover = !empty($row['image']) ? $row['image'] : 'default_cover.jpg';
            ?>
                <div class="card" style="animation-delay: <?= $delay ?>s;">
                    <a href="book_details.php?id=<?= $row['book_id'] ?>">
                        <img src="uploads/<?php echo $cover; ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                    </a>
                    <h3 class="card-title"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p class="card-author"><?php echo htmlspecialchars($row['author']); ?></p>
                    
                    <p class="card-price">
                        <?php if($row['price'] > 0): ?>
                            ₹<?php echo number_format($row['price'],2); ?>
                        <?php elseif($row['rent_price'] > 0): ?>
                            Rent: ₹<?php echo number_format($row['rent_price'],2); ?>
                        <?php else: ?>
                            Digital
                        <?php endif; ?>
                    </p>

                    <div class="action-group">
                        <?php if($row['price'] > 0): ?>
                        <form method="POST" action="cart_add.php" style="margin:0;">
                            <input type="hidden" name="book_id" value="<?php echo $row['book_id']; ?>">
                            <input type="hidden" name="type" value="buy">
                            <button class="btn-gold">Move to Shelf</button>
                        </form>
                        <?php endif; ?>

                        <form method="POST" action="wishlist_remove.php" style="margin:0;">
                            <input type="hidden" name="wishlist_id" value="<?php echo $row['wishlist_id']; ?>">
                            <button class="btn-remove">✕ Remove</button>
                        </form>
                    </div>
                </div>
            <?php 
            $delay += 0.1; // Stagger the fade-in animation
            endwhile; 
            ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="toast"></div>

    <script>
    <?php if($wishlist_msg): ?>
        let toast = document.getElementById('toast');
        toast.innerText = "<?php echo addslashes($wishlist_msg); ?>";
        toast.style.display = 'block';
        setTimeout(()=>{ toast.style.display='none'; }, 4000);
    <?php endif; ?>
    </script>

</body>
</html>
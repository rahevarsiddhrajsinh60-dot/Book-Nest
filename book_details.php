<?php
session_start();
require_once "db.php";

// ✅ Logic check for guest
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$is_logged_in = isset($_SESSION['user_id']);

if(!isset($_GET['id'])) {
    header("Location: home.php");
    exit;
}

$book_id = (int)$_GET['id'];

// ✅ Only run 'Recently Viewed' if user is logged in
if($is_logged_in) {
    if(!isset($_SESSION['recently_viewed'])){
        $_SESSION['recently_viewed'] = [];
    }
    if(!in_array($book_id, $_SESSION['recently_viewed'])){
        array_unshift($_SESSION['recently_viewed'], $book_id);
    }
    if(count($_SESSION['recently_viewed']) > 5){
        array_pop($_SESSION['recently_viewed']);
    }
}

// Fetch Book Details
$query = mysqli_query($conn, "SELECT * FROM books WHERE id = $book_id AND status = 'approved'");
$book = mysqli_fetch_assoc($query);

if(!$book) {
    header("Location: home.php");
    exit;
}

// ✅ FETCH EXTRA IMAGES FOR GALLERY
$extra_images = mysqli_query($conn, "SELECT image_path FROM book_images WHERE book_id = $book_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($book['title']) ?> | Book Nest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Lora:ital,wght@0,400;1,400&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">

    <style>
        /* YOUR ORIGINAL VARIABLES AND SETUP */
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.6); --accent-gold: #C2A85A; --accent-plum: #6D597A; --border-subtle: rgba(194, 168, 90, 0.15); --spacing-unit: 8px; --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; overflow-x: hidden; min-height: 100vh; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        .minimal-nav { position: absolute; top: 0; width: 100%; padding: calc(var(--spacing-unit) * 4) 5%; z-index: 10; }
        .back-link { color: var(--text-muted); text-decoration: none; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: color 0.3s ease; }
        .back-link:hover { color: var(--accent-gold); }
        
        .book-container { display: grid; grid-template-columns: 1fr 1fr; min-height: 100vh; }
        
        /* RESTORED: 3D SPOTLIGHT + NEW GALLERY ROW */
        .book-spotlight { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; background: radial-gradient(circle at center, rgba(31, 58, 61, 0.4) 0%, transparent 60%); padding: 10%; }
        
        .book-3d-wrapper { perspective: 1000px; position: relative; margin-bottom: 30px; width: 100%; max-width: 380px; display: flex; justify-content: center;}
        
        /* FIXED: No Cropping, Auto Height */
        .book-cover { 
            width: 100%; height: auto; max-height: 65vh; object-fit: contain; 
            border-radius: 4px; box-shadow: -20px 30px 50px rgba(0,0,0,0.7), inset 4px 0 10px rgba(255,255,255,0.1); 
            transform: rotateY(-8deg); transition: opacity 0.5s var(--ease-calm), transform 0.8s var(--ease-calm); 
            z-index: 2; position: relative; background: rgba(0,0,0,0.2);
        }
        .book-3d-wrapper:hover .book-cover { transform: rotateY(0deg) scale(1.02); }
        .fade-out { opacity: 0; transform: scale(0.95) rotateY(-8deg); }

        .page-edge { position: absolute; top: 2%; right: 5%; width: 90%; height: 96%; background: #fff; border-radius: 4px; z-index: 1; transform-origin: left; transition: transform 0.8s var(--ease-calm); box-shadow: inset -2px 0 5px rgba(0,0,0,0.1); }
        .book-3d-wrapper:hover .page-edge { transform: rotateY(10deg); right: 2%; }

        /* GALLERY THUMBNAILS */
        .thumb-row { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; z-index: 5;}
        .thumb { width: 55px; height: 75px; object-fit: cover; border-radius: 2px; cursor: pointer; border: 1px solid transparent; opacity: 0.5; transition: 0.3s; box-shadow: 0 4px 10px rgba(0,0,0,0.5);}
        .thumb:hover, .thumb.active { opacity: 1; border-color: var(--accent-gold); transform: translateY(-4px); }

        /* CONTENT STACK */
        .content-stack { padding: 12% 15% 10% 8%; display: flex; flex-direction: column; justify-content: center; position: relative; z-index: 2;}
        .book-title { font-family: 'Playfair Display', serif; font-size: clamp(2.5rem, 4vw, 4rem); line-height: 1.1; margin-bottom: calc(var(--spacing-unit) * 2); color: var(--text-primary); }
        .book-author { font-family: 'Inter', sans-serif; text-transform: uppercase; letter-spacing: 0.1em; font-size: 0.9rem; color: var(--text-muted); margin-bottom: calc(var(--spacing-unit) * 2); }
        
        .book-rating { color: var(--accent-gold); font-size: 1.1rem; letter-spacing: 0.1em; margin-bottom: calc(var(--spacing-unit) * 4); }

        /* NEW FEATURE: META TAGS FOR COMPLETENESS */
        .meta-tags { display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap; }
        .meta-tag { background: rgba(255,255,255,0.03); border: 1px solid var(--border-subtle); padding: 6px 14px; border-radius: 30px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); }

        .pricing-tier { display: flex; gap: calc(var(--spacing-unit) * 4); margin-bottom: calc(var(--spacing-unit) * 6); border-top: 1px solid var(--border-subtle); padding-top: calc(var(--spacing-unit) * 4); }
        .price-item { display: flex; flex-direction: column; }
        .price-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); }
        .price-value { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; color: var(--accent-gold); }
        
        .actions-group { display: flex; gap: calc(var(--spacing-unit) * 2); margin-bottom: calc(var(--spacing-unit) * 6); flex-wrap: wrap; align-items: flex-end;}
        .btn { padding: 16px 32px; font-family: 'Inter', sans-serif; font-size: 0.85rem; letter-spacing: 0.05em; cursor: pointer; border-radius: 2px; transition: all 0.4s var(--ease-calm); border: none; text-decoration: none; display: inline-block; text-align: center;}
        .btn-gold { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: var(--bg-base); font-weight: 600; }
        .btn-gold:hover { box-shadow: 0 10px 25px rgba(194, 168, 90, 0.3); transform: translateY(-3px); }
        .btn-outline { background: transparent; border: 1px solid var(--text-muted); color: var(--text-primary); }
        .btn-outline:hover { border-color: var(--accent-gold); color: var(--accent-gold); transform: translateY(-3px);}
        
        .rent-select { background: rgba(18, 24, 38, 0.8); color: var(--text-primary); border: 1px solid var(--border-subtle); padding: 14px; font-family: 'Inter', sans-serif; font-size: 0.9rem; outline: none; border-radius: 2px; width: 100%; margin-bottom: 12px; cursor: pointer;}
        .rent-select:focus { border-color: var(--accent-gold); }

        /* ACCORDIONS RESTORED */
        .accordion { border-top: 1px solid var(--border-subtle); }
        .accordion-item { border-bottom: 1px solid var(--border-subtle); }
        .accordion-header { width: 100%; background: none; border: none; color: var(--text-primary); font-family: 'Playfair Display', serif; font-size: 1.3rem; text-align: left; padding: calc(var(--spacing-unit) * 3) 0; cursor: pointer; display: flex; justify-content: space-between; align-items: center; transition: color 0.3s; }
        .accordion-header:hover { color: var(--accent-gold); }
        .accordion-icon { font-weight: 300; transition: transform 0.4s var(--ease-calm); color: var(--accent-gold); }
        .accordion-header.active .accordion-icon { transform: rotate(45deg); }
        .accordion-content { max-height: 0; overflow: hidden; transition: max-height 0.6s var(--ease-calm); font-family: 'Lora', serif; color: var(--text-muted); font-size: 1.05rem; line-height: 1.8; }
        .accordion-content p { padding-bottom: calc(var(--spacing-unit) * 4); }
        
        .toast-notification { position: fixed; bottom: 40px; right: 40px; background: rgba(194, 168, 90, 0.95); color: #121826; padding: 16px 28px; border-radius: 4px; font-family: 'Inter', sans-serif; font-size: 0.95rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; box-shadow: 0 10px 30px rgba(0,0,0,0.5); transform: translateY(100px); opacity: 0; transition: all 0.5s var(--ease-calm); z-index: 10000; pointer-events: none; backdrop-filter: blur(5px); }
        .toast-notification.show { transform: translateY(0); opacity: 1; pointer-events: auto;}
        
        @media (max-width: 900px) { .book-container { grid-template-columns: 1fr; } .book-spotlight { padding: 20% 10% 10%; } .content-stack { padding: 5% 8% 15%; } }
    </style>
</head>
<body>

    <div id="toastNotification" class="toast-notification"></div>

    <nav class="minimal-nav">
        <a href="home.php" class="back-link">← Return to Archives</a>
    </nav>

    <div class="book-container">
        
        <div class="book-spotlight">
            <div class="book-3d-wrapper" id="main-3d-wrapper">
                <div class="page-edge"></div>
                <img id="main-view" src="uploads/<?= htmlspecialchars($book['image'] ?? 'placeholder.jpg') ?>" alt="<?= htmlspecialchars($book['title']) ?>" class="book-cover">
            </div>

            <div class="thumb-row">
                <img src="uploads/<?= htmlspecialchars($book['image']) ?>" class="thumb active" onclick="switchPic(this.src, this)">
                <?php while($img = mysqli_fetch_assoc($extra_images)): ?>
                    <img src="uploads/<?= htmlspecialchars($img['image_path']) ?>" class="thumb" onclick="switchPic(this.src, this)">
                <?php endwhile; ?>
            </div>
        </div>

        <div class="content-stack">
            
            <h1 class="book-title"><?= htmlspecialchars($book['title']) ?></h1>
            <div class="book-author">By <?= htmlspecialchars($book['author'] ?? 'Unknown Author') ?></div>
            
            <div class="book-rating">
                ★★★★<span style="color: rgba(194, 168, 90, 0.3);">★</span> <span style="font-family: 'Inter'; font-size: 0.8rem; color: var(--text-muted); margin-left: 8px;">(Curator's Choice)</span>
            </div>

            <div class="meta-tags">
                <span class="meta-tag">Format: <?= ucfirst($book['type']) ?></span>
                <span class="meta-tag">Condition: Pristine</span>
                <span class="meta-tag">Verified Source</span>
            </div>

            <div class="pricing-tier">
                <?php if(!empty($book['price']) && $book['price'] > 0): ?>
                <div class="price-item">
                    <span class="price-label"><?= ($book['type'] == 'ebook') ? 'Digital Price' : 'To Keep' ?></span>
                    <span class="price-value">₹<?= htmlspecialchars($book['price']) ?></span>
                </div>
                <?php endif; ?>

                <?php if(!empty($book['rent_price']) && $book['rent_price'] > 0 && $book['type'] != 'ebook'): ?>
                <div class="price-item">
                    <span class="price-label">To Borrow</span>
                    <span class="price-value">₹<?= htmlspecialchars($book['rent_price']) ?> <span style="font-size: 0.8rem; color: var(--text-muted);">/ day</span></span>
                </div>
                <?php endif; ?>
            </div>

            <div class="actions-group">
                <?php if(!empty($book['price']) && $book['price'] > 0): ?>
                    <?php if($is_logged_in): ?>
                        <form action="cart_add.php" method="POST" style="margin:0;">
                            <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                            <input type="hidden" name="type" value="<?= ($book['type'] == 'ebook') ? 'ebook' : 'buy' ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button class="btn btn-gold">
                                <?= ($book['type'] == 'ebook') ? 'Purchase Digital Copy' : 'Add to My Shelf' ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-gold">Sign In to Buy</a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if(!empty($book['rent_price']) && $book['rent_price'] > 0 && $book['type'] != 'ebook'): ?>
                    <?php if($is_logged_in): ?>
                        <form action="cart_add.php" method="POST" style="margin:0; display:flex; flex-direction:column; width: 100%; max-width: 250px;">
                            <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                            <input type="hidden" name="type" value="rent">
                            <select name="rent_days" class="rent-select" required>
                                <option value="1">Rent for 1 Day</option>
                                <option value="2">Rent for 2 Days</option>
                                <option value="3">Rent for 3 Days</option>
                                <option value="4">Rent for 4 Days</option>
                                <option value="5">Rent for 5 Days</option>
                                <option value="6">Rent for 6 Days</option>
                                <option value="7" selected>Rent for 1 Week</option>
                                <option value="30">Rent for 1 Month</option>
                            </select>
                            <button class="btn btn-outline" style="width: 100%;">Borrow This Book</button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">Sign In to Borrow</a>
                    <?php endif; ?>
                <?php endif; ?>

                <button type="button" class="btn btn-outline" style="border-color: transparent; align-self: center;" onclick="<?= $is_logged_in ? "addToWishlist(".$book['id'].")" : "location.href='login.php'" ?>">+ Save to My Nest</button>
            </div>

            <div class="accordion">
                <div class="accordion-item">
                    <button class="accordion-header" onclick="toggleAccordion(this)">
                        About the Book
                        <span class="accordion-icon">+</span>
                    </button>
                    <div class="accordion-content">
                        <p><?= nl2br(htmlspecialchars($book['description'] ?? 'A quiet journey awaits within these pages.')) ?></p>
                    </div>
                </div>

                <?php if($book['type'] != 'ebook'): ?>
                <div class="accordion-item">
                    <button class="accordion-header" onclick="toggleAccordion(this)">
                        Shipping & Returns
                        <span class="accordion-icon">+</span>
                    </button>
                    <div class="accordion-content">
                        <p>This physical manuscript is carefully packaged to preserve its condition. Standard delivery takes 3-5 business days. <br><br>Returns are accepted within 7 days of delivery, provided the seal remains unbroken.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <script>
        // ✅ NEW: Gallery Switch Function with 3D Fade Animation
        function switchPic(src, el) {
            const main = document.getElementById('main-view');
            document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
            el.classList.add('active');
            
            // Add fade-out class (which scales and hides)
            main.classList.add('fade-out');
            
            setTimeout(() => {
                main.src = src;
                main.classList.remove('fade-out');
            }, 400); // Matches CSS transition time
        }

        // Restored Wishlist Function
        function addToWishlist(bookId) {
            const formData = new FormData();
            formData.append('book_id', bookId);
            
            fetch('wishlist_add.php', { method: 'POST', body: formData })
            .then(response => response.text())
            .then(data => {
                const toast = document.getElementById('toastNotification');
                toast.innerText = data; 
                toast.classList.add('show');
                setTimeout(() => { toast.classList.remove('show'); }, 3000);
            })
            .catch(error => console.error('Error:', error));
        }

        // Restored Accordion Function
        function toggleAccordion(button) {
            const content = button.nextElementSibling;
            if (content.style.maxHeight) {
                content.style.maxHeight = null;
                button.classList.remove('active');
            } else {
                content.style.maxHeight = content.scrollHeight + "px";
                button.classList.add('active');
            }
        }
    </script>
</body>
</html>
<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$data = mysqli_query($conn,"
    SELECT c.id AS cart_id, c.quantity, c.type, c.rent_days,
    b.title, b.image, b.price, b.rent_price, b.deposit
    FROM cart c 
    JOIN books b ON c.book_id = b.id
    WHERE c.user_id = $user_id
");

$total = 0;
$requires_delivery = false; // Check karenge ki delivery zaroori hai ya nahi
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Shelf | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --accent-plum: #6D597A; --border-subtle: rgba(194, 168, 90, 0.15); --spacing-unit: 8px; --ease-calm: cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        .minimal-nav { padding: 32px 5%; border-bottom: 1px solid var(--border-subtle); margin-bottom: 64px; }
        .back-link { color: var(--text-muted); text-decoration: none; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: 0.3s; }
        .back-link:hover { color: var(--accent-gold); }
        .shelf-container { max-width: 1200px; margin: 0 auto; padding: 0 5% 120px; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 3.5rem; font-weight: 500; margin-bottom: 48px; }
        .layout-grid { display: grid; grid-template-columns: 1fr 380px; gap: 80px; align-items: start; }
        .book-row { display: grid; grid-template-columns: 100px 1fr auto; gap: 32px; padding: 32px 0; border-bottom: 1px solid var(--border-subtle); }
        .book-image { width: 100px; height: 140px; object-fit: cover; border-radius: 2px; box-shadow: 0 10px 20px rgba(0,0,0,0.4); }
        .book-title { font-family: 'Playfair Display', serif; font-size: 1.5rem; margin-bottom: 8px; }
        .book-meta { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
        .remove-btn { background: none; border: none; color: var(--accent-plum); cursor: pointer; text-transform: uppercase; font-size: 0.75rem; margin-top: 16px; }
        .book-pricing { font-family: 'Cormorant Garamond', serif; font-size: 1.5rem; color: var(--accent-gold); text-align: right; }
        .summary-panel { background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 40px; position: sticky; top: 40px; }
        .summary-title { font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 32px; border-bottom: 1px solid var(--border-subtle); padding-bottom: 16px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 16px; color: var(--text-muted); }
        .summary-total { display: flex; justify-content: space-between; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border-subtle); font-family: 'Cormorant Garamond', serif; font-size: 2rem; color: var(--accent-gold); }
        .btn-checkout { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; width: 100%; padding: 18px; margin-top: 40px; border: none; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; transition: 0.4s; }
        .btn-checkout:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(194, 168, 90, 0.3); }
        @media (max-width: 900px) { .layout-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <nav class="minimal-nav"><a href="home.php" class="back-link">← Return to Gallery</a></nav>
    <div class="shelf-container">
        <h1 class="page-title">My Shelf</h1>
        <div class="layout-grid">
            <div class="items-list">
                <?php if(mysqli_num_rows($data)==0): ?>
                    <div style="padding: 80px 0; font-style: italic; color: var(--text-muted);">Your shelf is empty.</div>
                <?php endif; ?>

                <?php while($row=mysqli_fetch_assoc($data)): 
                    // Calculation for E-books, Physical, and Rent
                    if($row['type'] == 'buy' || $row['type'] == 'ebook'){
                        $sub = $row['price'] * $row['quantity'];
                    } else {
                        $sub = ($row['rent_price'] * $row['rent_days']) + $row['deposit'];
                    }
                    
                    // Check if it's physical so we charge delivery
                    if($row['type'] == 'buy' || $row['type'] == 'rent') {
                        $requires_delivery = true;
                    }

                    $total += $sub;
                ?>
                <div class="book-row">
                    <img src="uploads/<?= htmlspecialchars($row['image']) ?>" class="book-image">
                    <div class="book-info">
                        <div class="book-title"><?= htmlspecialchars($row['title']) ?></div>
                        <div class="book-meta">
                            <?php 
                            if($row['type'] == 'ebook') echo "Digital Archive Access";
                            elseif($row['type'] == 'buy') echo "Physical Copy · Qty: " . $row['quantity'];
                            else echo "Borrowed · " . $row['rent_days'] . " Days (Includes Deposit)";
                            ?>
                        </div>
                        <form method="post" action="cart_remove.php"><input type="hidden" name="cart_id" value="<?= $row['cart_id'] ?>"><button class="remove-btn">Remove</button></form>
                    </div>
                    <div class="book-pricing">₹<?= number_format($sub, 2) ?></div>
                </div>
                <?php endwhile; ?>
            </div>

            <?php if($total > 0): 
                $delivery_fee = $requires_delivery ? 50 : 0;
                $grand_total = $total + $delivery_fee;
            ?>
            <div class="summary-panel">
                <div class="summary-title">Curator's Summary</div>
                <div class="summary-row"><span>Subtotal</span><span>₹<?= number_format($total, 2) ?></span></div>
                
                <?php if($delivery_fee > 0): ?>
                    <div class="summary-row" style="color: var(--accent-gold);">
                        <span>Logistics Fee</span><span>+ ₹<?= number_format($delivery_fee, 2) ?></span>
                    </div>
                <?php endif; ?>

                <div class="summary-total"><span>Total</span><span>₹<?= number_format($grand_total, 2) ?></span></div>
                <form method="post" action="checkout.php"><button class="btn-checkout">Proceed to Checkout</button></form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
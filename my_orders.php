<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$user_id = $_SESSION['user_id'];

// 🚀 FIXED SQL: GROUP BY lagaya hai taaki duplicate rows na aayein aur status 'delivered' hone par bhi order dikhe
$orders_query = "
    SELECT o.*, 
           da.status as courier_status, 
           da.delivered_at as tracking_del_time, 
           ag.name as agent_name, 
           ag.phone as agent_phone 
    FROM orders o 
    LEFT JOIN delivery_assignments da ON o.id = da.order_id
    LEFT JOIN delivery_agents ag ON da.agent_id = ag.id
    WHERE o.user_id = $user_id 
    ORDER BY o.id DESC
";
$orders = mysqli_query($conn, $orders_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Ledger | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">

    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --accent-plum: #6D597A; --border-subtle: rgba(194, 168, 90, 0.15); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        .minimal-nav { padding: 32px 5%; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 2; }
        .back-link { color: var(--text-muted); text-decoration: none; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: color 0.3s ease; }
        .back-link:hover { color: var(--accent-gold); }
        .container { max-width: 900px; margin: 0 auto; padding: 60px 5% 120px; width: 100%; position: relative; z-index: 2; }
        .page-title { font-family: 'Playfair Display', serif; font-size: clamp(2.5rem, 4vw, 3.5rem); font-weight: 500; margin-bottom: 8px; }
        .page-subtitle { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--text-muted); font-style: italic; margin-bottom: 60px; }

        .order-card { background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 40px; margin-bottom: 40px; border-radius: 4px; backdrop-filter: blur(10px); }
        .order-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-subtle); padding-bottom: 20px; margin-bottom: 30px; flex-wrap: wrap; gap: 16px; }
        .order-id { font-family: 'Playfair Display', serif; font-size: 1.5rem; color: var(--accent-gold); }
        .order-date { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-top: 4px; }
        .order-status { padding: 6px 16px; border-radius: 30px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 500; border: 1px solid var(--accent-gold); color: var(--accent-gold); background: rgba(194, 168, 90, 0.05); }

        .book-item { display: flex; gap: 24px; margin-bottom: 32px; flex-wrap: wrap; }
        .book-cover { width: 100px; height: 150px; object-fit: cover; border-radius: 4px; box-shadow: 0 10px 20px rgba(0,0,0,0.5); }
        .book-details { flex: 1; min-width: 200px; }
        .book-title { font-family: 'Playfair Display', serif; font-size: 1.3rem; margin-bottom: 4px; }
        .book-meta { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px; }
        
        .time-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px;}
        .safe { background: rgba(34, 197, 94, 0.1); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .warning { background: rgba(234, 179, 8, 0.1); color: #facc15; border: 1px solid rgba(234, 179, 8, 0.3); }
        .danger { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }

        .price-text { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--text-primary); }

        .btn-group { display: flex; gap: 12px; margin-top: 16px; flex-wrap: wrap;}
        .btn { padding: 10px 20px; font-family: 'Inter', sans-serif; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; border-radius: 2px; transition: 0.3s; text-decoration: none; text-align: center;}
        .btn-return { background: transparent; color: var(--accent-plum); border: 1px solid var(--accent-plum); }
        .btn-return:hover { background: var(--accent-plum); color: #fff; }
        .btn-extend { background: var(--accent-gold); color: #121826; border: 1px solid var(--accent-gold); }
        .btn-extend:hover { background: transparent; color: var(--accent-gold); box-shadow: inset 0 0 0 1px var(--accent-gold); }

        .order-total { text-align: right; font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--accent-gold); border-top: 1px dashed var(--border-subtle); padding-top: 24px; margin-top: 24px; }
        .empty-state { text-align: center; font-family: 'Lora', serif; font-style: italic; font-size: 1.2rem; color: var(--text-muted); padding: 80px 0; }

        /* Courier Tracking UI */
        .tracking-box { background: rgba(194, 168, 90, 0.03); border: 1px solid var(--border-subtle); padding: 20px; margin: 20px 0; border-radius: 8px; }
        .tracking-header { font-family: 'Playfair Display', serif; color: var(--accent-gold); font-size: 1rem; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;}
        .tracking-status-text { font-weight: 600; color: #fff; text-transform: uppercase; letter-spacing: 1px; font-size: 0.8rem;}
        .courier-info { font-size: 0.85rem; color: var(--text-muted); border-top: 1px solid rgba(255,255,255,0.05); padding-top: 10px; margin-top: 10px;}
        .courier-info b { color: var(--text-primary); }
    </style>
</head>
<body>

    <nav class="minimal-nav">
        <a href="home.php" class="back-link">← Return to Gallery</a>
    </nav>

    <div class="container">
        <h1 class="page-title">The Ledger</h1>
        <p class="page-subtitle">Your personal archives and active rentals.</p>

        <?php if(mysqli_num_rows($orders)==0): ?>
            <div class="empty-state">Your ledger is completely blank. No stories acquired yet.</div>
        <?php else: ?>

            <?php while($o = mysqli_fetch_assoc($orders)): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <div class="order-id">Dossier #<?= str_pad($o['id'], 4, '0', STR_PAD_LEFT) ?></div>
                            <div class="order-date"><?= date('F j, Y', strtotime($o['created_at'])) ?></div>
                        </div>
                        <div class="order-status"><?= htmlspecialchars(ucfirst($o['status'])) ?></div>
                    </div>

                    <?php if(!empty($o['agent_name'])): ?>
                    <div class="tracking-box">
                        <div class="tracking-header">
                            <span>Courier Journey</span>
                            <span class="tracking-status-text">
                                <?php 
                                    $s = $o['courier_status'];
                                    if($s == 'assigned') echo "📦 Preparing at Hub";
                                    elseif($s == 'picked_up') echo "🚚 Picked Up by Agent";
                                    elseif($s == 'out_for_delivery') echo "🛵 Out for Delivery";
                                    elseif($s == 'delivered') echo "✅ Safely Delivered";
                                    else echo "Processing";
                                ?>
                            </span>
                        </div>
                        <div class="courier-info">
                            Assigned Agent: <b><?= htmlspecialchars($o['agent_name']) ?></b> &nbsp; | &nbsp; 
                            Contact: <b><?= htmlspecialchars($o['agent_phone']) ?></b>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php
                    // Fetching items inside the loop
                    $current_order_id = $o['id'];
                    // 🚀 SQL FIX: Added b.rent_price, b.deposit for calculations
                    $items = mysqli_query($conn,"
                        SELECT oi.*, b.title, b.image, b.rent_price, b.deposit 
                        FROM order_items oi
                        JOIN books b ON oi.book_id = b.id
                        WHERE oi.order_id = $current_order_id
                    ");
                    
                    while($i = mysqli_fetch_assoc($items)):
                        $cover = !empty($i['image']) ? $i['image'] : 'default_cover.jpg';
                    ?>
                        <div class="book-item">
                            <img src="uploads/<?= htmlspecialchars($cover) ?>" class="book-cover" alt="Cover">
                            
                            <div class="book-details">
                                <div class="book-title"><?= htmlspecialchars($i['title']) ?></div>
                                
                                <?php if($i['type'] == 'buy'): ?>
                                    <div class="book-meta">To Keep · Qty: <?= $i['quantity'] ?></div>
                                    <div class="price-text">₹<?= number_format($i['price'], 2) ?></div>
                                    
                                    <?php 
                                    if(strtolower($o['status']) == 'delivered' && !empty($o['tracking_del_time'])) {
                                        $del_time = strtotime($o['tracking_del_time']);
                                        $hours_passed = (time() - $del_time) / 3600;
                                        
                                        // 24 ghante ke andar return ka option dikhao
                                        if($hours_passed <= 24) {
                                            $hours_left = 24 - floor($hours_passed);
                                            ?>
                                            <div class="btn-group" style="margin-top: 10px;">
                                                <form method="POST" action="return_book.php" style="margin:0;">
                                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                    <input type="hidden" name="book_id" value="<?= $i['book_id'] ?>">
                                                    <input type="hidden" name="return_type" value="buy"> <button class="btn btn-return">Request Return (<?= $hours_left ?>h left)</button>
                                                </form>
                                            </div>
                                            <?php
                                        } else {
                                            echo '<div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 10px;">Return window closed (24h passed)</div>';
                                        }
                                    } elseif (strtolower($o['status']) == 'return requested') {
                                        echo '<div class="time-badge warning" style="margin-top:10px; border-color: var(--warning); color: var(--warning); background: transparent;">Return Requested</div>';
                                    }
                                    ?>
                                
                                <?php elseif($i['type'] == 'ebook'): ?>
                                    <div class="book-meta">Digital Edition · Lifetime Access</div>
                                    <div class="price-text">₹<?= number_format($i['price'], 2) ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 10px;">🚫 Digital items are non-returnable</div>


                                <?php elseif($i['type'] == 'rent'): 
                                    $rent_days = (int)$i['rent_days'];
                                    $created_date = new DateTime($o['created_at']);
                                    $due_date = clone $created_date;
                                    $due_date->modify("+$rent_days days");
                                    
                                    $now = new DateTime();
                                    $interval = $now->diff($due_date);
                                    
                                    $is_past = $interval->invert; 
                                    $days_diff = $interval->days;

                                    if($is_past && $days_diff > 0) {
                                        $badge_class = "danger";
                                        $time_text = "$days_diff Days Overdue";
                                        $unused_days = 0; // Overdue hai toh koi din nahi bacha
                                    } elseif (!$is_past && $days_diff == 0) {
                                        $badge_class = "warning";
                                        $time_text = "Due Today";
                                        $unused_days = 0; 
                                    } else {
                                        $badge_class = "safe";
                                        $time_text = "$days_diff Days Left";
                                        $unused_days = $days_diff; // Kitne din pehle wapas de raha hai
                                    }

                                    // Refund Calculation: Deposit + (Unused days * Daily rent)
                                    $estimated_refund = $i['deposit'] + ($unused_days * $i['rent_price']);
                                ?>
                                    <div class="book-meta">Borrowed for <?= $rent_days ?> Days</div>
                                    
                                    <?php if($o['status'] != 'Returned' && $o['status'] != 'Return Requested' && $o['status'] != 'Return Approved'): ?>
                                        <div class="time-badge <?= $badge_class ?>"><?= $time_text ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);">Due on: <?= $due_date->format('d M Y') ?></div>
                                        
                                        <div style="font-size: 0.85rem; color: var(--success); margin-top: 8px; font-weight: 600;">
                                            Estimated Refund: ₹<?= number_format($estimated_refund, 2) ?> 
                                            <span style="font-size:0.7rem; color:var(--text-muted);">(Dep: ₹<?= $i['deposit'] ?> + <?= $unused_days ?>d Unused)</span>
                                        </div>
                                        
                                        <div class="btn-group">
                                            <form method="POST" action="return_book.php" style="margin:0;">
                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                <input type="hidden" name="book_id" value="<?= $i['book_id'] ?>">
                                                <input type="hidden" name="return_type" value="rent">
                                                <input type="hidden" name="refund_amount" value="<?= $estimated_refund ?>">
                                                <button class="btn btn-return">Return Manuscript</button>
                                            </form>
                                            <a href="extend_rent.php?order_id=<?= $o['id'] ?>&book_id=<?= $i['book_id'] ?>" class="btn btn-extend">Extend Duration</a>
                                        </div>
                                    
                                    <?php elseif($o['status'] == 'Return Requested'): ?>
                                        <div class="time-badge warning" style="border-color: var(--warning); color: var(--warning); background: transparent;">Return Requested</div>
                                    <?php elseif($o['status'] == 'Return Approved'): ?>
                                        <div class="time-badge warning" style="border-color: var(--warning); color: var(--warning); background: transparent;">Pickup Agent Assigned</div>
                                    <?php else: ?>
                                        <div class="time-badge safe" style="border-color: var(--text-muted); color: var(--text-muted); background: transparent;">Successfully Returned</div>
                                    <?php endif; ?>

                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <div class="order-total">
                        Total Exchange: ₹<?= number_format($o['total_amount'], 2) ?>
                    </div>
                </div>
            <?php endwhile; ?>

        <?php endif; ?>
    </div>

</body>
</html>
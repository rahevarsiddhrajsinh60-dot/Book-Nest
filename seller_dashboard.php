<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller'){
    header("Location: login.php");
    exit;
}

$seller_id = (int)$_SESSION['user_id'];
$seller_name = $_SESSION['name'];

$seller_query = mysqli_query($conn, "SELECT status, wallet_balance FROM sellers WHERE id=$seller_id");
$seller = $seller_query ? mysqli_fetch_assoc($seller_query) : ['status' => 'pending', 'wallet_balance' => 0];
$approved = ($seller['status'] == "approved");
$wallet_balance = (float)($seller['wallet_balance'] ?? 0);

// ============================================================
// EARNINGS LOGIC: Jab "delivered" mark ho, 10% commission cut
// ============================================================
if(isset($_POST['update_status'])){
    $order_id   = (int)$_POST['order_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);

    $old_q = mysqli_query($conn, "SELECT status FROM orders WHERE id=$order_id");
    $old_row = $old_q ? mysqli_fetch_assoc($old_q) : null;
    $old_status = $old_row ? $old_row['status'] : '';

    mysqli_query($conn, "UPDATE orders SET status='$new_status' WHERE id=$order_id");

    if($new_status === 'delivered' && strtolower($old_status) !== 'delivered'){
        $price_q = mysqli_query($conn, "
            SELECT SUM(oi.price) as order_total
            FROM order_items oi
            JOIN books b ON oi.book_id = b.id
            WHERE oi.order_id = $order_id AND b.seller_id = $seller_id
        ");
        if($price_row = mysqli_fetch_assoc($price_q)){
            $order_total    = (float)$price_row['order_total'];
            $commission_cut = round($order_total * 0.10, 2);
            $seller_credit  = round($order_total * 0.90, 2);

            if($seller_credit > 0){
                mysqli_query($conn, "
                    UPDATE sellers 
                    SET wallet_balance = wallet_balance + $seller_credit 
                    WHERE id = $seller_id
                ");
                mysqli_query($conn, "
                    INSERT INTO transactions (user_id, type, amount, description)
                    VALUES ($seller_id, 'Credit', $seller_credit, 
                    'Order #$order_id delivered - 90% earnings credited (10% platform commission: Rs.$commission_cut deducted)')
                ");
                $wallet_balance += $seller_credit;
            }
        }
    }
    header("Location: seller_dashboard.php?updated=1");
    exit;
}

// ============================================================
// WITHDRAWAL REQUEST SUBMIT
// ============================================================
if(isset($_POST['request_withdrawal'])){
    $req_amount    = (float)$_POST['withdraw_amount'];
    $bank_name     = mysqli_real_escape_string($conn, $_POST['bank_name']);
    $account_no    = mysqli_real_escape_string($conn, $_POST['account_no']);
    $ifsc          = mysqli_real_escape_string($conn, strtoupper($_POST['ifsc']));
    $account_holder = mysqli_real_escape_string($conn, $_POST['account_holder']);

    $wb_q  = mysqli_query($conn, "SELECT wallet_balance FROM sellers WHERE id=$seller_id");
    $wb_r  = mysqli_fetch_assoc($wb_q);
    $live_wallet = (float)($wb_r['wallet_balance'] ?? 0);

    if($req_amount <= 0){
        header("Location: seller_dashboard.php?pay_error=invalid_amount&tab=payments");
        exit;
    }
    if($req_amount > $live_wallet){
        header("Location: seller_dashboard.php?pay_error=insufficient&tab=payments");
        exit;
    }

    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS withdrawal_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            seller_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            bank_name VARCHAR(100),
            account_no VARCHAR(50),
            ifsc VARCHAR(20),
            account_holder VARCHAR(100),
            status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
            admin_note TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    mysqli_query($conn, "
        INSERT INTO withdrawal_requests (seller_id, amount, bank_name, account_no, ifsc, account_holder)
        VALUES ($seller_id, $req_amount, '$bank_name', '$account_no', '$ifsc', '$account_holder')
    ");

    mysqli_query($conn, "
        UPDATE sellers SET wallet_balance = wallet_balance - $req_amount WHERE id=$seller_id
    ");

    mysqli_query($conn, "
        INSERT INTO transactions (user_id, type, amount, description)
        VALUES ($seller_id, 'Debit', $req_amount, 'Withdrawal request submitted - Rs.$req_amount to $bank_name (Pending Admin Approval)')
    ");

    header("Location: seller_dashboard.php?withdraw_success=1&tab=payments");
    exit;
}

// ============================================================
// RETURN APPROVAL / REJECTION
// ============================================================
if(isset($_POST['approve_return'])){
    $o_id = (int)$_POST['order_id'];
    $b_id = (int)$_POST['book_id'];

    $info_q = mysqli_query($conn, "
        SELECT oi.refund_amount, oi.price, b.type, o.user_id, b.title
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN books b ON oi.book_id = b.id
        WHERE oi.order_id=$o_id AND oi.book_id=$b_id
    ");

    if($info = mysqli_fetch_assoc($info_q)){
        $cust_id     = (int)$info['user_id'];
        $book_title  = mysqli_real_escape_string($conn, $info['title']);
        $refund_val  = ($info['type'] == 'rent') ? (float)$info['refund_amount'] : (float)$info['price'];

        if($refund_val > 0){
            mysqli_query($conn, "UPDATE customers SET wallet_balance = wallet_balance + $refund_val WHERE id=$cust_id");
            mysqli_query($conn, "INSERT INTO transactions (user_id, type, amount, description) VALUES ($cust_id, 'Refund', $refund_val, 'Refund for returned book: $book_title')");
        }
    }

    mysqli_query($conn, "UPDATE order_items SET return_status='Approved' WHERE order_id=$o_id AND book_id=$b_id");
    mysqli_query($conn, "UPDATE orders SET status='Return Approved' WHERE id=$o_id");
    header("Location: seller_dashboard.php?success=1");
    exit;
}

if(isset($_POST['reject_return'])){
    $o_id = (int)$_POST['order_id'];
    $b_id = (int)$_POST['book_id'];
    mysqli_query($conn, "UPDATE order_items SET return_status='Rejected' WHERE order_id=$o_id AND book_id=$b_id");
    mysqli_query($conn, "UPDATE orders SET status='Delivered' WHERE id=$o_id");
    header("Location: seller_dashboard.php?success=1");
    exit;
}

// ============================================================
// ASSIGN AGENT
// ============================================================
if(isset($_POST['assign_agent'])){
    $order_id  = (int)$_POST['order_id'];
    $agent_id  = (int)$_POST['agent_id'];
    $task_type = mysqli_real_escape_string($conn, $_POST['task_type']);

    $check = mysqli_query($conn, "SELECT id FROM delivery_assignments WHERE order_id=$order_id");
    if(mysqli_num_rows($check) == 0){
        mysqli_query($conn, "INSERT INTO delivery_assignments (order_id, agent_id, status, task_type) VALUES ($order_id, $agent_id, 'assigned', '$task_type')");
    } else {
        mysqli_query($conn, "UPDATE delivery_assignments SET agent_id=$agent_id, status='assigned', task_type='$task_type' WHERE order_id=$order_id");
    }

    if($task_type == 'pickup'){
        mysqli_query($conn, "UPDATE orders SET status='Return Approved' WHERE id=$order_id");
    } else {
        mysqli_query($conn, "UPDATE orders SET status='shipped' WHERE id=$order_id");
    }
    header("Location: seller_dashboard.php?assigned=1");
    exit;
}

// TOGGLE BOOK VISIBILITY
if(isset($_GET['toggle_id'])){
    $id = (int)$_GET['toggle_id'];
    $curr_status_q = mysqli_query($conn, "SELECT status FROM books WHERE id=$id AND seller_id=$seller_id");
    if($curr_status_q && mysqli_num_rows($curr_status_q) > 0){
        $curr     = mysqli_fetch_assoc($curr_status_q);
        $new_stat = ($curr['status'] == 'hidden') ? 'active' : 'hidden';
        mysqli_query($conn, "UPDATE books SET status='$new_stat' WHERE id=$id AND seller_id=$seller_id");
    }
    header("Location: seller_dashboard.php");
    exit;
}

// ============================================================
// ADD BOOK (UPDATED WITH ALL MISSING DB FIELDS - ZERO REDUCTION)
// ============================================================
if(isset($_POST['add_book']) && $approved){
    $title       = mysqli_real_escape_string($conn, $_POST['title']);
    $author      = mysqli_real_escape_string($conn, $_POST['author']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $type        = $_POST['type'];
    $price       = ($type != "rent")  ? (float)$_POST['price']      : 0;
    $rent_price  = ($type == "rent")  ? (float)$_POST['rent_price'] : 0;
    $deposit     = ($type == "rent")  ? (float)$_POST['deposit']    : 0;
    $stock       = ($type == "ebook") ? 0 : (int)$_POST['stock'];
    
    // NEWLY ADDED FIELDS (Extracted from form to match DB)
    $category    = mysqli_real_escape_string($conn, $_POST['category'] ?? '');
    $language    = mysqli_real_escape_string($conn, $_POST['language'] ?? '');
    $isbn        = mysqli_real_escape_string($conn, $_POST['isbn'] ?? '');
    $condition   = mysqli_real_escape_string($conn, $_POST['condition'] ?? 'New');

    // Primary Image Upload
    $img = time().'_'.$_FILES['image']['name'];
    move_uploaded_file($_FILES['image']['tmp_name'], "uploads/$img");

    // Full PDF Upload (For eBooks)
    $pdf_name = "";
    if($type == "ebook" && isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] == 0){
        $pdf_name = time().'_pdf_'.$_FILES['pdf_file']['name'];
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], "uploads/$pdf_name");
    }

    // Preview PDF Upload
    $preview_name = "";
    if(isset($_FILES['preview_file']) && $_FILES['preview_file']['error'] == 0){
        $preview_name = time().'_preview_'.$_FILES['preview_file']['name'];
        move_uploaded_file($_FILES['preview_file']['tmp_name'], "uploads/$preview_name");
    }

    // Updated Query to include new fields without removing any old ones
    $query = "INSERT INTO books (seller_id, title, author, description, type, price, rent_price, deposit, stock, category, language, isbn, book_condition, image, pdf_file, preview_file, status)
              VALUES ($seller_id, '$title', '$author', '$description', '$type', $price, $rent_price, $deposit, $stock, '$category', '$language', '$isbn', '$condition', '$img', '$pdf_name', '$preview_name', 'active')";

    if(mysqli_query($conn, $query)){
        $new_book_id = mysqli_insert_id($conn);
        if(!empty($_FILES['extra_images']['name'][0])){
            foreach($_FILES['extra_images']['tmp_name'] as $key => $tmp_name){
                if($_FILES['extra_images']['error'][$key] == 0){
                    $extra_img_name = time().'_gallery_'.$_FILES['extra_images']['name'][$key];
                    if(move_uploaded_file($tmp_name, "uploads/$extra_img_name")){
                        mysqli_query($conn, "INSERT INTO book_images (book_id, image_path) VALUES ($new_book_id, '$extra_img_name')");
                    }
                }
            }
        }
    }
    header("Location: seller_dashboard.php?success=1");
    exit;
}

if(isset($_GET['delete_id'])){
    $id = (int)$_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM wishlists WHERE book_id=$id");
    mysqli_query($conn, "DELETE FROM books WHERE id=$id AND seller_id=$seller_id");
    header("Location: seller_dashboard.php");
    exit;
}

// ============================================================
// DATA FETCHING
// ============================================================
$agents_list = mysqli_query($conn, "SELECT id, name FROM delivery_agents WHERE status='active'");

$books = mysqli_query($conn, "SELECT * FROM books WHERE seller_id=$seller_id ORDER BY id DESC");

$stats_query = mysqli_query($conn, "SELECT COUNT(*) as total_books FROM books WHERE seller_id=$seller_id");
$stats       = $stats_query ? mysqli_fetch_assoc($stats_query) : ['total_books' => 0];

$low_stock_query = mysqli_query($conn, "SELECT COUNT(*) as low_count FROM books WHERE seller_id=$seller_id AND stock > 0 AND stock <= 5 AND type != 'ebook'");
$low_stock_val   = $low_stock_query ? mysqli_fetch_assoc($low_stock_query)['low_count'] : 0;

$orders_sql = "
    SELECT oi.*, o.id as order_main_id, o.status as order_status, o.created_at as order_date,
           b.title, b.stock, b.price as book_base_price,
           u.name as buyer_name, u.email as buyer_email, da.agent_id as assigned_agent, da.task_type
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN books b ON oi.book_id = b.id
    LEFT JOIN customers u ON o.user_id = u.id
    LEFT JOIN delivery_assignments da ON o.id = da.order_id
    WHERE b.seller_id=$seller_id
    ORDER BY o.id DESC
";
$orders              = mysqli_query($conn, $orders_sql);
$pending_orders_count = 0;
$all_orders          = [];
if($orders){
    while($or = mysqli_fetch_assoc($orders)){
        if($or['order_status'] == 'pending') $pending_orders_count++;
        $all_orders[] = $or;
    }
}

$returns_sql = "
    SELECT oi.*, o.id as order_main_id, b.title, b.type, u.name as buyer_name
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN books b ON oi.book_id = b.id
    LEFT JOIN customers u ON o.user_id = u.id
    WHERE b.seller_id=$seller_id AND oi.return_status != 'None' AND oi.return_status IS NOT NULL
    ORDER BY o.id DESC
";
$returns_query = mysqli_query($conn, $returns_sql);

$earnings_sql = "
    SELECT SUM(oi.price) as total_earned
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN books b ON oi.book_id = b.id
    WHERE b.seller_id=$seller_id AND o.status='delivered'
";
$earnings_query = mysqli_query($conn, $earnings_sql);
$earnings_res   = $earnings_query ? mysqli_fetch_assoc($earnings_query) : ['total_earned' => 0];
$total_earned   = (float)($earnings_res['total_earned'] ?? 0);
$net_earned     = round($total_earned * 0.90, 2);

$withdrawal_history = [];
$wh_table_check = mysqli_query($conn, "SHOW TABLES LIKE 'withdrawal_requests'");
if($wh_table_check && mysqli_num_rows($wh_table_check) > 0){
    $wh_q = mysqli_query($conn, "
        SELECT * FROM withdrawal_requests
        WHERE seller_id = $seller_id
        ORDER BY created_at DESC
        LIMIT 30
    ");
    if($wh_q){
        while($wh = mysqli_fetch_assoc($wh_q)){
            $withdrawal_history[] = $wh;
        }
    }
}

$wb_latest_q  = mysqli_query($conn, "SELECT wallet_balance FROM sellers WHERE id=$seller_id");
$wb_latest_r  = $wb_latest_q ? mysqli_fetch_assoc($wb_latest_q) : ['wallet_balance' => 0];
$wallet_balance = (float)($wb_latest_r['wallet_balance'] ?? 0);

function getChartData($conn, $seller_id, $days){
    $limit_clause = $days > 0 ? "AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL $days DAY)" : "";
    $sql = "SELECT DATE(o.created_at) as day, SUM(oi.price) as daily_total
            FROM orders o JOIN order_items oi ON o.id = oi.order_id
            JOIN books b ON oi.book_id = b.id
            WHERE b.seller_id=$seller_id AND o.status='delivered' $limit_clause
            GROUP BY day ORDER BY day ASC";
    $query  = mysqli_query($conn, $sql);
    $labels = []; $data = [];
    if($query){
        while($row = mysqli_fetch_assoc($query)){
            $labels[] = date('d M', strtotime($row['day']));
            $data[]   = round((float)$row['daily_total'] * 0.90, 2);
        }
    }
    if(empty($labels)){ $labels = ['No Data']; $data = [0]; }
    return ['labels' => $labels, 'data' => $data];
}

$chart_7   = getChartData($conn, $seller_id, 7);
$chart_30  = getChartData($conn, $seller_id, 30);
$chart_all = getChartData($conn, $seller_id, 0);

$reviews_query = false;
$check_table   = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if($check_table && mysqli_num_rows($check_table) > 0){
    $reviews_query = mysqli_query($conn, "
        SELECT r.rating, r.review_text, r.created_at, b.title, u.name as reviewer_name
        FROM reviews r
        JOIN books b ON r.book_id = b.id
        LEFT JOIN customers u ON r.user_id = u.id
        WHERE b.seller_id=$seller_id
        ORDER BY r.created_at DESC
    ");
}

$total_notifications = $pending_orders_count + ($low_stock_val > 0 ? 1 : 0);

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
    
<head>
    <meta charset="UTF-8">
    <title>Seller Elite | BookNest</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="seller_style.css">
</head>
<body>

<div class="sidebar">
    <a href="#" class="logo">BookNest</a>
    <div class="nav-link <?= ($active_tab=='dashboard'?'active':'') ?>" onclick="showTab('dashboard', this)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        Analytics
    </div>
    <div class="nav-link <?= ($active_tab=='inventory'?'active':'') ?>" onclick="showTab('inventory', this)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        Inventory
    </div>
    <div class="nav-link <?= ($active_tab=='orders'?'active':'') ?>" onclick="showTab('orders', this)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
        Orders
    </div>
    <div class="nav-link <?= ($active_tab=='returns'?'active':'') ?>" onclick="showTab('returns', this)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4.95"/></svg>
        Return Requests
    </div>
    <div class="nav-link <?= ($active_tab=='reviews'?'active':'') ?>" onclick="showTab('reviews', this)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        Reviews
    </div>
    <div class="nav-link <?= ($active_tab=='payments'?'active':'') ?>" onclick="showTab('payments', this)" style="position:relative;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        Payments
        <?php if($wallet_balance > 0): ?>
            <span style="margin-left:auto; background: rgba(16,185,129,0.15); color: var(--success); font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 10px; border: 1px solid rgba(16,185,129,0.3);">
                Rs.<?= number_format($wallet_balance, 0) ?>
            </span>
        <?php endif; ?>
    </div>
    <div class="nav-link <?= ($active_tab=='add-book'?'active':'') ?>" onclick="showTab('add-book', this)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Add Book
    </div>
    <a href="logout.php" class="nav-link" style="margin-top:auto; color:var(--danger); border-top: 1px solid var(--border-light); padding-top: 20px; border-radius: 0;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Sign Out
    </a>
</div>

<div class="main-container">

    <div class="top-nav">
        <div style="font-size: 1.1rem; color: var(--text-muted);">
            Welcome, <span style="color: var(--accent-gold); font-family: 'Playfair Display', serif; font-size: 1.3rem; font-weight: bold;"><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></span>!
        </div>
        <div style="display: flex; align-items: center; gap: 25px;">
            <div class="bell-icon" onclick="toggleNotifications()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span class="badge-count" style="display: <?= $total_notifications > 0 ? 'inline' : 'none' ?>"><?= $total_notifications ?></span>
                <div id="notifBox" class="notif-dropdown">
                    <h4 style="margin-bottom: 15px; color: var(--accent-gold); font-family: 'Playfair Display'; border-bottom: 1px solid var(--border-gold); padding-bottom: 10px;">Alerts Center</h4>
                    <?php if($pending_orders_count > 0): ?>
                        <div class="notif-item">Action Required: <b><?= $pending_orders_count ?></b> pending order(s) await fulfillment.</div>
                    <?php endif; ?>
                    <?php if($low_stock_val > 0): ?>
                        <div class="notif-item" style="color:var(--danger);">Inventory Alert: <b><?= $low_stock_val ?></b> books are running low on stock!</div>
                    <?php endif; ?>
                    <?php if($total_notifications == 0): ?>
                        <div class="notif-item" style="color: var(--success);">Everything is running smoothly. No new alerts.</div>
                    <?php endif; ?>
                </div>
            </div>
            <a href="logout.php" style="background: rgba(239,68,68,0.15); color: var(--danger); border: 1px solid rgba(239,68,68,0.4); padding: 8px 18px; border-radius: 8px; text-decoration: none; font-size: 0.9rem; font-weight: 600; transition: var(--transition-smooth);">Logout</a>
        </div>
    </div>

    <?php if(isset($_GET['withdraw_success'])): ?>
        <div style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); border-radius: 10px; padding: 14px 22px; margin-bottom: 25px; color: var(--success); font-weight: 600; display:flex; align-items:center; gap:10px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Withdrawal request submitted successfully! Admin will review it shortly.
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['pay_error'])): ?>
        <div style="background: rgba(239,68,68,0.1); border: 1px solid var(--danger); border-radius: 10px; padding: 14px 22px; margin-bottom: 25px; color: var(--danger); font-weight: 600; display:flex; align-items:center; gap:10px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= ($_GET['pay_error']=='insufficient') ? 'Insufficient wallet balance for this withdrawal.' : 'Invalid withdrawal amount entered.' ?>
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['updated'])): ?>
        <div style="background: rgba(16,185,129,0.1); border: 1px solid var(--success); border-radius: 10px; padding: 14px 22px; margin-bottom: 25px; color: var(--success); font-weight: 600; display:flex; align-items:center; gap:10px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Order status updated! If marked as Delivered, 90% earnings credited to your wallet.
        </div>
    <?php endif; ?>

    <div id="dashboard" class="tab-content <?= ($active_tab=='dashboard'?'active':'') ?>">
        <div class="stats-grid">
            <div class="stat-card">
                <span>Total Collection</span>
                <h2><?= $stats['total_books'] ?></h2>
            </div>
            <div class="stat-card">
                <span>Gross Revenue</span>
                <h2 class="highlight">Rs.<?= number_format($total_earned, 2) ?></h2>
            </div>
            <div class="stat-card">
                <span>Net Earnings (90%)</span>
                <h2 class="highlight">Rs.<?= number_format($net_earned, 2) ?></h2>
            </div>
            <div class="stat-card">
                <span>Wallet Balance</span>
                <h2 style="color: var(--success); text-shadow: 0 0 10px rgba(16,185,129,0.3);">Rs.<?= number_format($wallet_balance, 2) ?></h2>
            </div>
            <div class="stat-card">
                <span>Pending Orders</span>
                <h2><?= $pending_orders_count ?></h2>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-header">
                <h3>Net Earnings Performance (After 10% Commission)</h3>
                <select id="chartFilter" class="chart-filter" onchange="updateChart()">
                    <option value="7">Last 7 Days</option>
                    <option value="30">1 Month</option>
                    <option value="all">All Time</option>
                </select>
            </div>
            <div style="position: relative; height: 350px; width: 100%;">
                <canvas id="earningsChart"></canvas>
            </div>
        </div>
    </div>

    <div id="inventory" class="tab-content <?= ($active_tab=='inventory'?'active':'') ?>">
        <div style="margin-bottom: 25px; display: flex; gap: 15px;">
            <button class="inv-filter-btn active" onclick="filterInventory('all', this)">All Formats</button>
            <button class="inv-filter-btn" onclick="filterInventory('physical', this)">Physical (Sale)</button>
            <button class="inv-filter-btn" onclick="filterInventory('rent', this)">Rentals</button>
            <button class="inv-filter-btn" onclick="filterInventory('ebook', this)">Digital (E-Books)</button>
        </div>
        <div class="inventory-grid" id="inv-grid">
            <?php if($books && mysqli_num_rows($books) > 0): ?>
                <?php mysqli_data_seek($books, 0); while($b = mysqli_fetch_assoc($books)): ?>
                <div class="book-item inv-item" data-type="<?= $b['type'] ?>" style="opacity: <?= ($b['status'] == 'hidden') ? '0.6' : '1' ?>;">
                    <?php if($b['status'] == 'hidden'): ?><div class="badge-hidden">HIDDEN</div><?php endif; ?>
                    <img src="uploads/<?= htmlspecialchars($b['image']) ?>" onerror="this.src='https://via.placeholder.com/300x450?text=No+Cover'">
                    <div style="padding: 20px;">
                        <h4 style="font-size:1rem; font-family: 'Playfair Display'; color: var(--accent-gold); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($b['title']) ?></h4>
                        <div style="display:flex; justify-content:space-between; margin-top:8px;">
                            <span style="color:var(--text-muted); font-size:0.85rem;">Stock: <span style="color: #fff; font-weight: bold;"><?= $b['stock'] ?></span></span>
                            <span style="color:var(--success); font-size:0.85rem; font-weight: bold;">
                                <?php if($b['type'] == 'rent') echo "Rs.".number_format($b['rent_price'], 2)."/day"; else echo "Rs.".number_format($b['price'], 2); ?>
                            </span>
                        </div>
                        <div style="display:flex; justify-content:space-between; gap: 5px; margin-top:20px; border-top: 1px solid var(--border-light); padding-top: 15px;">
                            <a href="edit_book.php?id=<?= $b['id'] ?>" class="btn-sm-action" style="text-decoration:none; color: #3b82f6; border-color: rgba(59,130,246,0.3);">Edit</a>
                            <a href="?toggle_id=<?= $b['id'] ?>" class="btn-sm-action" style="text-decoration:none;">
                                <?= ($b['status'] == 'hidden') ? 'Unhide' : 'Hide' ?>
                            </a>
                            <a href="?delete_id=<?= $b['id'] ?>" onclick="return confirm('Permanently Delete this book?')" class="btn-sm-action" style="text-decoration:none; color:var(--danger); border-color: rgba(239,68,68,0.3);">Delete</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="glass-panel" style="grid-column: 1/-1; text-align: center;">
                    <h3 style="color: var(--text-muted); font-weight: 400;">Your archive is currently empty.</h3>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="orders" class="tab-content <?= ($active_tab=='orders'?'active':'') ?>">
        <div class="glass-panel" style="padding: 40px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h3 style="color: var(--accent-gold); font-family: 'Playfair Display'; margin:0;">Order Management</h3>
                <button onclick="downloadCSV()" class="btn-export">Export CSV</button>
            </div>
            <div class="commission-info-strip">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>
                    <b>Dastoor (Commission) Notice:</b> Jab aap kisi order ko <b>"Delivered"</b> mark karenge, system automatically
                    <b>10% platform commission</b> kaatega aur baaki <b>90% aapke wallet mein</b> instantly credit ho jayega.
                    Example: Rs.1000 ka order = Rs.100 commission + <b style="color: var(--success);">Rs.900 aapka</b>.
                </span>
            </div>
            <div style="overflow-x: auto;">
                <table id="ordersTable">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Book Title</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Your Share (90%)</th>
                            <th>Assign Courier</th>
                            <th>Status</th>
                            <th>Buyer</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($all_orders)): ?>
                            <?php foreach($all_orders as $o): ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--text-muted);">#<?= htmlspecialchars($o['order_main_id'] ?? 'Unknown') ?></td>
                                <td style="font-weight: 500;"><?= htmlspecialchars($o['title'] ?? 'Unknown') ?></td>
                                <td><?= (int)($o['quantity'] ?? 0) ?></td>
                                <td style="color:var(--text-main); font-weight: bold;">Rs.<?= number_format($o['price'], 2) ?></td>
                                <td style="color:var(--success); font-weight: bold;">
                                    <?php if(strtolower($o['order_status']) == 'delivered'): ?>
                                        Rs.<?= number_format($o['price'] * 0.90, 2) ?>
                                        <span style="display:block; font-size:0.7rem; color:var(--text-muted); font-weight:400;">Credited</span>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">Rs.<?= number_format($o['price'] * 0.90, 2) ?></span>
                                        <span style="display:block; font-size:0.7rem; color:var(--text-muted); font-weight:400;">On Delivery</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($o['order_status'] == 'pending' || $o['order_status'] == 'Return Approved'): ?>
                                        <form method="POST" style="display:flex; flex-direction: column; gap:8px;">
                                            <input type="hidden" name="order_id" value="<?= $o['order_main_id'] ?>">
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <select name="agent_id" style="width:130px; padding:6px; font-size:0.75rem; background: #0a0e17; border: 1px solid var(--border-light); border-radius: 4px; color: white;" required>
                                                    <option value="">Select Agent</option>
                                                    <?php mysqli_data_seek($agents_list, 0); while($ag = mysqli_fetch_assoc($agents_list)): ?>
                                                        <option value="<?= $ag['id'] ?>" <?= ($o['assigned_agent'] == $ag['id'] ? 'selected' : '') ?>><?= htmlspecialchars($ag['name']) ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                                <?php if($o['order_status'] == 'pending'): ?>
                                                    <input type="hidden" name="task_type" value="delivery">
                                                    <span style="font-size:0.7rem; padding:4px 8px; background:rgba(59,130,246,0.1); color:#3b82f6; border-radius:4px; font-weight:bold;">Delivery</span>
                                                <?php else: ?>
                                                    <input type="hidden" name="task_type" value="pickup">
                                                    <span style="font-size:0.7rem; padding:4px 8px; background:rgba(245,158,11,0.1); color:#f59e0b; border-radius:4px; font-weight:bold;">Pickup</span>
                                                <?php endif; ?>
                                            </div>
                                            <button type="submit" name="assign_agent" class="btn-sm-action btn-set" style="width: fit-content; padding: 6px 20px;">Assign Task</button>
                                        </form>
                                    <?php elseif(!empty($o['assigned_agent'])): ?>
                                        <div style="font-size:0.8rem; color:var(--text-muted); line-height: 1.4;">
                                            Assigned: <b style="color: white;">Agent #<?= $o['assigned_agent'] ?></b><br>
                                            Task: <span style="color:var(--accent-gold); font-weight:bold;"><?= ucfirst($o['task_type'] ?? '') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:0.8rem;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge-status" style="
                                        <?= (strtolower($o['order_status']) == 'delivered' || $o['order_status'] == 'Returned') ? 'color: var(--success); border-color: var(--success); background: rgba(16,185,129,0.1);' :
                                            (($o['order_status'] == 'shipped' || $o['order_status'] == 'Return Requested' || $o['order_status'] == 'Return Approved') ? 'color: #3b82f6; border-color: #3b82f6; background: rgba(59,130,246,0.1);' : '') ?>
                                    "><?= strtoupper(htmlspecialchars($o['order_status'] ?? 'PENDING')) ?></span>
                                </td>
                                <td>
                                    <button onclick="openModal('<?= htmlspecialchars(addslashes($o['buyer_name'] ?? 'N/A')) ?>', '<?= htmlspecialchars(addslashes($o['buyer_email'] ?? 'N/A')) ?>')" class="btn-sm-action">View</button>
                                </td>
                                <td>
                                    <?php if($o['order_status'] == 'Return Requested'): ?>
                                        <button type="button" onclick="showTab('returns', document.querySelectorAll('.nav-link')[3])" class="btn-sm-action">Review Return</button>
                                    <?php elseif(strtolower($o['order_status']) == 'delivered' || $o['order_status'] == 'Returned'): ?>
                                        <span style="color: var(--success); font-size: 0.85rem; font-weight: 600;">Done</span>
                                    <?php else: ?>
                                        <form method="POST" style="display:flex; gap:8px;">
                                            <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['order_main_id'] ?? '') ?>">
                                            <select name="status" style="width:105px; padding:6px; font-size:0.75rem; background: #0a0e17; border: 1px solid var(--border-light); border-radius: 4px; color: white; margin-bottom:0;">
                                                <option value="pending"   <?= $o['order_status']=='pending'   ?'selected':'' ?>>Pending</option>
                                                <option value="shipped"   <?= $o['order_status']=='shipped'   ?'selected':'' ?>>Shipped</option>
                                                <option value="delivered" <?= strtolower($o['order_status'])=='delivered' ?'selected':'' ?>>Delivered</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn-sm-action btn-set">Set</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="9" style="text-align:center; padding: 40px; color:var(--text-muted);">No orders found in the database.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="returns" class="tab-content <?= ($active_tab=='returns'?'active':'') ?>">
        <h3 style="font-family: 'Playfair Display'; color: var(--accent-gold); margin-bottom: 30px; font-size: 1.8rem;">Return & Refund Approvals</h3>
        <div class="reviews-grid">
            <?php
            if($returns_query && mysqli_num_rows($returns_query) > 0):
                while($r = mysqli_fetch_assoc($returns_query)):
            ?>
            <div class="review-card">
                <div style="display:flex; justify-content:space-between;">
                    <span class="review-book">ORD-<?= $r['order_main_id'] ?> | <?= htmlspecialchars($r['title']) ?></span>
                    <span class="badge-status"><?= strtoupper($r['return_status']) ?></span>
                </div>
                <p style="font-size:0.9rem; color:var(--text-muted); margin-top:10px;">
                    Buyer: <span style="color: #fff; font-weight: bold;"><?= htmlspecialchars($r['buyer_name']) ?></span><br>
                    Format: <span style="color: var(--accent-gold); text-transform: uppercase;"><?= htmlspecialchars($r['type']) ?></span>
                </p>
                <?php if($r['type'] == 'buy'): ?>
                    <div style="background: rgba(0,0,0,0.3); padding: 15px; border-radius: 8px; margin: 15px 0; border: 1px solid var(--border-light);">
                        <p style="font-size: 0.95rem; color: var(--text-main); margin-bottom:10px;"><b>Reason:</b> <?= htmlspecialchars($r['return_reason']) ?></p>
                        <?php if(!empty($r['return_image'])): ?>
                            <a href="uploads/<?= $r['return_image'] ?>" target="_blank" style="color: var(--accent-gold); font-size: 0.85rem; text-decoration:none; display: inline-block; padding: 5px 10px; border: 1px solid var(--border-gold); border-radius: 4px;">View Uploaded Proof</a>
                        <?php else: ?>
                            <span style="color: var(--text-muted); font-size: 0.85rem;">No Proof Provided</span>
                        <?php endif; ?>
                    </div>
                <?php elseif($r['type'] == 'rent'): ?>
                    <div style="background: rgba(16,185,129,0.05); padding: 15px; border-radius: 8px; margin: 15px 0; border: 1px solid rgba(16,185,129,0.3);">
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 5px;">Rental Cycle Terminated</p>
                        <p style="font-size: 1rem; color: var(--success); margin-bottom:0; font-weight: bold;">Calculated Refund: Rs.<?= number_format($r['refund_amount'], 2) ?></p>
                    </div>
                <?php endif; ?>
                <?php if($r['return_status'] == 'Requested'): ?>
                    <div style="display:flex; gap:10px; margin-top:15px; border-top: 1px solid var(--border-light); padding-top: 15px;">
                        <form method="POST" style="margin:0; flex: 1;">
                            <input type="hidden" name="order_id" value="<?= $r['order_main_id'] ?>">
                            <input type="hidden" name="book_id" value="<?= $r['book_id'] ?>">
                            <button type="submit" name="approve_return" class="btn-submit" style="background: rgba(16,185,129,0.2); color: var(--success); border: 1px solid var(--success); padding: 10px; width: 100%;">Approve</button>
                        </form>
                        <form method="POST" style="margin:0; flex: 1;">
                            <input type="hidden" name="order_id" value="<?= $r['order_main_id'] ?>">
                            <input type="hidden" name="book_id" value="<?= $r['book_id'] ?>">
                            <button type="submit" name="reject_return" class="btn-submit" style="background: rgba(239,68,68,0.2); color: var(--danger); border: 1px solid var(--danger); padding: 10px; width: 100%;">Reject</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
            <?php
                endwhile;
            else:
            ?>
            <div class="glass-panel" style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                <h3 style="color: var(--text-muted); font-weight: 400;">No pending return requests.</h3>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="reviews" class="tab-content <?= ($active_tab=='reviews'?'active':'') ?>">
        <h3 style="font-family: 'Playfair Display'; color: var(--accent-gold); margin-bottom: 30px; font-size: 1.8rem;">Customer Feedback</h3>
        <div class="reviews-grid">
            <?php
            if($reviews_query && mysqli_num_rows($reviews_query) > 0):
                while($r = mysqli_fetch_assoc($reviews_query)):
            ?>
            <div class="review-card">
                <div class="review-stars"><?= str_repeat('&#9733;', (int)$r['rating']) ?><span style="color: rgba(255,255,255,0.1);"><?= str_repeat('&#9733;', 5 - (int)$r['rating']) ?></span></div>
                <span class="review-book"><?= htmlspecialchars($r['title']) ?></span>
                <p class="review-text">"<?= htmlspecialchars($r['review_text']) ?>"</p>
                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-light); padding-top: 15px;">
                    <span class="review-author"><?= htmlspecialchars($r['reviewer_name'] ?? 'Guest User') ?></span>
                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= date('d M, Y', strtotime($r['created_at'])) ?></span>
                </div>
            </div>
            <?php
                endwhile;
            else:
            ?>
            <div class="glass-panel" style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                <h3 style="color: var(--text-muted); font-weight: 400;">No customer reviews available yet.</h3>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="payments" class="tab-content <?= ($active_tab=='payments'?'active':'') ?>">
        <h3 style="font-family: 'Playfair Display'; color: var(--accent-gold); margin-bottom: 30px; font-size: 1.8rem;">Payments & Wallet</h3>

        <div class="wallet-card">
            <div>
                <div class="wallet-balance-label">Available Wallet Balance</div>
                <div class="wallet-balance-amount">Rs.<?= number_format($wallet_balance, 2) ?></div>
                <div class="wallet-commission-note">
                    Net earnings after 10% platform commission deduction
                </div>
            </div>
            <button onclick="document.getElementById('withdrawModal').style.display='block'" class="withdraw-btn-main">
                Request Withdrawal
            </button>
        </div>

        <div class="commission-info-strip">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>
                <b>Dastoor (Commission) Kaise Kaam Karta Hai?</b><br>
                Jab aap kisi order ko "Delivered" mark karte ho, system automatically
                <b>10% BookNest Platform Commission</b> kaat leta hai aur baaki
                <b>90% aapke wallet mein</b> turant credit ho jaata hai.
                Aap yahan se apna accumulated balance bank mein transfer kar sakte ho.
            </span>
        </div>

        <div class="payments-two-col">

            <div>
                <div class="glass-panel" style="padding: 28px; margin-bottom: 0;">
                    <div class="section-heading-pay">Earnings Summary</div>
                    <div style="display: flex; flex-direction: column; gap: 18px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: rgba(212,175,55,0.05); border-radius: 10px; border: 1px solid var(--border-gold);">
                            <div>
                                <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Gross Revenue</div>
                                <div style="font-size: 1.4rem; font-family: 'Playfair Display'; color: var(--text-main);">Rs.<?= number_format($total_earned, 2) ?></div>
                            </div>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--accent-gold)" stroke-width="1.5" opacity="0.6"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: rgba(239,68,68,0.05); border-radius: 10px; border: 1px solid rgba(239,68,68,0.2);">
                            <div>
                                <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Platform Commission (10%)</div>
                                <div style="font-size: 1.4rem; font-family: 'Playfair Display'; color: var(--danger);">Rs.<?= number_format($total_earned * 0.10, 2) ?></div>
                            </div>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="1.5" opacity="0.6"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: rgba(16,185,129,0.07); border-radius: 10px; border: 1px solid rgba(16,185,129,0.3);">
                            <div>
                                <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Net Credited (90%)</div>
                                <div style="font-size: 1.4rem; font-family: 'Playfair Display'; color: var(--success);">Rs.<?= number_format($net_earned, 2) ?></div>
                            </div>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="1.5" opacity="0.6"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: rgba(59,130,246,0.07); border-radius: 10px; border: 1px solid rgba(59,130,246,0.2);">
                            <div>
                                <div style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:4px;">Total Withdrawn</div>
                                <?php
                                    $total_withdrawn_q = null;
                                    $total_withdrawn   = 0;
                                    $wt_check = mysqli_query($conn, "SHOW TABLES LIKE 'withdrawal_requests'");
                                    if($wt_check && mysqli_num_rows($wt_check) > 0){
                                        $twq = mysqli_query($conn, "SELECT SUM(amount) as tw FROM withdrawal_requests WHERE seller_id=$seller_id AND status='Approved'");
                                        if($twq){ $twr = mysqli_fetch_assoc($twq); $total_withdrawn = (float)($twr['tw'] ?? 0); }
                                    }
                                ?>
                                <div style="font-size: 1.4rem; font-family: 'Playfair Display'; color: #3b82f6;">Rs.<?= number_format($total_withdrawn, 2) ?></div>
                            </div>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="1.5" opacity="0.6"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="glass-panel" style="padding: 28px; margin-bottom: 0;">
                    <div class="section-heading-pay">Withdrawal History</div>
                    <?php if(!empty($withdrawal_history)): ?>
                        <div style="overflow-x: auto;">
                            <table class="withdraw-history-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Bank</th>
                                        <th>Account</th>
                                        <th>Status</th>
                                        <th>Note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($withdrawal_history as $wh): ?>
                                    <tr>
                                        <td style="color: var(--text-muted); font-size:0.82rem; white-space:nowrap;">
                                            <?= date('d M Y', strtotime($wh['created_at'])) ?><br>
                                            <span style="font-size:0.72rem;"><?= date('h:i A', strtotime($wh['created_at'])) ?></span>
                                        </td>
                                        <td style="font-weight: 700; color: var(--accent-gold); font-size:1rem;">
                                            Rs.<?= number_format($wh['amount'], 2) ?>
                                        </td>
                                        <td style="font-size:0.85rem;"><?= htmlspecialchars($wh['bank_name']) ?></td>
                                        <td style="font-family: monospace; font-size: 0.82rem; color:var(--text-muted);">
                                            ****<?= substr(htmlspecialchars($wh['account_no']), -4) ?>
                                        </td>
                                        <td>
                                            <?php if($wh['status'] == 'Approved'): ?>
                                                <span class="badge-approved">APPROVED</span>
                                            <?php elseif($wh['status'] == 'Rejected'): ?>
                                                <span class="badge-rejected">REJECTED</span>
                                            <?php else: ?>
                                                <span class="badge-pending-w">PENDING</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size: 0.8rem; color: var(--text-muted); max-width: 140px;">
                                            <?php if(!empty($wh['admin_note'])): ?>
                                                <span title="<?= htmlspecialchars($wh['admin_note']) ?>">
                                                    <?= htmlspecialchars(strlen($wh['admin_note']) > 40 ? substr($wh['admin_note'],0,40).'...' : $wh['admin_note']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:rgba(148,163,184,0.4);">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px 0;">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="rgba(148,163,184,0.3)" stroke-width="1.5" style="margin-bottom:15px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            <p style="color: var(--text-muted); font-size: 0.95rem;">No withdrawal requests yet.</p>
                            <p style="color: rgba(148,163,184,0.5); font-size: 0.82rem; margin-top:6px;">Jab aap withdrawal request karoge, yahan history dikhi jayegi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="add-book" class="tab-content <?= ($active_tab=='add-book'?'active':'') ?>">
        <div class="glass-panel" style="max-width: 800px; margin: 0 auto;">
            <h3 style="font-family: 'Playfair Display'; color: var(--accent-gold); margin-bottom: 30px; font-size: 1.8rem; text-align: center;">Publish a New Manuscript</h3>
            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="input-group"><label>Book Title</label><input name="title" required placeholder="The Great Gatsby"></div>
                    <div class="input-group"><label>Author Name</label><input name="author" required placeholder="F. Scott Fitzgerald"></div>
                </div>
                
                <div class="input-group">
                    <label>Synopsis / Description</label>
                    <textarea name="description" rows="4" placeholder="Write a compelling summary..."></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="input-group"><label>Category</label><input name="category" placeholder="e.g. Fiction, Technology, Science"></div>
                    <div class="input-group"><label>Language</label><input name="language" placeholder="e.g. English, Hindi, Gujarati"></div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>Format Type</label>
                        <select name="type" id="bookType" onchange="toggleFields()">
                            <option value="physical">Physical Copy (Sale)</option>
                            <option value="rent">Physical Copy (Rent)</option>
                            <option value="ebook">Digital Edition (E-Book)</option>
                        </select>
                    </div>
                    <div id="priceGroup" class="input-group"><label>Selling Price (Rs.)</label><input type="number" name="price" step="0.01" placeholder="e.g. 499.00"></div>
                </div>
                
                <div id="rentGroup" class="form-grid" style="display:none; background: rgba(212,175,55,0.05); padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px dashed var(--border-gold);">
                    <div class="input-group" style="margin-bottom:0;"><label style="color:var(--accent-gold);">Rent Price (Rs.)</label><input type="number" name="rent_price" step="0.01"></div>
                    <div class="input-group" style="margin-bottom:0;"><label style="color:var(--accent-gold);">Security Deposit (Rs.)</label><input type="number" name="deposit" step="0.01"></div>
                </div>
                
                <div class="form-grid">
                    <div id="stockGroup" class="input-group"><label>Initial Stock Quantity</label><input type="number" name="stock" value="1"></div>
                    <div class="input-group"><label>Primary Cover Art (Image)</label><input type="file" name="image" accept="image/*" required style="padding: 10px;"></div>
                </div>
                
                <div class="form-grid">
                    <div class="input-group"><label>ISBN (Optional)</label><input name="isbn" placeholder="e.g. 978-3-16-148410-0"></div>
                    <div class="input-group">
                        <label>Condition</label>
                        <select name="condition">
                            <option value="New">New</option>
                            <option value="Used">Used</option>
                        </select>
                    </div>
                </div>

                <div class="input-group">
                    <label>Gallery Images (Optional - Select Multiple)</label>
                    <input type="file" name="extra_images[]" multiple style="padding: 10px;">
                </div>
                
                <div id="pdfGroup" class="input-group" style="display:none; background: rgba(16,185,129,0.05); padding: 20px; border-radius: 10px; border: 1px dashed var(--success);">
                    <label style="color: var(--success);">Upload E-Book File (PDF)</label>
                    <input type="file" name="pdf_file" accept="application/pdf" style="padding: 10px;">
                </div>
                
                <div class="input-group">
                    <label>Preview PDF Extract (Optional)</label>
                    <input type="file" name="preview_file" accept="application/pdf" style="padding: 10px;">
                </div>
                
                <button type="submit" name="add_book" class="btn-submit" <?= (!$approved ? 'disabled' : '') ?>>
                    <?= ($approved ? 'Publish Book to Store' : 'Account Pending Approval') ?>
                </button>
            </form>
        </div>
    </div>

</div><div id="buyerModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <h2 style="font-family: 'Playfair Display'; color: var(--accent-gold); margin-bottom: 20px; border-bottom: 1px solid var(--border-gold); padding-bottom: 10px;">Buyer Details</h2>
        <div style="font-size: 1.05rem; line-height: 1.8;">
            <p><strong>Name:</strong> <span id="mName" style="color: var(--text-muted); float: right;"></span></p>
            <p><strong>Email:</strong> <span id="mEmail" style="color: var(--text-muted); float: right;"></span></p>
        </div>
        <div style="margin-top: 25px; padding: 15px; background: rgba(0,0,0,0.4); border-radius: 8px; border: 1px solid var(--border-light);">
            <p style="font-size: 0.8rem; color: var(--text-muted); text-align: center;">Additional shipping information will appear here once configured in the user profile system.</p>
        </div>
    </div>
</div>

<div id="withdrawModal" class="modal">
    <div class="modal-content withdraw-modal-content">
        <span class="close-modal" onclick="document.getElementById('withdrawModal').style.display='none'">&times;</span>
        <h2 style="font-family: 'Playfair Display'; color: var(--accent-gold); margin-bottom: 6px; padding-bottom: 0;">Request Withdrawal</h2>
        <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 25px; border-bottom: 1px solid var(--border-gold); padding-bottom: 15px;">
            Available: <b style="color: var(--success);">Rs.<?= number_format($wallet_balance, 2) ?></b>
        </p>
        <form method="POST">
            <div class="input-group">
                <label>Withdrawal Amount (Rs.)</label>
                <input type="number" name="withdraw_amount" step="0.01" min="1" max="<?= $wallet_balance ?>" placeholder="Enter amount" required>
            </div>
            <div class="input-group">
                <label>Account Holder Name</label>
                <input type="text" name="account_holder" placeholder="As per bank records" required>
            </div>
            <div class="input-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" placeholder="e.g. State Bank of India" required>
            </div>
            <div class="form-grid" style="gap: 15px;">
                <div class="input-group" style="margin-bottom:0;">
                    <label>Account Number</label>
                    <input type="text" name="account_no" placeholder="Your account number" required>
                </div>
                <div class="input-group" style="margin-bottom:0;">
                    <label>IFSC Code</label>
                    <input type="text" name="ifsc" placeholder="e.g. SBIN0001234" style="text-transform:uppercase;" required>
                </div>
            </div>
            <div style="margin-top: 20px; padding: 12px 15px; background: rgba(212,175,55,0.06); border-radius: 8px; border: 1px solid var(--border-gold); font-size: 0.8rem; color: var(--text-muted); line-height: 1.6; margin-bottom: 20px;">
                Request submit hone ke baad Admin review karega. Approval/Rejection aapki Withdrawal History mein dikhe ga. Amount wallet se hold ho jayega.
            </div>
            <button type="submit" name="request_withdrawal" class="btn-submit">Submit Withdrawal Request</button>
        </form>
    </div>
</div>

<script>
    function showTab(t, e) {
        document.querySelectorAll('.tab-content').forEach(x => x.classList.remove('active'));
        document.querySelectorAll('.nav-link').forEach(x => x.classList.remove('active'));
        document.getElementById(t).classList.add('active');
        e.classList.add('active');

        if(t === 'dashboard' && typeof earningsChart !== 'undefined') {
            earningsChart.resize();
        }
    }

    document.addEventListener('DOMContentLoaded', function(){
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if(tab && document.getElementById(tab)){
            document.querySelectorAll('.tab-content').forEach(x => x.classList.remove('active'));
            document.querySelectorAll('.nav-link').forEach(x => x.classList.remove('active'));
            document.getElementById(tab).classList.add('active');
            document.querySelectorAll('.nav-link').forEach(function(link){
                if(link.getAttribute('onclick') && link.getAttribute('onclick').includes("'" + tab + "'")){
                    link.classList.add('active');
                }
            });
        }
    });

    function filterInventory(type, btn) {
        document.querySelectorAll('.inv-filter-btn').forEach(x => x.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.inv-item').forEach(item => {
            if(type === 'all' || item.dataset.type === type){
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function toggleFields() {
        const v = document.getElementById('bookType').value;
        document.getElementById('priceGroup').style.display  = (v === 'rent')  ? 'none'  : 'block';
        document.getElementById('rentGroup').style.display   = (v === 'rent')  ? 'grid'  : 'none';
        document.getElementById('stockGroup').style.display  = (v === 'ebook') ? 'none'  : 'block';
        document.getElementById('pdfGroup').style.display    = (v === 'ebook') ? 'block' : 'none';
    }

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#94A3B8';

    const chartData = {
        '7':   { labels: <?= json_encode($chart_7['labels'])   ?>, data: <?= json_encode($chart_7['data'])   ?> },
        '30':  { labels: <?= json_encode($chart_30['labels'])  ?>, data: <?= json_encode($chart_30['data'])  ?> },
        'all': { labels: <?= json_encode($chart_all['labels']) ?>, data: <?= json_encode($chart_all['data']) ?> }
    };

    const ctx = document.getElementById('earningsChart').getContext('2d');
    let gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(212, 175, 55, 0.4)');
    gradient.addColorStop(1, 'rgba(212, 175, 55, 0.0)');

    let earningsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData['7'].labels,
            datasets: [{
                label: 'Net Revenue (Rs.)',
                data: chartData['7'].data,
                borderColor: '#D4AF37',
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointBackgroundColor: '#111827',
                pointBorderColor: '#D4AF37',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15,23,42,0.9)',
                    titleFont: { size: 14, family: 'Playfair Display' },
                    bodyFont: { size: 14 },
                    padding: 12,
                    borderColor: 'rgba(212,175,55,0.3)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(ctx){ return ' Rs. ' + ctx.parsed.y.toFixed(2) + ' (net 90%)'; }
                    }
                }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)', borderDash: [5,5] },
                    beginAtZero: true,
                    ticks: { callback: function(value){ return 'Rs.' + value; } }
                },
                x: { grid: { display: false } }
            }
        }
    });

    function updateChart() {
        const val = document.getElementById('chartFilter').value;
        earningsChart.data.labels = chartData[val].labels;
        earningsChart.data.datasets[0].data = chartData[val].data;
        earningsChart.update();
    }

    function toggleNotifications() {
        document.getElementById('notifBox').classList.toggle('active');
    }

    function openModal(name, email) {
        document.getElementById('mName').innerText = name;
        document.getElementById('mEmail').innerText = email;
        document.getElementById('buyerModal').style.display = "block";
    }

    function closeModal() {
        document.getElementById('buyerModal').style.display = "none";
    }

    window.onclick = function(event) {
        if(event.target == document.getElementById('buyerModal')){
            closeModal();
        }
        if(event.target == document.getElementById('withdrawModal')){
            document.getElementById('withdrawModal').style.display = "none";
        }
    }

    function downloadCSV() {
        let csv = [];
        let rows = document.querySelectorAll("#ordersTable tr");
        for(let i = 0; i < rows.length; i++){
            let row = [], cols = rows[i].querySelectorAll("td, th");
            let colCount = (i === 0) ? 5 : 5;
            for(let j = 0; j < colCount; j++){
                if(cols[j]){
                    let text = cols[j].innerText.replace(/Rs\./g,'').replace(/,/g,'').trim();
                    row.push('"' + text + '"');
                }
            }
            csv.push(row.join(","));
        }
        let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
        let downloadLink = document.createElement("a");
        downloadLink.download = "BookNest_Sales_Report.csv";
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();
    }
</script>
</body>
</html>
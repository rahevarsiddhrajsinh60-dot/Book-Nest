<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id']) && !isset($_SESSION['delivery_id'])){
    header("Location: login.php");
    exit;
}

// 🚀 ASLI FIX: Dynamic Table Selection Based on Role
$table_name = "customers";
$user_type = "customer";
$current_user_id = 0;

if(isset($_SESSION['role']) && $_SESSION['role'] == 'seller') {
    $table_name = "sellers";
    $user_type = "seller";
    $current_user_id = (int)$_SESSION['user_id'];
} elseif(isset($_SESSION['delivery_id'])) {
    $table_name = "delivery_agents";
    $user_type = "agent";
    $current_user_id = (int)$_SESSION['delivery_id'];
} else {
    $current_user_id = (int)$_SESSION['user_id'];
}

$msg = "";

// 🚀 LOGIC 1: WITHDRAWAL REQUEST HANDLE KARNA
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_withdrawal'])) {
    $amount = (float)$_POST['amount'];
    $bank_details = mysqli_real_escape_string($conn, $_POST['bank_details']);

    // Check Current Balance to prevent fraud using specific table
    $bal_check = mysqli_query($conn, "SELECT wallet_balance FROM $table_name WHERE id=$current_user_id");
    $current_bal = (float)mysqli_fetch_assoc($bal_check)['wallet_balance'];

    if($amount > 0 && $amount <= $current_bal) {
        // 1. Balance deduct karo
        mysqli_query($conn, "UPDATE $table_name SET wallet_balance = wallet_balance - $amount WHERE id=$current_user_id");
        
        // 2. Withdrawals table mein request daalo (Admin/Seller check karega)
        if($user_type == 'agent'){
            mysqli_query($conn, "INSERT INTO withdrawals (agent_id, user_type, amount, status, bank_details) VALUES ($current_user_id, '$user_type', $amount, 'Pending', '$bank_details')");
        } else {
            mysqli_query($conn, "INSERT INTO withdrawals (user_id, user_type, amount, status, bank_details) VALUES ($current_user_id, '$user_type', $amount, 'Pending', '$bank_details')");
        }
        
        // 3. Ledger/Transactions mein entry daalo
        mysqli_query($conn, "INSERT INTO transactions (user_id, type, amount, description) VALUES ($current_user_id, 'Withdrawal', $amount, 'Requested transfer to bank account')");
        
        $msg = "<div class='alert success'>Success! Withdrawal request of ₹" . number_format($amount, 2) . " is under process.</div>";
    } else {
        $msg = "<div class='alert danger'>Failed! Invalid amount or insufficient balance.</div>";
    }
}

// 🚀 LOGIC 2: FETCH LATEST WALLET BALANCE & TRANSACTIONS
$user_query = mysqli_query($conn, "SELECT name, wallet_balance FROM $table_name WHERE id=$current_user_id");
$user_data = mysqli_fetch_assoc($user_query);
$wallet_balance = $user_data['wallet_balance'] ?? 0.00;

$txn_query = mysqli_query($conn, "SELECT * FROM transactions WHERE user_id=$current_user_id ORDER BY id DESC LIMIT 50");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Wallet | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500;600&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">

    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --accent-plum: #6D597A; --border-subtle: rgba(194, 168, 90, 0.15); --success: #10B981; --danger: #EF4444;}
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: -1; mix-blend-mode: overlay; }
        
        .minimal-nav { padding: 32px 5%; border-bottom: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 2; }
        .back-link { color: var(--text-muted); text-decoration: none; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: color 0.3s ease; }
        .back-link:hover { color: var(--accent-gold); }
        
        .container { max-width: 1000px; margin: 0 auto; padding: 60px 5% 120px; width: 100%; position: relative; z-index: 2; }
        .page-title { font-family: 'Playfair Display', serif; font-size: clamp(2.5rem, 4vw, 3.5rem); font-weight: 500; margin-bottom: 8px; color: var(--accent-gold);}
        .page-subtitle { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--text-muted); font-style: italic; margin-bottom: 50px; }

        .alert { padding: 15px; border-radius: 6px; margin-bottom: 30px; font-weight: 500; font-size: 0.95rem; text-align: center; }
        .alert.success { background: rgba(16, 185, 129, 0.1); border: 1px solid var(--success); color: var(--success); }
        .alert.danger { background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: var(--danger); }

        .dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: start;}
        @media (max-width: 768px) { .dashboard-grid { grid-template-columns: 1fr; } }

        .panel { background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 40px; border-radius: 8px; backdrop-filter: blur(10px); }
        
        .balance-card { text-align: center; position: relative; overflow: hidden;}
        .balance-card::before { content: ''; position: absolute; top:-50%; left:-50%; width:200%; height:200%; background: radial-gradient(circle, rgba(194,168,90,0.1) 0%, transparent 60%); z-index: -1;}
        .bal-label { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 2px; margin-bottom: 10px; }
        .bal-amount { font-family: 'Playfair Display', serif; font-size: 4rem; color: var(--accent-gold); font-weight: bold; line-height: 1;}
        
        .form-group { margin-top: 30px; text-align: left; }
        .form-group label { display: block; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;}
        .input-field { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid var(--border-subtle); padding: 15px; color: var(--text-primary); font-family: 'Inter'; font-size: 1rem; border-radius: 4px; outline: none; margin-bottom: 15px; transition: 0.3s;}
        .input-field:focus { border-color: var(--accent-gold); }
        .btn-gold { display: inline-block; width: 100%; background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; border: none; padding: 16px; font-family: 'Inter', sans-serif; font-size: 0.9rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; transition: 0.3s; border-radius: 4px; margin-top: 10px;}
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(194, 168, 90, 0.3); }
        .btn-gold:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none; }

        .txn-title { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; color: var(--text-primary); margin-bottom: 20px; border-bottom: 1px dashed var(--border-subtle); padding-bottom: 15px; font-style: italic;}
        .txn-list { max-height: 450px; overflow-y: auto; padding-right: 10px;}
        .txn-list::-webkit-scrollbar { width: 5px; }
        .txn-list::-webkit-scrollbar-thumb { background: var(--border-subtle); border-radius: 10px; }
        
        .txn-item { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid rgba(244, 239, 230, 0.05); }
        .txn-info { display: flex; flex-direction: column; gap: 5px; }
        .txn-type { font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;}
        .txn-desc { font-size: 0.8rem; color: var(--text-muted); }
        .txn-date { font-size: 0.7rem; color: var(--text-muted); }
        .txn-amount { font-family: 'Playfair Display', serif; font-size: 1.2rem; font-weight: bold; }
        
        .type-Refund { color: var(--success); }
        .type-Withdrawal { color: var(--danger); }
        .type-Purchase { color: var(--danger); }
        .type-Earnings { color: var(--success); }

    </style>
</head>
<body>

    <nav class="minimal-nav">
        <a href="home.php" class="back-link">← Return to Gallery</a>
        <span style="font-family: 'Playfair Display', serif; color: var(--accent-gold); font-size: 1.2rem;">Welcome, <?= htmlspecialchars($user_data['name'] ?? 'User') ?></span>
    </nav>

    <div class="container">
        <h1 class="page-title">The Vault</h1>
        <p class="page-subtitle">Manage your funds, track refunds, and initiate withdrawals.</p>

        <?= $msg ?>

        <div class="dashboard-grid">
            
            <div class="panel balance-card">
                <div class="bal-label">Current Balance</div>
                <div class="bal-amount">₹<?= number_format($wallet_balance, 2) ?></div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Withdrawal Amount (₹)</label>
                        <input type="number" name="amount" class="input-field" step="0.01" min="1" max="<?= $wallet_balance ?>" placeholder="Enter amount to withdraw" required <?= ($wallet_balance <= 0) ? 'disabled' : '' ?>>
                        
                        <label>Bank Details / UPI ID</label>
                        <textarea name="bank_details" class="input-field" rows="2" placeholder="e.g. UPI: user@oksbi OR A/C: 123456789, IFSC: SBIN0001234" required <?= ($wallet_balance <= 0) ? 'disabled' : '' ?>></textarea>
                    </div>
                    
                    <button type="submit" name="request_withdrawal" class="btn-gold" <?= ($wallet_balance <= 0) ? 'disabled' : '' ?>>
                        <?= ($wallet_balance > 0) ? 'Request Payout' : 'Insufficient Funds' ?>
                    </button>
                    <p style="font-size:0.75rem; color:var(--text-muted); margin-top:15px; line-height:1.4;">
                        *Withdrawals usually take 2-3 business days to reflect in your account. The minimum withdrawal amount is ₹1.00.
                    </p>
                </form>
            </div>

            <div class="panel">
                <h3 class="txn-title">Ledger History</h3>
                
                <div class="txn-list">
                    <?php if($txn_query && mysqli_num_rows($txn_query) > 0): ?>
                        <?php while($txn = mysqli_fetch_assoc($txn_query)): 
                            $is_positive = ($txn['type'] == 'Refund' || $txn['type'] == 'Earnings');
                            $sign = $is_positive ? "+" : "-";
                        ?>
                            <div class="txn-item">
                                <div class="txn-info">
                                    <span class="txn-type type-<?= $txn['type'] ?>"><?= $txn['type'] ?></span>
                                    <span class="txn-desc"><?= htmlspecialchars($txn['description']) ?></span>
                                    <span class="txn-date"><?= date('d M Y, h:i A', strtotime($txn['created_at'])) ?></span>
                                </div>
                                <div class="txn-amount type-<?= $txn['type'] ?>">
                                    <?= $sign ?> ₹<?= number_format($txn['amount'], 2) ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="text-align:center; padding: 40px 0; color: var(--text-muted); font-style: italic;">
                            No financial records found in the vault.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
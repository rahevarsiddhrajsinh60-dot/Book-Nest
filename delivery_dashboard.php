<?php
session_start();
require_once "db.php";

// Security Check
if(!isset($_SESSION['delivery_id'])){
    header("Location: login.php"); 
    exit;
}

$agent_id = (int)$_SESSION['delivery_id'];
$agent_name = $_SESSION['delivery_name'];
$msg = "";

$per_task_rate = 50.00; // Har delivery/pickup ka commission

// --- 🚀 FETCH AGENT'S REAL WALLET BALANCE ---
$agent_query = mysqli_query($conn, "SELECT wallet_balance FROM delivery_agents WHERE id = $agent_id");
$wallet_balance = (float)mysqli_fetch_assoc($agent_query)['wallet_balance'];

// --- 🚀 PAYOUT REQUEST LOGIC ---
if(isset($_POST['request_payout'])){
    $amount = (float)$_POST['withdraw_amount'];
    $bank = mysqli_real_escape_string($conn, $_POST['bank_details']);

    if($amount > 0 && $amount <= $wallet_balance){
        // 1. Agent ke wallet se paise kaato
        mysqli_query($conn, "UPDATE delivery_agents SET wallet_balance = wallet_balance - $amount WHERE id=$agent_id");
        
        // 2. Withdrawals table mein daalo (Admin approve karega)
        mysqli_query($conn, "INSERT INTO withdrawals (agent_id, user_type, amount, status, bank_details) VALUES ($agent_id, 'agent', $amount, 'Pending', '$bank')");
        
        // 3. Transaction history mein record karo
        mysqli_query($conn, "INSERT INTO transactions (agent_id, type, amount, description) VALUES ($agent_id, 'Withdrawal', $amount, 'Payout requested to bank')");
        
        header("Location: delivery_dashboard.php?success=payout");
        exit;
    } else {
        $msg = "<div style='color: var(--danger); background: rgba(239, 68, 68, 0.1); padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid var(--danger);'>Invalid amount or insufficient funds!</div>";
    }
}

// --- STATUS UPDATE LOGIC ---
if(isset($_POST['update_status'])) {
    $assignment_id = (int)$_POST['assignment_id'];
    $order_id = (int)$_POST['order_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $task_type = isset($_POST['task_type']) ? $_POST['task_type'] : 'delivery'; 

    $update_query = "UPDATE delivery_assignments SET status='$new_status' WHERE id=$assignment_id AND agent_id=$agent_id";
    mysqli_query($conn, $update_query);

    if($new_status == 'delivered') {
        mysqli_query($conn, "UPDATE delivery_assignments SET delivered_at=CURRENT_TIMESTAMP WHERE id=$assignment_id");
        
        // 🚀 NAYA: AGENT KO PAISE DO (WALLET UPDATE)
        mysqli_query($conn, "UPDATE delivery_agents SET wallet_balance = wallet_balance + $per_task_rate WHERE id=$agent_id");
        mysqli_query($conn, "INSERT INTO transactions (agent_id, type, amount, description) VALUES ($agent_id, 'Earnings', $per_task_rate, 'Earned for completing Task #$assignment_id (Order #$order_id)')");

        if($task_type == 'pickup') {
            mysqli_query($conn, "UPDATE orders SET status='Returned' WHERE id=$order_id");
            
            $items_query = mysqli_query($conn, "SELECT book_id FROM order_items WHERE order_id=$order_id");
            while($i = mysqli_fetch_assoc($items_query)) {
                $b_id = $i['book_id'];
                mysqli_query($conn, "UPDATE books SET stock = stock + 1 WHERE id=$b_id");
            }
        } else {
            mysqli_query($conn, "UPDATE orders SET status='delivered' WHERE id=$order_id");
        }
    }

    header("Location: delivery_dashboard.php?success=1");
    exit;
}

// --- FETCH ASSIGNMENTS SAFELY ---
$query = "SELECT * FROM delivery_assignments WHERE agent_id = $agent_id ORDER BY id DESC";
$result = mysqli_query($conn, $query);

$deliveries = [];
$pending_count = 0;
$delivered_count = 0;

if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        
        $o_id = $row['order_id'];

        // 🚀 BULLETPROOF FIX: Customer ka Address lana (3 jagah check karega)
        $order_q = mysqli_query($conn, "SELECT o.delivery_address, o.address AS order_address, c.address AS cust_address, c.city, c.pincode, c.phone 
                                        FROM orders o 
                                        JOIN customers c ON o.user_id = c.id 
                                        WHERE o.id = $o_id");
        
        if($order_q && mysqli_num_rows($order_q) > 0) {
            $o_data = mysqli_fetch_assoc($order_q);
            
            // Priority 1: Order ka 'delivery_address'
            if (!empty(trim($o_data['delivery_address']))) {
                $drop = $o_data['delivery_address'];
            } 
            // Priority 2: Order ka 'address'
            elseif (!empty(trim($o_data['order_address']))) {
                $drop = $o_data['order_address'];
            } 
            // Priority 3: Customer profile ka address
            elseif (!empty(trim($o_data['cust_address']))) {
                $drop = $o_data['cust_address'] . ", " . $o_data['city'] . " - " . $o_data['pincode'];
            } 
            else {
                $drop = "Location not updated by Customer";
            }
            
            // Customer ka phone number bhi attach karo
            $c_phone = !empty(trim($o_data['phone'])) ? $o_data['phone'] : "No Phone";
            $row['drop_address'] = $drop . " (Ph: " . $c_phone . ")";
            
        } else {
            $row['drop_address'] = "Address not found in Database";
        }

        // 🚀 SMART FIX: Seller ka Name aur Phone lana
        $seller_q = mysqli_query($conn, "SELECT s.name, s.phone FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN sellers s ON b.seller_id = s.id WHERE oi.order_id = $o_id LIMIT 1");
        if($seller_q && mysqli_num_rows($seller_q) > 0) {
            $s_data = mysqli_fetch_assoc($seller_q);
            
            $s_name = !empty(trim($s_data['name'])) ? $s_data['name'] : "Local Seller";
            $s_phone = !empty(trim($s_data['phone'])) ? $s_data['phone'] : "Not Provided";
            
            $row['pickup_address'] = $s_name . " (Ph: " . $s_phone . ")";
        } else {
            $row['pickup_address'] = "Hub / Local Store";
        }

        $deliveries[] = $row;
        if($row['status'] == 'delivered') {
            $delivered_count++;
        } else {
            $pending_count++;
        }
    }
}

// FETCH TRANSACTIONS FOR AGENT
$txn_query = mysqli_query($conn, "SELECT * FROM transactions WHERE agent_id=$agent_id ORDER BY id DESC LIMIT 20");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Agent Dashboard | BookNest Logistics</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base: #020617;
            --bg-card: rgba(15, 23, 42, 0.6);
            --accent-gold: #C2A85A;
            --text-primary: #F4EFE6;
            --text-muted: rgba(244, 239, 230, 0.5);
            --border-subtle: rgba(194, 168, 90, 0.15);
            --success: #10B981;
            --info: #3b82f6;
            --warning: #f59e0b;
            --danger: #EF4444;
        }

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            background-color: var(--bg-base); 
            color: var(--text-primary); 
            font-family: 'Inter', sans-serif; 
            min-height: 100vh;
        }
        
        body::after {
            content: ""; 
            position: fixed; 
            inset: 0;
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png");
            opacity: 0.04; 
            pointer-events: none; 
            z-index: -1; 
            mix-blend-mode: overlay;
        }

        .top-nav { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 20px 40px; 
            background: rgba(10, 15, 28, 0.9);
            border-bottom: 1px solid var(--border-subtle); 
            backdrop-filter: blur(10px);
        }

        .brand { 
            font-family: 'Playfair Display', serif; 
            font-size: 1.5rem; 
            color: var(--accent-gold); 
            font-weight: bold; 
        }

        .agent-info { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
        }

        .btn-logout { 
            background: rgba(239, 68, 68, 0.1); 
            color: #ef4444; 
            border: 1px solid rgba(239, 68, 68, 0.3); 
            padding: 8px 15px; 
            border-radius: 6px; 
            text-decoration: none; 
            font-size: 0.85rem; 
            transition: 0.3s;
        }

        .btn-logout:hover { 
            background: #ef4444; 
            color: white; 
        }

        .main-container { 
            padding: 40px; 
            max-width: 1200px; 
            margin: 0 auto; 
        }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 20px; 
            margin-bottom: 40px; 
        }

        .stat-card { 
            background: var(--bg-card); 
            border: 1px solid var(--border-subtle); 
            padding: 30px; 
            border-radius: 12px; 
            text-align: center; 
        }

        .stat-card h2 { 
            color: var(--accent-gold); 
            font-size: 2.5rem; 
            margin-bottom: 5px; 
            font-family: 'Playfair Display', serif;
        }

        .stat-card span { 
            color: var(--text-muted); 
            text-transform: uppercase; 
            font-size: 0.8rem; 
            letter-spacing: 1px;
        }
        
        .panel { 
            background: var(--bg-card); 
            border: 1px solid var(--border-subtle); 
            border-radius: 12px; 
            padding: 30px; 
            margin-bottom: 30px;
            overflow-x: auto; 
        }

        .panel h3 { 
            color: var(--accent-gold); 
            font-family: 'Playfair Display'; 
            font-size: 1.5rem; 
            margin-bottom: 20px; 
        }

        table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        th { 
            text-align: left; 
            padding: 15px; 
            border-bottom: 2px solid var(--border-subtle); 
            color: var(--text-muted); 
            text-transform: uppercase; 
            font-size: 0.8rem; 
            letter-spacing: 1px;
        }

        td { 
            padding: 15px; 
            border-bottom: 1px solid var(--border-subtle); 
            vertical-align: middle; 
        }

        .badge { 
            padding: 5px 10px; 
            border-radius: 20px; 
            font-size: 0.75rem; 
            font-weight: bold; 
            letter-spacing: 0.5px; 
            text-transform: uppercase;
        }

        .badge-assigned { background: rgba(194, 168, 90, 0.1); color: var(--accent-gold); border: 1px solid var(--accent-gold); }
        .badge-transit { background: rgba(59, 130, 246, 0.1); color: var(--info); border: 1px solid var(--info); }
        .badge-delivered { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid var(--success); }
        
        .form-select { 
            background: rgba(0,0,0,0.5); 
            border: 1px solid var(--border-subtle); 
            color: white; 
            padding: 8px; 
            border-radius: 6px; 
            outline: none; 
            margin-right: 10px; 
        }

        .btn-update { 
            background: var(--accent-gold); 
            color: black; 
            border: none; 
            padding: 8px 15px; 
            border-radius: 6px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: 0.3s; 
        }

        .wallet-banner {
            background: linear-gradient(135deg, rgba(194, 168, 90, 0.1), transparent);
            border: 1px solid var(--accent-gold);
            border-radius: 12px;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .input-field {
            width: 100%;
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border-subtle);
            padding: 12px;
            color: var(--text-primary);
            border-radius: 6px;
            margin-bottom: 10px;
            outline: none;
        }

        .txn-list { max-height: 300px; overflow-y: auto; }
        .txn-list::-webkit-scrollbar { width: 5px; }
        .txn-list::-webkit-scrollbar-thumb { background: var(--border-subtle); border-radius: 10px; }
    </style>
</head>
<body>

    <div class="top-nav">
        <div class="brand">BookNest | Logistics</div>
        <div class="agent-info">
            <span style="color: var(--text-muted);">Agent: <span style="color: white; font-weight: bold;"><?= htmlspecialchars($agent_name) ?></span></span>
            <a href="logout.php" class="btn-logout">End Shift</a>
        </div>
    </div>

    <div class="main-container">
        
        <?= $msg ?>

        <?php if(isset($_GET['success'])): ?>
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid var(--success); color: var(--success); padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                Status Updated Successfully! Wallet balance refreshed.
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h2><?= count($deliveries) ?></h2>
                <span>Total Assigned</span>
            </div>
            <div class="stat-card">
                <h2 style="color: var(--info);"><?= $pending_count ?></h2>
                <span>Active Tasks</span>
            </div>
            <div class="stat-card">
                <h2 style="color: var(--success);"><?= $delivered_count ?></h2>
                <span>Successfully Completed</span>
            </div>
            <div class="stat-card" style="border-color: var(--accent-gold); background: rgba(194, 168, 90, 0.05);">
                <h2 style="color: var(--accent-gold);">₹<?= number_format($wallet_balance, 2) ?></h2>
                <span style="color: var(--accent-gold);">Wallet Balance</span>
            </div>
        </div>

        <div class="wallet-banner">
            <div>
                <span style="text-transform:uppercase; font-size:0.8rem; letter-spacing:1px; color:var(--text-muted);">Available for Withdrawal</span>
                <h1 style="font-family:'Playfair Display'; font-size:3rem; color:var(--accent-gold); line-height: 1;">₹<?= number_format($wallet_balance, 2) ?></h1>
            </div>
            <div style="max-width: 400px; width: 100%;">
                <form method="POST">
                    <label style="font-size:0.8rem; color:var(--accent-gold); display: block; margin-bottom: 5px;">Withdrawal Amount</label>
                    <input type="number" name="withdraw_amount" class="input-field" step="0.01" max="<?= $wallet_balance ?>" required placeholder="0.00" <?= ($wallet_balance <= 0) ? 'disabled' : '' ?>>
                    
                    <label style="font-size:0.8rem; color:var(--accent-gold); display: block; margin-bottom: 5px;">Bank / UPI Details</label>
                    <textarea name="bank_details" class="input-field" rows="2" placeholder="UPI ID or Bank Details" required <?= ($wallet_balance <= 0) ? 'disabled' : '' ?>></textarea>
                    
                    <button type="submit" name="request_payout" class="btn-update" style="width: 100%; padding: 12px; font-size: 1rem;" <?= ($wallet_balance <= 0) ? 'disabled' : '' ?>>
                        Submit Payout Request
                    </button>
                </form>
            </div>
        </div>

        <div class="panel">
            <h3>Your Route Manifest</h3>
            <?php if(empty($deliveries)): ?>
                <p style="color: var(--text-muted); text-align: center; padding: 40px;">No deliveries assigned to you right now. Take a break!</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Assign. ID</th>
                            <th>Order ID</th>
                            <th>Task & Route Info</th> 
                            <th>Status</th>
                            <th>Earnings</th> 
                            <th>Update Live Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($deliveries as $del): 
                            $is_pickup = (isset($del['task_type']) && $del['task_type'] == 'pickup');
                        ?>
                        <tr>
                            <td style="color: var(--text-muted);">#<?= $del['id'] ?></td>
                            <td style="font-weight: bold; font-family: monospace; font-size: 1.1rem;">ORD-<?= $del['order_id'] ?></td>
                            
                            <td>
                                <?php if($is_pickup): ?>
                                    <span style="color: var(--warning); font-weight: 600; font-size: 0.85rem;">🔄 Pickup Task</span>
                                <?php else: ?>
                                    <span style="color: #60a5fa; font-weight: 600; font-size: 0.85rem;">📦 Delivery Task</span>
                                <?php endif; ?>

                                <div style="margin-top: 10px; font-size: 0.8rem; background: rgba(255,255,255,0.05); padding: 8px; border-radius: 6px; border-left: 2px solid var(--accent-gold);">
                                    <div style="margin-bottom: 4px;">
                                        <span style="color: var(--text-muted);">Pick-up:</span> 
                                        <span style="color: white;"><?= htmlspecialchars($del['pickup_address']) ?></span>
                                    </div>
                                    <div>
                                        <span style="color: var(--text-muted);">Drop:</span> 
                                        <span style="color: white;"><?= htmlspecialchars($del['drop_address']) ?></span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <?php 
                                    if($del['status'] == 'assigned') echo '<span class="badge badge-assigned">Assigned</span>';
                                    elseif($del['status'] == 'delivered') echo '<span class="badge badge-delivered">Completed</span>';
                                    else echo '<span class="badge badge-transit">'.str_replace('_', ' ', $del['status']).'</span>';
                                ?>
                            </td>
                            <td>
                                <?php if($del['status'] == 'delivered'): ?>
                                    <span style="color: var(--success); font-weight: bold;">+ ₹<?= $per_task_rate ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.8rem;">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($del['status'] != 'delivered'): ?>
                                <form method="POST" style="display: flex; align-items: center;">
                                    <input type="hidden" name="assignment_id" value="<?= $del['id'] ?>">
                                    <input type="hidden" name="order_id" value="<?= $del['order_id'] ?>">
                                    <input type="hidden" name="task_type" value="<?= $is_pickup ? 'pickup' : 'delivery' ?>">
                                    
                                    <select name="status" class="form-select">
                                        <option value="assigned" <?= $del['status']=='assigned'?'selected':'' ?>><?= $is_pickup ? 'Assigned (For Pickup)' : 'Assigned (At Hub)' ?></option>
                                        <option value="out_for_delivery" <?= $del['status']=='out_for_delivery'?'selected':'' ?>><?= $is_pickup ? 'Out for Pickup' : 'Out for Delivery' ?></option>
                                        <option value="picked_up" <?= $del['status']=='picked_up'?'selected':'' ?>><?= $is_pickup ? 'Picked Up (From Customer)' : 'Picked Up' ?></option>
                                        <option value="delivered"><?= $is_pickup ? 'Returned to Hub ✅' : 'Delivered ✅' ?></option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn-update">Update</button>
                                </form>
                                <?php else: ?>
                                    <span style="color: var(--success); font-size: 0.85rem;">Completed on <br><?= date('d M, h:i A', strtotime($del['delivered_at'])) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3>Wallet Ledger</h3>
            <div class="txn-list">
                <table style="font-size: 0.9rem;">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($txn_query) > 0): while($t = mysqli_fetch_assoc($txn_query)): ?>
                            <tr>
                                <td><?= date('d M, Y', strtotime($t['created_at'])) ?></td>
                                <td style="color: <?= $t['type'] == 'Earnings' ? 'var(--success)' : 'var(--danger)' ?>; font-weight: bold;"><?= $t['type'] ?></td>
                                <td style="color: var(--text-muted);"><?= htmlspecialchars($t['description']) ?></td>
                                <td style="text-align: right; font-weight: bold;">₹<?= number_format($t['amount'], 2) ?></td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="4" style="text-align:center; padding: 20px; color: var(--text-muted);">No transactions found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>
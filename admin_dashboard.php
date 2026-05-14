<?php
session_start();
require_once "db.php";

// =========================================================
// ACTION: APPROVE / REJECT PAYOUTS (Works for both tables)
// =========================================================
if (isset($_POST['action_payout'])) {
    $req_id = (int)$_POST['request_id'];
    $action = $_POST['action_payout'];
    $source = $_POST['source_table']; 
    
    if ($source === 'withdrawals') {
        $req_query = mysqli_query($conn, "SELECT * FROM withdrawals WHERE id=$req_id AND status='Pending'");
        if ($req = mysqli_fetch_assoc($req_query)) {
            if ($action == 'approve') {
                mysqli_query($conn, "UPDATE withdrawals SET status='Approved' WHERE id=$req_id");
            } elseif ($action == 'reject') {
                $u_id = (int)$req['user_id'];
                $a_id = (int)$req['agent_id'];
                $amt = (float)$req['amount'];
                $type = $req['user_type'];
                mysqli_query($conn, "UPDATE withdrawals SET status='Rejected' WHERE id=$req_id");
                
                if ($type == 'seller') mysqli_query($conn, "UPDATE sellers SET wallet_balance = wallet_balance + $amt WHERE id=$u_id");
                elseif ($type == 'customer') mysqli_query($conn, "UPDATE customers SET wallet_balance = wallet_balance + $amt WHERE id=$u_id");
                elseif ($type == 'agent') mysqli_query($conn, "UPDATE delivery_agents SET wallet_balance = wallet_balance + $amt WHERE id=$a_id");
            }
        }
    } elseif ($source === 'withdrawal_requests') {
        $req_query = mysqli_query($conn, "SELECT * FROM withdrawal_requests WHERE id=$req_id AND status='Pending'");
        if ($req = mysqli_fetch_assoc($req_query)) {
            if ($action == 'approve') {
                mysqli_query($conn, "UPDATE withdrawal_requests SET status='Approved' WHERE id=$req_id");
            } elseif ($action == 'reject') {
                $u_id = (int)$req['seller_id'];
                $amt = (float)$req['amount'];
                mysqli_query($conn, "UPDATE withdrawal_requests SET status='Rejected' WHERE id=$req_id");
                mysqli_query($conn, "UPDATE sellers SET wallet_balance = wallet_balance + $amt WHERE id=$u_id");
            }
        }
    }
    header("Location: admin_dashboard.php?msg=updated");
    exit;
}

include "admin_layout.php";

// Stats query
$query = "
SELECT
(SELECT COUNT(*) FROM sellers) as sellers,
(SELECT COUNT(*) FROM customers) as buyers,
(SELECT COUNT(*) FROM books) as books,
(SELECT COUNT(*) FROM books WHERE status='approved') as approved,
(SELECT COUNT(*) FROM feedback) as feedback
";

$result = mysqli_query($conn, $query);
if($result) {
    $stats = mysqli_fetch_assoc($result);
} else {
    $stats = ['sellers'=>0, 'buyers'=>0, 'books'=>0, 'approved'=>0, 'feedback'=>0];
}

$admin_earnings_query = mysqli_query($conn, "
    SELECT SUM(oi.price * 0.10) as total_profit 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE o.status='delivered'
");
$admin_profit = mysqli_fetch_assoc($admin_earnings_query)['total_profit'] ?? 0;

// =========================================================
// 🚀 SAFEST FETCH: NO SQL JOIN CRASHES - 100% WORKING
// =========================================================
$all_payouts = [];

// 1. Fetch from old 'withdrawals' table securely
$chk1 = mysqli_query($conn, "SHOW TABLES LIKE 'withdrawals'");
if($chk1 && mysqli_num_rows($chk1) > 0){
    $q1 = mysqli_query($conn, "SELECT * FROM withdrawals ORDER BY id DESC");
    if($q1) {
        while($r = mysqli_fetch_assoc($q1)) {
            $r['real_id'] = $r['id'];
            $r['source_table'] = 'withdrawals';
            $r['unix_time'] = strtotime($r['request_date'] ?? 'now');
            
            $r['req_name'] = 'Unknown';
            $r['req_email'] = '';
            
            $type = $r['user_type'] ?? '';
            $uid = ($type == 'agent') ? (int)($r['agent_id'] ?? 0) : (int)($r['user_id'] ?? 0);
            
            if ($type == 'seller') {
                $u_q = mysqli_query($conn, "SELECT name, email FROM sellers WHERE id=$uid");
                if($u_q && $u_row = mysqli_fetch_assoc($u_q)) { $r['req_name'] = $u_row['name']; $r['req_email'] = $u_row['email'] ?? ''; }
            } elseif ($type == 'customer') {
                $u_q = mysqli_query($conn, "SELECT name, email FROM customers WHERE id=$uid");
                if($u_q && $u_row = mysqli_fetch_assoc($u_q)) { $r['req_name'] = $u_row['name']; $r['req_email'] = $u_row['email'] ?? ''; }
            } elseif ($type == 'agent') {
                $u_q = mysqli_query($conn, "SELECT name FROM delivery_agents WHERE id=$uid");
                if($u_q && $u_row = mysqli_fetch_assoc($u_q)) { $r['req_name'] = $u_row['name']; }
            }
            
            $all_payouts[] = $r;
        }
    }
}

// 2. Fetch from new 'withdrawal_requests' table securely
$chk2 = mysqli_query($conn, "SHOW TABLES LIKE 'withdrawal_requests'");
if($chk2 && mysqli_num_rows($chk2) > 0){
    $q2 = mysqli_query($conn, "SELECT * FROM withdrawal_requests ORDER BY id DESC");
    if($q2) {
        while($w = mysqli_fetch_assoc($q2)) {
            $w['real_id'] = $w['id'];
            $w['source_table'] = 'withdrawal_requests';
            $w['user_type'] = 'seller';
            $w['unix_time'] = strtotime($w['created_at'] ?? 'now');
            
            $w['bank_details'] = 'Bank: ' . ($w['bank_name'] ?? '') . '<br>A/C: ' . ($w['account_no'] ?? '') . '<br>IFSC: ' . ($w['ifsc'] ?? '') . '<br>Name: ' . ($w['account_holder'] ?? '');
            
            $w['req_name'] = 'Unknown';
            $w['req_email'] = '';
            $sid = (int)($w['seller_id'] ?? 0);
            $sq = mysqli_query($conn, "SELECT name, email FROM sellers WHERE id=$sid");
            if($sq && $sr = mysqli_fetch_assoc($sq)) { $w['req_name'] = $sr['name']; $w['req_email'] = $sr['email'] ?? ''; }
            
            $all_payouts[] = $w;
        }
    }
}

// Sort all payouts so latest ones appear on top
usort($all_payouts, function($a, $b) {
    return $b['unix_time'] <=> $a['unix_time'];
});
?>

<style>
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; margin-bottom: 60px; }
    .stat-card { 
        background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); 
        padding: 40px 30px; border-radius: 4px; text-align: center; transition: 0.4s;
    }
    .stat-card:hover { transform: translateY(-10px); border-color: var(--accent-gold); box-shadow: 0 10px 20px rgba(0,0,0,0.3); }
    .stat-card h2 { font-family: 'Playfair Display', serif; font-size: 3.5rem; color: var(--accent-gold); margin-bottom: 10px; }
    .stat-card p { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; color: var(--text-muted); }
    
    .chart-container { 
        background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); 
        padding: 40px; border-radius: 4px; margin-top: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    
    .table-container { background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 30px; border-radius: 4px; margin-top: 40px; overflow-x: auto;}
    .table-container h2 { font-family: 'Playfair Display', serif; color: var(--accent-gold); margin-bottom: 20px; font-size: 2rem;}
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; padding: 15px; border-bottom: 2px solid var(--border-subtle); color: var(--text-muted); text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px;}
    td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; color: var(--text-primary); font-size: 0.95rem; }
    .btn-action { padding: 6px 12px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 1px; transition: 0.3s;}
    .btn-approve { background: rgba(16, 185, 129, 0.2); color: #10B981; border: 1px solid #10B981; }
    .btn-approve:hover { background: #10B981; color: #fff; }
    .btn-reject { background: rgba(239, 68, 68, 0.2); color: #EF4444; border: 1px solid #EF4444; }
    .btn-reject:hover { background: #EF4444; color: #fff; }
    .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; display: inline-block; }
</style>

<div class="main-header">
    <h1>Enterprise Control Center</h1>
</div>

<div class="stats-grid">
    <div class="stat-card" style="border-color: var(--accent-gold); background: rgba(194, 168, 90, 0.05);">
        <h2 style="color: var(--accent-gold);">₹<?=number_format($admin_profit, 2)?></h2>
        <p style="color: var(--accent-gold);">Platform Revenue</p>
    </div>
    <div class="stat-card"><h2><?=$stats['sellers']?></h2><p>Curators</p></div>
    <div class="stat-card"><h2><?=$stats['buyers']?></h2><p>Readers</p></div>
    <div class="stat-card"><h2><?=$stats['books']?></h2><p>Total Volumes</p></div>
    <div class="stat-card"><h2><?=$stats['approved']?></h2><p>Published</p></div>
</div>

<div class="chart-container">
    <canvas id="luxuryChart"></canvas>
</div>

<div class="table-container">
    <h2>Vault Withdrawal Requests</h2>
    <table>
        <thead>
            <tr>
                <th>Req. ID</th>
                <th>Requester Details</th>
                <th>Role</th>
                <th>Bank/UPI Info</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($all_payouts)): foreach($all_payouts as $p): ?>
            <tr>
                <td style="color: var(--text-muted);">#<?= $p['real_id'] ?></td>
                <td>
                    <b><?= htmlspecialchars($p['req_name'] ?? 'Unknown') ?></b><br>
                    <span style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($p['req_email'] ?? '') ?></span>
                </td>
                <td><span style="text-transform: uppercase; font-size: 0.8rem; color: #3b82f6; font-weight: bold;"><?= htmlspecialchars($p['user_type']) ?></span></td>
                
                <td style="font-size: 0.85rem; max-width: 250px; line-height: 1.4; color: var(--accent-gold);">
                    <?= $p['bank_details'] ?>
                </td>

                <td style="font-family: 'Playfair Display'; font-size: 1.2rem; font-weight: bold;">₹<?= number_format($p['amount'], 2) ?></td>
                <td>
                    <?php 
                        if($p['status'] == 'Pending') echo '<span class="status-badge" style="color:#f59e0b; background:rgba(245, 158, 11, 0.1); border:1px solid #f59e0b;">Pending</span>';
                        elseif($p['status'] == 'Approved') echo '<span class="status-badge" style="color:#10b981; background:rgba(16, 185, 129, 0.1); border:1px solid #10b981;">Approved</span>';
                        else echo '<span class="status-badge" style="color:#ef4444; background:rgba(239, 68, 68, 0.1); border:1px solid #ef4444;">Rejected</span>';
                    ?>
                </td>
                <td>
                    <?php if($p['status'] == 'Pending'): ?>
                    <form method="POST" style="display:flex; gap: 10px;">
                        <input type="hidden" name="request_id" value="<?= $p['real_id'] ?>">
                        <input type="hidden" name="source_table" value="<?= $p['source_table'] ?>">
                        <button type="submit" name="action_payout" value="approve" class="btn-action btn-approve" onclick="return confirm('Mark as Paid? Ensure money is transferred via bank first.')">Approve</button>
                        <button type="submit" name="action_payout" value="reject" class="btn-action btn-reject" onclick="return confirm('Reject request? The amount will return to their wallet.')">Reject</button>
                    </form>
                    <?php else: ?>
                        <span style="color: var(--text-muted); font-size: 0.85rem;">Processed</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 30px;">No payout requests found yet.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('luxuryChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Curators', 'Readers', 'Volumes', 'Published', 'Reflections'],
        datasets: [{
            label: 'Platform Growth',
            data: [<?=$stats['sellers']?>, <?=$stats['buyers']?>, <?=$stats['books']?>, <?=$stats['approved']?>, <?=$stats['feedback']?>],
            borderColor: '#C2A85A',
            backgroundColor: 'rgba(194, 168, 90, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#C2A85A'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: 'rgba(244,239,230,0.5)' }, beginAtZero: true },
            x: { grid: { display: false }, ticks: { color: 'rgba(244,239,230,0.5)' } }
        }
    }
});
</script>

</div> </body>
</html>
<?php
session_start();
require_once "db.php";
include "admin_layout.php";

// 🚀 FIX: LEFT JOIN customers table (Taaki customer delete hone par bhi order na chhup jaye)
$orders = mysqli_query($conn,"
    SELECT o.*, c.name as customer_name 
    FROM orders o 
    LEFT JOIN customers c ON o.user_id = c.id 
    ORDER BY o.id DESC
");
?>

<div class="main-header">
    <h1>Transaction Ledger</h1>
</div>

<div class="glass-card" style="padding: 0; overflow: hidden; background: rgba(15, 23, 42, 0.4);">
    <table style="width: 100%; border-collapse: collapse; color: var(--text-primary);">
        <thead>
            <tr style="background: rgba(194, 168, 90, 0.05); border-bottom: 1px solid var(--border-subtle);">
                <th style="padding: 20px; text-align: left; font-family: 'Playfair Display'; color: var(--accent-gold);">ID</th>
                <th style="padding: 20px; text-align: left; font-family: 'Playfair Display'; color: var(--accent-gold);">Reader</th>
                <th style="padding: 20px; text-align: left; font-family: 'Playfair Display'; color: var(--accent-gold);">Exchange</th>
                <th style="padding: 20px; text-align: left; font-family: 'Playfair Display'; color: var(--accent-gold);">Status</th>
                <th style="padding: 20px; text-align: right; font-family: 'Playfair Display'; color: var(--accent-gold);">Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while($o=mysqli_fetch_assoc($orders)): ?>
            <tr style="border-bottom: 1px solid rgba(255,255,255,0.03); transition: 0.3s;" onmouseover="this.style.background='rgba(194,168,90,0.02)'" onmouseout="this.style.background='transparent'">
                <td style="padding: 20px; font-weight: 600;">#<?= str_pad($o['id'], 4, '0', STR_PAD_LEFT) ?></td>
                <td style="padding: 20px;"><?= htmlspecialchars($o['customer_name'] ?? 'Deleted Reader') ?></td>
                <td style="padding: 20px; color: var(--accent-gold);">₹<?= number_format($o['total_amount'], 2) ?></td>
                <td style="padding: 20px;">
                    <span class="badge" style="background: <?= $o['status']=='Confirmed'?'#22c55e':'#38bdf8' ?>; color: #020617; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                        <?= $o['status'] ?>
                    </span>
                </td>
                <td style="padding: 20px; text-align: right; color: var(--text-muted); font-size: 0.85rem;">
                    <?= date('d M Y', strtotime($o['created_at'])) ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</div> </body> </html>
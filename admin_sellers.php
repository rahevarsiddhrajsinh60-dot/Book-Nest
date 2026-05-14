<?php
session_start();
require_once "db.php";

// 🚀 FIX: Action Logic MUST be before include "admin_layout.php" to prevent 'Headers already sent' error
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);
    
    if ($action == 'approve' || $action == 'reactivate') {
        mysqli_query($conn, "UPDATE sellers SET status='approved' WHERE id=$id");
    } elseif ($action == 'suspend') {
        mysqli_query($conn, "UPDATE sellers SET status='rejected' WHERE id=$id");
    } elseif ($action == 'delete') {
        mysqli_query($conn, "DELETE FROM sellers WHERE id=$id");
    }
    header("Location: admin_sellers.php");
    exit();
}

include "admin_layout.php"; 

/* 🚀 FETCH DATA (Ab SELECT * use kiya hai taaki details ke liye saara data mil sake) */
$sellers = mysqli_query($conn,"
    SELECT *, 'seller' as role 
    FROM sellers 
    ORDER BY id DESC
");
?>

<div class="main-header">
    <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; background: linear-gradient(to right, #C2A85A, #F4EFE6); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Curator Registry</h1>
</div>

<style>
    .registry-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
        gap: 30px; 
    }

    .reader-card {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--border-subtle);
        padding: 35px;
        border-radius: 4px;
        backdrop-filter: blur(15px);
        transition: 0.5s var(--ease-calm);
        position: relative;
    }

    .reader-card:hover {
        transform: translateY(-10px);
        border-color: var(--accent-gold);
        box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    }

    .avatar-init {
        width: 60px; height: 60px;
        background: rgba(194, 168, 90, 0.1);
        border: 1px solid var(--accent-gold);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-family: 'Playfair Display'; font-size: 1.8rem; color: var(--accent-gold);
        margin-bottom: 25px;
    }

    .reader-name { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin-bottom: 5px; }
    .reader-email { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 25px; display: block; }

    .badge-row { display: flex; gap: 10px; margin-bottom: 30px; }
    .status-badge { 
        padding: 4px 12px; font-size: 0.65rem; text-transform: uppercase; 
        letter-spacing: 1px; border-radius: 2px; font-weight: 700; border: 1px solid currentColor;
    }

    .btn-action-row { display: flex; gap: 10px; border-top: 1px solid var(--border-subtle); padding-top: 25px; }

    /* Naya style sirf details box ke liye add kiya hai */
    .extra-details { 
        display: none; background: rgba(0,0,0,0.4); padding: 15px; 
        border-radius: 5px; margin-bottom: 20px; font-size: 0.85rem; border: 1px dashed var(--border-subtle);
    }
    .extra-details p { margin-bottom: 8px; color: #cbd5e1; }
    .doc-preview { max-width: 100%; border-radius: 4px; margin-top: 10px; border: 1px solid var(--accent-gold); }
</style>

<div class="registry-grid">
    <?php while($s = mysqli_fetch_assoc($sellers)): ?>
    <div class="reader-card">
        <div class="avatar-init"><?= strtoupper(substr($s['name'], 0, 1)) ?></div>
        
        <h3 class="reader-name"><?= htmlspecialchars($s['name']) ?></h3>
        <span class="reader-email"><?= htmlspecialchars($s['email']) ?></span>

        <div class="badge-row">
            <span class="status-badge" style="color: #818cf8;">
                <?= $s['role'] ?>
            </span>
            <span class="status-badge" style="color: <?= $s['status'] == 'approved' ? '#4ade80' : ($s['status'] == 'pending' ? '#facc15' : '#ef4444') ?>;">
                <?= $s['status'] ?>
            </span>
        </div>

        <div class="extra-details" id="details-<?= $s['id'] ?>">
            <p><strong>Phone:</strong> <?= !empty($s['phone']) ? htmlspecialchars($s['phone']) : 'Not Provided' ?></p>
            <p><strong>PAN:</strong> <?= !empty($s['pan']) ? htmlspecialchars($s['pan']) : 'N/A' ?></p>
            <p><strong>Wallet:</strong> ₹<?= number_format($s['wallet_balance'], 2) ?></p>
            <p><strong>Joined:</strong> <?= date('d M Y', strtotime($s['created_at'])) ?></p>
            <?php if(!empty($s['id_proof'])): ?>
                <p><strong>ID Proof:</strong></p>
                <img src="uploads/<?= htmlspecialchars($s['id_proof']) ?>" class="doc-preview" alt="Document">
            <?php else: ?>
                <p style="color: #ef4444; margin-top: 5px;">No Document Uploaded</p>
            <?php endif; ?>
        </div>

        <div class="btn-action-row">
            <a href="javascript:void(0)" onclick="toggleDetails(<?= $s['id'] ?>)" class="btn-luxury" style="background: rgba(194, 168, 90, 0.1); color: var(--accent-gold); border: 1px solid var(--accent-gold); flex: 1; text-align:center; padding: 10px; text-decoration: none;">Details</a>

            <?php if($s['status'] == 'pending'): ?>
                <a href="?action=approve&id=<?= $s['id'] ?>" class="btn-luxury" style="background: rgba(74, 222, 128, 0.1); color: #4ade80; border: 1px solid #4ade80; flex: 1; text-align:center; padding: 10px; text-decoration: none;">Approve</a>
            <?php elseif($s['status'] == 'rejected'): ?>
                <a href="?action=reactivate&id=<?= $s['id'] ?>" class="btn-luxury" style="background: rgba(74, 222, 128, 0.1); color: #4ade80; border: 1px solid #4ade80; flex: 1; text-align:center; padding: 10px; text-decoration: none;">Reactivate</a>
            <?php else: ?>
                <a href="?action=suspend&id=<?= $s['id'] ?>" class="btn-luxury" style="flex: 1; text-align:center; padding: 10px; color:#facc15; border: 1px solid #facc15; text-decoration: none;" onclick="return confirm('Suspend this seller?');">Suspend</a>
            <?php endif; ?>
            
            <a href="?action=delete&id=<?= $s['id'] ?>" class="btn-luxury btn-delete" style="flex: 1; text-align:center; padding: 10px; color:#ef4444; border: 1px solid #ef4444; text-decoration: none;" onclick="return confirm('Permanently remove this seller?');">Remove</a>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<script>
function toggleDetails(id) {
    var detailsBox = document.getElementById("details-" + id);
    if (detailsBox.style.display === "block") {
        detailsBox.style.display = "none";
    } else {
        detailsBox.style.display = "block";
    }
}
</script>
</div> </body> </html>
<?php
require_once "db.php";
include "admin_layout.php";

// 🚀 FIX: Multiple Joins for feedback
$data = mysqli_query($conn,"
    SELECT f.*, COALESCE(c.name, s.name) as reader_name 
    FROM feedback f 
    LEFT JOIN customers c ON f.user_id = c.id AND f.user_type = 'customer'
    LEFT JOIN sellers s ON f.user_id = s.id AND f.user_type = 'seller'
    ORDER BY f.id DESC
");
?>

<div class="main-header">
    <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; background: linear-gradient(to right, #C2A85A, #F4EFE6); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Voice of the Nest</h1>
</div>

<style>
    .reflection-wall { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 30px; }
    .reflection-envelope { 
        background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); 
        padding: 40px; border-radius: 4px; position: relative; 
        transition: 0.5s var(--ease-calm);
    }
    .reflection-envelope:hover { background: rgba(194, 168, 90, 0.03); border-color: var(--accent-gold); }
    
    .quote-icon { 
        position: absolute; top: 30px; right: 40px; font-family: 'Playfair Display', serif; 
        font-size: 5rem; color: rgba(194, 168, 90, 0.1); line-height: 1; pointer-events: none;
    }
    
    .subject-text { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-style: italic; color: var(--accent-gold); margin-bottom: 20px; display: block; }
    .message-body { font-family: 'Lora', serif; font-size: 1.15rem; line-height: 1.8; color: var(--text-primary); margin-bottom: 30px; }
    
    .reader-meta { display: flex; align-items: center; gap: 15px; border-top: 1px solid var(--border-subtle); padding-top: 25px; }
    .avatar-circle { width: 45px; height: 45px; background: var(--bg-base); border: 1px solid var(--accent-gold); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-family: 'Playfair Display'; color: var(--accent-gold); }
</style>

<div class="reflection-wall">
    <?php while($f=mysqli_fetch_assoc($data)): ?>
    <div class="reflection-envelope">
        <div class="quote-icon">“</div>
        <span class="subject-text"><?= htmlspecialchars($f['subject'] ?? 'Reader Reflection') ?></span>
        
        <p class="message-body">
            "<?= htmlspecialchars($f['message']) ?>"
        </p>

        <div class="reader-meta">
            <div class="avatar-circle"><?= strtoupper(substr($f['reader_name'] ?? 'R', 0, 1)) ?></div>
            <div>
                <div style="font-size: 0.9rem; font-weight: 600;"><?= htmlspecialchars($f['reader_name'] ?? 'Anonymous Voyager') ?></div>
                <div style="font-size: 0.7rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 1px;">
                    <?= $f['user_type'] ?> • <?= date('M Y', strtotime($f['created_at'])) ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

</div> </body> </html>
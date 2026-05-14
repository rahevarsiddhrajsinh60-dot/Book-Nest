<?php
// 1. Sabse pehle Database load kar
require_once "db.php";

// ==== 2. MAIN FIX: REDIRECT LOGIC HTML/LAYOUT SE PEHLE HONA CHAHIYE ====
if(isset($_GET['approve'])){
    $id = (int)$_GET['approve'];
    mysqli_query($conn,"UPDATE books SET status='approved' WHERE id=$id");
    header("Location: admin_book.php"); 
    exit; // Exit zaroori hai taaki aage ka code run na ho
}

if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM books WHERE id=$id");
    header("Location: admin_book.php"); 
    exit;
}

// 3. Logic khatam hone ke baad Layout (HTML) include kar
include "admin_layout.php";

// 4. Data fetch kar
$books = mysqli_query($conn,"SELECT * FROM books ORDER BY id DESC");
?>

<div class="main-header">
    <h1 style="font-family: 'Playfair Display', serif; font-size: 3rem; background: linear-gradient(to right, #C2A85A, #F4EFE6); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Curated Archives</h1>
</div>

<style>
    .archive-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 40px; }
    .book-showcase { 
        background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); 
        border-radius: 4px; padding: 25px; backdrop-filter: blur(10px); 
        transition: 0.5s var(--ease-calm); position: relative; overflow: hidden;
    }
    .book-showcase::before {
        content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 5px;
        background: linear-gradient(to right, transparent, var(--accent-gold), transparent);
        opacity: 0; transition: 0.5s;
    }
    .book-showcase:hover { transform: translateY(-15px); border-color: var(--accent-gold); box-shadow: 0 30px 60px rgba(0,0,0,0.6); }
    .book-showcase:hover::before { opacity: 1; }
    
    .archive-cover { 
        width: 100%; height: 260px; object-fit: cover; border-radius: 2px; 
        margin-bottom: 25px; box-shadow: 0 15px 30px rgba(0,0,0,0.5);
        transition: 0.5s;
    }
    .book-showcase:hover .archive-cover { transform: scale(1.03); }

    .book-title-lux { font-family: 'Playfair Display', serif; font-size: 1.6rem; color: var(--text-primary); margin-bottom: 8px; }
    .book-author-lux { font-family: 'Inter', sans-serif; text-transform: uppercase; letter-spacing: 2px; font-size: 0.75rem; color: var(--accent-gold); margin-bottom: 20px; display: block;}
    
    .stats-row { display: flex; justify-content: space-between; align-items: center; padding-top: 20px; border-top: 1px dashed var(--border-subtle); margin-top: 10px; }
    .price-tag { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-style: italic; color: var(--text-primary); }
    
    .status-pill { padding: 4px 12px; font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1px; border-radius: 2px; font-weight: 600; }
    
    /* Naye Buttons ka Style */
    .btn-approve-new { background: #C2A85A; color: #000; padding: 6px 14px; text-decoration: none; font-weight: bold; border-radius: 3px; font-size: 0.85rem; transition: 0.3s; cursor: pointer; }
    .btn-approve-new:hover { background: #d4b86a; transform: scale(1.05); }
    .btn-delete-new { background: rgba(255, 0, 0, 0.1); color: #ff4d4d; padding: 6px 14px; text-decoration: none; font-weight: bold; border-radius: 3px; border: 1px solid #ff4d4d; font-size: 0.85rem; transition: 0.3s; cursor: pointer; }
    .btn-delete-new:hover { background: #ff4d4d; color: #fff; }
</style>

<div class="archive-grid">
    <?php while($b=mysqli_fetch_assoc($books)): ?>
    
    <?php 
        // Database se status check karne ka foolproof tareeka 
        $current_status = strtolower(trim($b['status'])); 
        $is_approved = ($current_status === 'approved');
    ?>

    <div class="book-showcase">
        <img src="uploads/<?= htmlspecialchars($b['image']) ?>" class="archive-cover" alt="Cover">
        
        <span class="status-pill" style="background: <?= $is_approved ? 'rgba(34,197,94,0.1)' : 'rgba(250,204,21,0.1)' ?>; color: <?= $is_approved ? '#4ade80' : '#facc15' ?>; border: 1px solid currentColor; margin-bottom: 15px; display: inline-block;">
            <?= htmlspecialchars(strtoupper($b['status'])) ?>
        </span>

        <h3 class="book-title-lux"><?= htmlspecialchars($b['title']) ?></h3>
        <span class="book-author-lux">By <?= htmlspecialchars($b['author']) ?></span>
        
        <div class="stats-row">
            <div class="price-tag">₹<?= number_format($b['price'], 2) ?></div>
            <div style="display: flex; gap: 12px;">
                
                <?php if(!$is_approved): ?>
                    <a class="btn-approve-new" href="?approve=<?= $b['id'] ?>">Approve</a>
                <?php endif; ?>
                
                <a class="btn-delete-new" href="?delete=<?= $b['id'] ?>" onclick="return confirm('Pakka delete karni hai ye book?')">Delete</a>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

</div> 
</body> 
</html>
<?php
session_start();
require_once "db.php";

// ✅ Seller authentication
if(!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'seller'){
    header("Location: login.php");
    exit;
}

$seller_id = (int)$_SESSION['user_id'];

// Seller verify karna
$result = mysqli_query($conn,"SELECT id FROM sellers WHERE id=$seller_id");
if(mysqli_num_rows($result) == 0) die("❌ Access denied. Only sellers can edit books.");

// ✅ Get book details
if(!isset($_GET['id'])) die("Invalid book ID");
$book_id = (int)$_GET['id'];
$book_query = mysqli_query($conn,"SELECT * FROM books WHERE id=$book_id AND seller_id=$seller_id");
$book = mysqli_fetch_assoc($book_query);
if(!$book) die("❌ Book not found or you are not the owner");

// ✅ Handle update (Zero Reduction + Added Missing Fields)
$msg = "";
if(isset($_POST['update'])){
    $title = $_POST['title'];
    $author = $_POST['author'];
    $description = $_POST['description']; // ADDED: Matching with add_book
    $type = $_POST['type']; // ADDED: Matching with add_book
    $isbn = $_POST['isbn'];
    $category = $_POST['category'];
    $language = $_POST['language'];
    $price = $_POST['price']; 
    $rent_price = $_POST['rent_price'];
    $deposit = $_POST['deposit'];
    $stock = $_POST['stock'];
    $condition = $_POST['condition']; 

    // Image upload (old image kept if not updated)
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $image = time().'_'.basename($_FILES['image']['name']);
        if(!is_dir("uploads")) mkdir("uploads");
        move_uploaded_file($_FILES['image']['tmp_name'], "uploads/".$image);
    } else {
        $image = $book['image'];
    }

    // eBook file upload 
    if(isset($_FILES['ebook_file']) && $_FILES['ebook_file']['name'] != ''){
        $pdf_file = time().'_'.basename($_FILES['ebook_file']['name']);
        if(!is_dir("uploads")) mkdir("uploads");
        move_uploaded_file($_FILES['ebook_file']['tmp_name'], "uploads/".$pdf_file);
    } else {
        $pdf_file = $book['pdf_file'];
    }

    // Preview PDF upload (Kept from old code, no reduction)
    if(isset($_FILES['preview_file']) && $_FILES['preview_file']['name'] != ''){
        $preview_file = time().'_'.basename($_FILES['preview_file']['name']);
        if(!is_dir("uploads")) mkdir("uploads");
        move_uploaded_file($_FILES['preview_file']['tmp_name'], "uploads/".$preview_file);
    } else {
        $preview_file = $book['preview_file'] ?? '';
    }

    // ✅ Update database (Updated query to include description and type)
    $stmt = mysqli_prepare($conn,"UPDATE books SET
        title=?, author=?, description=?, type=?, isbn=?, category=?, language=?, price=?, rent_price=?, deposit=?, stock=?, `book_condition`=?, image=?, pdf_file=?, preview_file=?
        WHERE id=? AND seller_id=?");
    
    // sssssssdddissssii = 7 string, 3 double, 1 int, 4 string, 2 int (Total 17 variables matched perfectly)
    mysqli_stmt_bind_param($stmt,"sssssssdddissssii", $title, $author, $description, $type, $isbn, $category, $language, $price, $rent_price, $deposit, $stock, $condition, $image, $pdf_file, $preview_file, $book_id, $seller_id);
    mysqli_stmt_execute($stmt);

    $msg = "✅ Manuscript updated successfully!";
    $book_query = mysqli_query($conn,"SELECT * FROM books WHERE id=$book_id AND seller_id=$seller_id");
    $book = mysqli_fetch_assoc($book_query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Manuscript | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --background-dark: #0a0e17;
            --panel-bg: rgba(20, 27, 45, 0.6);
            --accent-gold: #D4AF37;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-light: rgba(255, 255, 255, 0.1);
            --border-gold: rgba(212, 175, 55, 0.3);
            --success: #10b981;
        }
        body {
            margin: 0; padding: 40px 20px;
            font-family: 'Inter', sans-serif;
            background: var(--background-dark);
            color: var(--text-main);
            background-image: radial-gradient(circle at 50% 0%, rgba(212,175,55,0.05) 0%, transparent 50%);
        }
        .glass-panel {
            max-width: 850px; margin: 0 auto;
            background: var(--panel-bg);
            border: 1px solid var(--border-light);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            backdrop-filter: blur(12px);
        }
        .back-link {
            display: inline-block; margin-bottom: 20px; color: var(--accent-gold);
            text-decoration: none; font-weight: 500; font-size: 0.95rem;
            transition: 0.3s;
        }
        .back-link:hover { color: #facc15; text-decoration: underline; }
        
        h2 {
            font-family: 'Playfair Display', serif;
            color: var(--accent-gold);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2rem;
            border-bottom: 1px solid var(--border-gold);
            padding-bottom: 15px;
        }
        .form-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 20px;
        }
        .input-group {
            display: flex; flex-direction: column; margin-bottom: 20px;
        }
        .input-group label {
            color: var(--text-muted); font-size: 0.9rem; margin-bottom: 8px; font-weight: 500;
        }
        .input-group input, .input-group select, .input-group textarea {
            background: rgba(0,0,0,0.4);
            border: 1px solid var(--border-light);
            color: white; padding: 12px; border-radius: 8px;
            font-family: 'Inter', sans-serif; outline: none; transition: 0.3s;
        }
        .input-group input:focus, .input-group select:focus, .input-group textarea:focus {
            border-color: var(--accent-gold); box-shadow: 0 0 8px rgba(212,175,55,0.2);
        }
        .btn-submit {
            background: var(--accent-gold); color: #111;
            padding: 15px; border: none; border-radius: 8px;
            font-size: 1.05rem; font-weight: 700; width: 100%; cursor: pointer;
            margin-top: 10px; transition: 0.3s; text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-submit:hover { background: #eab308; transform: translateY(-2px); }
        .msg {
            background: rgba(16,185,129,0.1); border: 1px solid var(--success);
            color: var(--success); padding: 15px; border-radius: 8px; margin-bottom: 25px;
            text-align: center; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .preview { margin-top: 10px; font-size: 0.85rem; color: var(--accent-gold); }
        img.cover-preview { width: 80px; border-radius: 6px; margin-top: 5px; border: 1px solid var(--border-light); }
        .section-title {
            grid-column: 1 / -1; color: var(--text-main); font-family: 'Playfair Display', serif;
            font-size: 1.3rem; margin-top: 15px; margin-bottom: 10px; border-bottom: 1px dashed var(--border-light); padding-bottom: 8px;
        }
    </style>
</head>
<body>

<div class="glass-panel">
    <a href="seller_dashboard.php?tab=inventory" class="back-link">← Return to Inventory</a>
    <h2>Refine Manuscript</h2>

    <?php if($msg): ?>
        <div class='msg'>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        
        <div class="form-grid">
            <div class="input-group">
                <label>Book Title</label>
                <input type="text" name="title" value="<?= htmlspecialchars($book['title']); ?>" required>
            </div>
            <div class="input-group">
                <label>Author Name</label>
                <input type="text" name="author" value="<?= htmlspecialchars($book['author']); ?>" required>
            </div>
        </div>

        <div class="input-group">
            <label>Synopsis / Description</label>
            <textarea name="description" rows="4" required><?= htmlspecialchars($book['description'] ?? ''); ?></textarea>
        </div>

        <div class="form-grid">
            <div class="input-group">
                <label>Format Type</label>
                <select name="type" id="bookType" onchange="toggleFields()">
                    <option value="physical" <?= (isset($book['type']) && $book['type'] == 'physical') ? 'selected' : '' ?>>Physical Copy (Sale)</option>
                    <option value="rent" <?= (isset($book['type']) && $book['type'] == 'rent') ? 'selected' : '' ?>>Physical Copy (Rent)</option>
                    <option value="ebook" <?= (isset($book['type']) && $book['type'] == 'ebook') ? 'selected' : '' ?>>Digital Edition (E-Book)</option>
                </select>
            </div>
            <div id="priceGroup" class="input-group">
                <label>Selling Price (Rs.)</label>
                <input type="number" name="price" step="0.01" value="<?= $book['price']; ?>">
            </div>
        </div>

        <div id="rentGroup" class="form-grid" style="display:none; background: rgba(212,175,55,0.05); padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px dashed var(--border-gold);">
            <div class="input-group" style="margin-bottom:0;">
                <label style="color:var(--accent-gold);">Rent Price (Rs.)</label>
                <input type="number" name="rent_price" step="0.01" value="<?= $book['rent_price']; ?>">
            </div>
            <div class="input-group" style="margin-bottom:0;">
                <label style="color:var(--accent-gold);">Security Deposit (Rs.)</label>
                <input type="number" name="deposit" step="0.01" value="<?= $book['deposit']; ?>">
            </div>
        </div>

        <div class="form-grid">
            <div id="stockGroup" class="input-group">
                <label>Stock Quantity</label>
                <input type="number" name="stock" value="<?= $book['stock']; ?>">
            </div>
            <div class="input-group">
                <label>Condition</label>
                <select name="condition" required>
                    <option value="New" <?= $book['book_condition']=="New"?"selected":""; ?>>New</option>
                    <option value="Used" <?= $book['book_condition']=="Used"?"selected":""; ?>>Used</option>
                </select>
            </div>
        </div>

        <div class="section-title">Library & Metadata (Optional)</div>
        <div class="form-grid">
            <div class="input-group">
                <label>ISBN</label>
                <input type="text" name="isbn" value="<?= htmlspecialchars($book['isbn'] ?? ''); ?>">
            </div>
            <div class="input-group">
                <label>Category</label>
                <input type="text" name="category" value="<?= htmlspecialchars($book['category'] ?? ''); ?>">
            </div>
            <div class="input-group">
                <label>Language</label>
                <input type="text" name="language" value="<?= htmlspecialchars($book['language'] ?? ''); ?>">
            </div>
        </div>

        <div class="section-title">Media & Files</div>
        <div class="form-grid">
            <div class="input-group">
                <label>Primary Cover Art (Leave blank to keep current)</label>
                <input type="file" name="image" style="padding:10px;">
                <?php if($book['image']): ?>
                    <div class="preview">Current: <br><img src="uploads/<?= $book['image']; ?>" class="cover-preview"></div>
                <?php endif; ?>
            </div>
            
            <div id="pdfGroup" class="input-group" style="background: rgba(16,185,129,0.05); padding: 15px; border-radius: 8px; border: 1px dashed var(--success);">
                <label style="color: var(--success);">Upload E-Book File (PDF)</label>
                <input type="file" name="ebook_file" accept="application/pdf" style="padding:10px;">
                <?php if($book['pdf_file']): ?>
                    <div class="preview" style="color:var(--success);">Current: <?= $book['pdf_file']; ?></div>
                <?php endif; ?>
            </div>

            <div class="input-group" style="grid-column: 1 / -1;">
                <label>Preview PDF Extract (Optional)</label>
                <input type="file" name="preview_file" accept="application/pdf" style="padding:10px;">
                <?php if(isset($book['preview_file']) && $book['preview_file']): ?>
                    <div class="preview">Current: <?= $book['preview_file']; ?></div>
                <?php endif; ?>
            </div>
        </div>

        <button type="submit" name="update" class="btn-submit">Save Changes to Store</button>
    </form>
</div>

<script>
    function toggleFields() {
        const v = document.getElementById('bookType').value;
        document.getElementById('priceGroup').style.display  = (v === 'rent')  ? 'none'  : 'block';
        document.getElementById('rentGroup').style.display   = (v === 'rent')  ? 'grid'  : 'none';
        document.getElementById('stockGroup').style.display  = (v === 'ebook') ? 'none'  : 'block';
        document.getElementById('pdfGroup').style.display    = (v === 'ebook') ? 'flex'  : 'none';
    }
    
    // Run on page load to set correct visibility based on current DB value
    window.onload = toggleFields;
</script>

</body>
</html>
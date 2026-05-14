<?php
session_start();
require_once "db.php";

// ✅ Check if seller is logged in
if(!isset($_SESSION['seller_id'])){
    die("Please login as seller");
}

$seller_id = $_SESSION['seller_id'];

if(isset($_POST['add'])){

    $title = $_POST['title'];
    $author = $_POST['author'];
    $isbn = $_POST['isbn'];
    $category = $_POST['category'];
    $language = $_POST['language'];

    // Prices
    $price = $_POST['buy_price'];   
    $rent_price = $_POST['rent_price'];
    $deposit = $_POST['deposit'];

    $stock = $_POST['stock'];
    $book_condition = $_POST['condition']; // renamed to match DB

    /* Create folders if not exist */
    if(!is_dir("uploads")) mkdir("uploads");
    if(!is_dir("ebooks")) mkdir("ebooks");
    if(!is_dir("previews")) mkdir("previews");

    /* Upload cover image */
    $image = time().'_'.basename($_FILES['cover_image']['name']);
    move_uploaded_file($_FILES['cover_image']['tmp_name'], "uploads/".$image);

    /* Upload ebook (optional) */
    $ebook_file = "";
    if(!empty($_FILES['ebook_file']['name'])){
        $ebook_file = time().'_'.basename($_FILES['ebook_file']['name']);
        move_uploaded_file($_FILES['ebook_file']['tmp_name'], "ebooks/".$ebook_file);
    }

    /* Upload preview (optional) */
    $preview_file = "";
    if(!empty($_FILES['preview_file']['name'])){
        $preview_file = time().'_'.basename($_FILES['preview_file']['name']);
        move_uploaded_file($_FILES['preview_file']['tmp_name'], "previews/".$preview_file);
    }

    // ✅ Correct INSERT query including all fields
    $sql = "INSERT INTO books 
        (title, author, isbn, category, language, price, rent_price, deposit, stock, book_condition, image, ebook_file, preview_file, seller_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn,$sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ssssssddissssi",
        $title,
        $author,
        $isbn,
        $category,
        $language,
        $price,
        $rent_price,
        $deposit,
        $stock,
        $book_condition,
        $image,
        $ebook_file,
        $preview_file,
        $seller_id
    );

    mysqli_stmt_execute($stmt);

    echo "<p style='color:green;font-weight:bold'>✅ Book added successfully with rent & deposit!</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Book</title>
<style>
body{font-family:Arial,sans-serif;margin:20px;}
input, select, button{padding:8px;margin:5px 0;width:100%;max-width:400px;}
button{background:#8b4513;color:white;border:none;cursor:pointer;}
button:hover{background:#a0522d;}
</style>
</head>
<body>

<h2>Add New Book</h2>

<form method="POST" enctype="multipart/form-data">

Title:<br>
<input type="text" name="title" required><br>

Author:<br>
<input type="text" name="author" required><br>

ISBN:<br>
<input type="text" name="isbn"><br>

Category:<br>
<input type="text" name="category"><br>

Language:<br>
<input type="text" name="language"><br>

Buy Price (₹):<br>
<input type="number" name="buy_price" step="0.01" required><br>

Rent Price Per Day (₹):<br>
<input type="number" name="rent_price" step="0.01" required><br>

Deposit (₹):<br>
<input type="number" name="deposit" step="0.01" required><br>

Stock:<br>
<input type="number" name="stock" value="10" required><br>

Condition:<br>
<select name="condition" required>
    <option value="New">New</option>
    <option value="Used">Used</option>
</select><br>

Cover Image:<br>
<input type="file" name="cover_image" required><br>

eBook File (optional):<br>
<input type="file" name="ebook_file"><br>

Preview File (optional):<br>
<input type="file" name="preview_file"><br>

<button type="submit" name="add">Add Book</button>

</form>

</body>
</html>

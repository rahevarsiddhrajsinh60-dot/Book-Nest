<?php
session_start();
require_once "db.php";

// Check admin login
if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit;
}

// Add coupon
if(isset($_POST['add_coupon'])){
    $code = mysqli_real_escape_string($conn,$_POST['code']);
    $discount = (float)$_POST['discount'];
    $expiry = $_POST['expiry'];

    mysqli_query($conn,"INSERT INTO coupons(code,discount,expiry_date,status) VALUES('$code',$discount,'$expiry','active')");
    $msg = "Coupon added successfully!";
}

// Fetch all coupons
$coupons = mysqli_query($conn,"SELECT * FROM coupons ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin - Coupons</title>
<style>
body{font-family:Poppins,sans-serif;background:#111;color:white;padding:20px;}
h2{color:#00bfff;}
table{border-collapse:collapse;width:100%;margin-top:20px;}
table, th, td{border:1px solid #ccc;padding:10px;text-align:center;}
th{background:#222;}
button{padding:5px 10px;margin:2px;border:none;border-radius:5px;cursor:pointer;background:#4CAF50;color:white;}
form{margin-bottom:30px;}
</style>
</head>
<body>

<h2>Admin - Manage Coupons</h2>

<?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

<h3>Add New Coupon</h3>
<form method="post">
Code: <input type="text" name="code" required><br><br>
Discount (%): <input type="number" name="discount" step="0.01" required><br><br>
Expiry Date: <input type="date" name="expiry" required><br><br>
<button type="submit" name="add_coupon">Add Coupon</button>
</form>

<h3>All Coupons</h3>
<table>
<tr><th>ID</th><th>Code</th><th>Discount</th><th>Expiry</th><th>Status</th></tr>
<?php while($c=mysqli_fetch_assoc($coupons)): ?>
<tr>
<td><?php echo $c['id']; ?></td>
<td><?php echo htmlspecialchars($c['code']); ?></td>
<td><?php echo $c['discount']; ?>%</td>
<td><?php echo $c['expiry_date']; ?></td>
<td><?php echo $c['status']; ?></td>
</tr>
<?php endwhile; ?>
</table>

</body>
</html>
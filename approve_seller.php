<?php
session_start();
require_once "db.php";

// Only admin can access
if(!isset($_SESSION['admin_id'])){
    die("❌ Please login as admin");
}

// Approve or reject seller
if(isset($_POST['action'])){
    $seller_id = (int)$_POST['seller_id'];
    $action = $_POST['action']; // approved or rejected
    
    // 🚀 FIX: 'users' table ki jagah seedha 'sellers' table ko update kiya
    mysqli_query($conn, "UPDATE sellers SET status='$action' WHERE id=$seller_id");
}

// Get all pending sellers
// 🚀 FIX: 'users' table ki jagah seedha 'sellers' table se data nikala
$sellers = mysqli_query($conn, "SELECT * FROM sellers WHERE status='pending'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Approve Sellers - BookNest</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #111; color: white; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        table, th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background: #222; }
        button { padding: 5px 10px; margin: 2px; border: none; border-radius: 5px; cursor: pointer; }
        .approve { background: #4CAF50; color: white; }
        .reject { background: #f44336; color: white; }
    </style>
</head>
<body>

<h2>👨‍💼 Approve Sellers</h2>

<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Phone</th>
<th>PAN</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php while($s = mysqli_fetch_assoc($sellers)): ?>
<tr>
<td><?php echo $s['id']; ?></td>
<td><?php echo htmlspecialchars($s['name']); ?></td>
<td><?php echo htmlspecialchars($s['email']); ?></td>
<td><?php echo htmlspecialchars($s['phone']); ?></td>
<td><?php echo htmlspecialchars($s['pan']); ?></td>
<td><?php echo $s['status']; ?></td>
<td>
<form method="POST" style="display:inline;">
<input type="hidden" name="seller_id" value="<?php echo $s['id']; ?>">
<button type="submit" name="action" value="approved" class="approve">✅ Approve</button>
<button type="submit" name="action" value="rejected" class="reject">❌ Reject</button>
</form>
</td>
</tr>
<?php endwhile; ?>

</table>

</body>
</html>
<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error_msg = "";

// 🚀 NAYA: Fetch Saved Address & WALLET BALANCE from 'customers' table
$user_query = mysqli_query($conn, "SELECT phone, address, city, state, pincode, wallet_balance FROM customers WHERE id = $user_id");
$user_data = mysqli_fetch_assoc($user_query);

$saved_phone = $user_data['phone'] ?? '';
$saved_address = $user_data['address'] ?? '';
$saved_city = $user_data['city'] ?? '';
$saved_state = $user_data['state'] ?? '';
$saved_pincode = $user_data['pincode'] ?? '';
$wallet_balance = (float)($user_data['wallet_balance'] ?? 0);


// 🔥 FIX: Added 'type' and 'price' fetching correctly for all formats
$cart = mysqli_query($conn,"
    SELECT c.book_id, c.quantity, c.type, c.rent_days,
    b.title, b.price, b.rent_price, b.deposit
    FROM cart c
    JOIN books b ON c.book_id = b.id
    WHERE c.user_id = $user_id
");

if(mysqli_num_rows($cart) == 0){
    header("Location: cart.php");
    exit;
}

$total = 0;
$items = [];
$requires_delivery = false; 

while($row = mysqli_fetch_assoc($cart)){
    // 🔥 FIX: Correct Calculation Logic for Buy, E-book, and Rent
    if($row['type'] == 'buy' || $row['type'] == 'ebook'){
        $sub = $row['price'] * $row['quantity'];
    } else {
        // Rent logic: (Price per day * Days) + Security Deposit
        $sub = ($row['rent_price'] * $row['rent_days']) + $row['deposit'];
    }
    
    // 🚀 NAYA: Agar digital ebook nahi hai, toh delivery lagegi
    if($row['type'] == 'buy' || $row['type'] == 'rent') {
        $requires_delivery = true;
    }

    $total += $sub;
    $items[] = $row;
}

// 🚀 NAYA: Final Calculations
$delivery_fee = $requires_delivery ? 50 : 0;
$grand_total = $total + $delivery_fee;

if(isset($_POST['place_order'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode = mysqli_real_escape_string($conn, $_POST['pincode']);
    $payment = mysqli_real_escape_string($conn, $_POST['payment']);

    $full_address = "$address, $city, $state - $pincode";
    $payment_status = 'Pending';

    // 🚀 NAYA: Wallet Payment Validation
    if($payment == 'BookNest Vault') {
        if($wallet_balance < $grand_total) {
            $error_msg = "Insufficient funds in BookNest Vault. Please choose another payment method.";
        } else {
            $payment_status = 'Completed'; 
        }
    }

    if(empty($error_msg)) {
        // 🚀 NAYA: Update address in 'customers' table
        if(isset($_POST['save_address']) && $_POST['save_address'] == '1') {
            mysqli_query($conn, "UPDATE customers SET phone='$phone', address='$address', city='$city', state='$state', pincode='$pincode' WHERE id=$user_id");
        }

        // Create Order
        mysqli_query($conn,"
            INSERT INTO orders(user_id, total_amount, status, payment_status, created_at, address, payment_method)
            VALUES($user_id, $grand_total, 'Pending', '$payment_status', NOW(), '$full_address', '$payment')
        ");

        $order_id = mysqli_insert_id($conn);

        // 🚀 NAYA: Agar Wallet select kiya tha, toh 'customers' table se paise kaato
        if($payment == 'BookNest Vault') {
            mysqli_query($conn, "UPDATE customers SET wallet_balance = wallet_balance - $grand_total WHERE id=$user_id");
            mysqli_query($conn, "INSERT INTO transactions (user_id, type, amount, description) VALUES ($user_id, 'Purchase', $grand_total, 'Payment for Order #$order_id')");
        }

        foreach($items as $i){
            if($i['type'] == 'buy' || $i['type'] == 'ebook'){
                $item_price = $i['price'];
                $qty = $i['quantity'];
                $days = 0;
            } else {
                $item_price = ($i['rent_price'] * $i['rent_days']) + $i['deposit'];
                $qty = 1;
                $days = $i['rent_days'];
            }

            mysqli_query($conn,"
                INSERT INTO order_items(order_id, book_id, quantity, price, type, rent_days)
                VALUES($order_id, {$i['book_id']}, $qty, $item_price, '{$i['type']}', $days)
            ");
        }

        // Clear user's cart
        mysqli_query($conn,"DELETE FROM cart WHERE user_id = $user_id");

        header("Location: order_confirmation.php?order_id=$order_id");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Finalize Acquisition | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --border-subtle: rgba(194, 168, 90, 0.15); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: rgba(194, 168, 90, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent-gold); }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; padding-bottom: 80px; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.04; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        
        input:-webkit-autofill { -webkit-text-fill-color: var(--text-primary) !important; -webkit-box-shadow: 0 0 0px 1000px var(--bg-base) inset !important; }

        .minimal-nav { padding: 32px 5%; margin-bottom: 40px; position: relative; z-index: 2;}
        .back-link { color: var(--text-muted); text-decoration: none; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: 0.3s; }
        .back-link:hover { color: var(--accent-gold); }
        .checkout-container { max-width: 1100px; margin: 0 auto; padding: 0 5%; position: relative; z-index: 2; animation: fade-up 1s forwards; opacity: 0; transform: translateY(20px);}
        @keyframes fade-up { to { opacity: 1; transform: translateY(0); } }
        .page-title { font-family: 'Playfair Display', serif; font-size: 3.5rem; margin-bottom: 48px; text-align: center; }
        .checkout-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 80px; align-items: start; }
        .section-heading { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 16px; margin-bottom: 32px; font-style: italic; }
        .input-group { display: flex; gap: 24px; margin-bottom: 24px; }
        .input-field { width: 100%; background: transparent; border: none; border-bottom: 1px solid rgba(244, 239, 230, 0.2); padding: 16px 0; color: var(--text-primary); outline: none; transition: 0.3s; }
        .input-field:focus { border-bottom-color: var(--accent-gold); }
        
        .save-address-check { margin-top: 10px; display: flex; align-items: center; gap: 10px; cursor: pointer; color: var(--text-muted); font-size: 0.85rem; transition: 0.3s;}
        .save-address-check:hover { color: var(--accent-gold); }
        .save-address-check input { accent-color: var(--accent-gold); width: 16px; height: 16px; cursor: pointer;}

        .summary-section { background: rgba(255, 255, 255, 0.02); padding: 40px; border: 1px solid var(--border-subtle); position: sticky; top: 40px; backdrop-filter: blur(10px); }
        .summary-item { display: flex; justify-content: space-between; padding: 16px 0; border-bottom: 1px dashed var(--border-subtle); }
        .item-title { font-size: 0.95rem; margin-bottom: 4px; }
        .item-meta { font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
        .item-price { font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--accent-gold); }
        .summary-total { display: block; margin-top: 32px; padding-top: 24px; font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--text-primary); }
        .btn-checkout { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; width: 100%; padding: 18px; margin-top: 40px; border: none; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; transition: 0.4s; }
        .btn-checkout:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(194, 168, 90, 0.3); }
        @media (max-width: 900px) { .checkout-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <nav class="minimal-nav"><a href="cart.php" class="back-link">← Back to My Shelf</a></nav>

    <div class="checkout-container">
        <h1 class="page-title">Finalize Your Library</h1>
        
        <?php if(!empty($error_msg)): ?>
            <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; padding: 15px; border-radius: 6px; margin-bottom: 30px; text-align: center; font-weight: 500;">
                <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="checkout-grid">
                <div class="form-section">
                    <h2 class="section-heading">The Destination</h2>
                    <div class="input-group">
                        <input type="text" name="name" class="input-field" placeholder="Full Name" value="<?= htmlspecialchars($_SESSION['name'] ?? '') ?>" required>
                        <input type="tel" name="phone" class="input-field" placeholder="Phone Number" value="<?= htmlspecialchars($saved_phone) ?>" required>
                    </div>
                    <input type="email" name="email" class="input-field" placeholder="Email Address" style="margin-bottom: 24px;" required>
                    
                    <textarea name="address" class="input-field" placeholder="House / Street Address" required style="width:100%; height:80px; background:transparent; border:none; border-bottom:1px solid rgba(244,239,230,0.2); color:white; outline:none; resize:none;"><?= htmlspecialchars($saved_address) ?></textarea>
                    
                    <div class="input-group" style="margin-top: 24px;">
                        <input type="text" name="city" class="input-field" placeholder="City" value="<?= htmlspecialchars($saved_city) ?>" required>
                        <input type="text" name="state" class="input-field" placeholder="State" value="<?= htmlspecialchars($saved_state) ?>" required>
                        <input type="text" name="pincode" class="input-field" placeholder="Pincode" value="<?= htmlspecialchars($saved_pincode) ?>" required>
                    </div>

                    <label class="save-address-check">
                        <input type="checkbox" name="save_address" value="1" <?= (!empty($saved_address) ? 'checked' : '') ?>>
                        Save this destination for future acquisitions
                    </label>

                    <h2 class="section-heading" style="margin-top: 48px;">The Exchange</h2>
                    <select name="payment" class="input-field" required style="background:#121826; color:white;">
                        <option value="" disabled selected>Select Payment Method</option>
                        
                        <option value="BookNest Vault" <?= ($wallet_balance < $grand_total) ? 'disabled' : '' ?>>
                            BookNest Vault (Balance: ₹<?= number_format($wallet_balance, 2) ?>)
                        </option>
                        
                        <option value="Stripe">Online Payment (Stripe)</option>
                        <option value="Cash On Delivery">Cash On Delivery</option>
                    </select>
                </div>

                <div class="summary-section">
                    <h2 class="section-heading" style="border:none; margin-bottom: 8px;">The Final Chapter</h2>
                    <?php foreach($items as $i): ?>
                    <div class="summary-item">
                        <div>
                            <div class="item-title"><?= htmlspecialchars($i['title']) ?></div>
                            <div class="item-meta">
                                <?php 
                                if($i['type'] == 'ebook') echo "Digital Archive Access";
                                elseif($i['type'] == 'buy') echo "Physical Copy · Qty: " . $i['quantity'];
                                else echo "Borrowed · " . $i['rent_days'] . " Days";
                                ?>
                            </div>
                        </div>
                        <div class="item-price">
                            <?php 
                            if($i['type'] == 'buy' || $i['type'] == 'ebook') {
                                echo "₹".number_format($i['price'] * $i['quantity'], 2);
                            } else {
                                echo "₹".number_format(($i['rent_price'] * $i['rent_days']) + $i['deposit'], 2);
                            }
                            ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div class="summary-total">
                        <div style="font-size: 1rem; color: var(--text-muted); font-family: 'Inter', sans-serif; display: flex; justify-content: space-between; margin-bottom: 12px; font-weight: normal;">
                            <span>Subtotal</span><span>₹<?= number_format($total, 2) ?></span>
                        </div>
                        
                        <?php if($delivery_fee > 0): ?>
                        <div style="font-size: 1rem; color: var(--accent-gold); font-family: 'Inter', sans-serif; display: flex; justify-content: space-between; margin-bottom: 20px; font-weight: normal;">
                            <span>Logistics Fee</span><span>+ ₹<?= number_format($delivery_fee, 2) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--border-subtle); padding-top: 24px; margin-top: 10px;">
                            <span>Total</span><span>₹<?= number_format($grand_total, 2) ?></span>
                        </div>
                    </div>
                    
                    <button type="submit" name="place_order" class="btn-checkout">Complete Acquisition</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>
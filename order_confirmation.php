<?php
session_start();
require_once "db.php";

if(!isset($_GET['order_id']) || !isset($_SESSION['user_id'])){
    die("Invalid order");
}

$order_id = (int)$_GET['order_id'];
$user_id  = $_SESSION['user_id'];

// 🚀 FIX: Order pehla fetch karvu padse tethi Stripe ne actual amount mali shake
$order = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id"));
if(!$order) die("Order not found");

$stripe_error_msg = "";

/* ========================================================
   🟢 REAL STRIPE API PAYMENT INTEGRATION (Bina koi library)
   ======================================================== */
if(isset($_POST['stripeToken'])){
    $token = $_POST['stripeToken'];
    $amount_in_cents = round($order['total_amount'] * 100); // Stripe hamesha paise ma amount mage chhe
    $stripe_secret_key = "sk_test_51T4O7RRxklyVYWIVo87Uy41kCeh3bqR5AV81Hhe83MRckafsA9QJBvi7HmFdBfmPxBVWM5d1nsjUzZ41pTOnxCNq000PetIaiW";

    // Stripe na server par data moklavva mate cURL no use
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.stripe.com/v1/charges");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'amount' => $amount_in_cents,
        'currency' => 'inr',
        'description' => 'BookNest Order #' . $order_id,
        'source' => $token,
    ]));
    curl_setopt($ch, CURLOPT_USERPWD, $stripe_secret_key . ":");

    $result = curl_exec($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $response = json_decode($result, true);

    // Jo Stripe mathi response 200 (Success) aave to j order confirm karvanu
    if($http_status == 200 && isset($response['paid']) && $response['paid'] == true){
        mysqli_query($conn,"
            UPDATE orders 
            SET payment_status='Paid', status='Confirmed' 
            WHERE id=$order_id AND user_id=$user_id
        ");
        header("Location: payment_success.php?order_id=$order_id");
        exit;
    } else {
        // Jo error aave to UI ma dekhadvu
        $stripe_error_msg = isset($response['error']['message']) ? $response['error']['message'] : "Transaction failed on Stripe's end. Please try again.";
    }
}

$items = mysqli_query($conn,"
    SELECT oi.*, b.title, b.price as book_price, b.rent_price, b.deposit
    FROM order_items oi
    JOIN books b ON oi.book_id = b.id
    WHERE oi.order_id = $order_id
");

$total = 0;
$line_items_html = "";

while($i = mysqli_fetch_assoc($items)){
    if($i['type'] == "buy" || $i['type'] == "ebook"){
        $sub = $i['price']; 
        $text = ($i['type'] == "ebook") ? "Digital Manuscript" : "Physical Copy · Qty: {$i['quantity']}";
    } else {
        $sub = $i['price']; 
        $text = "Rent " . $i['rent_days'] . " Days (Includes Deposit)";
    }
    $total += $sub;
    
    $line_items_html .= "<div class='item-row'>
        <div class='item-details'>
            <span class='item-title'>".htmlspecialchars($i['title'])."</span>
            <span class='item-meta-text'>$text</span>
        </div>
        <div class='item-price'>₹".number_format($sub,2)."</div>
    </div>";
}

$delivery = date('d M Y', strtotime('+5 days'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Acquisition Secured | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --border-subtle: rgba(194, 168, 90, 0.15); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 80px 5%; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        .confirmation-container { max-width: 600px; width: 100%; position: relative; z-index: 2;}
        .page-title { font-family: 'Playfair Display', serif; font-size: clamp(2rem, 4vw, 3rem); font-weight: 500; text-align: center; margin-bottom: 16px; color: var(--text-primary); }
        .order-meta { text-align: center; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 48px; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 2px; font-family: 'Inter', sans-serif; font-size: 0.75rem; letter-spacing: 0.1em; text-transform: uppercase; margin-left: 12px; }
        .status-secured { border: 1px solid var(--accent-gold); color: var(--accent-gold); background: rgba(194, 168, 90, 0.05); }
        .status-pending { border: 1px solid #d49a9f; color: #d49a9f; background: rgba(109, 89, 122, 0.1); }
        .receipt-panel { background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-subtle); padding: 40px; margin-bottom: 40px; backdrop-filter: blur(10px);}
        .receipt-header { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; color: var(--text-primary); border-bottom: 1px solid var(--border-subtle); padding-bottom: 16px; margin-bottom: 32px; font-style: italic; }
        .item-row { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 16px; font-family: 'Inter', sans-serif; }
        .item-details { display: flex; flex-direction: column; max-width: 70%; }
        .item-title { font-size: 0.95rem; color: var(--text-primary); }
        .item-meta-text { font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; }
        .item-price { font-family: 'Cormorant Garamond', serif; font-size: 1.1rem; color: var(--text-primary); }
        .receipt-total { display: flex; justify-content: space-between; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border-subtle); font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--accent-gold); }
        .gateway-panel { text-align: center; padding: 40px 0; border-top: 1px dashed var(--border-subtle); }
        .gateway-title { font-family: 'Playfair Display', serif; font-size: 1.5rem; margin-bottom: 16px; color: var(--accent-gold); }
        .gateway-desc { font-family: 'Lora', serif; font-style: italic; color: var(--text-muted); margin-bottom: 32px; }
        .StripeElement { box-sizing: border-box; height: 50px; padding: 14px 16px; border: 1px solid rgba(194, 168, 90, 0.3); background-color: rgba(15, 20, 31, 0.8); border-radius: 4px; margin-bottom: 24px; }
        .StripeElement--focus { box-shadow: 0 0 0 1px var(--accent-gold); border-color: var(--accent-gold); }
        .btn-gold { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; border: none; padding: 16px 32px; font-family: 'Inter', sans-serif; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; border-radius: 2px; transition: 0.4s; width: 100%; box-shadow: 0 10px 20px rgba(194, 168, 90, 0.2); text-decoration: none;}
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(194, 168, 90, 0.4); }
        .return-link { display: inline-block; margin-top: 64px; font-family: 'Inter', sans-serif; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); text-decoration: none; padding-bottom: 4px; border-bottom: 1px solid transparent; transition: 0.3s; }
        .return-link:hover { color: var(--accent-gold); border-bottom-color: var(--accent-gold); }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <h1 class="page-title">
            <?= ($order['payment_status'] == "Paid" || $order['payment_status'] == "Completed") ? "Acquisition Secured" : "Awaiting Transaction"; ?>
        </h1>
        <div class="order-meta">
            Dossier No. <?= str_pad($order_id, 4, '0', STR_PAD_LEFT) ?> 
            <span class="status-badge <?= ($order['payment_status'] == 'Paid' || $order['payment_status'] == 'Completed') ? 'status-secured' : 'status-pending' ?>">
                <?= ($order['payment_status'] == 'Paid' || $order['payment_status'] == 'Completed') ? 'Secured' : 'Pending Payment' ?>
            </span>
            <br><br>
            Anticipated Arrival: <span style="color: var(--text-primary);"><?= $delivery ?></span>
            &nbsp; | &nbsp;
            Method: <span style="color: var(--text-primary);"><?= htmlspecialchars($order['payment_method']) ?></span>
        </div>
        <div class="receipt-panel">
            <div class="receipt-header">The Manifest</div>
            <?= $line_items_html ?>
            <div class="receipt-total">
                <span>Total</span>
                <span>₹<?= number_format($order['total_amount'], 2) ?></span>
            </div>
        </div>

        <?php if($order['payment_status'] == "Pending" && $order['payment_method'] == "Stripe"): ?>
            <div class="gateway-panel">
                <h3 class="gateway-title">Secure Digital Exchange</h3>
                <p class="gateway-desc">Enter test card credentials to complete the transaction.</p>
                
                <?php if(!empty($stripe_error_msg)): ?>
                    <div style="color: #ef4444; background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; padding: 12px; margin-bottom: 20px; border-radius: 4px; font-size: 0.9rem;">
                        <?= htmlspecialchars($stripe_error_msg) ?>
                    </div>
                <?php endif; ?>

                <form action="order_confirmation.php?order_id=<?= $order_id ?>" method="post" id="payment-form">
                    <div id="card-element"></div>
                    <div id="card-errors" role="alert" style="color: #d49a9f; margin-bottom: 16px; font-size: 0.85rem;"></div>
                    <button class="btn-gold" id="submit-button">Pay ₹<?= number_format($order['total_amount'], 2) ?> Now</button>
                </form>
            </div>
            
            <script>
                var stripe = Stripe('pk_test_51T4O7RRxklyVYWIVooRcsE4ptbaAJxRthKG2dMJ82vNW0W3jFZvs8AxcxyIPWT6xB4B4YcVReN5XlPqhYXDkQMnF00kZl4HM0G');
                var elements = stripe.elements();
                var style = {
                    base: { color: '#F4EFE6', fontFamily: '"Inter", sans-serif', fontSize: '16px', '::placeholder': { color: 'rgba(244, 239, 230, 0.4)' } },
                    invalid: { color: '#d49a9f', iconColor: '#d49a9f' }
                };
                var card = elements.create('card', {style: style});
                card.mount('#card-element');

                card.on('change', function(event) {
                    var displayError = document.getElementById('card-errors');
                    if (event.error) {
                        displayError.textContent = event.error.message;
                    } else {
                        displayError.textContent = '';
                    }
                });

                var form = document.getElementById('payment-form');
                form.addEventListener('submit', function(event) {
                    event.preventDefault(); 
                    document.getElementById('submit-button').innerText = "Processing...";
                    stripe.createToken(card).then(function(result) {
                        if (result.error) {
                            var errorElement = document.getElementById('card-errors');
                            errorElement.textContent = result.error.message;
                            document.getElementById('submit-button').innerText = "Pay Now";
                        } else {
                            var hiddenInput = document.createElement('input');
                            hiddenInput.setAttribute('type', 'hidden');
                            hiddenInput.setAttribute('name', 'stripeToken');
                            hiddenInput.setAttribute('value', result.token.id);
                            form.appendChild(hiddenInput);
                            form.submit();
                        }
                    });
                });
            </script>

        <?php elseif($order['payment_method'] == "Cash On Delivery" && $order['status'] == "Pending"): ?>
            <div class="gateway-panel" style="border-top: none; padding-top: 0;">
                <p class="gateway-desc">Your order is confirmed. Payment will be collected upon arrival.</p>
                <?php mysqli_query($conn,"UPDATE orders SET status='Confirmed' WHERE id=$order_id"); ?>
                <a href="invoice.php?order_id=<?= $order_id ?>" target="_blank" class="btn-gold" style="display: inline-block; width: auto; margin-top: 20px;">Download Invoice (PDF)</a>
            </div>
        <?php else: ?>
            <div class="gateway-panel" style="border-top: none; padding-top: 0;">
                <p class="gateway-desc" style="color: var(--accent-gold); font-size: 1.1rem;">
                    "The transaction is complete. Your story is being prepared."
                </p>
                <a href="invoice.php?order_id=<?= $order_id ?>" target="_blank" class="btn-gold" style="display: inline-block; width: auto; margin-top: 20px;">Download Invoice (PDF)</a>
            </div>
        <?php endif; ?>

        <div style="text-align: center;">
            <a href="home.php" class="return-link">Return to the Gallery</a>
        </div>
    </div>
</body>
</html>
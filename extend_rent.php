<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

if(!$order_id || !$book_id) {
    die("Invalid Request. <a href='my_orders.php'>Go back</a>");
}

// Get Book and Order info
$item_query = mysqli_query($conn, "
    SELECT oi.*, b.title, b.rent_price 
    FROM order_items oi
    JOIN books b ON oi.book_id = b.id
    WHERE oi.order_id = $order_id AND oi.book_id = $book_id AND oi.type='rent'
");

$item = mysqli_fetch_assoc($item_query);

if(!$item) {
    die("Rental record not found. <a href='my_orders.php'>Go back</a>");
}

/* ========================================================
   🟢 STRIPE PAYMENT CATCHER & EXTENSION LOGIC
   ======================================================== */
if(isset($_POST['stripeToken'])){
    $extra_days = (int)$_POST['extra_days'];
    $extra_cost = $extra_days * $item['rent_price'];
    $token = $_POST['stripeToken'];
    
    // Stripe Fake Charge (Using Real Test Key)
    $stripe_secret_key = "sk_test_51T4O7RRxklyVYWIVo87Uy41kCeh3bqR5AV81Hhe83MRckafsA9QJBvi7HmFdBfmPxBVWM5d1nsjUzZ41pTOnxCNq000PetIaiW";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/charges');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'amount' => round($extra_cost * 100),
        'currency' => 'inr',
        'description' => 'Rent Extension for Order #' . $order_id,
        'source' => $token,
    ]));
    curl_setopt($ch, CURLOPT_USERPWD, $stripe_secret_key . ':');
    $result = curl_exec($ch);
    $response = json_decode($result, true);
    curl_close($ch);

    if(isset($response['status']) && $response['status'] == 'succeeded'){
        // Extension Successful -> Update Database
        mysqli_query($conn, "UPDATE order_items SET rent_days = rent_days + $extra_days WHERE order_id=$order_id AND book_id=$book_id");
        mysqli_query($conn, "UPDATE orders SET total_amount = total_amount + $extra_cost WHERE id=$order_id");
        
        $success_msg = "Duration extended by $extra_days days. The exchange is complete.";
    } else {
        $error = "Payment failed: " . ($response['error']['message'] ?? 'Unknown Error');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Extend Duration | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --border-subtle: rgba(194, 168, 90, 0.15); }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px;}
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        
        .card { background: rgba(255, 255, 255, 0.02); padding: 50px; border: 1px solid var(--border-subtle); max-width: 500px; width: 100%; position: relative; z-index: 2; backdrop-filter: blur(10px); animation: fade-up 0.8s forwards;}
        @keyframes fade-up { from { opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }

        h1 { font-family: 'Playfair Display', serif; font-size: 2rem; margin-top: 0; border-bottom: 1px dashed var(--border-subtle); padding-bottom: 16px; color: var(--accent-gold);}
        p { color: var(--text-muted); font-size: 0.9rem; }
        
        select { width: 100%; background: transparent; border: none; border-bottom: 1px solid var(--border-subtle); padding: 12px 0; color: var(--text-primary); font-family: 'Inter', sans-serif; font-size: 1rem; margin-top: 20px; margin-bottom: 30px; outline: none; appearance: none; cursor: pointer; border-radius: 0;}
        select option { background: var(--bg-base); }
        select:focus { border-bottom-color: var(--accent-gold); }

        .StripeElement { height: 50px; padding: 14px 16px; border: 1px solid rgba(194, 168, 90, 0.3); background-color: rgba(15, 20, 31, 0.8); border-radius: 4px; margin-bottom: 24px; }
        .StripeElement--focus { border-color: var(--accent-gold); box-shadow: 0 0 0 1px var(--accent-gold); }

        .btn-gold { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; border: none; padding: 16px; width: 100%; font-family: 'Inter', sans-serif; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; transition: 0.3s; margin-top: 10px; border-radius: 2px;}
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(194, 168, 90, 0.3); }

        .back { display: block; text-align: center; color: var(--text-muted); text-decoration: none; margin-top: 24px; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; transition: 0.3s; }
        .back:hover { color: var(--accent-gold); }

        .success-box { text-align: center; }
        .success-box h2 { font-family: 'Playfair Display', serif; color: var(--accent-gold); font-size: 2.5rem; margin-bottom: 10px;}
        .success-box p { color: var(--text-primary); font-size: 1.1rem; font-family: 'Cormorant Garamond', serif; font-style: italic; margin-bottom: 30px;}
    </style>
</head>
<body>

<div class="card">
    
    <?php if(isset($success_msg)): ?>
        <div class="success-box">
            <h2>Time Extended</h2>
            <p><?= $success_msg ?></p>
            <a href="my_orders.php" class="btn-gold" style="display:inline-block; text-decoration:none;">Return to Ledger</a>
        </div>
    <?php else: ?>
        <h1>Extend Time</h1>
        <p style="font-family:'Playfair Display',serif; font-size:1.4rem; color:var(--text-primary); margin-bottom: 4px;">"<?= htmlspecialchars($item['title']) ?>"</p>
        <p>Current Rate: ₹<?= htmlspecialchars($item['rent_price']) ?> per day.</p>

        <?php if(isset($error)) echo "<p style='color:#d49a9f; padding: 10px; border: 1px solid #d49a9f; background: rgba(109, 89, 122, 0.1);'>$error</p>"; ?>

        <form method="post" id="payment-form">
            <select name="extra_days" id="extraDays" required onchange="updateTotal(<?= $item['rent_price'] ?>)">
                <option value="" disabled selected>Select additional days...</option>
                <option value="1">1 Day</option>
                <option value="2">2 Days</option>
                <option value="3">3 Days</option>
                <option value="7">1 Week (7 Days)</option>
                <option value="15">15 Days</option>
            </select>

            <h3 id="costPreview" style="color:var(--accent-gold); font-family:'Cormorant Garamond',serif; font-size:1.5rem; margin-bottom:30px; display:none;">Total Cost: ₹0.00</h3>

            <div id="card-element"></div>
            <div id="card-errors" style="color:#d49a9f; font-size:0.85rem; margin-bottom:15px;"></div>

            <button class="btn-gold" id="submit-button">Secure Extension</button>
        </form>
        
        <a href="my_orders.php" class="back">← Cancel</a>
    <?php endif; ?>

</div>

<?php if(!isset($success_msg)): ?>
<script>
    function updateTotal(rate) {
        let days = document.getElementById('extraDays').value;
        if(days){
            document.getElementById('costPreview').innerText = "Total Cost: ₹" + (days * rate).toFixed(2);
            document.getElementById('costPreview').style.display = "block";
        }
    }

    var stripe = Stripe('pk_test_51T4O7RRxklyVYWIVooRcsE4ptbaAJxRthKG2dMJ82vNW0W3jFZvs8AxcxyIPWT6xB4B4YcVReN5XlPqhYXDkQMnF00kZl4HM0G');
    var elements = stripe.elements();
    var card = elements.create('card', {
        style: { base: { color: '#F4EFE6', fontFamily: '"Inter", sans-serif', fontSize: '16px', '::placeholder': { color: 'rgba(244, 239, 230, 0.4)' } } }
    });
    card.mount('#card-element');

    card.on('change', function(event) {
        document.getElementById('card-errors').textContent = event.error ? event.error.message : '';
    });

    var form = document.getElementById('payment-form');
    form.addEventListener('submit', function(event) {
        event.preventDefault();
        
        if(!document.getElementById('extraDays').value) {
            alert('Please select days first.'); return;
        }

        document.getElementById('submit-button').innerText = "Processing...";
        stripe.createToken(card).then(function(result) {
            if (result.error) {
                document.getElementById('card-errors').textContent = result.error.message;
                document.getElementById('submit-button').innerText = "Secure Extension";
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
<?php endif; ?>

</body>
</html>
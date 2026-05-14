<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Please login first");
}

$user_id = $_SESSION['user_id'];
$book = null;
$order = null;
$order_id = 0;

/* ===== GET BOOK INFO ===== */
if(isset($_GET['book_id'])){
    $book_id = (int)$_GET['book_id'];
    $book = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT * FROM books WHERE id=$book_id AND type='physical' AND status='approved'
    "));
    if(!$book){ die("Book not found or unavailable for rent"); }
}

/* ===== PROCESS RENT ORDER FORM ===== */
if(isset($_POST['book_id'], $_POST['days'], $_POST['delivery_address'], $_POST['payment_method'])){
    $book_id = (int)$_POST['book_id'];
    $days = (int)$_POST['days'];
    $delivery_address = mysqli_real_escape_string($conn,$_POST['delivery_address']);
    $payment_method = mysqli_real_escape_string($conn,$_POST['payment_method']);

    $book = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT rent_price, deposit, stock, title 
        FROM books WHERE id=$book_id AND type='physical' AND status='approved'
    "));

    if(!$book){ die("Book not found or unavailable"); }
    if($book['stock'] <= 0){ die("❌ Book out of stock"); }

    $rent_total = $book['rent_price'] * $days;
    $grand_total = $rent_total + $book['deposit'];

    mysqli_query($conn,"
        INSERT INTO orders(user_id, total_amount, payment_method, payment_status, status, address, created_at) 
        VALUES ($user_id, $grand_total, '$payment_method', 'Pending', 'Pending', '$delivery_address', NOW())
    ");
    $order_id = mysqli_insert_id($conn);

    mysqli_query($conn,"
        INSERT INTO order_items(order_id, book_id, type, rent_days, price, quantity) 
        VALUES ($order_id, $book_id, 'rent', $days, $grand_total, 1)
    ");

    mysqli_query($conn,"UPDATE books SET stock=stock-1 WHERE id=$book_id");

    header("Location: rent_book.php?order_id=$order_id");
    exit;
}

/* ===== STRIPE CATCHER (CHARGE API) ===== */
if(isset($_POST['stripeToken']) && isset($_GET['order_id'])){
    $o_id = (int)$_GET['order_id'];
    $token = $_POST['stripeToken'];
    
    // Asli Secret Key
    $stripe_secret_key = "sk_test_51T4O7RRxklyVYWIVo87Uy41kCeh3bqR5AV81Hhe83MRckafsA9QJBvi7HmFdBfmPxBVWM5d1nsjUzZ41pTOnxCNq000PetIaiW";
    
    $order_data = mysqli_fetch_assoc(mysqli_query($conn,"SELECT total_amount FROM orders WHERE id=$o_id"));
    $amount_in_cents = round($order_data['total_amount'] * 100);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/charges');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'amount' => $amount_in_cents,
        'currency' => 'inr',
        'description' => 'Book Nest Rental #' . $o_id,
        'source' => $token,
    ]));
    curl_setopt($ch, CURLOPT_USERPWD, $stripe_secret_key . ':');

    $result = curl_exec($ch);
    $response = json_decode($result, true);
    curl_close($ch);

    if(isset($response['status']) && $response['status'] == 'succeeded'){
        mysqli_query($conn,"UPDATE orders SET payment_status='Paid', status='Confirmed' WHERE id=$o_id AND user_id=$user_id");
        header("Location: payment_success.php?order_id=$o_id&type=rent");
        exit;
    } else {
        $stripe_error = "Payment failed: " . ($response['error']['message'] ?? 'Unknown Error');
    }
}

/* ===== SHOW ORDER ===== */
if(isset($_GET['order_id'])){
    $order_id = (int)$_GET['order_id'];
    $order = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id"));
    if(!$order){ die("Order not found"); }

    $items = mysqli_query($conn,"
        SELECT oi.*, b.title, b.rent_price, b.deposit 
        FROM order_items oi 
        JOIN books b ON oi.book_id=b.id 
        WHERE oi.order_id=$order_id
    ");
}

$delivery_date = date('d M Y', strtotime('+5 days'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rent Book | Book Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,500;0,700;1,500&display=swap" rel="stylesheet">
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        :root { --bg-base: #121826; --text-primary: #F4EFE6; --text-muted: rgba(244, 239, 230, 0.5); --accent-gold: #C2A85A; --border-subtle: rgba(194, 168, 90, 0.15); }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: rgba(194, 168, 90, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent-gold); }
        body { background-color: var(--bg-base); color: var(--text-primary); font-family: 'Inter', sans-serif; font-weight: 300; line-height: 1.6; min-height: 100vh; padding: 80px 5%; display: flex; flex-direction: column; align-items: center; }
        body::after { content: ""; position: fixed; inset: 0; background: url("https://www.transparenttextures.com/patterns/paper-fibers.png"); opacity: 0.05; pointer-events: none; z-index: 9999; mix-blend-mode: overlay; }
        
        .container { max-width: 600px; width: 100%; position: relative; z-index: 2; animation: fade-up 1s forwards; }
        @keyframes fade-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        .card { background: rgba(255, 255, 255, 0.02); padding: 40px; border: 1px solid var(--border-subtle); backdrop-filter: blur(10px); margin-bottom: 30px; }
        h1, h3 { font-family: 'Playfair Display', serif; font-weight: 500; margin-bottom: 24px; color: var(--text-primary); }
        h1 { font-size: 2rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 16px; }
        
        label { display: block; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); margin-bottom: 8px; margin-top: 24px;}
        input[type=text], input[type=number], select { width: 100%; background: transparent; border: none; border-bottom: 1px solid rgba(244, 239, 230, 0.2); padding: 12px 0; font-family: 'Inter', sans-serif; font-size: 1rem; color: var(--text-primary); outline: none; transition: 0.3s; margin-bottom: 8px;}
        input:focus, select:focus { border-bottom-color: var(--accent-gold); }
        select { appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill="%23C2A85A" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/><path d="M0 0h24v24H0z" fill="none"/></svg>'); background-repeat: no-repeat; background-position-x: 100%; background-position-y: center; }
        select option { background: var(--bg-base); color: var(--text-primary); }

        .btn-gold { background: linear-gradient(135deg, var(--accent-gold), #e8d08f); color: #121826; border: none; padding: 16px; font-family: 'Inter', sans-serif; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; cursor: pointer; width: 100%; margin-top: 32px; transition: 0.4s; box-shadow: 0 10px 20px rgba(194, 168, 90, 0.2);}
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(194, 168, 90, 0.4); }

        .item { padding: 16px 0; border-bottom: 1px dashed var(--border-subtle); display: flex; flex-direction: column; }
        .total { font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--accent-gold); margin-top: 24px; border-top: 1px solid var(--border-subtle); padding-top: 16px; display: flex; justify-content: space-between;}
        
        .badge { padding: 4px 12px; border-radius: 2px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.1em; margin-left: 12px; }
        .pending { border: 1px solid #d49a9f; color: #d49a9f; background: rgba(109, 89, 122, 0.1); }
        .paid { border: 1px solid var(--accent-gold); color: var(--accent-gold); background: rgba(194, 168, 90, 0.05); }

        .back { display: block; text-align: center; color: var(--text-muted); text-decoration: none; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.1em; margin-top: 24px; transition: 0.3s;}
        .back:hover { color: var(--accent-gold); }

        /* STRIPE STYLES */
        .StripeElement { height: 50px; padding: 14px 16px; border: 1px solid rgba(194, 168, 90, 0.3); background-color: rgba(15, 20, 31, 0.8); border-radius: 4px; margin-bottom: 24px; }
        .StripeElement--focus { box-shadow: 0 0 0 1px var(--accent-gold); border-color: var(--accent-gold); }
    </style>
</head>
<body>

<div class="container">

<?php if(isset($book) && !$order_id): ?>
    <div class="card">
        <h1>Borrow "<?= htmlspecialchars($book['title']) ?>"</h1>
        <form method="post">
            <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
            
            <label>Select Duration</label>
            <select name="days" required id="durationSelect" onchange="updateTotal(<?= $book['rent_price'] ?>, <?= $book['deposit'] ?>)">
                <option value="" disabled selected>Choose rental period...</option>
                <option value="1">1 Day</option>
                <option value="2">2 Days</option>
                <option value="3">3 Days</option>
                <option value="4">4 Days</option>
                <option value="5">5 Days</option>
                <option value="6">6 Days</option>
                <option value="7">1 Week (7 Days)</option>
                <option value="30">1 Month (30 Days)</option>
            </select>

            <div id="pricePreview" style="display:none; font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--accent-gold); margin-top: 10px; margin-bottom: 24px; padding: 10px; border: 1px dashed var(--border-subtle); background: rgba(194,168,90,0.05);">
                Total: <span id="calcTotal"></span> (Includes ₹<?= $book['deposit'] ?> Deposit)
            </div>
            
            <label>The Destination</label>
            <input type="text" name="delivery_address" placeholder="Enter full delivery address" required>
            
            <label>The Exchange</label>
            <select name="payment_method" required>
                <option value="Stripe">Online Payment (Credit / Debit Card)</option>
                <option value="Cash On Delivery">Cash on Delivery</option>
            </select>

            <button class="btn-gold">Confirm Rental Request</button>
        </form>
    </div>

    <script>
        function updateTotal(rentPrice, deposit) {
            let days = document.getElementById('durationSelect').value;
            if(days) {
                let total = (parseFloat(rentPrice) * parseInt(days)) + parseFloat(deposit);
                document.getElementById('calcTotal').innerText = "₹" + total.toFixed(2);
                document.getElementById('pricePreview').style.display = 'block';
            }
        }
    </script>
<?php endif; ?>

<?php if(isset($order)): ?>
    <div class="card">
        <h1 style="font-size: 1.5rem; margin-bottom: 8px;">Dossier #<?= $order_id ?></h1>
        <div style="font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 24px;">
            Status: 
            <span class="badge <?= $order['payment_status']=='Paid'?'paid':'pending' ?>">
                <?= $order['payment_status']=='Paid'?'Secured':'Pending Payment' ?>
            </span>
        </div>
        
        <p style="font-size: 0.9rem; margin-bottom: 8px;">Anticipated Arrival: <span style="color:var(--text-primary);"><?= $delivery_date ?></span></p>
        <p style="font-size: 0.9rem; margin-bottom: 8px;">Method: <span style="color:var(--text-primary);"><?= htmlspecialchars($order['payment_method']) ?></span></p>
    </div>

    <div class="card">
        <h3>The Manifest</h3>
        <?php 
        $total=0; 
        while($i=mysqli_fetch_assoc($items)):
            $sub=($i['rent_price']*$i['rent_days'])+$i['deposit'];
            $total+=$sub;
        ?>
        <div class="item">
            <span style="font-size: 1.1rem; color: var(--text-primary); margin-bottom: 4px;"><?= htmlspecialchars($i['title']) ?></span>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Rent ₹<?= $i['rent_price'] ?> × <?= $i['rent_days'] ?> days + Deposit ₹<?= $i['deposit'] ?></span>
            <span style="font-family: 'Cormorant Garamond', serif; font-size: 1.2rem; color: var(--accent-gold); margin-top: 8px;">₹<?= number_format($sub,2) ?></span>
        </div>
        <?php endwhile; ?>
        
        <div class="total"><span>Total</span> <span>₹<?= number_format($total,2) ?></span></div>
    </div>

    <?php if($order['payment_status']=="Pending"): ?>
        <?php if($order['payment_method']=="Stripe"): ?>
            <div class="card" style="text-align: center;">
                <h3 style="margin-bottom: 8px;">Secure Digital Exchange</h3>
                <p style="font-family: 'Lora', serif; font-style: italic; color: var(--text-muted); margin-bottom: 24px;">Enter test credentials to finalize.</p>
                
                <?php if(isset($stripe_error)): ?>
                    <div style="color: #d49a9f; border: 1px solid #d49a9f; padding: 10px; margin-bottom: 20px; border-radius: 4px; background: rgba(109, 89, 122, 0.1);">
                        <?= $stripe_error ?>
                    </div>
                <?php endif; ?>

                <form id="payment-form" method="post" action="rent_book.php?order_id=<?= $order_id ?>">
                    <div id="card-element"></div>
                    <div id="card-errors" style="color: #d49a9f; margin-bottom:16px;"></div>
                    <button class="btn-gold" id="submit-button" style="margin-top:0;">Pay ₹<?= number_format($total,2) ?></button>
                </form>

                <script>
                    var stripe = Stripe('pk_test_51T4O7RRxklyVYWIVooRcsE4ptbaAJxRthKG2dMJ82vNW0W3jFZvs8AxcxyIPWT6xB4B4YcVReN5XlPqhYXDkQMnF00kZl4HM0G');
                    var elements = stripe.elements();
                    var style = {
                        base: { color: '#F4EFE6', fontFamily: '"Inter", sans-serif', fontSize: '16px', '::placeholder': { color: 'rgba(244, 239, 230, 0.4)' } }
                    };
                    var card = elements.create('card', {style: style});
                    card.mount('#card-element');

                    card.on('change', function(event) {
                        document.getElementById('card-errors').textContent = event.error ? event.error.message : '';
                    });

                    var form = document.getElementById('payment-form');
                    form.addEventListener('submit', function(event) {
                        event.preventDefault();
                        document.getElementById('submit-button').innerText = "Processing...";
                        stripe.createToken(card).then(function(result) {
                            if (result.error) {
                                document.getElementById('card-errors').textContent = result.error.message;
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
            </div>
        <?php else: ?>
            <div class="card" style="text-align: center;">
                <h3 style="color: var(--accent-gold); border:none; padding:0;">Request Confirmed</h3>
                <p style="color: var(--text-muted);">Payment will be collected upon arrival.</p>
                <?php mysqli_query($conn,"UPDATE orders SET status='Confirmed' WHERE id=$order_id"); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

<?php endif; ?>

<a href="home.php" class="back">Return to Gallery</a>

</div>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to BookNest | Your Literary Archive</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* --- Base Theme --- */
        :root {
            --bg-base: #020617;
            --bg-card: rgba(15, 23, 42, 0.7);
            --accent-gold: #C2A85A;
            --accent-hover: #d4bc72;
            --text-main: #F8FAFC;
            --text-muted: #94A3B8;
            --border-light: rgba(194, 168, 90, 0.2);
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-base);
            color: var(--text-main);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: radial-gradient(circle at top center, rgba(15, 23, 42, 1) 0%, var(--bg-base) 100%);
        }

        /* --- Header & Navbar --- */
        header {
            padding: 20px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--accent-gold);
            text-decoration: none;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .nav-links a {
            color: var(--text-main);
            text-decoration: none;
            margin-left: 30px;
            font-size: 0.95rem;
            transition: var(--transition);
        }

        .nav-links a:hover { color: var(--accent-gold); }

        /* --- Hero Section --- */
        .hero {
            text-align: center;
            padding: 80px 20px 60px;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            color: #fff;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.1rem;
            color: var(--text-muted);
            margin-bottom: 40px;
        }

        .btn-main {
            background: linear-gradient(135deg, var(--accent-gold), #e8d08f);
            color: #000;
            padding: 14px 32px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(194, 168, 90, 0.3);
            display: inline-block;
        }

        .btn-main:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(194, 168, 90, 0.5);
        }

        /* --- Modules / Portal Cards --- */
        .portals-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 20px 80px;
        }

        .section-title {
            text-align: center;
            color: var(--accent-gold);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 40px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-light);
            border-radius: 12px;
            padding: 35px 25px;
            text-align: center;
            backdrop-filter: blur(10px);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card:hover {
            transform: translateY(-5px);
            border-color: var(--accent-gold);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }

        .card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            color: #fff;
            margin-bottom: 15px;
        }

        .card p {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 25px;
            flex-grow: 1;
        }

        .card-links {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .card-links a {
            font-size: 0.85rem;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 6px;
            transition: var(--transition);
        }

        .link-login {
            color: var(--accent-gold);
            border: 1px solid var(--border-light);
            background: rgba(194, 168, 90, 0.05);
        }
        .link-login:hover { background: rgba(194, 168, 90, 0.15); border-color: var(--accent-gold); }

        .link-register {
            color: var(--text-main);
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.05);
        }
        .link-register:hover { background: rgba(255,255,255,0.1); border-color: #fff; }

        .link-guest {
            color: #10B981;
            border: 1px solid rgba(16, 185, 129, 0.3);
            background: rgba(16, 185, 129, 0.05);
            width: 100%;
            margin-bottom: 10px;
        }
        .link-guest:hover { background: rgba(16, 185, 129, 0.15); border-color: #10B981; }

        /* --- Footer --- */
        footer {
            margin-top: auto;
            text-align: center;
            padding: 40px 20px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        footer h4 { color: var(--text-main); margin-bottom: 10px; font-weight: 500;}
        footer p { color: var(--text-muted); font-size: 0.85rem; max-width: 800px; margin: 0 auto;}

        /* Responsive */
        @media (max-width: 768px) {
            header { padding: 15px 20px; flex-direction: column; gap: 15px; }
            .nav-links a { margin: 0 10px; }
            .hero h1 { font-size: 2.5rem; }
        }
    </style>
</head>
<body>

    <header>
        <a href="index.php" class="logo">BookNest</a>
        <div class="nav-links">
            <a href="about.php">About Us</a>
            <a href="home.php">Explore Books</a>
            <a href="contact.php">Contact Support</a>
        </div>
    </header>

    <section class="hero">
        <h1>Discover Your Next Great Read</h1>
        <p>Buy, rent, or sell books across the nation. Join a growing community of readers, authors, and vendors on BookNest's premium platform.</p>
        <a href="home.php" class="btn-main">Start Exploring as Guest</a>
    </section>

    <section class="portals-container">
        <h2 class="section-title">Select Your Portal</h2>
        
        <div class="grid">
            <div class="card">
                <div>
                    <h3>Readers</h3>
                    <p>Browse our vast collection, buy or rent books, and track your orders. No account needed to explore!</p>
                </div>
                <div>
                    <div class="card-links">
                        <a href="home.php" class="link-guest">🔍 Explore Library</a>
                    </div>
                    <div class="card-links">
                        <a href="login.php?role=customer" class="link-login">Login</a>
                        <a href="register.php?role=customer" class="link-register">Register</a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div>
                    <h3>Booksellers</h3>
                    <p>Open your digital storefront. Manage inventory, process orders, and earn through our secure platform.</p>
                </div>
                <div class="card-links">
                    <a href="login.php?role=seller" class="link-login">Login</a>
                    <a href="register.php?role=seller" class="link-register">Apply to Sell</a>
                </div>
            </div>

            <div class="card">
                <div>
                    <h3>Delivery Agents</h3>
                    <p>Manage your assigned pickups and deliveries. Ensure seamless logistics for our readers and sellers.</p>
                </div>
                <div class="card-links">
                    <a href="login.php?role=agent" class="link-login" style="width: 100%;">Agent Portal Login</a>
                </div>
            </div>

            <div class="card">
                <div>
                    <h3>Administration</h3>
                    <p>Oversee platform operations, manage user accounts, resolve disputes, and monitor financial transactions.</p>
                </div>
                <div class="card-links">
                    <a href="login.php?role=admin" class="link-login" style="width: 100%;">Admin Login</a>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <h4>About BookNest</h4>
        <p>BookNest is a comprehensive ecosystem designed for book lovers. Whether you're looking to declutter your shelves, find rare academic materials, or simply enjoy a good novel, we connect readers with trusted sellers and seamless delivery services.</p>
    </footer>

</body>
</html>
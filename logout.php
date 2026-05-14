<?php
session_start();
session_unset();
session_destroy();
// Seedha landing page par redirect
header("Location: index.php");
exit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Logging Out... | BookNest</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    
    <meta http-equiv="refresh" content="2.5;url=<?= $redirect_page ?>">
    
    <style>
        :root {
            --bg-base: #020617;
            --bg-card: rgba(15, 23, 42, 0.6);
            --accent-gold: #C2A85A;
            --text-primary: #F4EFE6;
            --border-subtle: rgba(194, 168, 90, 0.15);
        }

        body {
            background-color: var(--bg-base);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
        }

        body::after {
            content: ""; position: fixed; inset: 0;
            background: url("https://www.transparenttextures.com/patterns/paper-fibers.png");
            opacity: 0.04; pointer-events: none; z-index: -1; mix-blend-mode: overlay;
        }

        .auth-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            width: 100%;
            max-width: 440px;
            text-align: center; 
            padding: 60px 40px;
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h2 {
            font-family: 'Playfair Display', serif;
            color: var(--accent-gold);
            font-size: 2.2rem;
            margin: 0;
        }

        .loader {
            width: 40px; height: 40px; 
            border: 3px solid var(--border-subtle); 
            border-top: 3px solid var(--accent-gold); 
            border-radius: 50%; 
            animation: spin 1s linear infinite; 
            margin: 30px auto;
        }

        @keyframes spin { 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="auth-card">
        <h2>BookNest</h2>
        <p style="font-size: 1.1rem; margin-top: 20px;">Closing the archives securely...</p>
        <div class="loader"></div>
        <p style="color: var(--accent-gold); font-size: 0.85rem; letter-spacing: 1px; font-weight: 600;">
            SESSION ENDED
        </p>
    </div>
</body>
</html>
<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['user_id'])){
    die("Access Denied. Please login.");
}

$user_id = $_SESSION['user_id'];
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if(!$book_id) {
    die("
    <body style='background:#121826; color:#F4EFE6; font-family:sans-serif; text-align:center; padding-top:100px;'>
        <h2>No Manuscript Selected!</h2>
        <p>Please open your books from the <a href='my_ebook.php' style='color:#C2A85A;'>Digital Archives</a>.</p>
    </body>
    ");
}

/* ========================================================
   🟢 SMART SECURITY CHECK (Fixed for all Purchase types)
   ======================================================== */
// Hum database mein check karenge ki user ne is ID ki book kharidi hai
// aur wo book database mein 'ebook' category ki hai ya nahi.
$verify = mysqli_query($conn, "
    SELECT b.title, b.pdf_file 
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN books b ON oi.book_id = b.id
    WHERE o.user_id = $user_id 
    AND o.payment_status = 'Paid' 
    AND oi.book_id = $book_id 
    AND (oi.type = 'ebook' OR b.type = 'ebook' OR oi.type = 'buy' OR oi.type = 'rent')
    LIMIT 1
");

if(mysqli_num_rows($verify) == 0){
    die("
    <body style='background:#121826; color:#F4EFE6; font-family:sans-serif; text-align:center; padding-top:100px;'>
        <h2>Access Denied</h2>
        <p>You do not own this manuscript or payment is pending.</p>
        <p><a href='my_ebook.php' style='color:#C2A85A;'>Return to Digital Archives</a></p>
    </body>
    ");
}

$book = mysqli_fetch_assoc($verify);

// Check if PDF file exists in database
if(empty($book['pdf_file'])){
    die("
    <body style='background:#121826; color:#F4EFE6; font-family:sans-serif; text-align:center; padding-top:100px;'>
        <h2>File Unavailable</h2>
        <p>The digital file for this manuscript has not been uploaded yet.</p>
        <p><a href='my_ebook.php' style='color:#C2A85A;'>Return to Digital Archives</a></p>
    </body>
    ");
}

$pdf_path = "uploads/" . htmlspecialchars($book['pdf_file']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reading: <?= htmlspecialchars($book['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: #0a0e17; color: #F4EFE6; font-family: 'Inter', sans-serif; display: flex; flex-direction: column; height: 100vh; overflow: hidden;}
        
        /* Immersive Top Bar */
        .reader-nav {
            display: flex; justify-content: space-between; align-items: center;
            padding: 16px 30px; background: #121826; border-bottom: 1px solid rgba(194, 168, 90, 0.15);
            z-index: 10;
        }
        .book-title { font-family: 'Cormorant Garamond', serif; font-size: 1.4rem; font-style: italic; color: #C2A85A; }
        .close-btn { color: rgba(244, 239, 230, 0.6); text-decoration: none; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.1em; padding: 8px 16px; border: 1px solid rgba(244, 239, 230, 0.3); border-radius: 4px; transition: 0.3s; cursor: pointer; background: transparent; }
        .close-btn:hover { color: #C2A85A; border-color: #C2A85A; background: rgba(194, 168, 90, 0.05); }

        /* The PDF Viewer */
        .pdf-container { flex: 1; width: 100%; height: 100%; background: #1e293b; }
        iframe { width: 100%; height: 100%; border: none; }
        
        /* Audio Controls Wrapper */
        .nav-controls { display: flex; gap: 15px; align-items: center; }
    </style>
</head>
<body>

    <div class="reader-nav">
        <div class="book-title"><?= htmlspecialchars($book['title']) ?></div>
        
        <div class="nav-controls">
            <button id="play-btn" class="close-btn">Loading Audio...</button>
            <a href="javascript:window.close();" class="close-btn">Close Manuscript</a>
        </div>
    </div>

    <div class="pdf-container">
        <iframe src="<?= $pdf_path ?>#toolbar=0&navpanes=0&scrollbar=0"></iframe>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
    <script>
        // Setup PDF.js
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';

        const pdfUrl = '<?= $pdf_path ?>';
        const playBtn = document.getElementById('play-btn');
        let extractedText = "";
        let isPlaying = false;

        // Background function to extract text from the PDF
        async function extractPdfText() {
            try {
                const pdf = await pdfjsLib.getDocument(pdfUrl).promise;
                let text = "";
                
                // Read text from all pages
                for (let i = 1; i <= pdf.numPages; i++) {
                    const page = await pdf.getPage(i);
                    const textContent = await page.getTextContent();
                    const pageText = textContent.items.map(item => item.str).join(" ");
                    text += pageText + " ";
                }
                
                extractedText = text;
                playBtn.innerText = "Play Audio ▶️";
            } catch (error) {
                console.error("Error extracting text:", error);
                playBtn.innerText = "Audio Unavailable";
                playBtn.disabled = true;
            }
        }

        // Speech function (Play/Pause)
        function toggleSpeech() {
            if (!extractedText) {
                alert("Please wait, still extracting text from the PDF...");
                return;
            }

            if (window.speechSynthesis.speaking) {
                if (isPlaying) {
                    window.speechSynthesis.pause();
                    isPlaying = false;
                    playBtn.innerText = "Resume Audio ⏯️";
                } else {
                    window.speechSynthesis.resume();
                    isPlaying = true;
                    playBtn.innerText = "Pause Audio ⏸️";
                }
            } else {
                const utterance = new SpeechSynthesisUtterance(extractedText);
                
                // Cancel speech if user closes the window
                window.addEventListener('beforeunload', () => window.speechSynthesis.cancel());

                utterance.onend = () => {
                    isPlaying = false;
                    playBtn.innerText = "Play Audio ▶️";
                };

                window.speechSynthesis.speak(utterance);
                isPlaying = true;
                playBtn.innerText = "Pause Audio ⏸️";
            }
        }

        // Add click event to button
        playBtn.addEventListener('click', toggleSpeech);

        // Start text extraction when page loads
        extractPdfText();
    </script>
</body>
</html>
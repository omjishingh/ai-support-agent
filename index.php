<?php
session_start();
$config = require __DIR__ . '/config.php';
$appTitle = htmlspecialchars($config['app_title'], ENT_QUOTES, 'UTF-8');
$brand = htmlspecialchars($config['brand'] ?? 'PlasticShark', ENT_QUOTES, 'UTF-8');
$loggedIn = !empty($_SESSION['user_id']);
$userLabel = $loggedIn ? 'Account linked ✓' : 'Guest — email puchhenge verify ke liye';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $appTitle ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-icon">🦈</div>
                <div>
                    <h1><?= $brand ?></h1>
                    <p>AI Support</p>
                </div>
            </div>

            <button type="button" class="new-chat-btn" id="newChatBtn">
                <span>+</span> New chat
            </button>

            <div class="sidebar-section">
                <div class="model-badge"><?= $userLabel ?></div>
            </div>

            <div class="sidebar-footer">
                <p style="font-size:0.75rem;color:#8b95a8;line-height:1.5">
                    Deposits · Wallet · Orders<br>
                    Hinglish / Hindi / English
                </p>
            </div>
        </aside>

        <main class="chat-main">
            <header class="chat-header">
                <h2><?= $brand ?> Support</h2>
                <p>Deposit pending? Order issue? Koi bhi language mein likho — DB check karke jawab dunga.</p>
            </header>

            <div class="messages" id="messages">
                <div class="welcome" id="welcome">
                    <div class="welcome-icon">🦈</div>
                    <h3>PlasticShark Support</h3>
                    <p>Mera deposit pending hai, wallet balance, order status — sab check kar sakta hoon.</p>
                    <div class="suggestions">
                        <button type="button" class="suggestion" data-prompt="Mera deposit pending me hai, check karo">Deposit pending hai</button>
                        <button type="button" class="suggestion" data-prompt="Mera wallet balance kitna hai?">Wallet balance</button>
                        <button type="button" class="suggestion" data-prompt="Mere last order ka status batao">Order status</button>
                    </div>
                </div>
            </div>

            <form class="composer" id="chatForm">
                <div class="composer-box">
                    <textarea id="messageInput" rows="1" placeholder="Apni problem likho (Hinglish OK)..." autocomplete="off"></textarea>
                    <button type="submit" class="send-btn" id="sendBtn" aria-label="Send">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                    </button>
                </div>
            </form>
        </main>
    </div>
    <script src="assets/app.js?v=4"></script>
</body>
</html>

<?php
// PlasticShark site me embed karne ke liye — dashboard.php ke </body> se pehle:
// <script src="https://plasticshark.shop/chat/widget.js"></script>
header('Content-Type: application/javascript; charset=utf-8');
?>
(function () {
  if (document.getElementById('ps-ai-widget')) return;

  const btn = document.createElement('button');
  btn.id = 'ps-ai-widget';
  btn.textContent = '🦈 AI Support';
  btn.style.cssText = 'position:fixed;bottom:22px;right:22px;z-index:99999;padding:12px 18px;border:none;border-radius:999px;background:linear-gradient(135deg,#0ea5e9,#8b5cf6);color:#fff;font:600 14px Inter,sans-serif;cursor:pointer;box-shadow:0 8px 30px rgba(0,0,0,.35)';

  let open = false;
  let frame;

  btn.onclick = function () {
    if (!open) {
      frame = document.createElement('iframe');
      frame.src = '/chat/index.php';
      frame.style.cssText = 'position:fixed;bottom:80px;right:22px;width:400px;height:620px;max-width:calc(100vw - 24px);max-height:calc(100vh - 100px);border:none;border-radius:16px;z-index:99998;box-shadow:0 20px 60px rgba(0,0,0,.45)';
      document.body.appendChild(frame);
      open = true;
      btn.textContent = '✕ Close';
    } else {
      if (frame) frame.remove();
      open = false;
      btn.textContent = '🦈 AI Support';
    }
  };

  document.body.appendChild(btn);
})();

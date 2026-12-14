<!-- ================= PWA & DESIGN SYSTEM METADATA ================= -->
<link rel="manifest" href="manifest.json">

<!-- Verified Direction Contract Typography: Plus Jakarta Sans + JetBrains Mono -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="assets/css/carepulse-theme.css">

<!-- Android & Chrome Mobile App Theming -->
<meta name="mobile-web-app-capable" content="yes">
<meta name="application-name" content="Bhooma Medicare">
<meta name="theme-color" content="#182026">

<!-- Apple iOS Fullscreen & Icon Support -->
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Bhooma Medicare">
<link rel="apple-touch-icon" href="images/icons/apple-touch-icon.png">
<link rel="apple-touch-icon" sizes="152x152" href="images/icons/icon-152x152.png">
<link rel="apple-touch-icon" sizes="180x180" href="images/icons/apple-touch-icon.png">
<link rel="apple-touch-icon" sizes="192x192" href="images/icons/icon-192x192.png">

<!-- Standard & Retina Favicons -->
<link rel="icon" type="image/png" sizes="32x32" href="images/icons/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="16x16" href="images/icons/favicon-16x16.png">
<link rel="shortcut icon" href="favicon.ico">

<!-- Windows Tile Theming -->
<meta name="msapplication-TileColor" content="#182026">
<meta name="msapplication-TileImage" content="images/icons/icon-144x144.png">

<!-- Register Service Worker Early -->
<script>
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
      var baseDir = location.pathname.substring(0, location.pathname.lastIndexOf('/') + 1) || '/';
      var swUrl = baseDir + 'sw.js';
      navigator.serviceWorker.register(swUrl, { scope: baseDir })
        .then(function(reg) {
          reg.update();
        })
        .catch(function(err) {
          console.warn('[PWA] SW register notice:', err);
        });
    });
  }
</script>

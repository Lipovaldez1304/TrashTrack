<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
  <meta name="theme-color" content="#16a34a" />
  <meta name="mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="default" />
  <meta name="apple-mobile-web-app-title" content="TrashTrack" />
  <link rel="manifest" href="/manifest.json" />
  <link rel="apple-touch-icon" href="/images/icons/icon-192.png" />
  <title><?= esc($title ?? 'TrashTrack') ?></title>

  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" />
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" />
  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />

  <style>
    :root {
      --tt-green: #16a34a;
      --tt-green-dark: #15803d;
      --tt-red: #dc2626;
      --tt-blue: #2563eb;
      --tt-gray: #6b7280;
    }
    body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f8fafc; }
    .navbar-brand { font-weight: 700; font-size: 1.25rem; letter-spacing: -0.02em; }
    .navbar-brand span { color: #86efac; }
    #map { height: calc(100vh - 56px); width: 100%; }
    .map-hud {
      position: absolute;
      z-index: 1000;
      background: rgba(255,255,255,0.95);
      border-radius: 12px;
      padding: 8px 14px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.15);
      font-size: 13px;
      backdrop-filter: blur(8px);
    }
    .map-hud.top-left  { top: 70px; left: 10px; }
    .map-hud.top-right { top: 70px; right: 10px; }
    .map-hud.bottom-center {
      bottom: 20px; left: 50%;
      transform: translateX(-50%);
      min-width: 200px; text-align: center;
    }
    .status-dot {
      display: inline-block; width: 8px; height: 8px;
      border-radius: 50%; margin-right: 5px;
    }
    .status-dot.green  { background: var(--tt-green); }
    .status-dot.red    { background: var(--tt-red); }
    .status-dot.yellow { background: #f59e0b; animation: pulse-dot 1s infinite; }
    @keyframes pulse-dot {
      0%, 100% { opacity: 1; } 50% { opacity: 0.4; }
    }
    .location-toast {
      position: fixed; bottom: 80px; left: 50%; transform: translateX(-50%);
      z-index: 2000; min-width: 300px; max-width: 90vw;
      background: #1e293b; color: #fff;
      border-radius: 12px; padding: 12px 18px;
      font-size: 14px; box-shadow: 0 4px 20px rgba(0,0,0,0.3);
      display: flex; align-items: center; gap: 10px;
    }
    .location-toast .bi { font-size: 20px; color: #4ade80; flex-shrink: 0; }
    /* Pulsing "You are here" ring — defined globally so it loads before any JS */
    .you-are-here-pulse {
      border-radius: 50%; width: 18px; height: 18px;
      background: #2563eb; border: 3px solid white;
      box-shadow: 0 0 0 rgba(37,99,235,0.55);
      animation: you-pulse 1.8s ease-out infinite;
    }
    @keyframes you-pulse {
      0%   { box-shadow: 0 0 0 0    rgba(37,99,235,0.55); }
      70%  { box-shadow: 0 0 0 14px rgba(37,99,235,0);    }
      100% { box-shadow: 0 0 0 0    rgba(37,99,235,0);    }
    }
    /* Distance HUD "truck nearby" pulse */
    .animate-pulse { animation: hud-pulse 0.9s ease-in-out infinite alternate; }
    @keyframes hud-pulse { from { opacity:1; } to { opacity:0.45; } }
    .leaflet-popup-content-wrapper { border-radius: 10px; }
    .collect-btn {
      background: var(--tt-green); color: white; border: none;
      padding: 6px 16px; border-radius: 8px; font-weight: 600;
      cursor: pointer; margin-top: 6px; width: 100%;
    }
    .collect-btn:hover { background: var(--tt-green-dark); }
    .collect-btn:disabled { background: #9ca3af; cursor: default; }
    
    /* Premium GPS Blocker Overlay */
    .gps-blocker-overlay {
      position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
      background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      z-index: 99999; display: flex; align-items: center; justify-content: center;
      color: white; padding: 20px; font-family: 'Segoe UI', system-ui, sans-serif;
    }
    .gps-blocker-card {
      background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2);
      border-radius: 24px; padding: 2.5rem; max-width: 480px; width: 100%;
      text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
    .gps-blocker-icon {
      font-size: 4rem; margin-bottom: 1rem; display: inline-block;
      animation: pulse-gps 2s infinite alternate;
    }
    @keyframes pulse-gps {
      0% { transform: scale(1); filter: drop-shadow(0 0 5px rgba(74, 222, 128, 0.3)); }
      100% { transform: scale(1.1); filter: drop-shadow(0 0 20px rgba(74, 222, 128, 0.7)); }
    }
  </style>

  <?= $extraHead ?? '' ?>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-dark sticky-top px-3" style="background:var(--tt-green);">
  <a class="navbar-brand" href="/">
    <i class="bi bi-truck me-1"></i>Trash<span>Track</span>
  </a>
  <div class="d-flex align-items-center gap-2">
    <?php if (session()->get('logged_in')): ?>
      <span class="text-white-50 small d-none d-sm-inline">
        <?= esc(session()->get('name')) ?>
        <span class="badge bg-white text-success ms-1"><?= esc(session()->get('role')) ?></span>
      </span>
      <?php if (session()->get('role') === 'admin'): ?>
        <a href="/admin" class="btn btn-sm btn-light">Dashboard</a>
      <?php elseif (session()->get('role') === 'driver'): ?>
        <a href="/driver/map" class="btn btn-sm btn-light">My Route</a>
      <?php endif; ?>
      <a href="/logout" class="btn btn-sm btn-outline-light">Logout</a>
    <?php else: ?>
      <a href="/schedule" class="btn btn-sm btn-outline-light">Schedule</a>
      <a href="/login" class="btn btn-sm btn-light">Login</a>
    <?php endif; ?>
  </div>
</nav>

<?= $content ?? '' ?>

<!-- Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<?= $extraScripts ?? '' ?>

<!-- Service Worker Registration & GPS Blocker -->
<script>
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(reg => {
      console.log('[SW] Registered:', reg.scope);
    }).catch(err => console.warn('[SW] Registration failed:', err));
  }

  window.showGPSBlocker = function (roleName = 'User') {
    if (document.getElementById('gps-blocker-overlay')) return;
    
    const roleText = roleName.charAt(0).toUpperCase() + roleName.slice(1);
    
    const overlay = document.createElement('div');
    overlay.id = 'gps-blocker-overlay';
    overlay.className = 'gps-blocker-overlay';
    overlay.innerHTML = `
      <div class="gps-blocker-card">
        <div class="gps-blocker-icon">📍</div>
        <h3 class="fw-bold mb-3" style="color: #4ade80;">GPS Access Required</h3>
        <p style="color: #cbd5e1; font-size: 14.5px; line-height: 1.6; class="mb-4">
          TrashTrack requires access to your precise GPS location to function properly. 
          As a/an <strong>${roleText}</strong>, sharing your location is mandatory to access this view.
        </p>
        <p style="color: #94a3b8; font-size: 13px; margin-bottom: 2rem;">
          Please enable location services in your browser/device settings and reload the page.
        </p>
        <button onclick="window.location.reload()" class="btn btn-success w-100 py-3 fw-bold" style="
          background: #16a34a; border: none; border-radius: 12px;
          box-shadow: 0 10px 15px -3px rgba(22, 163, 74, 0.4);
        ">
          <i class="bi bi-arrow-clockwise me-2"></i>Enable & Refresh Page
        </button>
      </div>
    `;
    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
  };
</script>
</body>
</html>

<?php
$extraHead = '
<style>
  #map { height: calc(100vh - 56px); }
  #distance-hud { display: none; }
</style>
';
ob_start();
?>

<!-- Location Toast (shown before browser permission dialog) -->
<div class="location-toast" id="location-toast" style="display:none">
  <i class="bi bi-geo-alt-fill"></i>
  <div>
    <strong>Allow location access</strong><br>
    <span class="text-white-50 small">See how far the garbage truck is from you</span>
  </div>
  <button class="btn btn-sm btn-outline-light ms-auto" onclick="document.getElementById('location-toast').remove()">✕</button>
</div>

<!-- Map Container -->
<div class="position-relative">
  <!-- Today's Zone HUD (top left) -->
  <div class="map-hud top-left" id="zone-hud">
    <div class="fw-bold" id="zone-name">
      <span class="status-dot yellow"></span>Loading…
    </div>
    <div class="text-muted small" id="schedule-time"></div>
  </div>

  <!-- Truck Distance HUD (top right) -->
  <div class="map-hud top-right" id="distance-hud">
    <div class="text-muted small">Truck distance</div>
    <div class="fw-bold fs-6" id="distance-value">
      <i class="bi bi-truck text-success me-1"></i><span>—</span>
    </div>
  </div>

  <!-- Bin Legend (bottom center) -->
  <div class="map-hud bottom-center" id="legend-hud">
    <span class="me-3">
      <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#dc2626;margin-right:4px;vertical-align:middle;"></span>
      Uncollected
    </span>
    <span>
      <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#16a34a;margin-right:4px;vertical-align:middle;"></span>
      Collected
    </span>
    <span class="ms-3">
      <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#2563eb;margin-right:4px;vertical-align:middle;"></span>
      You
    </span>
  </div>

  <div id="map"></div>
</div>

<?php
$content = ob_get_clean();

// ── IMPORTANT: script order matters ──────────────────────────────────────────
// 1. TRASHTRACK config   (inline — must be FIRST so all scripts can read it)
// 2. map-resident.js     (creates window.trashMap)
// 3. geolocation.js      (waits for window.trashMap, then auto-requests GPS)
// 4. realtime.js         (waits for DOM ready, polls /api/map/today every 1s)

$extraScripts = '
<script>
  /* ── Global config — loaded BEFORE any other TrashTrack script ── */
  const TRASHTRACK = {
    role:             "' . esc(session()->get('role') ?? 'guest') . '",
    userId:           ' . (int)(session()->get('user_id') ?? 0) . ',
    loggedIn:         ' . (session()->get('logged_in') ? 'true' : 'false') . ',
    pollInterval:     1000,   /* 1-second polling for near-real-time truck updates */
    positionInterval: 1000,   /* driver posts GPS every 1 second                  */
    defaultLat:       7.3044,
    defaultLng:       125.6840,
    defaultZoom:      16,
  };
</script>
<script src="/js/map-resident.js"></script>
<script src="/js/geolocation.js"></script>
<script src="/js/realtime.js"></script>
';

echo view('layouts/main', compact('title', 'content', 'extraHead', 'extraScripts'));

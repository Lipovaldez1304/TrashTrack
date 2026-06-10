<?php
$extraHead = '<style>#map { height: calc(100vh - 56px); }</style>';
ob_start();
?>

<div class="position-relative">
  <!-- Route status HUD -->
  <div class="map-hud top-left" id="route-hud" style="max-width:220px">
    <?php if ($today_route): ?>
      <div class="fw-bold text-success"><i class="bi bi-truck me-1"></i>Active Route</div>
      <div class="small text-muted">Route #<?= esc($today_route['id']) ?> — <?= esc(date('M d', strtotime($today_route['date']))) ?></div>
      <div class="small mt-1">
        <span class="badge bg-<?= $today_route['status'] === 'in-progress' ? 'success' : 'warning' ?>">
          <?= esc($today_route['status']) ?>
        </span>
      </div>
    <?php else: ?>
      <div class="text-muted small"><i class="bi bi-calendar-x me-1"></i>No route today</div>
    <?php endif; ?>
  </div>

  <!-- Driver controls -->
  <div class="map-hud top-right" style="text-align:center">
    <div class="small text-muted mb-1">GPS Status</div>
    <div id="gps-status" class="fw-semibold small"><span class="status-dot yellow"></span>Waiting…</div>
    <hr class="my-2"/>
    <?php if ($today_route && $today_route['status'] === 'pending'): ?>
      <button class="btn btn-success btn-sm w-100" id="btn-start-route"
              onclick="startRoute(<?= (int)$today_route['id'] ?>)">
        <i class="bi bi-play-fill me-1"></i>Start Route
      </button>
    <?php elseif ($today_route && $today_route['status'] === 'in-progress'): ?>
      <button class="btn btn-danger btn-sm w-100" id="btn-end-route"
              onclick="endRoute(<?= (int)$today_route['id'] ?>)">
        <i class="bi bi-stop-fill me-1"></i>End Route
      </button>
    <?php endif; ?>
  </div>

  <!-- Progress HUD bottom -->
  <div class="map-hud bottom-center" id="progress-hud">
    <i class="bi bi-trash me-1 text-success"></i>
    <span id="bins-collected">0</span> / <span id="bins-total">0</span> bins collected
  </div>

  <div id="map"></div>
</div>

<?php
$content = ob_get_clean();

$routeId     = $today_route['id'] ?? 0;
$routeStatus = $today_route['status'] ?? 'none';

// ── IMPORTANT: TRASHTRACK config must be FIRST ────────────────────────────────
$extraScripts = '
<script>
  const TRASHTRACK = {
    role:             "driver",
    userId:           ' . (int)session()->get('user_id') . ',
    routeId:          ' . (int)$routeId . ',
    routeStatus:      "' . $routeStatus . '",
    pollInterval:     1000,   /* residents see bin updates every 1s  */
    positionInterval: 1000,   /* driver posts GPS every 1 second     */
    defaultLat:       7.3044,
    defaultLng:       125.6840,
    defaultZoom:      16,
  };
</script>
<script src="/js/map-driver.js"></script>
';

echo view('layouts/main', compact('title', 'content', 'extraHead', 'extraScripts'));

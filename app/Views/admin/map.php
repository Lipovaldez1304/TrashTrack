<?php
$extraHead = '<style>#map { height: calc(100vh - 100px); }</style>';
ob_start();
?>

<!-- Location Toast (shown before browser permission dialog) -->
<div class="location-toast" id="location-toast" style="display:none">
  <i class="bi bi-geo-alt-fill"></i>
  <div>
    <strong>Allow location access</strong><br>
    <span class="text-white-50 small">Center the map on your current location</span>
  </div>
  <button class="btn btn-sm btn-outline-light ms-auto" onclick="document.getElementById('location-toast').remove()">✕</button>
</div>

<div class="bg-light border-bottom px-3 py-2 d-flex align-items-center gap-2">
  <a href="/admin" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <strong>Admin Map</strong>
  <button class="btn btn-sm btn-success ms-2" id="btn-add-bin-mode" onclick="toggleAddBinMode()">
    <i class="bi bi-plus-circle me-1"></i>Add Bin Mode: <span id="add-mode-label">OFF</span>
  </button>
  <span class="text-muted small ms-2" id="add-bin-hint" style="display:none">
    <i class="bi bi-cursor-fill text-success"></i> Click anywhere on the map to place a bin
  </span>
  <div class="ms-auto">
    <select class="form-select form-select-sm" id="zone-filter" onchange="filterByZone(this.value)" style="min-width:160px">
      <option value="">All Zones</option>
      <?php foreach ($zones as $z): ?>
        <option value="<?= $z['id'] ?>"><?= esc($z['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="position-relative">
  <!-- Stats HUD -->
  <div class="map-hud top-right" id="stats-hud">
    <div class="fw-bold small text-success"><i class="bi bi-trash me-1"></i>Bin Markers</div>
    <div class="text-muted small">Total: <span id="bin-count">0</span></div>
    <div class="text-muted small">Active: <span id="bin-active">0</span></div>
  </div>

  <!-- Live truck HUD for admin -->
  <div class="map-hud top-left" id="truck-hud" style="min-width:160px">
    <div class="fw-bold small" id="zone-name"><span class="status-dot yellow"></span>Loading…</div>
    <div class="text-muted small" id="schedule-time"></div>
  </div>

  <div id="map"></div>
</div>

<!-- Add Bin Modal -->
<div class="modal fade" id="addBinModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Bin Marker</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Zone</label>
          <select class="form-select" id="new-bin-zone">
            <?php foreach ($zones as $z): ?>
              <option value="<?= $z['id'] ?>"><?= esc($z['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col">
            <label class="form-label">Latitude</label>
            <input type="text" class="form-control" id="new-bin-lat" readonly/>
          </div>
          <div class="col">
            <label class="form-label">Longitude</label>
            <input type="text" class="form-control" id="new-bin-lng" readonly/>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Label / Description</label>
          <input type="text" class="form-control" id="new-bin-label" placeholder="e.g. Corner Rizal & Mabini St"/>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" id="btn-save-bin" onclick="saveBin()">
          <i class="bi bi-check-circle me-1"></i>Save Bin
        </button>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();

// TRASHTRACK config FIRST, then scripts
$extraScripts = '
<script>
  const TRASHTRACK = {
    role:         "admin",
    userId:       ' . (int)session()->get('user_id') . ',
    defaultLat:   7.3044,
    defaultLng:   125.6840,
    defaultZoom:  16,
    pollInterval: 1000,   /* live truck + bin updates every 1 second */
  };
</script>
<script src="/js/realtime.js"></script>
<script src="/js/map-admin.js"></script>
<script src="/js/geolocation.js"></script>
';
echo view('layouts/main', compact('title', 'content', 'extraHead', 'extraScripts'));

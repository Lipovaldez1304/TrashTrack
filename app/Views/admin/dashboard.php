<?php
$extraHead = '<style>#dashboard-map { height: 600px; }</style>';
ob_start();
?>
<div class="container-fluid py-4">
  <div class="row mb-4">
    <div class="col">
      <h4 class="fw-bold"><i class="bi bi-speedometer2 me-2 text-success"></i>Dashboard</h4>
      <p class="text-muted mb-0">Today: <?= date('l, F j, Y') ?></p>
    </div>
    <div class="col-auto">
      <a href="/admin/routes" class="btn btn-outline-success"><i class="bi bi-plus-circle me-1"></i>New Route</a>
    </div>
  </div>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="display-6 fw-bold text-success"><?= $collected ?></div>
        <div class="text-muted small">Bins Collected Today</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="display-6 fw-bold text-danger"><?= $total_bins - $collected ?></div>
        <div class="text-muted small">Bins Pending</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm text-center p-3">
        <?php if ($today_route): ?>
          <div class="display-6 fw-bold text-<?= $today_route['status'] === 'in-progress' ? 'success' : 'warning' ?>">
            <i class="bi bi-truck"></i>
          </div>
          <div class="text-muted small">Route: <?= ucfirst(esc($today_route['status'])) ?></div>
        <?php else: ?>
          <div class="display-6 fw-bold text-secondary"><i class="bi bi-calendar-x"></i></div>
          <div class="text-muted small">No Route Today</div>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card border-0 shadow-sm text-center p-3">
        <div class="display-6 fw-bold text-info"><?= count($drivers) ?></div>
        <div class="text-muted small">Active Drivers</div>
      </div>
    </div>
  </div>

  <!-- Main Content: Left Panel + Live Map -->
  <div class="row g-3">
    <!-- Left Panel: Quick Actions & Drivers -->
    <div class="col-md-4">
      <!-- Quick Links -->
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <h6 class="card-title fw-bold"><i class="bi bi-calendar-week me-2 text-success"></i>Quick Actions</h6>
          <div class="list-group list-group-flush">
            <a href="/admin/schedule" class="list-group-item list-group-item-action">
              <i class="bi bi-calendar3 me-2"></i>Manage Schedules
            </a>
            <a href="/admin/map" class="list-group-item list-group-item-action">
              <i class="bi bi-map me-2"></i>Map & Bin Management
            </a>
            <a href="/admin/routes" class="list-group-item list-group-item-action">
              <i class="bi bi-signpost-split me-2"></i>Manage Routes
            </a>
            <a href="/admin/users" class="list-group-item list-group-item-action">
              <i class="bi bi-people me-2"></i>Manage Users
            </a>
            <a href="/admin/history" class="list-group-item list-group-item-action">
              <i class="bi bi-clock-history me-2"></i>Collection History
            </a>
          </div>
        </div>
      </div>

      <!-- Drivers -->
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h6 class="card-title fw-bold"><i class="bi bi-people me-2 text-success"></i>Drivers</h6>
          <?php if ($drivers): ?>
            <div class="table-responsive">
              <table class="table table-sm table-hover">
                <thead><tr><th>Name</th><th>Email</th></tr></thead>
                <tbody>
                  <?php foreach ($drivers as $d): ?>
                    <tr>
                      <td><?= esc($d['name']) ?></td>
                      <td><?= esc($d['email']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="text-muted small">No drivers added yet. <a href="/admin/users">Add one</a></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right Panel: Live Map -->
    <div class="col-md-8">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body p-0">
          <!-- Map Controls -->
          <div class="bg-light border-bottom px-3 py-2 d-flex align-items-center gap-2">
            <strong class="text-success"><i class="bi bi-map me-2"></i>Live Map</strong>
            <button class="btn btn-sm btn-success ms-2" id="btn-add-bin-mode" onclick="toggleAddBinMode()">
              <i class="bi bi-plus-circle me-1"></i>Add Bin Mode: <span id="add-mode-label">OFF</span>
            </button>
            <span class="text-muted small ms-2" id="add-bin-hint" style="display:none">
              <i class="bi bi-cursor-fill text-success"></i> Click anywhere on the map to place a bin
            </span>
            <select class="form-select form-select-sm ms-auto" id="zone-filter" onchange="filterByZone(this.value)" style="min-width:160px">
              <option value="">All Zones</option>
              <?php foreach ($zones as $z): ?>
                <option value="<?= $z['id'] ?>"><?= esc($z['name']) ?></option>
              <?php endforeach; ?>
            </select>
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

            <div id="dashboard-map"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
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
    pollInterval: 1000,
  };
</script>
<script src="/js/realtime.js"></script>
<script src="/js/map-admin.js"></script>';
echo view('layouts/main', compact('title', 'content', 'extraHead', 'extraScripts'));

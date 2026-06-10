<?php
ob_start();
?>
<div class="container-fluid py-4">
  <div class="row mb-4">
    <div class="col">
      <h4 class="fw-bold"><i class="bi bi-speedometer2 me-2 text-success"></i>Dashboard</h4>
      <p class="text-muted mb-0">Today: <?= date('l, F j, Y') ?></p>
    </div>
    <div class="col-auto">
      <a href="/admin/map" class="btn btn-success me-2"><i class="bi bi-map me-1"></i>Live Map</a>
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

  <!-- Quick Links -->
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm">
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
    </div>
    <div class="col-md-8">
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
  </div>
</div>

<?php
$content = ob_get_clean();
echo view('layouts/main', compact('title', 'content'));

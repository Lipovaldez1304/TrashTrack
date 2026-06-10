<?php
ob_start();
?>
<div class="container py-4">
  <div class="row mb-4">
    <div class="col d-flex align-items-center gap-2">
      <a href="/admin" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
      <h4 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-success"></i>Collection History</h4>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
      <div class="row align-items-center g-3 mb-4">
        <div class="col-md-6">
          <h5 class="fw-bold mb-0">Collection Log</h5>
          <p class="text-muted small mb-0">Showing the latest 200 trash bin collection logs.</p>
        </div>
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
            <input type="text" class="form-control bg-light border-start-0" id="search-log" placeholder="Filter by bin, zone, or driver name..." onkeyup="filterHistory()" />
          </div>
        </div>
      </div>

      <?php if (empty($history)): ?>
        <div class="text-center py-5 text-muted">
          <i class="bi bi-calendar-x display-4 mb-3"></i>
          <p>No garbage collections have been recorded yet.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle" id="history-table">
            <thead>
              <tr class="table-light">
                <th>Collection Time</th>
                <th>Bin Location</th>
                <th>Zone</th>
                <th>Collected By</th>
                <th>Route Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($history as $h): ?>
                <tr class="history-row">
                  <td class="fw-semibold text-dark">
                    <?= esc(date('Y-m-d H:i:s', strtotime($h['collected_at']))) ?>
                  </td>
                  <td>
                    <i class="bi bi-trash text-success me-1"></i>
                    <strong><?= esc($h['bin_label'] ?? 'Unknown Bin') ?></strong>
                    <div class="text-muted small">Bin ID: #<?= esc($h['bin_location_id']) ?></div>
                  </td>
                  <td>
                    <span class="badge bg-secondary py-1 px-2.5 small text-white"><?= esc($h['zone_name'] ?? 'General') ?></span>
                  </td>
                  <td>
                    <?php if ($h['driver_name']): ?>
                      <i class="bi bi-person me-1 text-muted"></i><?= esc($h['driver_name']) ?>
                    <?php else: ?>
                      <span class="text-muted italic small">System</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?= esc(date('M d, Y', strtotime($h['date']))) ?>
                    <div class="text-muted small">Route: #<?= esc($h['route_id']) ?></div>
                  </td>
                  <td>
                    <span class="badge bg-success py-2 px-3 fw-semibold text-white">
                      <?= ucfirst(esc($h['status'])) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
function filterHistory() {
  const query = document.getElementById('search-log').value.toLowerCase();
  const rows = document.querySelectorAll('.history-row');

  rows.forEach(row => {
    const text = row.innerText.toLowerCase();
    if (text.includes(query)) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  });
}
</script>
<?php
$content = ob_get_clean();
echo view('layouts/main', compact('title', 'content'));

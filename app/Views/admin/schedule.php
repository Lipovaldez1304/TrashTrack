<?php ob_start(); ?>
<div class="container-fluid py-4">
  <div class="row mb-4 align-items-center">
    <div class="col">
      <h4 class="fw-bold"><i class="bi bi-calendar-week me-2 text-success"></i>Collection Schedule</h4>
    </div>
    <div class="col-auto">
      <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
        <i class="bi bi-plus-circle me-1"></i>Add Schedule
      </button>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-success">
            <tr>
              <th>Day</th><th>Zone</th><th>Time</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($schedule): ?>
              <?php foreach ($schedule as $s): ?>
                <tr>
                  <td><strong><?= esc($s['day_of_week']) ?></strong></td>
                  <td><?= esc($s['zone_name']) ?></td>
                  <td><?= date('g:i A', strtotime($s['collection_time'])) ?></td>
                  <td>
                    <span class="badge bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>">
                      <?= $s['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-outline-danger"
                            onclick="deleteSchedule(<?= $s['id'] ?>)">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-center text-muted py-4">No schedules yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Add Schedule Modal -->
<div class="modal fade" id="addScheduleModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Add Collection Schedule</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Zone</label>
          <select class="form-select" id="sched-zone">
            <?php foreach ($zones as $z): ?>
              <option value="<?= $z['id'] ?>"><?= esc($z['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Day of Week</label>
          <select class="form-select" id="sched-day">
            <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
              <option><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Collection Time</label>
          <input type="time" class="form-control" id="sched-time" value="07:00"/>
        </div>
        <div class="mb-3">
          <label class="form-label">Assign Driver</label>
          <select class="form-select" id="sched-driver">
            <option value="">— Unassigned —</option>
            <?php foreach ($drivers as $d): ?>
              <option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" onclick="saveSchedule()">Save</button>
      </div>
    </div>
  </div>
</div>

<script>
async function saveSchedule() {
  const res = await fetch('/api/admin/schedule', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
      zone_id: document.getElementById('sched-zone').value,
      day_of_week: document.getElementById('sched-day').value,
      collection_time: document.getElementById('sched-time').value + ':00',
    })
  });
  if (res.ok) location.reload();
  else alert('Error saving schedule');
}
function deleteSchedule(id) {
  if (!confirm('Delete this schedule?')) return;
  fetch('/api/admin/schedule/' + id, { method: 'DELETE' }).then(() => location.reload());
}
</script>

<?php
$content = ob_get_clean();
echo view('layouts/main', compact('title', 'content'));

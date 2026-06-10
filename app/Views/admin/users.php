<?php
ob_start();
?>
<div class="container py-4">
  <div class="row mb-4">
    <div class="col d-flex align-items-center gap-2">
      <a href="/admin" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
      <h4 class="fw-bold mb-0"><i class="bi bi-people me-2 text-success"></i>Manage Users</h4>
    </div>
  </div>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Left Column: Create User Form -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm p-4">
        <h5 class="fw-bold mb-4 text-success"><i class="bi bi-person-plus me-2"></i>Create New User</h5>
        
        <form method="POST" action="/admin/users/create">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Full Name</label>
            <input type="text" class="form-control" name="name" placeholder="e.g. John Doe" required />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Email Address</label>
            <input type="email" class="form-control" name="email" placeholder="e.g. john@example.com" required />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Password</label>
            <input type="password" class="form-control" name="password" placeholder="••••••••" required />
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">User Role</label>
            <select class="form-select" name="role" required>
              <option value="resident">Resident (Public User)</option>
              <option value="driver">Garbage Truck Driver</option>
              <option value="admin">Administrator</option>
            </select>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Home/Work Address</label>
            <textarea class="form-control" name="address" rows="2" placeholder="e.g. 456 Elm Street"></textarea>
          </div>

          <button type="submit" class="btn btn-success w-100 py-2.5 fw-semibold">
            <i class="bi bi-person-check me-2"></i>Register User
          </button>
        </form>
      </div>
    </div>

    <!-- Right Column: User Directory -->
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-4"><i class="bi bi-card-list me-2 text-success"></i>User Directory</h5>

          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr class="table-light">
                  <th>Name</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Address</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                  <?php
                    $roleColor = 'primary';
                    if ($u['role'] === 'admin')  $roleColor = 'danger';
                    if ($u['role'] === 'driver') $roleColor = 'success';
                  ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-dark"><?= esc($u['name']) ?></div>
                      <small class="text-muted">ID: #<?= esc($u['id']) ?></small>
                    </td>
                    <td><?= esc($u['email']) ?></td>
                    <td>
                      <span class="badge bg-<?= $roleColor ?> py-1.5 px-3 fw-semibold text-white">
                        <?= ucfirst(esc($u['role'])) ?>
                      </span>
                    </td>
                    <td>
                      <span class="small text-muted"><?= esc($u['address'] ?: 'N/A') ?></span>
                    </td>
                    <td class="text-end">
                      <!-- Disable self deletion -->
                      <?php if ((int)$u['id'] !== (int)session()->get('user_id')): ?>
                        <form method="POST" action="/admin/users/delete/<?= $u['id'] ?>" onsubmit="return confirm('Are you sure you want to delete this user? This action is irreversible.');" class="d-inline">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      <?php else: ?>
                        <span class="badge bg-secondary py-1.5 px-3 small text-white">You</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
echo view('layouts/main', compact('title', 'content'));

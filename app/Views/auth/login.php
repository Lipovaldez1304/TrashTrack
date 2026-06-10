<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <meta name="theme-color" content="#16a34a"/>
  <link rel="manifest" href="/manifest.json"/>
  <title>Login — TrashTrack</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css"/>
  <style>
    body { background: linear-gradient(135deg, #14532d 0%, #16a34a 60%, #4ade80 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
    .login-card { background: white; border-radius: 20px; padding: 2.5rem 2rem; box-shadow: 0 20px 60px rgba(0,0,0,0.2); max-width: 400px; width: 100%; }
    .brand-icon { font-size: 3rem; }
    .btn-login { background: #16a34a; border: none; font-weight: 600; padding: .75rem; border-radius: 10px; }
    .btn-login:hover { background: #15803d; }
    .demo-creds { background: #f0fdf4; border-radius: 10px; padding: 12px; font-size: 13px; }
    .demo-creds code { color: #15803d; }
  </style>
</head>
<body>
<div class="login-card">
  <div class="text-center mb-4">
    <div class="brand-icon">🚛</div>
    <h2 class="fw-bold mt-2" style="color:#15803d">TrashTrack</h2>
    <p class="text-muted small">Garbage Collection Monitoring System</p>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
      <i class="bi bi-exclamation-circle me-2"></i><?= esc($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <form method="POST" action="/login">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label fw-semibold">Email Address</label>
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required autofocus/>
      </div>
    </div>
    <div class="mb-4">
      <label class="form-label fw-semibold">Password</label>
      <div class="input-group">
        <span class="input-group-text"><i class="bi bi-lock"></i></span>
        <input type="password" name="password" class="form-control" placeholder="••••••••" required/>
      </div>
    </div>
    <button type="submit" class="btn btn-login btn-success w-100 text-white">
      <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
    </button>
  </form>

  <div class="demo-creds mt-4">
    <div class="fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i>Demo Accounts</div>
    <div>Admin: <code>admin@trashtrack.local</code> / <code>admin123</code></div>
    <div>Driver: <code>driver@trashtrack.local</code> / <code>driver123</code></div>
    <div>Resident: <code>resident@trashtrack.local</code> / <code>resident123</code></div>
  </div>

  <div class="text-center mt-3">
    <a href="/" class="text-muted small"><i class="bi bi-map me-1"></i>View live map without login</a>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>

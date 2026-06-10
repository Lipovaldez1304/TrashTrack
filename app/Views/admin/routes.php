<?php
ob_start();
?>
<div class="container py-4">
  <div class="row mb-4">
    <div class="col d-flex align-items-center gap-2">
      <a href="/admin" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
      <h4 class="fw-bold mb-0"><i class="bi bi-signpost-split me-2 text-success"></i>Manage Routes</h4>
    </div>
  </div>

  <div class="row g-4">
    <!-- Left Column: Create Route Form -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm p-4">
        <h5 class="fw-bold mb-4 text-success"><i class="bi bi-plus-circle me-2"></i>Create New Route</h5>
        
        <form id="create-route-form" onsubmit="event.preventDefault(); submitCreateRoute();">
          <div class="mb-3">
            <label class="form-label fw-semibold">Select Schedule</label>
            <select class="form-select" id="route-schedule" required>
              <option value="">-- Choose Schedule --</option>
              <?php foreach ($schedules as $s): ?>
                <option value="<?= $s['id'] ?>">
                  <?= esc($s['day_of_week']) ?> — <?= esc($s['zone_name']) ?> (<?= esc($s['collection_time']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Choose which recurring schedule to launch as a live route today.</div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Route Date</label>
            <input type="date" class="form-control" id="route-date" value="<?= date('Y-m-d') ?>" required />
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Assign Driver</label>
            <select class="form-select" id="route-driver">
              <option value="">-- Unassigned --</option>
              <?php foreach ($drivers as $d): ?>
                <option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="btn btn-success w-100 py-2.5 fw-semibold" id="btn-submit">
            <i class="bi bi-check-circle me-2"></i>Launch Route
          </button>
        </form>
      </div>
    </div>

    <!-- Right Column: Map and Route Directory -->
    <div class="col-lg-8">
      <!-- Map Section -->
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-3"><i class="bi bi-map me-2 text-success"></i>Route Map</h5>
          <div class="alert alert-info small mb-3">
            <i class="bi bi-info-circle me-2"></i>
            Click on the map to set <strong>Start Point</strong> (green marker), then click again to set <strong>End Point</strong> (red marker). The route will be automatically drawn.
          </div>
          <div id="route-map" style="height: 400px; width: 100%; border-radius: 8px;"></div>
          <div class="mt-3">
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Start Location</label>
                <input type="text" class="form-control form-control-sm" id="start-location" placeholder="Click map to set start" readonly />
                <input type="hidden" id="start-lat" />
                <input type="hidden" id="start-lng" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">End Location</label>
                <input type="text" class="form-control form-control-sm" id="end-location" placeholder="Click map to set end" readonly />
                <input type="hidden" id="end-lat" />
                <input type="hidden" id="end-lng" />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Route Directory -->
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-4"><i class="bi bi-list-task me-2 text-success"></i>Route Directory</h5>

          <?php if (empty($routes)): ?>
            <div class="text-center py-5 text-muted">
              <i class="bi bi-slash-circle display-4 mb-3"></i>
              <p>No routes have been created yet. Launch one using the form on the left.</p>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead>
                  <tr class="table-light">
                    <th>ID</th>
                    <th>Date</th>
                    <th>Zone Schedule</th>
                    <th>Driver</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($routes as $r): ?>
                    <?php
                      $statusColor = 'warning';
                      if ($r['status'] === 'in-progress') $statusColor = 'primary';
                      if ($r['status'] === 'completed')   $statusColor = 'success';
                    ?>
                    <tr>
                      <td class="fw-bold">#<?= esc($r['id']) ?></td>
                      <td><?= esc(date('M d, Y', strtotime($r['date']))) ?></td>
                      <td>
                        <div class="fw-semibold text-dark"><?= esc($r['zone_name'] ?? 'No Zone') ?></div>
                        <div class="text-muted small"><?= esc($r['day_of_week'] ?? 'Unscheduled') ?></div>
                      </td>
                      <td>
                        <?php if ($r['driver_name']): ?>
                          <i class="bi bi-person me-1 text-muted"></i><?= esc($r['driver_name']) ?>
                        <?php else: ?>
                          <span class="text-muted italic small"><i class="bi bi-exclamation-triangle me-1"></i>Unassigned</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="badge bg-<?= $statusColor ?> py-2 px-3 fw-semibold text-white">
                          <?= ucfirst(esc($r['status'])) ?>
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
  </div>
</div>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

<script>
// Leaflet JS
const leafletScript = document.createElement('script');
leafletScript.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
leafletScript.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
leafletScript.crossOrigin = '';
document.head.appendChild(leafletScript);

leafletScript.onload = function() {
  initMap();
};

let map;
let startMarker = null;
let endMarker = null;
let routePolyline = null;
let clickCount = 0;

function initMap() {
  // Initialize map centered on a default location (Philippines)
  map = L.map('route-map').setView([7.0731, 125.6129], 13);

  // Add OpenStreetMap tiles
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
  }).addTo(map);

  // Add click handler
  map.on('click', onMapClick);
}

function onMapClick(e) {
  const lat = e.latlng.lat;
  const lng = e.latlng.lng;

  if (clickCount === 0) {
    // Set start point
    if (startMarker) {
      map.removeLayer(startMarker);
    }
    
    startMarker = L.marker([lat, lng], {
      icon: L.divIcon({
        className: 'custom-div-icon',
        html: '<div style="background-color: #28a745; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>',
        iconSize: [20, 20],
        iconAnchor: [10, 10]
      })
    }).addTo(map);
    
    document.getElementById('start-lat').value = lat;
    document.getElementById('start-lng').value = lng;
    
    // Get place name using reverse geocoding
    getPlaceName(lat, lng, 'start-location');
    
    clickCount = 1;
  } else if (clickCount === 1) {
    // Set end point
    if (endMarker) {
      map.removeLayer(endMarker);
    }
    
    endMarker = L.marker([lat, lng], {
      icon: L.divIcon({
        className: 'custom-div-icon',
        html: '<div style="background-color: #dc3545; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>',
        iconSize: [20, 20],
        iconAnchor: [10, 10]
      })
    }).addTo(map);
    
    document.getElementById('end-lat').value = lat;
    document.getElementById('end-lng').value = lng;
    
    // Get place name using reverse geocoding
    getPlaceName(lat, lng, 'end-location');
    
    // Draw route polyline
    if (startMarker && endMarker) {
      if (routePolyline) {
        map.removeLayer(routePolyline);
      }
      
      const startLat = document.getElementById('start-lat').value;
      const startLng = document.getElementById('start-lng').value;
      
      routePolyline = L.polyline([
        [startLat, startLng],
        [lat, lng]
      ], {
        color: '#007bff',
        weight: 4,
        opacity: 0.7
      }).addTo(map);
      
      // Fit map to show entire route
      map.fitBounds(routePolyline.getBounds(), { padding: [50, 50] });
    }
    
    clickCount = 2;
  } else {
    // Reset and start over
    if (startMarker) map.removeLayer(startMarker);
    if (endMarker) map.removeLayer(endMarker);
    if (routePolyline) map.removeLayer(routePolyline);
    
    startMarker = null;
    endMarker = null;
    routePolyline = null;
    
    document.getElementById('start-lat').value = '';
    document.getElementById('start-lng').value = '';
    document.getElementById('end-lat').value = '';
    document.getElementById('end-lng').value = '';
    document.getElementById('start-location').value = '';
    document.getElementById('end-location').value = '';
    
    clickCount = 0;
    
    // Set new start point
    onMapClick(e);
  }
}

async function getPlaceName(lat, lng, elementId) {
  try {
    const response = await fetch(
      `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`,
      {
        headers: {
          'Accept-Language': 'en-US,en;q=0.9'
        }
      }
    );
    
    const data = await response.json();
    
    if (data.display_name) {
      // Extract a shorter, more readable location name
      let placeName = data.display_name;
      const parts = placeName.split(',');
      if (parts.length > 3) {
        placeName = parts.slice(0, 3).join(',');
      }
      document.getElementById(elementId).value = placeName;
    }
  } catch (error) {
    console.error('Error getting place name:', error);
    document.getElementById(elementId).value = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
  }
}

async function submitCreateRoute() {
  const scheduleId = document.getElementById('route-schedule').value;
  const date = document.getElementById('route-date').value;
  const driverId = document.getElementById('route-driver').value;
  const startLat = document.getElementById('start-lat').value;
  const startLng = document.getElementById('start-lng').value;
  const endLat = document.getElementById('end-lat').value;
  const endLng = document.getElementById('end-lng').value;
  const startLocation = document.getElementById('start-location').value;
  const endLocation = document.getElementById('end-location').value;
  const btn = document.getElementById('btn-submit');

  if (!scheduleId || !date) {
    alert('Please fill in all required fields.');
    return;
  }

  if (!startLat || !startLng || !endLat || !endLng) {
    alert('Please set both start and end points on the map.');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Launching…';

  try {
    const res = await fetch('/api/admin/route', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        schedule_id: parseInt(scheduleId),
        date: date,
        driver_id: driverId ? parseInt(driverId) : 0,
        start_lat: parseFloat(startLat),
        start_lng: parseFloat(startLng),
        end_lat: parseFloat(endLat),
        end_lng: parseFloat(endLng),
        start_location: startLocation,
        end_location: endLocation
      })
    });
    const json = await res.json();
    
    if (json.success) {
      window.location.reload();
    } else {
      alert(json.message || 'Failed to create route.');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check-circle me-2"></i>Launch Route';
    }
  } catch (err) {
    alert('Network error. Please try again.');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle me-2"></i>Launch Route';
  }
}
</script>
<?php
$content = ob_get_clean();
echo view('layouts/main', compact('title', 'content'));

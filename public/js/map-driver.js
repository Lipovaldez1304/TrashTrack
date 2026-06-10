/**
 * map-driver.js — TrashTrack
 * Driver-side map: real-time GPS tracking + bin collection.
 *
 * Key behaviours:
 *  - watchPosition fires as fast as the phone allows (high-accuracy)
 *  - Position is POSTed to /api/truck/position every 1 second
 *  - Duplicate GPS fixes (< 1 m movement) are skipped to save bandwidth
 *  - Polyline is APPENDED (not redrawn) on every GPS fix
 *  - Bin markers rendered once; only status changes trigger re-render
 *  - Page Visibility API pauses POST interval when tab is hidden
 */

(function initDriverMap() {

  // ── Config ──────────────────────────────────────────────────────────────────
  const ROUTE_ID          = TRASHTRACK.routeId        || 0;
  const POSITION_INTERVAL = TRASHTRACK.positionInterval || 1000;  // 1 second default
  const MIN_MOVE_METRES   = 1.0;   // skip POST if driver hasn't moved this far

  // ── State ───────────────────────────────────────────────────────────────────
  let driverLat       = null;
  let driverLng       = null;
  let lastPostedLat   = null;   // last lat we actually sent to the server
  let lastPostedLng   = null;
  let posInterval     = null;
  let watchId         = null;
  let binStatusCache  = {};     // binId → status  (prevents unnecessary re-render)
  let polylinePoints  = [];     // [lat, lng] array for the driver's path line

  // ── Leaflet map init ────────────────────────────────────────────────────────
  const map = L.map('map', {
    center: [TRASHTRACK.defaultLat, TRASHTRACK.defaultLng],
    zoom:   TRASHTRACK.defaultZoom,
    zoomControl: true,
  });

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  // Expose globally so realtime.js (running on admin map) can share state
  window.trashMap         = map;
  window.truckMarker      = null;
  window.binMarkers       = {};
  window.traveledPolyline = null;
  window.latestTruckPos   = null;

  // ── Inject truck-bounce keyframe once ──────────────────────────────────────
  if (!document.getElementById('tt-anim-style')) {
    const s = document.createElement('style');
    s.id = 'tt-anim-style';
    s.textContent = `
      @keyframes truck-bounce {
        from { transform: translateY(0); }
        to   { transform: translateY(-4px); }
      }`;
    document.head.appendChild(s);
  }

  // ── Driver truck icon (created once, reused) ────────────────────────────────
  const driverTruckIcon = L.divIcon({
    className: '',
    html: `<div style="font-size:32px;
                       animation:truck-bounce 0.6s infinite alternate;
                       filter:drop-shadow(0 3px 6px rgba(0,0,0,0.4))">🚛</div>`,
    iconSize:   [36, 36],
    iconAnchor: [18, 30],
    popupAnchor:[0, -32],
  });

  // ── Haversine distance helper (metres) ──────────────────────────────────────
  function haversineM(lat1, lng1, lat2, lng2) {
    const R  = 6371000;
    const p1 = lat1 * Math.PI / 180, p2 = lat2 * Math.PI / 180;
    const dp = (lat2 - lat1) * Math.PI / 180;
    const dl = (lng2 - lng1) * Math.PI / 180;
    const a  = Math.sin(dp / 2) ** 2 + Math.cos(p1) * Math.cos(p2) * Math.sin(dl / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  // ── GPS: watchPosition — fires as fast as device allows ────────────────────
  if (!('geolocation' in navigator)) {
    updateGPSStatus('❌ GPS not supported on this device', 'danger');
    if (typeof window.showGPSBlocker === 'function') {
      window.showGPSBlocker('driver');
    }
  } else {
    watchId = navigator.geolocation.watchPosition(
      (pos) => {
        driverLat = pos.coords.latitude;
        driverLng = pos.coords.longitude;

        // Update driver's own truck marker + polyline immediately
        updateDriverMarker(driverLat, driverLng);
        window.latestTruckPos = { lat: driverLat, lng: driverLng };
        updateGPSStatus(
          `✅ GPS Active (±${Math.round(pos.coords.accuracy)} m)`, 'success'
        );
      },
      (err) => {
        updateGPSStatus(`⚠️ ${err.message}`, 'warning');
        if (typeof window.showGPSBlocker === 'function') {
          window.showGPSBlocker('driver');
        }
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 1000 }
    );
  }

  // ── Start position-posting loop ─────────────────────────────────────────────
  if (ROUTE_ID && TRASHTRACK.routeStatus === 'in-progress') {
    startPositionPosting();
  }

  function startPositionPosting() {
    if (posInterval) clearInterval(posInterval);
    posInterval = setInterval(async () => {
      if (!driverLat || !driverLng || !ROUTE_ID) return;

      // Skip if we haven't moved at least MIN_MOVE_METRES since last POST
      if (lastPostedLat !== null) {
        const moved = haversineM(lastPostedLat, lastPostedLng, driverLat, driverLng);
        if (moved < MIN_MOVE_METRES) return;
      }

      try {
        const res = await fetch('/api/truck/position', {
          method:  'POST',
          headers: { 'Content-Type': 'application/json' },
          body:    JSON.stringify({ lat: driverLat, lng: driverLng, route_id: ROUTE_ID }),
        });
        if (res.ok) {
          lastPostedLat = driverLat;
          lastPostedLng = driverLng;
        }
      } catch (_) { /* offline — try next tick */ }
    }, POSITION_INTERVAL);
  }

  // ── Update driver's marker + polyline ───────────────────────────────────────
  function updateDriverMarker(lat, lng) {
    // Append to polyline points array
    polylinePoints.push([lat, lng]);

    if (!window.truckMarker) {
      window.truckMarker = L.marker([lat, lng], {
        icon: driverTruckIcon,
        zIndexOffset: 1000,
      })
        .addTo(map)
        .bindPopup('<strong>🚛 Your Location</strong>');
      map.setView([lat, lng], TRASHTRACK.defaultZoom);
    } else {
      window.truckMarker.setLatLng([lat, lng]);
    }

    // Append new point to polyline (never redraw from scratch)
    if (!window.traveledPolyline) {
      window.traveledPolyline = L.polyline(polylinePoints, {
        color: '#2563eb', weight: 4, opacity: 0.75,
      }).addTo(map);
    } else {
      const lls = window.traveledPolyline.getLatLngs();
      lls.push(L.latLng(lat, lng));
      window.traveledPolyline.setLatLngs(lls);
    }
  }

  // ── Load & render bins (called once, then refreshes only changed markers) ───
  let binLoadTimer = null;

  async function loadBins() {
    try {
      const res  = await fetch('/api/map/today', { cache: 'no-store' });
      const json = await res.json();
      if (!json.success || !json.data.bins) return;

      const bins = json.data.bins;

      // Update totals in progress HUD
      const totalEl     = document.getElementById('bins-total');
      const collectedEl = document.getElementById('bins-collected');
      if (totalEl) totalEl.textContent = bins.length;

      let collected = 0;
      bins.forEach(bin => {
        if (bin.status === 'collected') collected++;

        // Only re-render if status changed (or first render)
        if (binStatusCache[bin.id] !== bin.status) {
          binStatusCache[bin.id] = bin.status;
          renderDriverBin(bin);
        }
      });

      if (collectedEl) collectedEl.textContent = collected;
    } catch (e) {
      console.warn('[Driver] loadBins failed:', e);
    }
  }

  function renderDriverBin(bin) {
    const isCollected = (bin.status === 'collected');
    const color       = isCollected ? '#16a34a' : '#dc2626';

    const icon = L.divIcon({
      className: '',
      html: `<div style="
        width:26px; height:26px; border-radius:50%;
        background:${color}; border:3px solid white;
        box-shadow:0 2px 8px rgba(0,0,0,0.4);
        display:flex; align-items:center; justify-content:center;
        font-size:12px; color:white; font-weight:bold;">
        ${isCollected ? '✓' : '🗑'}
      </div>`,
      iconSize:   [26, 26],
      iconAnchor: [13, 13],
      popupAnchor:[0, -16],
    });

    const collectBtn = isCollected
      ? `<button class="collect-btn" disabled>✅ Already Collected</button>`
      : `<button class="collect-btn" id="collect-${bin.id}"
           onclick="collectBin(${bin.id}, ${ROUTE_ID})">
           🗑️ Mark as Collected
         </button>`;

    const popupHtml = `
      <div style="min-width:190px">
        <strong>${bin.label}</strong><br>
        <span class="badge" style="background:${color};color:white;padding:3px 8px">
          ${isCollected ? 'Collected' : 'Pending'}
        </span>
        ${bin.collected_at
          ? `<br><small class="text-muted">${bin.collected_at}</small>`
          : ''}
        <div class="mt-2">${collectBtn}</div>
      </div>`;

    if (window.binMarkers[bin.id]) {
      window.binMarkers[bin.id].setIcon(icon);
      window.binMarkers[bin.id].setPopupContent(popupHtml);
    } else {
      window.binMarkers[bin.id] = L.marker([bin.lat, bin.lng], { icon })
        .addTo(map)
        .bindPopup(popupHtml, { maxWidth: 230 });
    }
  }

  // ── Collect a bin ──────────────────────────────────────────────────────────
  window.collectBin = async function (binId, routeId) {
    const btn = document.getElementById(`collect-${binId}`);
    if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

    try {
      const res = await fetch('/api/bin/collect', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ bin_location_id: binId, route_id: routeId }),
      });

      if (res.ok) {
        // Immediately flip the marker to green without waiting for next poll
        const marker = window.binMarkers[binId];
        const latlng = marker ? marker.getLatLng() : null;
        binStatusCache[binId] = 'collected';   // update cache so loadBins skips it
        renderDriverBin({
          id:           binId,
          status:       'collected',
          collected_at: new Date().toLocaleTimeString(),
          lat:          latlng?.lat ?? 0,
          lng:          latlng?.lng ?? 0,
          label:        marker?.getPopup()?.getContent()
                          ?.match(/<strong>(.*?)<\/strong>/)?.[1] ?? `Bin #${binId}`,
        });

        const prog = document.getElementById('bins-collected');
        if (prog) prog.textContent = parseInt(prog.textContent || 0) + 1;

        map.closePopup();
      } else {
        if (btn) { btn.disabled = false; btn.textContent = '🗑️ Mark as Collected'; }
        alert('Failed to save. Please try again.');
      }
    } catch (_) {
      if (btn) { btn.disabled = false; btn.textContent = '🗑️ Mark as Collected'; }
      alert('Network error. Please try again.');
    }
  };

  // ── Route start / end ──────────────────────────────────────────────────────
  window.startRoute = async function (routeId) {
    try {
      const res = await fetch('/api/truck/start', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ route_id: routeId }),
      });
      if (res.ok) {
        TRASHTRACK.routeStatus = 'in-progress';
        startPositionPosting();
        location.reload();
      } else {
        alert('Could not start route. Try again.');
      }
    } catch (_) { alert('Network error starting route.'); }
  };

  window.endRoute = async function (routeId) {
    if (!confirm('End this route? It will be marked as completed.')) return;
    try {
      const res = await fetch('/api/truck/end', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ route_id: routeId }),
      });
      if (res.ok) {
        clearInterval(posInterval);
        if (watchId) navigator.geolocation.clearWatch(watchId);
        location.reload();
      } else {
        alert('Could not end route. Try again.');
      }
    } catch (_) { alert('Network error ending route.'); }
  };

  // ── GPS status badge ───────────────────────────────────────────────────────
  function updateGPSStatus(text, type) {
    const el = document.getElementById('gps-status');
    if (!el) return;
    const colors = { success: '#16a34a', warning: '#f59e0b', danger: '#dc2626' };
    el.innerHTML = `<span style="color:${colors[type] || '#374151'}">${text}</span>`;
  }

  // ── Page Visibility — stop posting when tab is hidden ───────────────────────
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearInterval(posInterval);
      if (binLoadTimer) clearInterval(binLoadTimer);
    } else {
      if (TRASHTRACK.routeStatus === 'in-progress') startPositionPosting();
      loadBins();
      binLoadTimer = setInterval(loadBins, POSITION_INTERVAL);
    }
  });

  // ── Bootstrap: load bins immediately then on every tick ───────────────────
  loadBins();
  binLoadTimer = setInterval(loadBins, POSITION_INTERVAL);

})();

/**
 * realtime.js — TrashTrack
 * Polls /api/map/today every 1 second (configurable via TRASHTRACK.pollInterval).
 *
 * Features:
 *  - Smooth lerp truck animation between poll ticks
 *  - Updates bin markers only when their status changes (no full redraw)
 *  - Extends traveled polyline without redrawing from scratch
 *  - Pauses when browser tab is hidden (Page Visibility API) — saves battery
 *  - Recalculates distance HUD via GeoTracker after every truck update
 */

const RealtimePoller = (() => {
  let pollTimer       = null;
  let lastTruckPos    = null;   // current interpolated position { lat, lng }
  let targetTruckPos  = null;   // latest server position we're animating toward
  let animFrame       = null;
  let binStatusCache  = {};     // binId → status string (detect changes cheaply)
  let knownPathLen    = 0;      // how many path points we've already rendered
  let lastPathTimestamp = null; // recorded_at of the last path point we have
                                // — sent as ?since= to avoid re-downloading full path

  // ── Config ─────────────────────────────────────────────────────────────────
  // Reads TRASHTRACK.pollInterval if available; default = 1000ms (1 second)
  const POLL_INTERVAL = (typeof TRASHTRACK !== 'undefined')
    ? (TRASHTRACK.pollInterval || 1000)
    : 1000;

  // Lerp factor: higher = snappier movement.
  // At 1s polls we want ~0.22 so the truck visibly slides rather than teleports.
  const LERP_FACTOR = 0.22;

  // ── Lerp helpers ────────────────────────────────────────────────────────────
  function lerp(a, b, t) { return a + (b - a) * t; }

  function animateTruck() {
    if (!lastTruckPos || !targetTruckPos || !window.truckMarker) return;

    const dLat = Math.abs(targetTruckPos.lat - lastTruckPos.lat);
    const dLng = Math.abs(targetTruckPos.lng - lastTruckPos.lng);

    if (dLat < 0.0000008 && dLng < 0.0000008) {
      // Close enough — snap and stop
      window.truckMarker.setLatLng([targetTruckPos.lat, targetTruckPos.lng]);
      lastTruckPos = { ...targetTruckPos };
      return;
    }

    lastTruckPos.lat = lerp(lastTruckPos.lat, targetTruckPos.lat, LERP_FACTOR);
    lastTruckPos.lng = lerp(lastTruckPos.lng, targetTruckPos.lng, LERP_FACTOR);

    window.truckMarker.setLatLng([lastTruckPos.lat, lastTruckPos.lng]);
    animFrame = requestAnimationFrame(animateTruck);
  }

  // ── Truck icon (cached to avoid re-creating every poll) ─────────────────────
  let _truckIcon = null;
  function getTruckIcon() {
    if (_truckIcon) return _truckIcon;
    _truckIcon = L.divIcon({
      className: '',
      html: `<div style="font-size:28px;
                         filter:drop-shadow(0 2px 4px rgba(0,0,0,0.35));
                         animation:truck-bounce 0.6s infinite alternate;">🚛</div>`,
      iconSize:   [32, 32],
      iconAnchor: [16, 28],
      popupAnchor:[0, -28],
    });
    return _truckIcon;
  }

  // ── Update truck ─────────────────────────────────────────────────────────────
  function updateTruck(truck) {
    if (!truck || !window.trashMap) return;

    window.latestTruckPos = { lat: truck.lat, lng: truck.lng };

    if (!window.truckMarker) {
      // First appearance
      window.truckMarker = L.marker([truck.lat, truck.lng], {
        icon: getTruckIcon(),
        zIndexOffset: 1000,
      })
        .addTo(window.trashMap)
        .bindPopup(`<strong>🚛 Garbage Truck</strong><br>
                    <span class="text-muted small">Last update: ${truck.recorded_at || 'now'}</span>`);

      lastTruckPos   = { lat: truck.lat, lng: truck.lng };
      targetTruckPos = { lat: truck.lat, lng: truck.lng };
    } else {
      // Update popup timestamp
      window.truckMarker.getPopup()?.setContent(
        `<strong>🚛 Garbage Truck</strong><br>
         <span class="text-muted small">Updated: ${new Date().toLocaleTimeString()}</span>`
      );

      // Kick off lerp animation toward new server position
      targetTruckPos = { lat: truck.lat, lng: truck.lng };
      if (animFrame) cancelAnimationFrame(animFrame);
      animFrame = requestAnimationFrame(animateTruck);
    }

    // Refresh distance HUD (resident view)
    if (typeof GeoTracker !== 'undefined') {
      GeoTracker.updateDistanceHUD();
    }
  }

  // ── Update bins (only changed ones) ──────────────────────────────────────────
  function updateBins(bins) {
    if (!window.binMarkers || !window.trashMap) return;

    bins.forEach(bin => {
      if (binStatusCache[bin.id] === bin.status) return; // no change — skip
      binStatusCache[bin.id] = bin.status;

      const isCollected = (bin.status === 'collected');
      const color       = isCollected ? '#16a34a' : '#dc2626';

      const icon = L.divIcon({
        className: '',
        html: `<div style="
          width:22px;height:22px;border-radius:50%;
          background:${color};border:3px solid white;
          box-shadow:0 2px 6px rgba(0,0,0,0.3);
          display:flex;align-items:center;justify-content:center;
          font-size:10px;color:white;font-weight:bold;
        ">${isCollected ? '✓' : '!'}</div>`,
        iconSize:   [22, 22],
        iconAnchor: [11, 11],
        popupAnchor:[0, -14],
      });

      const popupContent = `
        <div style="min-width:160px">
          <strong>${bin.label}</strong><br>
          <span class="badge" style="background:${color};color:white">
            ${isCollected ? '✅ Collected' : '🔴 Pending'}
          </span>
          ${bin.collected_at
            ? `<br><small class="text-muted">At: ${bin.collected_at}</small>`
            : ''}
        </div>`;

      if (window.binMarkers[bin.id]) {
        window.binMarkers[bin.id].setIcon(icon);
        window.binMarkers[bin.id].getPopup()?.setContent(popupContent);
      } else {
        const marker = L.marker([bin.lat, bin.lng], { icon })
          .addTo(window.trashMap)
          .bindPopup(popupContent);
        window.binMarkers[bin.id] = marker;
      }
    });
  }

  // ── Append new path points (never redraw the whole line) ─────────────────────
  // isDelta = true  → path contains ONLY new tail points (from ?since= response)
  // isDelta = false → path contains the FULL history (first load or cache fallback)
  function updatePath(path, isDelta) {
    if (!path || !path.length || !window.trashMap) return;

    if (!window.traveledPolyline) {
      // First time — draw everything we have
      window.traveledPolyline = L.polyline(path, {
        color: '#2563eb', weight: 4, opacity: 0.7,
      }).addTo(window.trashMap);
      knownPathLen = path.length;

    } else if (isDelta && path.length > 0) {
      // Append only the new tail (most common case after first load)
      const lls = window.traveledPolyline.getLatLngs();
      path.forEach(pt => lls.push(L.latLng(pt[0], pt[1])));
      window.traveledPolyline.setLatLngs(lls);
      knownPathLen += path.length;

    } else if (!isDelta && path.length > knownPathLen) {
      // Full response but has grown (e.g. after tab was hidden) — append new tail
      const currentLls = window.traveledPolyline.getLatLngs();
      for (let i = knownPathLen; i < path.length; i++) {
        currentLls.push(L.latLng(path[i][0], path[i][1]));
      }
      window.traveledPolyline.setLatLngs(currentLls);
      knownPathLen = path.length;
    }
  }

  // ── Zone / schedule HUD ───────────────────────────────────────────────────────
  function updateZoneHUD(data) {
    const zoneEl = document.getElementById('zone-name');
    const timeEl = document.getElementById('schedule-time');

    if (zoneEl) {
      const dotClass = data.route
        ? (data.route.status === 'in-progress' ? 'green' : 'yellow')
        : 'red';
      zoneEl.innerHTML =
        `<span class="status-dot ${dotClass}"></span>${data.zone_name || 'No collection today'}`;
    }
    if (timeEl && data.schedule) {
      timeEl.textContent = `Collection: ${data.schedule.collection_time || ''}`;
    }
  }

  // ── Main poll ─────────────────────────────────────────────────────────────────
  async function poll() {
    try {
      // After the first full load, send ?since= so the server only returns
      // new tail path points (avoids re-sending thousands of points every second)
      const url  = lastPathTimestamp
        ? `/api/map/today?since=${encodeURIComponent(lastPathTimestamp)}`
        : '/api/map/today';

      const res  = await fetch(url, { cache: 'no-store' });
      if (!res.ok) return;

      const json = await res.json();
      if (!json.success) return;

      const data = json.data;
      updateTruck(data.truck);
      updateBins(data.bins || []);

      // path_delta === true → server sent only the new tail; append, don't reset
      updatePath(data.path || [], data.path_delta === true);

      // Track the server_time so next poll uses it as ?since=
      if (data.server_time) lastPathTimestamp = data.server_time;

      updateZoneHUD(data);

      // Cache last known state for offline / service-worker fallback
      // (always cache the full response, not a delta slice)
      if (!data.path_delta && 'caches' in window) {
        try {
          const cache = await caches.open('trashtrack-data');
          await cache.put('/api/map/today', new Response(JSON.stringify(json)));
        } catch (_) { /* ignore storage errors */ }
      }

    } catch (err) {
      // Network blip — silently skip; retry next interval
      console.warn('[Realtime] Poll failed:', err.message);
    }
  }

  // ── Page Visibility API — pause when tab is hidden ────────────────────────────
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearInterval(pollTimer);
      if (animFrame) cancelAnimationFrame(animFrame);
    } else {
      poll();                                  // immediate catch-up poll
      pollTimer = setInterval(poll, POLL_INTERVAL);
    }
  });

  // ── Init ──────────────────────────────────────────────────────────────────────
  function init() {
    window.binMarkers = window.binMarkers || {};
    poll();                                    // first poll immediately
    pollTimer = setInterval(poll, POLL_INTERVAL);
    console.log(`[Realtime] Polling every ${POLL_INTERVAL}ms`);
  }

  return { init };
})();

// Auto-start after DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', RealtimePoller.init);
} else {
  RealtimePoller.init();
}

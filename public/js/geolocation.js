/**
 * geolocation.js — TrashTrack
 *
 * Fires automatically on page load (resident / public map view).
 * - Shows an in-app toast BEFORE the browser's native permission dialog
 * - On permission GRANTED:
 *     • Centers the map on the user's live position
 *     • Places a pulsing blue "You are here" dot
 *     • Keeps it updated via watchPosition (high-accuracy)
 *     • Shows a live "truck distance" HUD
 *     • Silently syncs position to server once per 30 s (logged-in only)
 * - On permission DENIED:
 *     • Shows a dismissible warning banner
 *     • Map falls back to default city centre
 * - If Geolocation API is absent: silently skips everything
 *
 * Depends on:  window.trashMap (set by map-resident.js)
 *              window.latestTruckPos (set by realtime.js)
 *              TRASHTRACK global config
 */

const GeoTracker = (() => {

  // ── Module state ────────────────────────────────────────────────────────────
  let userMarker    = null;
  let userAccCircle = null;
  let watchId       = null;
  let currentLat    = null;
  let currentLng    = null;
  let lastSyncMs    = 0;        // timestamp of last server sync
  let youAreHereIcon = null;    // created lazily (Leaflet must be loaded first)
  let hasFix        = false;    // true once we've placed the user at a real position

  // ── Lazy icon factory ────────────────────────────────────────────────────────
  // L.divIcon is called AFTER Leaflet is on the page — never at module parse time.
  function getYouAreHereIcon() {
    if (youAreHereIcon) return youAreHereIcon;
    youAreHereIcon = L.divIcon({
      className:   '',
      html:        `<div class="you-are-here-pulse"></div>`,
      iconSize:    [18, 18],
      iconAnchor:  [9, 9],
      popupAnchor: [0, -12],
    });
    return youAreHereIcon;
  }

  // ── Toast — shown BEFORE browser asks for permission ───────────────────────
  function showLocationToast() {
    const el = document.getElementById('location-toast');
    if (!el) return;
    el.style.display  = 'flex';
    el.style.opacity  = '1';
    el.style.transition = 'opacity 0.4s';
    // Auto-dismiss after 5 s
    setTimeout(() => {
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 450);
    }, 5000);
  }

  // ── Denied banner ────────────────────────────────────────────────────────────
  function showDeniedBanner() {
    if (document.getElementById('geo-denied-banner')) return; // show once
    const div = document.createElement('div');
    div.id        = 'geo-denied-banner';
    div.className = 'alert alert-warning alert-dismissible fade show';
    div.style.cssText = [
      'position:fixed', 'bottom:72px', 'left:50%',
      'transform:translateX(-50%)', 'z-index:2100',
      'min-width:280px', 'max-width:90vw',
      'font-size:13px', 'box-shadow:0 4px 16px rgba(0,0,0,.2)',
    ].join(';');
    div.innerHTML = `
      <i class="bi bi-geo-alt me-1"></i>
      <strong>Location access denied.</strong>
      Enable GPS to see your distance from the truck.
      <button type="button" class="btn-close" data-bs-dismiss="alert"
              onclick="this.closest('#geo-denied-banner').remove()"></button>`;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 8000);
  }

  // ── Dismiss the mandatory GPS blocker once we have a real position ───────────
  // A transient timeout can pop the full-screen blocker even while a fix is on
  // its way; remove it the moment we actually locate the user so the map (and
  // their pin) become visible.
  function removeGPSBlocker() {
    const overlay = document.getElementById('gps-blocker-overlay');
    if (overlay) overlay.remove();
    document.body.style.overflow = '';
  }

  // ── Place / update "You are here" marker ────────────────────────────────────
  function placeUserMarker(lat, lng, accuracy) {
    currentLat = lat;
    currentLng = lng;
    hasFix     = true;

    if (!window.trashMap) return;

    // We have a confirmed location — never leave the blocker covering the map.
    removeGPSBlocker();

    if (!userMarker) {
      // ── First fix ──────────────────────────────────────────────────────────
      userMarker = L.marker([lat, lng], {
        icon:          getYouAreHereIcon(),
        zIndexOffset:  500,
      })
        .addTo(window.trashMap)
        .bindPopup(`
          <strong>📍 You are here</strong><br>
          <span class="text-muted small">Your current location</span>`);

      // Accuracy halo circle
      userAccCircle = L.circle([lat, lng], {
        radius:      Math.min(accuracy || 30, 200), // cap visual halo at 200 m
        color:       '#2563eb',
        fillColor:   '#2563eb',
        fillOpacity: 0.08,
        weight:      1,
      }).addTo(window.trashMap);

      // Pan map to user on first GPS fix
      window.trashMap.setView([lat, lng], TRASHTRACK.defaultZoom || 16);

      // Reveal distance HUD
      const hud = document.getElementById('distance-hud');
      if (hud) hud.style.display = 'block';

    } else {
      // ── Subsequent fixes ───────────────────────────────────────────────────
      userMarker.setLatLng([lat, lng]);
      if (userAccCircle) {
        userAccCircle.setLatLng([lat, lng]);
        userAccCircle.setRadius(Math.min(accuracy || 30, 200));
      }
    }

    updateDistanceHUD();
    maybeSyncToServer(lat, lng);
  }

  // ── Distance HUD update ─────────────────────────────────────────────────────
  function updateDistanceHUD() {
    if (!currentLat || !window.latestTruckPos) return;

    const { lat: tLat, lng: tLng } = window.latestTruckPos;
    const dist = haversine(currentLat, currentLng, tLat, tLng);
    const el   = document.getElementById('distance-value');
    if (!el) return;

    const truckIcon = `<i class="bi bi-truck text-success me-1"></i>`;

    if (dist <= 200) {
      // Truck is very close — urgent alert style
      el.innerHTML = `${truckIcon}
        <span class="text-danger fw-bold animate-pulse">
          ⚠️ Truck is ${Math.round(dist)} m away!
        </span>`;
    } else if (dist < 1000) {
      el.innerHTML = `${truckIcon}<span>${Math.round(dist)} m away</span>`;
    } else {
      el.innerHTML = `${truckIcon}<span>${(dist / 1000).toFixed(2)} km away</span>`;
    }
  }

  // ── Silent server sync (max once per 30 s) ──────────────────────────────────
  function maybeSyncToServer(lat, lng) {
    if (!TRASHTRACK.loggedIn) return;
    const now = Date.now();
    if (now - lastSyncMs < 30000) return;
    lastSyncMs = now;

    fetch('/api/resident/update-location', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ lat, lng }),
    }).catch(() => {}); // completely silent — never surfaces errors to user
  }

  // ── Haversine distance in metres ────────────────────────────────────────────
  function haversine(lat1, lng1, lat2, lng2) {
    const R  = 6371000;
    const p1 = lat1 * Math.PI / 180;
    const p2 = lat2 * Math.PI / 180;
    const dp = (lat2 - lat1) * Math.PI / 180;
    const dl = (lng2 - lng1) * Math.PI / 180;
    const a  = Math.sin(dp / 2) ** 2
             + Math.cos(p1) * Math.cos(p2) * Math.sin(dl / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  // ── Decide how to react to a geolocation error ──────────────────────────────
  // Only a genuine permission denial should hard-block the map with the
  // full-screen overlay. A transient timeout / "position unavailable" must NOT
  // block an already-working session, otherwise the admin can never reach their
  // map — we just warn and let watchPosition keep trying for a fix.
  function handleGeoError(err) {
    console.warn('[GeoTracker] geolocation error:', err.message);

    if (hasFix) return; // already located the user — never block after a fix

    const denied = err && err.code === err.PERMISSION_DENIED;
    if (denied && typeof window.showGPSBlocker === 'function') {
      window.showGPSBlocker(TRASHTRACK.role || 'user');
    } else {
      showDeniedBanner();
    }
  }

  // ── Main init ───────────────────────────────────────────────────────────────
  function init() {
    if (!('geolocation' in navigator)) {
      console.warn('[GeoTracker] Geolocation API not available in this browser.');
      if (typeof window.showGPSBlocker === 'function') {
        window.showGPSBlocker(TRASHTRACK.role || 'user');
      }
      return;
    }

    // Step 1: show the explanatory toast so users know WHY we need location
    showLocationToast();

    // Step 2: small delay (300 ms) so the toast is visible before the
    //         browser's native permission dialog pops up on top of it
    setTimeout(() => {

      // One-shot quick fix (gives the first position fast)
      navigator.geolocation.getCurrentPosition(
        (pos) => placeUserMarker(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
        handleGeoError,
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 10000 }
      );

      // Continuous watch — fires whenever device position changes
      watchId = navigator.geolocation.watchPosition(
        (pos) => placeUserMarker(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
        handleGeoError,
        // maximumAge:1000 means the browser won't serve a cached fix older than 1 s
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 1000 }
      );

    }, 300);
  }

  // ── Public API ──────────────────────────────────────────────────────────────
  return {
    init,
    updateDistanceHUD,   // called by realtime.js after every truck position update
    getUserLatLng: () => currentLat ? { lat: currentLat, lng: currentLng } : null,
    stop: () => {
      if (watchId !== null) navigator.geolocation.clearWatch(watchId);
    },
  };

})();

// ── Auto-init: wait for window.trashMap (set by map-resident.js) ─────────────
// Retries every 150 ms; gives up after 15 s to avoid infinite loops.
(function waitForMap(attempts) {
  if (window.trashMap) {
    GeoTracker.init();
  } else if (attempts < 100) {
    setTimeout(() => waitForMap(attempts + 1), 150);
  } else {
    console.warn('[GeoTracker] Timed out waiting for window.trashMap.');
  }
})(0);

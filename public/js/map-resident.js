/**
 * map-resident.js — TrashTrack
 *
 * Initialises the Leaflet map for the resident (public read-only) view.
 * Sets window.trashMap so geolocation.js and realtime.js can attach to it.
 *
 * Script load order in resident/map.php:
 *   1. TRASHTRACK config  (inline <script>)
 *   2. map-resident.js    ← THIS FILE — creates the map
 *   3. geolocation.js     — waits for window.trashMap, then requests GPS
 *   4. realtime.js        — polls /api/map/today every 1 s
 */

(function initResidentMap() {

  // ── Guard: ensure TRASHTRACK config is present ──────────────────────────────
  if (typeof TRASHTRACK === 'undefined') {
    console.error('[Map] TRASHTRACK config missing. Aborting map init.');
    return;
  }

  // ── Inject shared animation styles (once) ───────────────────────────────────
  // Shared by both this file and geolocation.js; idempotent guard prevents
  // duplicate <style> tags if somehow called twice.
  if (!document.getElementById('tt-map-styles')) {
    const s    = document.createElement('style');
    s.id       = 'tt-map-styles';
    s.textContent = `
      /* Truck hop animation */
      @keyframes truck-bounce {
        from { transform: translateY(0); }
        to   { transform: translateY(-4px); }
      }

      /* Resident "You are here" pulsing ring */
      .you-are-here-pulse {
        width: 18px; height: 18px;
        border-radius: 50%;
        background: #2563eb;
        border: 3px solid #fff;
        box-shadow: 0 0 0 rgba(37, 99, 235, 0.55);
        animation: you-pulse 1.8s ease-out infinite;
      }
      @keyframes you-pulse {
        0%   { box-shadow: 0 0 0 0   rgba(37, 99, 235, 0.55); }
        70%  { box-shadow: 0 0 0 14px rgba(37, 99, 235, 0);   }
        100% { box-shadow: 0 0 0 0   rgba(37, 99, 235, 0);    }
      }

      /* Distance HUD "truck nearby" pulse */
      .animate-pulse { animation: hud-pulse 0.9s ease-in-out infinite alternate; }
      @keyframes hud-pulse {
        from { opacity: 1;   }
        to   { opacity: 0.5; }
      }
    `;
    document.head.appendChild(s);
  }

  // ── Leaflet map ─────────────────────────────────────────────────────────────
  const map = L.map('map', {
    center:             [TRASHTRACK.defaultLat, TRASHTRACK.defaultLng],
    zoom:               TRASHTRACK.defaultZoom,
    zoomControl:        true,
    attributionControl: true,
    // Tap tolerance for mobile — makes bin marker taps easier
    tapTolerance:       20,
  });

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom:     19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  // ── Global references used by geolocation.js and realtime.js ───────────────
  window.trashMap         = map;
  window.truckMarker      = null;
  window.binMarkers       = {};
  window.traveledPolyline = null;
  window.latestTruckPos   = null;

  // ── Convenience getter (used by admin tools) ────────────────────────────────
  window.getMap = () => map;

  console.log('[Map] Resident map ready at',
              TRASHTRACK.defaultLat, TRASHTRACK.defaultLng,
              'zoom', TRASHTRACK.defaultZoom);

})();

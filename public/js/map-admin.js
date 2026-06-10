/**
 * map-admin.js — TrashTrack
 *
 * Admin map view features:
 *  - Displays all bin markers with delete control
 *  - "Add Bin Mode": click the map to drop a temp marker + open save modal
 *  - Zone filter dropdown: show/hide markers by zone
 *  - Live truck + bin status updated every 1 s by realtime.js
 *  - Stats HUD (total / active bin count)
 */

(function initAdminMap() {

  if (typeof TRASHTRACK === 'undefined') {
    console.error('[AdminMap] TRASHTRACK config missing.');
    return;
  }

  // ── Determine map element ID ────────────────────────────────────────────────
  const mapElementId = document.getElementById('dashboard-map') ? 'dashboard-map' : 'map';

  // ── Leaflet map init ────────────────────────────────────────────────────────
  const map = L.map(mapElementId, {
    center:      [TRASHTRACK.defaultLat, TRASHTRACK.defaultLng],
    zoom:        TRASHTRACK.defaultZoom,
    zoomControl: true,
    tapTolerance: 20,
  });

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom:     19,
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  // Inject truck bounce keyframe (shared with realtime.js)
  if (!document.getElementById('tt-map-styles')) {
    const s    = document.createElement('style');
    s.id       = 'tt-map-styles';
    s.textContent = `
      @keyframes truck-bounce {
        from { transform: translateY(0); }
        to   { transform: translateY(-4px); }
      }`;
    document.head.appendChild(s);
  }

  // Expose globals for realtime.js
  window.trashMap         = map;
  window.truckMarker      = null;
  window.binMarkers       = {};
  window.traveledPolyline = null;
  window.latestTruckPos   = null;

  // ── State ───────────────────────────────────────────────────────────────────
  let addBinMode     = false;
  let tempMarker     = null;    // the grey pin dropped while form is open
  let allBins        = [];      // full bin list from API
  let currentZoneFilter = '';   // '' = show all

  // ── Add Bin Mode toggle ─────────────────────────────────────────────────────
  window.toggleAddBinMode = function () {
    addBinMode = !addBinMode;

    const label  = document.getElementById('add-mode-label');
    const hint   = document.getElementById('add-bin-hint');
    const btn    = document.getElementById('btn-add-bin-mode');

    if (label) label.textContent = addBinMode ? 'ON' : 'OFF';
    if (hint)  hint.style.display = addBinMode ? 'inline' : 'none';
    if (btn)   btn.classList.toggle('btn-warning', addBinMode);
    if (btn)   btn.classList.toggle('btn-success', !addBinMode);

    map.getContainer().style.cursor = addBinMode ? 'crosshair' : '';

    if (!addBinMode && tempMarker) {
      map.removeLayer(tempMarker);
      tempMarker = null;
    }
  };

  // ── Map click → drop temp marker + open modal ───────────────────────────────
  map.on('click', (e) => {
    if (!addBinMode) return;

    const { lat, lng } = e.latlng;

    // Remove previous temp marker
    if (tempMarker) map.removeLayer(tempMarker);

    const tempIcon = L.divIcon({
      className: '',
      html: `<div style="
        width:24px; height:24px; border-radius:50%;
        background:#f59e0b; border:3px solid white;
        box-shadow:0 2px 8px rgba(0,0,0,.4);
        display:flex; align-items:center; justify-content:center;
        font-size:14px;">+</div>`,
      iconSize:   [24, 24],
      iconAnchor: [12, 12],
    });
    tempMarker = L.marker([lat, lng], { icon: tempIcon }).addTo(map);

    // Pre-fill the modal
    const latEl   = document.getElementById('new-bin-lat');
    const lngEl   = document.getElementById('new-bin-lng');
    const labelEl = document.getElementById('new-bin-label');
    if (latEl)   latEl.value   = lat.toFixed(7);
    if (lngEl)   lngEl.value   = lng.toFixed(7);
    if (labelEl) labelEl.value = '';

    // Open Bootstrap modal
    const modalEl = document.getElementById('addBinModal');
    if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  // ── Save bin (modal submit) ─────────────────────────────────────────────────
  window.saveBin = async function () {
    const zoneId = document.getElementById('new-bin-zone')?.value;
    const lat    = parseFloat(document.getElementById('new-bin-lat')?.value);
    const lng    = parseFloat(document.getElementById('new-bin-lng')?.value);
    const label  = document.getElementById('new-bin-label')?.value?.trim();

    if (!zoneId || isNaN(lat) || isNaN(lng) || !label) {
      alert('Please fill in all fields.');
      return;
    }

    const btn = document.getElementById('btn-save-bin');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

    try {
      const res  = await fetch('/api/admin/bin', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ zone_id: zoneId, lat, lng, label }),
      });
      const json = await res.json();

      if (json.success) {
        // Close modal + turn off mode
        const modalEl = document.getElementById('addBinModal');
        if (modalEl) bootstrap.Modal.getInstance(modalEl)?.hide();
        if (tempMarker) { map.removeLayer(tempMarker); tempMarker = null; }
        if (addBinMode) window.toggleAddBinMode();

        // Add the real bin marker immediately
        addAdminBinMarker({
          id:        json.data.id,
          zone_id:   zoneId,
          lat, lng, label,
          is_active: 1,
        });
        updateStats();
      } else {
        alert(json.message || 'Failed to save bin.');
      }
    } catch (e) {
      alert('Network error. Please try again.');
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = '💾 Save Bin'; }
    }
  };

  // ── Render an admin bin marker with delete button ───────────────────────────
  function addAdminBinMarker(bin) {
    const icon = L.divIcon({
      className: '',
      html: `<div style="
        width:24px; height:24px; border-radius:50%;
        background:#2563eb; border:3px solid white;
        box-shadow:0 2px 6px rgba(0,0,0,.35);
        display:flex; align-items:center; justify-content:center;
        font-size:11px; color:white; font-weight:bold;">🗑</div>`,
      iconSize:   [24, 24],
      iconAnchor: [12, 12],
      popupAnchor:[0, -14],
    });

    const popup = `
      <div style="min-width:180px">
        <strong>${bin.label}</strong><br>
        <small class="text-muted">Zone ID: ${bin.zone_id} | Bin #${bin.id}</small><br>
        <small class="text-muted">${bin.lat.toFixed(6)}, ${bin.lng.toFixed(6)}</small>
        <div class="mt-2">
          <button class="btn btn-sm btn-danger w-100"
                  onclick="deleteBin(${bin.id})">
            🗑 Delete Bin
          </button>
        </div>
      </div>`;

    const marker = L.marker([bin.lat, bin.lng], { icon })
      .addTo(map)
      .bindPopup(popup, { maxWidth: 220 });

    window.binMarkers[bin.id] = marker;
    allBins.push(bin);
    return marker;
  }

  // ── Delete bin ──────────────────────────────────────────────────────────────
  window.deleteBin = async function (binId) {
    if (!confirm('Remove this bin marker?')) return;
    try {
      const res = await fetch(`/api/admin/bin/${binId}`, { method: 'DELETE' });
      if (res.ok) {
        if (window.binMarkers[binId]) {
          map.removeLayer(window.binMarkers[binId]);
          delete window.binMarkers[binId];
        }
        allBins = allBins.filter(b => b.id !== binId);
        updateStats();
        map.closePopup();
      }
    } catch (e) {
      alert('Failed to delete bin.');
    }
  };

  // ── Zone filter ─────────────────────────────────────────────────────────────
  window.filterByZone = function (zoneId) {
    currentZoneFilter = String(zoneId);
    Object.keys(window.binMarkers).forEach(id => {
      const bin    = allBins.find(b => String(b.id) === String(id));
      const marker = window.binMarkers[id];
      if (!marker) return;
      const show = !currentZoneFilter || String(bin?.zone_id) === currentZoneFilter;
      show ? marker.addTo(map) : map.removeLayer(marker);
    });
  };

  // ── Stats HUD ───────────────────────────────────────────────────────────────
  function updateStats() {
    const totalEl  = document.getElementById('bin-count');
    const activeEl = document.getElementById('bin-active');
    const active   = allBins.filter(b => b.is_active);
    if (totalEl)  totalEl.textContent  = allBins.length;
    if (activeEl) activeEl.textContent = active.length;
  }

  // ── Load all bins from API on init ──────────────────────────────────────────
  async function loadAllBins() {
    try {
      const res  = await fetch('/api/map/today', { cache: 'no-store' });
      const json = await res.json();
      if (!json.success) return;

      (json.data.bins || []).forEach(bin => {
        if (!window.binMarkers[bin.id]) {
          addAdminBinMarker(bin);
        }
      });
      updateStats();
    } catch (e) {
      console.warn('[AdminMap] Failed to load bins:', e);
    }
  }

  loadAllBins();

})();

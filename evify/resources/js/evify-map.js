function whenLeafletReady(cb, retries = 20) {
  if (window.L) return cb();
  if (retries <= 0) return console.warn('Leaflet not available');
  setTimeout(() => whenLeafletReady(cb, retries - 1), 150);
}

// Haversine formula to calculate distance between two points in km
function calculateDistance(lat1, lng1, lat2, lng2) {
  const R = 6371; // Earth radius in km
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLng = (lng2 - lng1) * Math.PI / 180;
  const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLng/2) * Math.sin(dLng/2);
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
  return R * c;
}

document.addEventListener('DOMContentLoaded', () => {
  const mapEl = document.getElementById('map');
  // On small screens use a smaller map height to avoid consuming the full viewport
  try{ if (mapEl && window.innerWidth < 768) mapEl.style.height = '50vh'; }catch(e){}
  if (!mapEl) return;

  const dataEl = document.getElementById('map-data');
  let allPoints = [];
  try { allPoints = JSON.parse(dataEl?.textContent || '[]'); } catch {}

  const GEOAPIFY_KEY = '08d441a616494f2c9995ed31ca6e35bf';
  const RADIUS_KM = 50;

  whenLeafletReady(() => {
    // Default center: CDMX
    const defaultCenter = [19.4326, -99.1332];
    // keep a map reference in outer scope so other functions can use it
    let map = null;

    // initialize map when element is visible (lazy-init)
    function initMap(){
      if (mapEl._evify_inited && mapEl._evify_map) return mapEl._evify_map;
      mapEl._evify_inited = true;
      map = L.map(mapEl).setView(defaultCenter, 6);

      // Geoapify tiles
      L.tileLayer(`https://maps.geoapify.com/v1/tile/osm-bright/{z}/{x}/{y}.png?apiKey=${GEOAPIFY_KEY}`, {
        maxZoom: 19,
        attribution: '© OpenStreetMap contributors, © Geoapify'
      }).addTo(map);

      // expose map variable for rest of code by attaching to mapEl
      mapEl._evify_map = map;
      return map;
    }

    // If IntersectionObserver available, lazy-init when map enters viewport
    if ('IntersectionObserver' in window){
      const obs = new IntersectionObserver((entries, observer)=>{
        entries.forEach(e=>{ if (e.isIntersecting){ initMap(); observer.disconnect(); } });
      }, { root: null, threshold: 0.1 });
      obs.observe(mapEl);
    } else {
      // fallback: init immediately
      initMap();
    }
    let eventMarker = null;
    let radiusCircle = null;
    let serviceMarkers = [];
    const markersByService = {};

    // Event location autocomplete
    const locationInput = document.getElementById('event-location-input');
    const suggestionsBox = document.getElementById('location-suggestions');
    const selectedLocationBox = document.getElementById('selected-location');
    const selectedLocationText = document.getElementById('selected-location-text');
    const clearLocationBtn = document.getElementById('clear-location');

    let debounceTimer;
    locationInput?.addEventListener('input', (e) => {
      clearTimeout(debounceTimer);
      const query = e.target.value.trim();
      
      if (query.length < 3) {
        suggestionsBox.classList.add('hidden');
        return;
      }

      debounceTimer = setTimeout(async () => {
        try {
          const response = await fetch(
            `https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(query)}&limit=5&apiKey=${GEOAPIFY_KEY}&lang=es`
          );
          const data = await response.json();
          
          if (data.features && data.features.length > 0) {
            suggestionsBox.innerHTML = data.features.map(f => {
              const props = f.properties;
              const address = props.formatted || props.address_line1 || 'Sin dirección';
              return `
                <button type="button" class="w-full text-left px-4 py-3 hover:bg-indigo-50 border-b border-gray-100 last:border-b-0 transition" data-lat="${f.geometry.coordinates[1]}" data-lng="${f.geometry.coordinates[0]}" data-address="${address}">
                  <div class="text-sm font-medium text-gray-900">${address}</div>
                  ${props.country ? `<div class="text-xs text-gray-500 mt-0.5">${props.country}</div>` : ''}
                </button>
              `;
            }).join('');
            suggestionsBox.classList.remove('hidden');

            // Add click handlers
            suggestionsBox.querySelectorAll('button').forEach(btn => {
              btn.addEventListener('click', () => {
                const lat = parseFloat(btn.dataset.lat);
                const lng = parseFloat(btn.dataset.lng);
                const address = btn.dataset.address;
                // ensure map is initialized before setting location
                if (!map) map = mapEl._evify_map || initMap();
                setEventLocation(lat, lng, address);
                suggestionsBox.classList.add('hidden');
                // keep the selected address in the input so the user sees what they picked
                locationInput.value = address;
              });
            });
          } else {
            suggestionsBox.classList.add('hidden');
          }
        } catch (err) {
          console.error('Geocoding error:', err);
          suggestionsBox.classList.add('hidden');
        }
      }, 400);
    });

    // Hide suggestions when clicking outside
    document.addEventListener('click', (e) => {
      if (!locationInput?.contains(e.target) && !suggestionsBox?.contains(e.target)) {
        suggestionsBox?.classList.add('hidden');
      }
    });

    // Clear location
    clearLocationBtn?.addEventListener('click', () => {
      clearEventLocation();
    });

    // Apply location filter button
    const applyFilterBtn = document.getElementById('apply-location-filter');
    applyFilterBtn?.addEventListener('click', () => {
      if (eventMarker) {
        const pos = eventMarker.getLatLng();
        const url = new URL(window.location.href);
        url.searchParams.set('lat', pos.lat);
        url.searchParams.set('lng', pos.lng);
        window.location.href = url.toString();
      }
    });

    function setEventLocation(lat, lng, address) {
      // Ensure map instance exists
      if (!map) map = mapEl._evify_map || initMap();
      // Remove existing event marker and circle
      if (eventMarker) map.removeLayer(eventMarker);
      if (radiusCircle) map.removeLayer(radiusCircle);

      // Create draggable event marker (red pin)
      const eventIcon = L.icon({
        iconUrl: `https://api.geoapify.com/v1/icon?type=awesome&color=%23ef4444&size=large&icon=home&noWhiteCircle=true&scaleFactor=2&apiKey=${GEOAPIFY_KEY}`,
        iconSize: [38, 38],
        iconAnchor: [19, 38],
        popupAnchor: [0, -38]
      });

      eventMarker = L.marker([lat, lng], { 
        icon: eventIcon, 
        draggable: true 
      }).addTo(map);
      
      eventMarker.bindPopup(`<div class="text-sm font-semibold">📍 Ubicación del evento</div><div class="text-xs text-gray-600 mt-1">Arrastra para ajustar</div>`).openPopup();

      // Create 50km radius circle
      radiusCircle = L.circle([lat, lng], {
        radius: RADIUS_KM * 1000, // meters
        color: '#6366f1',
        fillColor: '#818cf8',
        fillOpacity: 0.1,
        weight: 2,
        dashArray: '5, 5'
      }).addTo(map);

      // Fit map to show circle
      map.fitBounds(radiusCircle.getBounds(), { padding: [50, 50] });

      // Show selected location
      selectedLocationText.textContent = address;
      selectedLocationBox.classList.remove('hidden');

      // Update marker position on drag (solo actualiza círculo, NO recarga)
      eventMarker.on('dragend', () => {
        const newPos = eventMarker.getLatLng();
        radiusCircle.setLatLng(newPos);
        // Reverse geocode to update address
        reverseGeocode(newPos.lat, newPos.lng);
      });
    }

    async function reverseGeocode(lat, lng) {
      try {
        const response = await fetch(
          `https://api.geoapify.com/v1/geocode/reverse?lat=${lat}&lon=${lng}&apiKey=${GEOAPIFY_KEY}&lang=es`
        );
        const data = await response.json();
        if (data.features && data.features.length > 0) {
          const address = data.features[0].properties.formatted || 'Ubicación ajustada';
          selectedLocationText.textContent = address;
          return address;
        }
      } catch (err) {
        console.error('Reverse geocoding error:', err);
      }
      return null;
    }

    function clearEventLocation() {
      if (eventMarker) map.removeLayer(eventMarker);
      if (radiusCircle) map.removeLayer(radiusCircle);
      eventMarker = null;
      radiusCircle = null;
      selectedLocationBox.classList.add('hidden');
      locationInput.value = '';
      
      // Limpiar lat/lng de la URL y recargar
      const url = new URL(window.location.href);
      url.searchParams.delete('lat');
      url.searchParams.delete('lng');
      window.location.href = url.toString();
    }

    function renderServiceMarkers() {
      if (!map) map = mapEl._evify_map || initMap();
      // Clear existing service markers
      serviceMarkers.forEach(m => map.removeLayer(m));
      serviceMarkers = [];
      Object.keys(markersByService).forEach(k => delete markersByService[k]);

      // Render markers from allPoints (ya filtrados por el backend)
      allPoints.forEach(p => {
        if (typeof p.lat !== 'number' || typeof p.lng !== 'number') return;
        
        const iconUrl = `https://api.geoapify.com/v1/icon?type=awesome&color=%2352b74c&size=x-large&icon=star&noWhiteCircle=true&scaleFactor=2&apiKey=${GEOAPIFY_KEY}`;
        const customIcon = L.icon({
          iconUrl: iconUrl,
          iconSize: [48, 48],
          iconAnchor: [24, 48],
          popupAnchor: [0, -48]
        });
        
        const marker = L.marker([p.lat, p.lng], { icon: customIcon }).addTo(map);
        
        const list = (p.services || []).map(s => {
          const img = s.image ? `<img src="${s.image}" alt="${s.name}">` : '';
          return `<div class="mb-2" data-service-popup="${s.id}">${img}<div class="mt-1 text-sm font-medium">${s.name}</div></div>`;
        }).join('');
        marker.bindPopup(`<div style="min-width:220px">${list || '<div class=\'text-sm text-gray-600\'>Proveedor sin servicios visibles</div>'}</div>`);
        serviceMarkers.push(marker);
        
        (p.services || []).forEach(s => {
          if (!markersByService[s.id]) markersByService[s.id] = [];
          markersByService[s.id].push(marker);
        });
      });
    }

    // Initial render
    renderServiceMarkers();
    
    if (serviceMarkers.length > 0) {
      if (!map) map = mapEl._evify_map || initMap();
      const group = L.featureGroup(serviceMarkers);
      map.fitBounds(group.getBounds().pad(0.2));
    }

    // Si hay lat/lng en la URL, mostrar el marcador y círculo automáticamente
    const urlParams = new URLSearchParams(window.location.search);
    const urlLat = parseFloat(urlParams.get('lat'));
    const urlLng = parseFloat(urlParams.get('lng'));
    
    if (!isNaN(urlLat) && !isNaN(urlLng)) {
      if (!map) map = mapEl._evify_map || initMap();
      // Reverse geocode para obtener la dirección
      reverseGeocode(urlLat, urlLng).then(address => {
        if (address) selectedLocationText.textContent = address;
      });
      
      // Crear marcador y círculo
      const eventIcon = L.icon({
        iconUrl: `https://api.geoapify.com/v1/icon?type=awesome&color=%23ef4444&size=large&icon=home&noWhiteCircle=true&scaleFactor=2&apiKey=${GEOAPIFY_KEY}`,
        iconSize: [38, 38],
        iconAnchor: [19, 38],
        popupAnchor: [0, -38]
      });

      eventMarker = L.marker([urlLat, urlLng], { 
        icon: eventIcon, 
        draggable: true 
      }).addTo(map);
      
      eventMarker.bindPopup(`<div class="text-sm font-semibold">📍 Ubicación del evento</div><div class="text-xs text-gray-600 mt-1">Arrastra para ajustar</div>`);

      radiusCircle = L.circle([urlLat, urlLng], {
        radius: RADIUS_KM * 1000,
        color: '#6366f1',
        fillColor: '#818cf8',
        fillOpacity: 0.1,
        weight: 2,
        dashArray: '5, 5'
      }).addTo(map);

      map.fitBounds(radiusCircle.getBounds(), { padding: [50, 50] });
      selectedLocationBox.classList.remove('hidden');

      // Update on drag
      eventMarker.on('dragend', () => {
        const newPos = eventMarker.getLatLng();
        radiusCircle.setLatLng(newPos);
        reverseGeocode(newPos.lat, newPos.lng);
      });
    }

    // Hover interaction
    document.addEventListener('mouseenter', (e) => {
      const card = e.target.closest('[data-service-id]');
      if (!card) return;
      
      const serviceId = card.getAttribute('data-service-id');
      if (serviceId && markersByService[serviceId]) {
        markersByService[serviceId].forEach(m => {
          m.setOpacity(1);
          const icon = m.getElement();
          if (icon) {
            icon.classList.add('bounce');
            setTimeout(() => icon.classList.remove('bounce'), 600);
          }
        });
      }
    }, true);
    
    // Add CSS for bounce animation
    const style = document.createElement('style');
    style.textContent = `
      @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-12px); }
      }
      .bounce { animation: bounce 0.6s ease-in-out; }
    `;
    document.head.appendChild(style);
  });
});

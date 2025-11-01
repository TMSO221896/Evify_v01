document.addEventListener('DOMContentLoaded', () => {
  const forms = [
    document.getElementById('evify-search'),
    document.getElementById('evify-search-compact')
  ].filter(Boolean);
  if (!forms.length) return;

  forms.forEach((form) => {
    const lugarInput = form.querySelector('#lugar');
    const suggestBox = form.querySelector('[data-suggest]');
    const useGeoBtn = form.querySelector('[data-use-geoloc]');
    const latField = form.querySelector('input[name="lat"]');
    const lngField = form.querySelector('input[name="lng"]');

    let abortCtrl = null;
    function showSuggestions(items) {
      if (!suggestBox) return;
      if (!items || !items.length) { suggestBox.classList.add('hidden'); suggestBox.innerHTML=''; return; }
      suggestBox.innerHTML = items.map(i => `
        <button type="button" class="w-full text-left px-3 py-2 text-sm hover:bg-indigo-50" data-suggest-item data-lat="${i.lat}" data-lng="${i.lon}">
          ${i.display_name}
        </button>
      `).join('');
      // animate in
      suggestBox.classList.remove('hidden');
      suggestBox.classList.remove('enter');
      void suggestBox.offsetWidth; // reflow for animation
      suggestBox.classList.add('enter');
      suggestBox.querySelectorAll('[data-suggest-item]').forEach(btn => {
        btn.addEventListener('click', () => {
          const lat = btn.getAttribute('data-lat');
          const lng = btn.getAttribute('data-lng');
          if (lugarInput) lugarInput.value = btn.textContent.trim();
          if (latField) latField.value = lat; if (lngField) lngField.value = lng;
          suggestBox.classList.add('hidden');
        });
      });
    }

    function searchPlaces(q) {
      if (!q || q.length < 3) { showSuggestions([]); return; }
      try { if (abortCtrl) abortCtrl.abort(); } catch {}
      abortCtrl = new AbortController();
      const url = `https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&q=${encodeURIComponent(q)}&limit=5`;
      fetch(url, { signal: abortCtrl.signal, headers: { 'Accept-Language': 'es' } })
        .then(r => r.ok ? r.json() : [])
        .then(json => showSuggestions(json))
        .catch(() => {});
    }

    if (lugarInput && suggestBox) {
      lugarInput.addEventListener('input', (e) => {
        if (latField) latField.value = ''; if (lngField) lngField.value = '';
        searchPlaces(e.target.value);
      });
      lugarInput.addEventListener('blur', () => setTimeout(() => suggestBox.classList.add('hidden'), 150));
      lugarInput.addEventListener('focus', () => { if (suggestBox.innerHTML.trim()) suggestBox.classList.remove('hidden'); });
    }

    if (useGeoBtn) {
      useGeoBtn.addEventListener('click', () => {
        if (!navigator.geolocation) return (window.showEvifyAlert && window.showEvifyAlert('La geolocalización no está disponible en tu navegador.','Error'));
        useGeoBtn.disabled = true;
        navigator.geolocation.getCurrentPosition(async (pos) => {
          const { latitude, longitude } = pos.coords;
          if (latField) latField.value = latitude; if (lngField) lngField.value = longitude;
          try {
            const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}`;
            const r = await fetch(url, { headers: { 'Accept-Language': 'es' }});
            const j = await r.json();
            if (j && j.display_name && lugarInput) lugarInput.value = j.display_name;
          } catch {}
          useGeoBtn.disabled = false;
        }, (err) => {
          console.warn('Geoloc error', err);
          useGeoBtn.disabled = false;
        }, { enableHighAccuracy: true, timeout: 8000 });
      });
    }
  });

  // When a suggestion is chosen, advance focus to the next field if present
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-suggest-item]');
    if (!btn) return;
    // Try to move focus to the "servicio" input within same form
    const form = btn.closest('form');
    if (!form) return;
    const next = form.querySelector('input[name="servicio"], #servicio');
    if (next) setTimeout(() => next.focus(), 0);
  });
});

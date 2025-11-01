document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-cat-slider]').forEach(section => {
    const itemsContainer = section.querySelector('[data-items]');
    if (!itemsContainer) return;
    const items = Array.from(itemsContainer.children);
    const perPage = parseInt(section.getAttribute('data-items-per-page') || '6', 10);
    let page = 0;

    // Mobile: prefer native scrolling and show all items; hide pager controls
    const isMobile = window.innerWidth < 768;
    const prevBtn = section.querySelector('[data-prev]');
    const nextBtn = section.querySelector('[data-next]');
    if (isMobile) {
      items.forEach(el => el.classList.remove('hidden'));
      if (prevBtn) prevBtn.style.display = 'none';
      if (nextBtn) nextBtn.style.display = 'none';
      return;
    }

    const totalPages = () => Math.max(1, Math.ceil(items.length / perPage));

    function render() {
      items.forEach((el, idx) => {
        const p = Math.floor(idx / perPage);
        el.classList.toggle('hidden', p !== page);
      });
      if (prevBtn) prevBtn.disabled = page <= 0;
      if (nextBtn) nextBtn.disabled = page >= totalPages() - 1;
    }

    prevBtn?.addEventListener('click', () => {
      if (page > 0) { page--; render(); }
    });
    nextBtn?.addEventListener('click', () => {
      if (page < totalPages() - 1) { page++; render(); }
    });

    // Add pointer/drag swipe support for desktop sliders (also works with pointer devices)
    (function(){
      const el = itemsContainer;
      if (!el) return;
      let startX = 0, currentX = 0, isDown = false;
      const threshold = 60;
      function onDown(e){ isDown = true; startX = e.clientX || (e.touches && e.touches[0].clientX) || 0; }
      function onMove(e){ if(!isDown) return; currentX = e.clientX || (e.touches && e.touches[0].clientX) || 0; }
      function onUp(e){ if(!isDown) return; isDown = false; const dx = currentX - startX; if (Math.abs(dx) < threshold) return; if (dx < 0){ // swipe left -> next page
          if (page < totalPages() - 1) { page++; render(); }
        } else {
          if (page > 0) { page--; render(); }
        }
      }
      el.addEventListener('pointerdown', onDown);
      window.addEventListener('pointermove', onMove);
      window.addEventListener('pointerup', onUp);
      el.addEventListener('touchstart', onDown, {passive:true});
      el.addEventListener('touchmove', onMove, {passive:true});
      el.addEventListener('touchend', onUp);
    })();

    // Initial state
    render();
  });
});

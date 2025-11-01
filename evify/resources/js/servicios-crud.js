// Servicios CRUD operations - Edit and Delete handlers
document.addEventListener('DOMContentLoaded', () => {
  const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  const show = (opts) => window.UI?.showModal?.(opts);
  const confirmModal = (opts) => window.UI?.confirm?.(opts);
  const setSwitchVisual = (btn, isOn) => {
    if (!btn) return;
    btn.classList.toggle('bg-green-500', isOn);
    btn.classList.toggle('bg-gray-300', !isOn);
    btn.setAttribute('aria-checked', isOn ? 'true' : 'false');
    const knob = btn.querySelector('[data-switch-knob]');
    if (knob) knob.style.transform = isOn ? 'translateX(20px)' : 'translateX(0)';
    btn.title = isOn ? 'Desactivar servicio' : 'Activar servicio';
  };
  const renderBadge = (estado) => {
    if (estado === 'activo') return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Activo</span>';
    if (estado === 'en_revision') return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">En revisión</span>';
    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Inactivo</span>';
  };

  // Initialize toggle switches visual state
  document.querySelectorAll('.toggle-estado-servicio').forEach(btn => {
    const isOn = (btn.getAttribute('aria-checked') === 'true') || (btn.getAttribute('data-estado') === 'activo');
    setSwitchVisual(btn, isOn);
  });
  
  // Handle delete buttons
  document.addEventListener('click', async (e) => {
    const deleteBtn = e.target.closest('.btn-eliminar-servicio');
    if (!deleteBtn) return;
    
    e.preventDefault();
    
    const card = deleteBtn.closest('[data-servicio-id]');
    if (!card) return;
    
    const servicioId = card.getAttribute('data-servicio-id');
    const servicioNombre = card.querySelector('h3').textContent;
    
    const ok = await confirmModal({
      title: 'Eliminar servicio',
      message: `¿Estás seguro de eliminar "${servicioNombre}"? Esta acción no se puede deshacer.`,
      confirmText: 'Eliminar',
      confirmStyle: 'danger'
    });
    if (ok === false) return;
    
    // Show loading state
    deleteBtn.disabled = true;
    const originalHTML = deleteBtn.innerHTML;
    deleteBtn.innerHTML = '<svg class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle class="opacity-25" cx="12" cy="12" r="10"/><path class="opacity-75" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>';
    
    try {
      const response = await fetch(`/proveedor/servicios/${servicioId}`, {
        method: 'DELETE',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': getCsrfToken(),
          'Content-Type': 'application/json'
        }
      });
      
      const data = await response.json();
      
      if (response.ok) {
        // Animate out and remove
        card.style.transition = 'all 0.3s ease-out';
        card.style.opacity = '0';
        card.style.transform = 'scale(0.9)';
        setTimeout(() => card.remove(), 300);
        show({ type: 'success', title: 'Eliminado', message: 'El servicio fue eliminado correctamente.' });
      } else {
        show({ type: 'error', title: 'Error', message: data.message || 'Error al eliminar el servicio' });
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalHTML;
      }
    } catch (error) {
      console.error('Error:', error);
      show({ type: 'error', title: 'Error de red', message: 'Error al conectar con el servidor' });
      deleteBtn.disabled = false;
      deleteBtn.innerHTML = originalHTML;
    }
  });
  
  // Handle edit buttons
  document.addEventListener('click', async (e) => {
    const editBtn = e.target.closest('.btn-editar-servicio');
    if (!editBtn) return;
    
    e.preventDefault();
    
    const card = editBtn.closest('[data-servicio-id]');
    if (!card) return;
    
    const servicioId = card.getAttribute('data-servicio-id');
    
    try {
      const res = await fetch(`/proveedor/servicios/${servicioId}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' }});
      if (!res.ok) throw new Error('No se pudo cargar el servicio');
      const servicio = await res.json();
      if (window.ServiciosWizard?.openEdit) {
        window.ServiciosWizard.openEdit(servicio);
      }
    } catch (err) {
      console.error(err);
      show({ type: 'error', title: 'Error', message: 'No se pudo abrir el editor del servicio.' });
    }
  });

  // Handle estado toggle
  document.addEventListener('click', async (e) => {
    const toggleBtn = e.target.closest('.toggle-estado-servicio');
    if (!toggleBtn) return;

    e.preventDefault();
    const card = toggleBtn.closest('[data-servicio-id]');
    if (!card) return;
    const servicioId = card.getAttribute('data-servicio-id');
    const current = toggleBtn.getAttribute('data-estado');
    const next = current === 'activo' ? 'inactivo' : 'activo';

    // Optimistic UI update
    const prevDisabled = toggleBtn.disabled;
    toggleBtn.disabled = true;
    const badge = card.querySelector('[data-status-badge]');
    const prevBadge = badge ? badge.innerHTML : '';
    setSwitchVisual(toggleBtn, next === 'activo');
    if (badge) badge.innerHTML = renderBadge(next);

    try {
      const res = await fetch(`/proveedor/servicios/${servicioId}/estado`, {
        method: 'PATCH',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': getCsrfToken(),
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ estado: next })
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data?.message || 'No se pudo actualizar el estado');
      // Confirm new state
      const applied = data?.estado || next;
      toggleBtn.setAttribute('data-estado', applied);
      setSwitchVisual(toggleBtn, applied === 'activo');
      if (badge) badge.innerHTML = renderBadge(applied);
      show?.({ type: 'success', title: 'Estado actualizado', message: `El servicio ahora está ${applied === 'activo' ? 'activo' : 'inactivo'}.` });
    } catch (err) {
      console.error(err);
      // Rollback UI
      setSwitchVisual(toggleBtn, current === 'activo');
      if (badge) badge.innerHTML = prevBadge;
      show?.({ type: 'error', title: 'Error', message: 'No se pudo cambiar el estado del servicio.' });
    } finally {
      toggleBtn.disabled = prevDisabled;
    }
  });
});

// Ventanas modales del panel: un enlace con data-modal abre su página dentro de un <dialog> (iframe) para no perder el lugar.
// Si la página dentro del marco redirige (guardado correcto) se cierra la ventana y se recarga la lista, que muestra el aviso.
(() => {
  if (top !== self) { // estamos dentro del marco
    document.addEventListener('click', e => { if (e.target.closest('[data-cerrar-modal]')) { e.preventDefault(); top.mCerrar(); } });
    return;
  }
  const d = document.createElement('dialog');
  d.className = 'm-modal';
  d.innerHTML = '<button type="button" class="m-modal-x" aria-label="Cerrar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button><iframe title="Detalle"></iframe>';
  document.body.append(d);
  const f = d.querySelector('iframe');
  let inicial = '';
  window.mCerrar = () => { if (d.open) d.close(); };
  d.addEventListener('close', () => { f.src = 'about:blank'; });
  d.querySelector('.m-modal-x').onclick = mCerrar;
  d.addEventListener('click', e => { if (e.target === d) mCerrar(); }); // clic en el fondo
  f.addEventListener('load', () => {
    if (!d.open) return;
    const l = f.contentWindow.location;
    if (l.pathname + l.search !== inicial) location.reload();
  });
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-modal]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    const u = new URL(a.href, location.href);
    u.searchParams.set('m', '1');
    inicial = u.pathname + u.search;
    f.src = u.href;
    d.showModal();
  });
})();

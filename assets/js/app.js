document.addEventListener('click', function (e) {
  const c = e.target.closest('[data-copy]');
  if (c) {
    const text = c.getAttribute('data-copy');
    const done = () => { const o = c.innerHTML; c.innerHTML = '<i class="fa-solid fa-check"></i> Copied!'; setTimeout(() => c.innerHTML = o, 1500); };
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(done);
    else { const t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done(); }
  }
  const cf = e.target.closest('[data-confirm]');
  if (cf && !confirm(cf.getAttribute('data-confirm'))) e.preventDefault();
});
// Live notification badge (AJAX)
function pollNotifs() {
  const b = document.getElementById('notifBadge'); if (!b) return;
  fetch(b.dataset.url, {credentials: 'same-origin'}).then(r => r.json()).then(d => {
    b.textContent = d.unread; b.classList.toggle('d-none', !d.unread);
  }).catch(() => {});
}
setInterval(pollNotifs, 30000);
// Double-submit guard on all forms
document.addEventListener('submit', function (e) {
  const f = e.target; if (f.dataset.busy) { e.preventDefault(); return; }
  f.dataset.busy = '1';
  f.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; });
  setTimeout(() => { delete f.dataset.busy; f.querySelectorAll('button[type=submit]').forEach(b => b.disabled = false); }, 6000);
});

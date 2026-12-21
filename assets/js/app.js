document.querySelectorAll('.toast').forEach(t => new bootstrap.Toast(t).show());
// Table search
document.querySelectorAll('[data-search]').forEach(i => i.addEventListener('input', () => {
  const s = i.value.toLowerCase();
  document.querySelectorAll(i.dataset.search + ' tbody tr').forEach(r => r.hidden = !r.textContent.toLowerCase().includes(s));
}));
// Confirmation before destructive actions
document.addEventListener('submit', e => {
  const m = (e.submitter && e.submitter.dataset.confirm) || e.target.dataset.confirm;
  if (m && !confirm(m)) e.preventDefault();
});
// Live availability check (AJAX) on booking form
const bf = document.getElementById('bookingForm');
if (bf) {
  const box = document.getElementById('avail'), btn = bf.querySelector('[type=submit]');
  const check = async () => {
    const h = bf.hall_id.value, d = bf.event_date.value, s = bf.shift.value;
    if (!h || !d || !s) return;
    const r = await fetch(bf.dataset.api + '?' + new URLSearchParams({hall_id: h, date: d, shift: s}));
    const j = await r.json();
    box.className = 'alert alert-' + (j.available ? 'success' : 'danger');
    box.textContent = j.available ? 'This slot is available.' : 'This slot is not available. Choose another date or shift.';
    btn.disabled = !j.available;
  };
  ['hall_id', 'event_date', 'shift'].forEach(n => bf[n].addEventListener('change', check));
  check();
}

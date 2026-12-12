// arr-dashboard: small progressive enhancements, the pages work without it.
(() => {
  // Parts marked data-refresh="<url>" reload themselves every data-every seconds.
  document.querySelectorAll('[data-refresh]').forEach((el) => {
    const every = Number(el.dataset.every || 15) * 1000;
    const tick = async () => {
      if (document.hidden) return;
      try {
        const res = await fetch(el.dataset.refresh, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (res.ok) el.innerHTML = await res.text();
      } catch { /* keep the last content */ }
    };
    setInterval(tick, every);
  });

  // Confirm before destructive buttons: <button data-confirm="text">.
  document.addEventListener('submit', (e) => {
    const btn = e.submitter;
    if (btn && btn.dataset.confirm && !window.confirm(btn.dataset.confirm)) e.preventDefault();
  });

  // Language picker: go to /lang/<code>.
  document.querySelectorAll('select[data-lang]').forEach((s) =>
    s.addEventListener('change', () => { window.location.href = s.dataset.lang.replace('__', s.value); }));

  // Sidebar filter (library items etc.): <input data-filter="#target">.
  document.querySelectorAll('input[data-filter]').forEach((inp) => {
    const rows = () => document.querySelectorAll(inp.dataset.filter + ' [data-text]');
    inp.addEventListener('input', () => {
      const q = inp.value.toLowerCase();
      rows().forEach((r) => { r.hidden = q && !r.dataset.text.includes(q); });
    });
  });
})();

/* Notes de la promo : histogrammes, tri, filtre, mémorisation du numéro. */
(() => {
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* Histogramme : 20 tranches d'un point ; < 10 en bleus, ≥ 10 en oranges (plus soutenus loin de 10), la vôtre en rouge */
  function histogramme(svg) {
    const vals = JSON.parse(svg.dataset.valeurs || '[]');
    const note = svg.dataset.note !== undefined ? parseFloat(svg.dataset.note) : null;
    const draw = () => {
      const W = svg.clientWidth, H = svg.clientHeight;
      if (!W) return;
      const nb = Array(20).fill(0);
      vals.forEach(v => nb[Math.min(19, Math.floor(v))]++);
      const mx = Math.max(1, ...nb), L = 30, R = 6, T = 18, B = 24, w = (W - L - R) / 20, ih = H - T - B, petit = W < 520;
      const mi = note === null || Number.isNaN(note) ? -1 : Math.min(19, Math.floor(note));
      let h = '';
      [0, Math.ceil(mx / 2), mx].forEach(t => {
        const y = T + ih - ih * t / mx;
        h += `<line x1="${L}" x2="${W - R}" y1="${y}" y2="${y}" stroke="var(--line)"/><text x="${L - 6}" y="${y + 4}" text-anchor="end" font-size="12" fill="var(--mut)">${t}</text>`;
      });
      nb.forEach((c, i) => {
        if (!c) return;
        const bh = ih * c / mx, x = L + i * w + 1, y = T + ih - bh;
        const col = i === mi ? 'var(--rouge)'
          : i >= 10 ? `color-mix(in oklab, var(--o-loin) ${Math.round((i - 10) / 9 * 100)}%, var(--o-pres))`
          : `color-mix(in oklab, var(--b-loin) ${Math.round((9 - i) / 9 * 100)}%, var(--b-pres))`;
        h += `<rect x="${x}" y="${y}" width="${Math.max(1, w - 2)}" height="${bh}" rx="2" style="fill:${col}"/>`;
        if (w > 18 && !petit) h += `<text x="${x + w / 2 - 1}" y="${y - 4}" text-anchor="middle" font-size="12" fill="var(--mut)">${c}</text>`;
      });
      for (let t = 0; t <= 20; t += petit ? 5 : 2) {
        h += `<text x="${L + t * w}" y="${H - 6}" text-anchor="middle" font-size="12" fill="var(--mut)">${t}</text>`;
      }
      if (mi >= 0) h += `<text x="${L + mi * w + w / 2}" y="12" text-anchor="middle" font-size="12" font-weight="700" style="fill:var(--rouge)">vous</text>`;
      svg.innerHTML = h;
    };
    draw();
    const ro = new ResizeObserver(draw);
    ro.observe(svg);
  }

  /* Clic (ou Entrée) sur une ligne : ouvre/ferme le détail juste en dessous */
  function basculer(tr) {
    const det = tr.nextElementSibling;
    if (!det || !det.classList.contains('det')) return;
    det.hidden = !det.hidden;
    tr.classList.toggle('on', !det.hidden);
    const svg = det.querySelector('svg');
    if (!det.hidden && svg && !svg.dataset.pret) { svg.dataset.pret = '1'; histogramme(svg); }
  }
  document.addEventListener('click', e => {
    const tr = e.target.closest('tr.row');
    if (tr && !e.target.closest('a')) basculer(tr);
  });
  document.addEventListener('keydown', e => {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('tr.row')) { e.preventDefault(); basculer(e.target); }
  });

  /* Tri des tableaux .triable (la ligne de détail suit sa ligne) */
  $$('table.triable').forEach(table => {
    $$('th[data-tri]', table).forEach((th, col) => th.addEventListener('click', () => {
      const asc = th.getAttribute('aria-sort') !== 'ascending' && (th.dataset.tri === 'texte' || th.getAttribute('aria-sort') === 'descending');
      $$('th', table).forEach(x => x.removeAttribute('aria-sort'));
      th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
      const tbody = table.tBodies[0];
      const paires = $$('tr.row', tbody).map(tr => [tr, tr.nextElementSibling?.classList.contains('det') ? tr.nextElementSibling : null]);
      const val = tr => parseFloat(tr.cells[col].dataset.v ?? '-1');
      paires.sort((a, b) => (val(a[0]) - val(b[0])) * (asc ? 1 : -1));
      paires.forEach(([tr, det]) => { tbody.append(tr); if (det) tbody.append(det); });
    }));
  });

  /* Filtre texte */
  $$('input[data-filtre]').forEach(input => input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    $$(`${input.dataset.filtre} tr.row`).forEach(tr => {
      const ok = !q || tr.cells[0].textContent.toLowerCase().includes(q);
      tr.hidden = !ok;
      const det = tr.nextElementSibling;
      if (det?.classList.contains('det') && !ok) { det.hidden = true; tr.classList.remove('on'); }
    });
  }));

  /* Filtres du bandeau : rechargement automatique */
  $$('form[data-auto] select').forEach(s => s.addEventListener('change', () => s.form.submit()));
  $$('form[data-anonymat] select').forEach(s => s.addEventListener('change', () => { if (s.form.anonymat.value) s.form.submit(); }));

  /* Case « alertes e-mail » : enregistrée dès qu'on la coche ou décoche */
  $$('form[data-alertes] input[type=checkbox]').forEach(c => c.addEventListener('change', () => c.form.submit()));

  /* Bascule clair / sombre, mémorisée dans ce navigateur */
  const racine = document.documentElement;
  $$('[data-theme-toggle]').forEach(btn => {
    const maj = () => btn.setAttribute('aria-label', racine.dataset.theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre');
    maj();
    btn.addEventListener('click', () => {
      racine.dataset.theme = racine.dataset.theme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('theme', racine.dataset.theme); } catch { /* ignoré */ }
      maj();
    });
  });

  /* Numéro d'anonymat retenu dans ce navigateur uniquement */
  const form = document.querySelector('form[data-anonymat]');
  if (form) {
    try {
      if (!form.anonymat.value) form.anonymat.value = localStorage.getItem('anonymat') || '';
      form.addEventListener('submit', () => localStorage.setItem('anonymat', form.anonymat.value.trim().toUpperCase()));
    } catch { /* stockage indisponible : on ignore */ }
  }
})();

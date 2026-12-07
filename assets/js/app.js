(function () {
  // Menu mobile
  var btn = document.querySelector('.menu-btn');
  var menu = document.getElementById('menu');
  if (btn && menu) {
    btn.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Confirmation avant les actions importantes
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Saisie des notes : contrôle et moyenne en direct
  document.querySelectorAll('.grade-table tbody tr[data-row]').forEach(function (tr) {
    function calc() {
      var s = 0, w = 0;
      tr.querySelectorAll('input.note').forEach(function (inp) {
        var raw = inp.value.trim().replace(',', '.');
        var isAbs = raw.toUpperCase() === 'ABS';
        var bad = raw !== '' && !isAbs && (isNaN(+raw) || +raw < 0 || +raw > 20);
        inp.classList.toggle('bad', bad);
        inp.classList.toggle('abs', isAbs);
        if (raw === '' || bad || isAbs) return;
        var c = inp.getAttribute('data-type') === 'D' ? 2 : 1;
        s += (+raw) * c; w += c;
      });
      var out = tr.querySelector('[data-avg]');
      if (out) out.textContent = w ? (s / w).toFixed(2).replace('.', ',') : '—';
    }
    tr.addEventListener('input', calc);
    calc();
  });

  // Avertir si des notes non enregistrées
  var gradeForm = document.querySelector('form[data-grades]');
  if (gradeForm) {
    var dirty = false;
    gradeForm.addEventListener('input', function () { dirty = true; });
    gradeForm.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }

  // Accueil : diaporama des paroisses
  var dia = document.querySelector('[data-diaporama]');
  if (dia) {
    var slides = dia.querySelectorAll('.slide');
    var points = dia.querySelectorAll('.slide-point');
    var legende = dia.querySelector('.slide-legende');
    var pause = dia.querySelector('.slide-pause');
    var duree = 6000, idx = 0, minuteur = null;
    var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    dia.style.setProperty('--duree', duree + 'ms');
    function aller(n) {
      slides[idx].classList.remove('is-on');
      if (points[idx]) { points[idx].classList.remove('is-on'); points[idx].removeAttribute('aria-current'); }
      idx = (n + slides.length) % slides.length;
      var img = slides[idx].querySelector('img');
      if (img && img.loading === 'lazy') img.loading = 'eager';
      slides[idx].classList.add('is-on');
      if (points[idx]) { points[idx].classList.add('is-on'); points[idx].setAttribute('aria-current', 'true'); }
      if (legende) legende.textContent = slides[idx].getAttribute('data-legende') || '';
    }
    function lancer() {
      arreter();
      if (slides.length < 2) return;
      dia.classList.add('en-lecture');
      minuteur = setInterval(function () { aller(idx + 1); }, duree);
    }
    function arreter() { clearInterval(minuteur); minuteur = null; dia.classList.remove('en-lecture'); }
    points.forEach(function (p, i) {
      p.addEventListener('click', function () { aller(i); if (minuteur) lancer(); });
    });
    if (pause) pause.addEventListener('click', function () {
      var enPause = pause.getAttribute('aria-pressed') === 'true';
      pause.setAttribute('aria-pressed', enPause ? 'false' : 'true');
      pause.setAttribute('aria-label', enPause ? 'Mettre le défilement en pause' : 'Reprendre le défilement');
      if (enPause) lancer(); else arreter();
    });
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) arreter();
      else if (!reduit && (!pause || pause.getAttribute('aria-pressed') !== 'true')) lancer();
    });
    if (reduit && pause) { pause.setAttribute('aria-pressed', 'true'); pause.setAttribute('aria-label', 'Reprendre le défilement'); }
    else lancer();
  }

  // Photos en plein écran : tout bouton .thumb[data-full], groupé par .thumbs
  var lb = null, liste = [], pos = 0;
  function montrer() {
    lb.querySelector('img').src = liste[pos];
    lb.querySelector('.lb-count').textContent = liste.length > 1 ? (pos + 1) + ' / ' + liste.length : '';
    lb.querySelector('.lb-prev').hidden = lb.querySelector('.lb-next').hidden = liste.length < 2;
  }
  function fermer() { lb.hidden = true; document.body.style.overflow = ''; }
  function creer() {
    lb = document.createElement('div');
    lb.className = 'lightbox'; lb.hidden = true;
    lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Photo en plein écran');
    lb.innerHTML = '<button type="button" class="lb-close" aria-label="Fermer">×</button><button type="button" class="lb-prev" aria-label="Photo précédente">‹</button><img alt=""><button type="button" class="lb-next" aria-label="Photo suivante">›</button><span class="lb-count"></span>';
    document.body.appendChild(lb);
    lb.querySelector('.lb-close').onclick = fermer;
    lb.querySelector('.lb-prev').onclick = function (e) { e.stopPropagation(); pos = (pos - 1 + liste.length) % liste.length; montrer(); };
    lb.querySelector('.lb-next').onclick = function (e) { e.stopPropagation(); pos = (pos + 1) % liste.length; montrer(); };
    lb.addEventListener('click', function (e) { if (e.target === lb) fermer(); });
    document.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') fermer();
      if (e.key === 'ArrowLeft') lb.querySelector('.lb-prev').click();
      if (e.key === 'ArrowRight') lb.querySelector('.lb-next').click();
    });
  }
  document.querySelectorAll('.thumb[data-full]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!lb) creer();
      var groupe = b.closest('.thumbs');
      liste = Array.prototype.map.call((groupe || document).querySelectorAll('.thumb[data-full]'), function (x) { return x.getAttribute('data-full'); });
      pos = Math.max(0, liste.indexOf(b.getAttribute('data-full')));
      montrer(); lb.hidden = false; document.body.style.overflow = 'hidden';
      lb.querySelector('.lb-close').focus();
    });
  });
})();

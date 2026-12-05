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
})();

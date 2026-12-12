(function () {
  'use strict';
  var html = document.documentElement;
  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var sda = window.CSS && CSS.supports && CSS.supports('(animation-timeline: view()) and (animation-range: entry)');
  var sdaScroll = window.CSS && CSS.supports && CSS.supports('(animation-timeline: scroll()) and (animation-range: 0% 100%)');
  function tous(sel, racine) { return Array.prototype.slice.call((racine || document).querySelectorAll(sel)); }

  // ---------- Entrée en cascade : --sibling-index pour les navigateurs sans sibling-index() ----------
  if (!reduit && window.CSS && CSS.supports && !CSS.supports('animation-delay: calc(sibling-index() * 0.1s)')) {
    tous('.zone-admin main.stack, .zone-suivi main.stack, .zone-formateur main.stack, .dossiers, .suivi-grille, .nouvelles-grille').forEach(function (liste) {
      Array.prototype.forEach.call(liste.children, function (el, i) { el.style.setProperty('--sibling-index', i + 1); });
    });
  }

  // ---------- Mot de passe : bouton « Afficher » pour voir ce qu'on tape ----------
  var OEIL = '<svg class="ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="barre" d="M4 4l16 16"/></svg>';
  tous('input[type="password"]').forEach(function (champ) {
    var boite = document.createElement('span');
    boite.className = 'champ-secret';
    champ.parentNode.insertBefore(boite, champ);
    boite.appendChild(champ);
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'voir-secret';
    btn.setAttribute('aria-pressed', 'false');
    if (champ.id) btn.setAttribute('aria-controls', champ.id);
    btn.innerHTML = OEIL + '<span>Afficher</span>';
    boite.appendChild(btn);
    btn.addEventListener('click', function () {
      var voir = champ.type === 'password';
      champ.type = voir ? 'text' : 'password';
      btn.setAttribute('aria-pressed', voir ? 'true' : 'false');
      btn.querySelector('span').textContent = voir ? 'Masquer' : 'Afficher';
      champ.focus();
    });
    // Remis en mode caché à l'envoi : le navigateur peut ainsi proposer d'enregistrer le mot de passe.
    if (champ.form) champ.form.addEventListener('submit', function () { champ.type = 'password'; });
  });

  // ---------- Menus (site et administration) ----------
  function bascule(btn, panneau) {
    if (!btn || !panneau) return;
    btn.addEventListener('click', function () {
      var ouvert = panneau.classList.toggle('open');
      btn.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && panneau.classList.contains('open')) { panneau.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
    });
  }
  bascule(document.querySelector('.menu-btn'), document.getElementById('menu'));
  bascule(document.querySelector('.admin-nav-btn'), document.getElementById('admin-menu'));
  // Bouton « Fermer le menu » en bas du menu de l'administration (téléphone)
  tous('[data-ferme]').forEach(function (b) {
    b.addEventListener('click', function () {
      var panneau = document.getElementById(b.getAttribute('data-ferme'));
      var btn = document.querySelector('[aria-controls="' + b.getAttribute('data-ferme') + '"]');
      if (panneau) panneau.classList.remove('open');
      if (btn) { btn.setAttribute('aria-expanded', 'false'); btn.scrollIntoView({ block: 'nearest' }); btn.focus(); }
    });
  });

  // Barre des espaces (formateurs, membre, suivi) : « Masquer » / « Menu » sur téléphone, choix retenu
  tous('.subbar').forEach(function (barre) {
    var btn = barre.querySelector('.subbar-btn');
    if (!btn) return;
    var txt = btn.querySelector('.subbar-btn-txt');
    function poser(replie) {
      barre.classList.toggle('replie', replie);
      btn.setAttribute('aria-expanded', replie ? 'false' : 'true');
      btn.setAttribute('aria-label', replie ? 'Afficher le menu de l’espace' : 'Masquer le menu de l’espace');
      txt.textContent = replie ? 'Afficher' : 'Masquer';
    }
    var replie = false;
    try { replie = localStorage.getItem('barre-espace-repliee') === '1'; } catch (e) {}
    poser(replie);
    btn.addEventListener('click', function () {
      var r = !barre.classList.contains('replie');
      poser(r);
      try { localStorage.setItem('barre-espace-repliee', r ? '1' : '0'); } catch (e) {}
    });
  });

  // Confirmation avant les actions importantes
  tous('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Petite animation au clic sur les boutons
  if (!reduit) {
    document.addEventListener('pointerdown', function (e) {
      var b = e.target.closest && e.target.closest('.btn');
      if (!b) return;
      b.classList.remove('clic'); void b.offsetWidth; b.classList.add('clic');
    });
    document.addEventListener('animationend', function (e) { if (e.animationName === 'clic') e.target.classList.remove('clic'); });
  }

  // ---------- Filtres sur chaque tableau : recherche + liste par colonne aux valeurs peu nombreuses ----------
  function sansAccent(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/\s+/g, ' ').trim(); }
  tous('table.t').forEach(function (table, n) {
    var corps = table.tBodies[0];
    if (!corps || !table.tHead || corps.rows.length < 4 || table.hasAttribute('data-sans-filtre')) return;
    var lignes = [].slice.call(corps.rows);
    var entetes = [].slice.call(table.tHead.rows[0].cells);
    var barre = document.createElement('div');
    barre.className = 'filtre-tableau';
    var id = 'filtre-t' + n;
    barre.innerHTML = '<label class="filtre-recherche"><span>Rechercher</span><input type="search" id="' + id + '" autocomplete="off" spellcheck="false" placeholder="Nom, paroisse…"></label>';
    var listes = [];
    entetes.forEach(function (th, i) {
      var titre = th.textContent.trim();
      if (!titre) return;
      var cellules = lignes.map(function (r) { return r.cells[i]; });
      if (cellules.some(function (c) { return !c || c.querySelector('input, select, textarea, button, form'); })) return;
      var vals = [];
      cellules.forEach(function (c) { var v = c.textContent.replace(/\s+/g, ' ').trim(); if (v && vals.indexOf(v) < 0) vals.push(v); });
      if (vals.length < 2 || vals.length > 12 || vals.length > lignes.length * 0.6) return;
      vals.sort(function (a, b) { return a.localeCompare(b, 'fr', { numeric: true }); });
      var lab = document.createElement('label');
      lab.innerHTML = '<span></span><select><option value="">Tous</option></select>';
      lab.firstChild.textContent = titre;
      var sel = lab.querySelector('select');
      vals.forEach(function (v) { var o = document.createElement('option'); o.value = v; o.textContent = v; sel.appendChild(o); });
      barre.appendChild(lab);
      listes.push({ i: i, sel: sel });
    });
    var etat = document.createElement('span');
    etat.className = 'filtre-compte';
    etat.setAttribute('role', 'status');
    barre.appendChild(etat);
    var champ = barre.querySelector('input');
    var textes = lignes.map(function (r) { return sansAccent(r.textContent); });
    function filtrer() {
      var mots = sansAccent(champ.value).split(' ').filter(Boolean), vus = 0;
      lignes.forEach(function (r, k) {
        var ok = mots.every(function (m) { return textes[k].indexOf(m) >= 0; }) &&
          listes.every(function (l) { return !l.sel.value || (r.cells[l.i] && r.cells[l.i].textContent.replace(/\s+/g, ' ').trim() === l.sel.value); });
        r.hidden = !ok;
        if (ok) vus++;
      });
      etat.textContent = vus === lignes.length ? lignes.length + ' ligne' + (lignes.length > 1 ? 's' : '') : vus + ' sur ' + lignes.length + ' ligne' + (lignes.length > 1 ? 's' : '');
      barre.classList.toggle('actif', vus !== lignes.length);
    }
    barre.addEventListener('input', filtrer);
    barre.addEventListener('change', filtrer);
    var hote = table.closest('.table-wrap') || table;
    hote.parentNode.insertBefore(barre, hote);
    filtrer();
  });

  // ---------- Saisie des notes : de 0 à 20 compris, jamais négatives ----------
  var MSG_NOTE = 'Une note va de 0 à 20 (0 et 20 compris), sans nombre négatif. Écrivez ABS pour un absent.';
  function noteValide(raw) {
    return /^\d{1,2}([.]\d{1,2})?$/.test(raw) && +raw >= 0 && +raw <= 20;
  }
  // Le signe « - » et les lettres (hors ABS) ne s’écrivent pas dans une case de note
  document.addEventListener('beforeinput', function (e) {
    var t = e.target;
    if (!t.matches || !t.matches('input.note, input.note-seule') || !e.data) return;
    var permis = t.hasAttribute('data-sans-abs') ? /^[0-9.,]+$/ : /^[0-9.,aAbBsS]+$/;
    if (!permis.test(e.data)) { e.preventDefault(); t.classList.add('refus'); setTimeout(function () { t.classList.remove('refus'); }, 400); }
  });
  tous('input.note-seule').forEach(function (inp) {
    function verif() {
      var raw = inp.value.trim().replace(',', '.');
      var bad = raw !== '' && !noteValide(raw);
      inp.classList.toggle('bad', bad);
      inp.setCustomValidity(bad ? MSG_NOTE : '');
    }
    inp.addEventListener('input', verif);
    verif();
  });

  // ---------- Saisie des notes : contrôle et moyenne en direct ----------
  tous('.grade-table tbody tr[data-row]').forEach(function (tr) {
    function calc() {
      var s = 0, w = 0;
      tr.querySelectorAll('input.note').forEach(function (inp) {
        var raw = inp.value.trim().replace(',', '.');
        var isAbs = raw.toUpperCase() === 'ABS';
        var bad = raw !== '' && !isAbs && !noteValide(raw);
        inp.classList.toggle('bad', bad);
        inp.setCustomValidity(bad ? MSG_NOTE : '');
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
  var gradeForm = document.querySelector('form[data-grades]');
  if (gradeForm) {
    var dirty = false;
    gradeForm.addEventListener('input', function () { dirty = true; });
    gradeForm.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  }

  // ---------- En-tête compact et bouton « Revenir en haut » ----------
  var sentinelle = document.querySelector('.sentinelle-haut');
  if (sentinelle && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { html.classList.toggle('defile', !es[0].isIntersecting); }).observe(sentinelle);
  }
  var anneauD = document.querySelector('.moitie-d i'), anneauG = document.querySelector('.moitie-g i');
  var attente = false;
  function surDefilement() {
    attente = false;
    var y = window.scrollY, max = document.documentElement.scrollHeight - window.innerHeight;
    html.classList.toggle('defile-loin', y > Math.max(500, window.innerHeight * .8));
    if (!sdaScroll && anneauD && max > 0) {
      var p = Math.min(1, y / max);
      anneauD.style.setProperty('--p1', Math.min(1, p * 2));
      anneauG.style.setProperty('--p2', Math.max(0, p * 2 - 1));
    }
  }
  window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(surDefilement); } }, { passive: true });
  surDefilement();
  var haut = document.querySelector('.haut-de-page');
  if (haut) haut.addEventListener('click', function (e) {
    e.preventDefault();
    window.scrollTo({ top: 0, behavior: reduit ? 'auto' : 'smooth' });
    var cible = document.getElementById('contenu');
    if (cible) { cible.setAttribute('tabindex', '-1'); cible.focus({ preventScroll: true }); }
  });

  // ---------- Apparition au défilement (solution de repli sans animation-timeline) ----------
  var aReveler = tous('[data-reveal]');
  if (!reduit && !sda && aReveler.length && 'IntersectionObserver' in window) {
    html.classList.add('reveal-io');
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('vu'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
    aReveler.forEach(function (el) { io.observe(el); });
  }

  // ---------- Chiffres clés : comptent de 0 à leur valeur ----------
  var compteurs = tous('[data-compte]');
  if (!reduit && compteurs.length && 'IntersectionObserver' in window) {
    var ioC = new IntersectionObserver(function (es) {
      es.forEach(function (en) {
        if (!en.isIntersecting) return;
        ioC.unobserve(en.target);
        var el = en.target, fin = +el.getAttribute('data-compte'), dec = +el.getAttribute('data-dec') || 0, t0 = null, duree = 1600;
        function pas(t) {
          if (t0 === null) t0 = t;
          var k = Math.min(1, (t - t0) / duree), e = 1 - Math.pow(1 - k, 3);
          el.textContent = dec ? (fin * e).toFixed(dec).replace('.', ',') : Math.round(fin * e);
          if (k < 1) requestAnimationFrame(pas);
        }
        requestAnimationFrame(pas);
      });
    }, { threshold: .6 });
    compteurs.forEach(function (el) { var d = +el.getAttribute('data-dec') || 0; el.textContent = d ? (0).toFixed(d).replace('.', ',') : '0'; ioC.observe(el); });
  }

  // ---------- Bandeau d’accueil : photos qui glissent vers la gauche ----------
  var dia = document.querySelector('[data-diaporama]');
  if (dia) {
    var slides = tous('.slide', dia), points = tous('.slide-point', dia);
    var legende = dia.querySelector('.slide-legende'), pause = dia.querySelector('.slide-pause');
    var duree = +dia.getAttribute('data-duree') || 6000, idx = 0, minuteur = null, enPause = reduit;
    if (!reduit) dia.classList.add('anime');
    function nettoyer(s) {
      s.style.transition = 'none';
      s.classList.remove('is-out', 'is-out-d');
      void s.offsetWidth;
      s.style.transition = '';
    }
    function aller(n, sens) {
      n = (n + slides.length) % slides.length;
      if (n === idx) return;
      sens = sens || 1;
      var ancien = slides[idx], nouveau = slides[n];
      var img = nouveau.querySelector('img');
      if (img && img.loading === 'lazy') img.loading = 'eager';
      if (!reduit) {
        nouveau.style.transition = 'none';
        nouveau.style.transform = 'translateX(' + (sens > 0 ? 100 : -100) + '%)';
        nouveau.style.visibility = 'visible';
        void nouveau.offsetWidth;
        nouveau.style.transition = ''; nouveau.style.transform = ''; nouveau.style.visibility = '';
      }
      ancien.classList.remove('is-on');
      if (!reduit) { ancien.classList.add(sens > 0 ? 'is-out' : 'is-out-d'); setTimeout(function () { nettoyer(ancien); }, 1300); }
      nouveau.classList.add('is-on');
      if (points[idx]) { points[idx].classList.remove('is-on'); points[idx].removeAttribute('aria-current'); }
      if (points[n]) { points[n].classList.add('is-on'); points[n].setAttribute('aria-current', 'true'); }
      idx = n;
      if (legende) legende.textContent = nouveau.getAttribute('data-legende') || '';
      // Relance la barre de progression du point actif
      if (minuteur) { dia.classList.remove('en-lecture'); void dia.offsetWidth; dia.classList.add('en-lecture'); }
    }
    function lancer() {
      arreter();
      if (slides.length < 2 || enPause || document.hidden) return;
      dia.classList.add('en-lecture');
      minuteur = setInterval(function () { aller(idx + 1, 1); }, duree);
    }
    function arreter() { clearInterval(minuteur); minuteur = null; dia.classList.remove('en-lecture'); }
    function majPause() {
      if (!pause) return;
      pause.classList.toggle('en-pause', enPause);
      pause.setAttribute('aria-label', enPause ? 'Reprendre le défilement des photos' : 'Arrêter le défilement des photos');
    }
    points.forEach(function (p, i) { p.addEventListener('click', function () { aller(i, i > idx ? 1 : -1); if (minuteur) lancer(); }); });
    if (pause) pause.addEventListener('click', function () { enPause = !enPause; majPause(); if (enPause) arreter(); else lancer(); });
    document.addEventListener('visibilitychange', function () { if (document.hidden) arreter(); else lancer(); });
    // Glissement au doigt
    var x0 = null, y0 = null;
    dia.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    dia.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      x0 = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.3) { aller(idx + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1); if (minuteur) lancer(); }
    }, { passive: true });
    majPause();
    lancer();
  }

  // ---------- Bandes qui défilent : pause au toucher et bouton Arrêter ----------
  tous('[data-bande]').forEach(function (b) {
    var bouton = b.nextElementSibling && b.nextElementSibling.matches('[data-pause-bande]') ? b.nextElementSibling : null;
    var relache = null;
    b.addEventListener('touchstart', function () { clearTimeout(relache); b.classList.add('touche'); }, { passive: true });
    b.addEventListener('touchend', function () { relache = setTimeout(function () { b.classList.remove('touche'); }, 1800); }, { passive: true });
    if (bouton) bouton.addEventListener('click', function () {
      var arretee = b.classList.toggle('arretee');
      bouton.classList.toggle('en-pause', arretee);
      bouton.querySelector('span').textContent = arretee ? 'Reprendre' : 'Arrêter';
      bouton.setAttribute('aria-label', bouton.getAttribute('aria-label').replace(arretee ? 'Arrêter' : 'Reprendre', arretee ? 'Reprendre' : 'Arrêter'));
    });
  });

  // ---------- Photos en plein écran : tout bouton .thumb[data-full], groupé par .thumbs ----------
  var lb = null, liste = [], pos = 0, declencheur = null;
  function montrer(sens) {
    var it = liste[pos];
    lb.querySelector('img').src = it.src;
    lb.querySelector('img').alt = it.legende || '';
    lb.querySelector('figcaption').textContent = it.legende || '';
    lb.querySelector('.lb-count').textContent = liste.length > 1 ? (pos + 1) + ' / ' + liste.length : '';
    lb.querySelector('.lb-prev').hidden = lb.querySelector('.lb-next').hidden = liste.length < 2;
    if (sens && !reduit) {
      lb.classList.remove('va-gauche', 'va-droite', 'ouvre'); void lb.offsetWidth;
      lb.classList.add(sens > 0 ? 'va-gauche' : 'va-droite');
    }
  }
  function fermer() {
    if (lb.hidden) return;
    function fin() { lb.hidden = true; lb.classList.remove('ferme'); document.body.style.overflow = ''; if (declencheur) declencheur.focus(); }
    if (reduit) return fin();
    lb.classList.remove('ouvre', 'va-gauche', 'va-droite'); lb.classList.add('ferme');
    setTimeout(fin, 240);
  }
  function suivant(d) { pos = (pos + d + liste.length) % liste.length; montrer(d); }
  function creer() {
    lb = document.createElement('div');
    lb.className = 'lightbox'; lb.hidden = true;
    lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Photo en plein écran');
    lb.innerHTML = '<button type="button" class="lb-close" aria-label="Fermer">×</button><button type="button" class="lb-prev" aria-label="Photo précédente">‹</button><figure><img alt=""><figcaption></figcaption></figure><button type="button" class="lb-next" aria-label="Photo suivante">›</button><span class="lb-count"></span>';
    document.body.appendChild(lb);
    lb.querySelector('.lb-close').onclick = fermer;
    lb.querySelector('.lb-prev').onclick = function (e) { e.stopPropagation(); suivant(-1); };
    lb.querySelector('.lb-next').onclick = function (e) { e.stopPropagation(); suivant(1); };
    lb.addEventListener('click', function (e) { if (e.target === lb) fermer(); });
    document.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') fermer();
      if (e.key === 'ArrowLeft' && liste.length > 1) suivant(-1);
      if (e.key === 'ArrowRight' && liste.length > 1) suivant(1);
      if (e.key === 'Tab') { // garde le focus dans la visionneuse
        var f = tous('button:not([hidden])', lb), i = f.indexOf(document.activeElement);
        e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
      }
    });
    var lx = null;
    lb.addEventListener('touchstart', function (e) { lx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (lx === null || liste.length < 2) return;
      var dx = e.changedTouches[0].clientX - lx; lx = null;
      if (Math.abs(dx) > 50) suivant(dx < 0 ? 1 : -1);
    }, { passive: true });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.thumb[data-full]');
    if (!b) return;
    if (!lb) creer();
    var groupe = b.closest('.thumbs');
    liste = tous('.thumb[data-full]:not([data-dup])', groupe || document).map(function (x) { return { src: x.getAttribute('data-full'), legende: x.getAttribute('data-legende') || '' }; });
    var src = b.getAttribute('data-full');
    pos = Math.max(0, liste.map(function (x) { return x.src; }).indexOf(src));
    declencheur = b.hasAttribute('data-dup') ? null : b;
    montrer(0);
    lb.hidden = false; document.body.style.overflow = 'hidden';
    if (!reduit) { lb.classList.remove('ferme', 'va-gauche', 'va-droite'); void lb.offsetWidth; lb.classList.add('ouvre'); }
    lb.querySelector('.lb-close').focus();
  });

  // ---------- Administration : aperçu d’une photo avant l’enregistrement ----------
  tous('input[type=file][data-apercu]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var cible = document.getElementById(inp.getAttribute('data-apercu'));
      if (!cible) return;
      var f = inp.files && inp.files[0];
      if (!f) { cible.classList.remove('visible'); return; }
      var img = cible.querySelector('img');
      if (img.src && img.src.indexOf('blob:') === 0) URL.revokeObjectURL(img.src);
      img.src = URL.createObjectURL(f);
      cible.classList.add('visible');
    });
  });
  // Chiffres clés : la valeur fixe n’est utile que pour le type « Valeur fixe »
  tous('select[data-type-chiffre]').forEach(function (s) {
    function maj() {
      var champ = document.getElementById(s.getAttribute('data-type-chiffre'));
      if (champ) { champ.disabled = s.value !== 'fixe'; champ.closest('.field').style.opacity = s.value !== 'fixe' ? .5 : 1; }
    }
    s.addEventListener('change', maj); maj();
  });
})();

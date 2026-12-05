<?php
declare(strict_types=1);

function icone(string $nom, int $taille = 20): string
{
    $p = [
        'croix' => '<path d="M12 2v20M6 8h12"/>',
        'cadenas' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'imprimer' => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/>',
        'excel' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 13l4 5M13 13l-4 5"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'trophee' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4zM17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
        'utilisateur' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'eglise' => '<path d="M12 2v4M10 4h4"/><path d="M6 21V11l6-5 6 5v10"/><path d="M3 21h18"/><path d="M10 21v-4a2 2 0 0 1 4 0v4"/>',
        'photo' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
        'corbeille' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'fleche' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'calendrier' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'check' => '<path d="M5 12l5 5L20 7"/>',
        'cle' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
        'graph' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'envoyer' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>',
        'lieu' => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
    ][$nom] ?? '';
    return '<svg class="ico" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/**
 * @param array $o ['zone' => 'public'|'formateur'|'membre'|'admin', 'actif' => 'accueil'..., 'print' => bool]
 */
function page_header(string $titre, array $o = []): void
{
    $zone = $o['zone'] ?? 'public';
    $actif = $o['actif'] ?? '';
    $desc = $o['description'] ?? 'Coordination sectorielle des servants de messe — Secteur Père Francis Yapo Yapo d’Adzopé, diocèse d’Agboville.';
    ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> · Servants de messe — Secteur Père Francis Yapo Yapo</title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#0B2A4A">
<link rel="icon" href="<?= e(asset('assets/img/logo.jpg')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
</head>
<body class="zone-<?= e($zone) ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="topbar">
  <div class="wrap topbar-in">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" width="44" height="44">
      <span><strong>Servants de messe</strong><small>Secteur Père Francis Yapo Yapo</small></span>
    </a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="Ouvrir le menu"><?= icone('menu', 24) ?></button>
    <nav id="menu" class="menu" aria-label="Navigation principale">
      <?php
      $liens = [
          'accueil' => ['index.php', 'Accueil'],
          'nouvelles' => ['nouvelles.php', 'Nouvelles'],
          'paroisses' => ['paroisses.php', 'Paroisses'],
          'membre' => ['membre.php', 'Membre'],
          'classement' => ['classement.php', 'Classement général'],
          'honneur' => ['tableau-honneur.php', 'Tableau d’honneur'],
      ];
      foreach ($liens as $k => [$h, $t]) {
          echo '<a href="' . e(url($h)) . '"' . ($k === $actif ? ' aria-current="page"' : '') . '>' . e($t) . '</a>';
      }
      if (appareil_admin()) {
          echo '<a class="menu-admin" href="' . e(url('admin/index.php')) . '"' . ($zone === 'admin' ? ' aria-current="page"' : '') . '>' . icone('cle', 16) . ' Administration</a>';
      }
      ?>
    </nav>
  </div>
  <?php if ($zone === 'formateur' && ($p = formateur_paroisse())): ?>
  <div class="subbar"><div class="wrap subbar-in">
    <span><?= icone('cadenas', 16) ?> Espace formateurs · <strong><?= e($p['nom']) ?></strong></span>
    <nav aria-label="Espace formateurs">
      <a href="<?= e(url('formateur/index.php')) ?>">Les niveaux</a>
      <a href="<?= e(url('formateur/cahier.php')) ?>">Cahier de suivi</a>
      <a href="<?= e(url('formateur/comptes-rendus.php')) ?>">Comptes rendus</a>
      <a href="<?= e(url('formateur/import.php')) ?>">Importer la liste</a>
      <a href="<?= e(url('formateur/renvois.php')) ?>">Servants renvoyés</a>
      <form method="post" action="<?= e(url('deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Déconnexion</button></form>
    </nav>
  </div></div>
  <?php elseif ($zone === 'membre' && ($m = membre_connecte())): ?>
  <div class="subbar"><div class="wrap subbar-in">
    <span><?= icone('utilisateur', 16) ?> Espace membre · <strong><?= e($m['nom'] . ' ' . $m['prenoms']) ?></strong></span>
    <nav aria-label="Espace membre"><form method="post" action="<?= e(url('deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Déconnexion</button></form></nav>
  </div></div>
  <?php elseif ($zone === 'suivi' && suivi_connecte()): ?>
  <div class="subbar subbar-suivi"><div class="wrap subbar-in">
    <span><?= icone('photo', 16) ?> Espace suivi des paroisses · <strong><?= e(suivi_nom()) ?></strong></span>
    <nav aria-label="Espace suivi">
      <a href="<?= e(url('suivi/index.php#cahiers')) ?>">Cahiers du samedi</a>
      <a href="<?= e(url('suivi/index.php#cr')) ?>">Comptes rendus</a>
      <a href="<?= e(url('suivi/index.php#libres')) ?>">Samedis sans séance</a>
      <a href="<?= e(url('suivi/profil.php')) ?>">Mon profil</a>
      <form method="post" action="<?= e(url('suivi/deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Déconnexion</button></form>
    </nav>
  </div></div>
  <?php elseif ($zone === 'admin' && admin_connecte()): ?>
  <div class="subbar subbar-admin"><div class="wrap subbar-in">
    <span><?= icone('cle', 16) ?> Administration du secteur</span>
    <nav aria-label="Administration">
      <a href="<?= e(url('admin/index.php')) ?>">Tableau de bord</a>
      <a href="<?= e(url('admin/publications.php')) ?>">Publications</a>
      <a href="<?= e(url('admin/bilan.php')) ?>">Bilan</a>
      <a href="<?= e(url('admin/exports.php')) ?>">Impressions et exports</a>
      <a href="<?= e(url('admin/nouvelles.php')) ?>">Nouvelles</a>
      <a href="<?= e(url('admin/paroisses.php')) ?>">Paroisses</a>
      <a href="<?= e(url('admin/reglages.php')) ?>">Réglages</a>
      <form method="post" action="<?= e(url('admin/deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Quitter</button></form>
    </nav>
  </div></div>
  <?php endif; ?>
</header>
<?php
    $f = flashes();
    if ($zone === 'formateur' && !array_filter($f, fn($x) => $x[0] === 'err') && ($pp = formateur_paroisse()) && ($r = rappel_cahier((int)$pp['id']))) {
        $f[] = [$r[0] === 'info' ? 'ok' : $r[0], $r[1]];
    }
    if ($f) {
        echo '<div class="wrap flashes" role="status">';
        foreach ($f as [$t, $msg]) {
            echo '<div class="flash flash-' . e($t) . '">' . e($msg) . '</div>';
        }
        echo '</div>';
    }
    echo '<div id="contenu"></div>';
}

function page_footer(): void
{
    $tel = reglage('contact_tel', '');
    $mail = reglage('contact_mail', '');
    ?>
<footer class="footer">
  <div class="wrap footer-in">
    <div class="footer-brand">
      <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" width="72" height="72">
      <div>
        <strong>Coordination sectorielle des servants de messe</strong>
        <span>Secteur Père Francis Yapo Yapo d’Adzopé</span>
        <span>Diocèse d’Agboville · Côte d’Ivoire</span>
      </div>
    </div>
    <nav class="footer-col" aria-label="Pied de page">
      <strong>Navigation</strong>
      <a href="<?= e(url('nouvelles.php')) ?>">Nouvelles</a>
      <a href="<?= e(url('paroisses.php')) ?>">Paroisses</a>
      <a href="<?= e(url('membre.php')) ?>">Espace membre</a>
      <a href="<?= e(url('classement.php')) ?>">Classement général</a>
      <a href="<?= e(url('tableau-honneur.php')) ?>">Tableau d’honneur</a>
      <a href="<?= e(url('suivi/connexion.php')) ?>" style="opacity:.7">Espace suivi (accès par code)</a>
    </nav>
    <div class="footer-col">
      <strong>Contact</strong>
      <span>Adzopé, Côte d’Ivoire</span>
      <?php if ($tel): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $tel)) ?>"><?= e($tel) ?></a><?php endif; ?>
      <?php if ($mail): ?><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a><?php endif; ?>
    </div>
  </div>
  <div class="wrap footer-bas">© <?= date('Y') ?> Coordination sectorielle des servants de messe · Secteur Père Francis Yapo Yapo d’Adzopé</div>
</footer>
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
<?php
}

function badge_etat(string $etat): string
{
    [$t, $c] = ETATS[$etat] ?? ETATS['saisie'];
    return '<span class="pill pill-' . $c . '">' . e($t) . '</span>';
}

function select_semestre(?array $courant, array $extra = [], bool $publiesSeulement = false, string $type = ''): string
{
    $list = semestres();
    if ($publiesSeulement) {
        $list = array_values(array_filter($list, fn($s) => publie((int)$s['id'], $type)));
    }
    if (!$list) {
        return '';
    }
    $h = '<form method="get" class="filters">';
    foreach ($extra as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $h .= '<label>Semestre<select name="s" onchange="this.form.submit()">';
    foreach ($list as $s) {
        $lab = semestre_label($s) . ($s['statut'] === 'en_cours' ? ' (en cours)' : ($s['statut'] === 'cloture' ? ' (clôturé)' : ' (à venir)'));
        $h .= '<option value="' . (int)$s['id'] . '"' . ($courant && (int)$courant['id'] === (int)$s['id'] ? ' selected' : '') . '>' . e($lab) . '</option>';
    }
    $h .= '</select></label><noscript><button class="btn btn-sm">Afficher</button></noscript></form>';
    return $h;
}

/** En-tête commun des documents imprimables (A4). */
function doc_header(string $titre): void
{
    ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Great+Vibes&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/print.css')) ?>">
</head>
<body>
<div class="print-bar">
  <button type="button" onclick="window.print()"><?= icone('imprimer', 18) ?> Imprimer / Enregistrer en PDF</button>
  <a href="javascript:history.back()">← Retour</a>
  <span>Astuce : dans la fenêtre d’impression, choisissez « Enregistrer au format PDF ».</span>
</div>
<?php
}

function doc_footer(): void
{
    echo "</body>\n</html>\n";
}

function doc_entete_secteur(string $sousTitre = ''): string
{
    return '<header class="doc-head"><img src="' . e(asset('assets/img/logo.jpg')) . '" alt="Logo de la coordination sectorielle des servants de messe" width="90" height="90">'
        . '<div><span class="doc-kicker">Diocèse d’Agboville</span><strong class="doc-org">Secteur Père Francis Yapo Yapo d’Adzopé</strong>'
        . '<span class="doc-sub">Coordination sectorielle des servants de messe' . ($sousTitre ? ' · ' . e($sousTitre) : '') . '</span></div></header>';
}

function signatures_secteur(?string $aumParoisse = null): string
{
    $s = [
        ['L’Aumônier sectoriel', reglage('nom_aumonier_sectoriel', '')],
        ['L’Aumônier de paroisse', $aumParoisse ?? ''],
        ['Le Formateur sectoriel', reglage('nom_formateur_sectoriel', '')],
    ];
    $h = '<section class="signatures">';
    foreach ($s as [$role, $nom]) {
        $h .= '<div><strong>' . e($role) . '</strong><span class="sig-space"></span><span class="sig-line"></span><span>' . e($nom ?: ' ') . '</span></div>';
    }
    return $h . '</section>';
}

function medaille(int $rang, int $taille = 64): string
{
    $c = [1 => ['#C99A2E', '#F0CD6A', '#8A6A1F', '#4A3300'], 2 => ['#9AA3AF', '#DDE2E8', '#6B7280', '#2E333D'], 3 => ['#A8673A', '#DDA477', '#7A4520', '#3E2210']][$rang] ?? ['#0D6EDB', '#BFE6FD', '#0B2A4A', '#0B2A4A'];
    $lab = $rang === 1 ? '1er' : $rang . 'e';
    $h = (int)round($taille * 84 / 72);
    return '<svg class="medal" width="' . $taille . '" height="' . $h . '" viewBox="0 0 72 84" role="img" aria-label="Médaille ' . $lab . '">'
        . '<path d="M22 46 L12 82 L24 75 L32 84 L36 52 Z" fill="#1A82F0"/><path d="M50 46 L60 82 L48 75 L40 84 L36 52 Z" fill="#0B2A4A"/>'
        . '<circle cx="36" cy="34" r="30" fill="' . $c[0] . '"/><circle cx="36" cy="34" r="24" fill="' . $c[1] . '" stroke="' . $c[2] . '" stroke-width="1.5"/>'
        . '<text x="36" y="41" text-anchor="middle" font-family="Cormorant Garamond, Georgia, serif" font-size="21" font-weight="700" fill="' . $c[3] . '">' . $lab . '</text></svg>';
}

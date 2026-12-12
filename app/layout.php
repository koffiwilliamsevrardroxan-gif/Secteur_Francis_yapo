<?php
declare(strict_types=1);

function icone(string $nom, int $taille = 20): string
{
    $p = [
        'croix' => '<path d="M12 2v20M6 8h12"/>',
        'fermer' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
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
        'telephone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'horloge' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'haut' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'bas' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'oeil' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'etoile' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'tableau' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'maison' => '<path d="M3 11l9-8 9 8M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'journal' => '<path d="M5 3h11l3 3v15H5z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'pied' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 15h18M7 18h4"/>',
        'cahier' => '<path d="M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M8 3v18M11 8h5M11 12h5"/>',
        'bouclier' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'chiffres' => '<path d="M4 20V14M9 20V9M14 20v-8M19 20V4"/>',
        'facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>',
        'whatsapp' => '<path d="M4 20l1.3-4A8 8 0 1 1 8 19z"/><path d="M9 9.5c.5 2 2 3.5 4.5 4.5l1.3-1.2 2 .9-.4 1.6c-3.6.3-7.6-3.5-7.6-7.2l1.6-.4.8 2z"/>',
        'youtube' => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="M10 9l5 3-5 3z"/>',
        'tiktok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.8 2.4 4.5 5 4.6"/>',
        'cloche' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'deverrouiller' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
    ][$nom] ?? '';
    return '<svg class="ico" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Menu latéral de l’administration, rangé par groupes : [groupe => [[fichier, libellé, icône], …]]. */
const MENU_ADMIN = [
    '' => [['admin/index.php', 'Tableau de bord', 'tableau']],
    'Site public' => [
        ['admin/accueil.php', 'Page d’accueil', 'maison'],
        ['admin/nouvelles.php', 'Nouvelles', 'calendrier'],
        ['admin/pied-de-page.php', 'Pied de page et contacts', 'pied'],
    ],
    'Formation' => [
        ['admin/semestres.php', 'Semestres', 'calendrier'],
        ['admin/paroisses.php', 'Paroisses', 'eglise'],
        ['admin/publications.php', 'Publications', 'trophee'],
        ['admin/fin-annee.php', 'Fin d’année', 'check'],
        ['admin/diplomes.php', 'Diplômes', 'etoile'],
        ['admin/historique.php', 'Historique des résultats', 'journal'],
        ['admin/bilan.php', 'Bilan du semestre', 'graph'],
        ['admin/exports.php', 'Impressions et exports', 'imprimer'],
    ],
    'Suivi' => [['admin/cahiers.php', 'Suivi des cahiers', 'cahier'], ['admin/activites.php', 'Activités réalisées', 'calendrier'], ['suivi/messages.php', 'Messages aux paroisses', 'mail'], ['suivi/index.php', 'Espace suivi', 'photo']],
    'Sécurité' => [['admin/reglages.php', 'Sécurité et réglages', 'bouclier'], ['admin/sauvegarde.php', 'Sauvegarde', 'bas']],
];

/** Ligne de titre d’un espace (formateurs, membre, suivi) avec le bouton « Masquer / Menu » pour les téléphones. */
function subbar_entete(string $titreHtml, string $clocheHtml, string $navId): string
{
    return '<div class="subbar-entete"><span class="subbar-titre">' . $titreHtml . '</span>' . $clocheHtml
        . '<button type="button" class="subbar-btn" aria-expanded="true" aria-controls="' . e($navId) . '">'
        . '<span class="i-fermer">' . icone('fermer', 16) . '</span><span class="i-ouvrir">' . icone('menu', 16) . '</span>'
        . '<span class="subbar-btn-txt">Masquer</span></button></div>';
}

/**
 * @param array $o ['zone' => 'public'|'formateur'|'membre'|'suivi'|'admin', 'actif' => 'accueil'…, 'description' => string, 'classe' => string]
 */
function page_header(string $titre, array $o = []): void
{
    global $ZONE_PAGE;
    $zone = $o['zone'] ?? 'public';
    $ZONE_PAGE = $zone === 'admin' && admin_connecte() ? 'admin-shell' : $zone;
    $actif = $o['actif'] ?? '';
    $desc = $o['description'] ?? 'Coordination sectorielle des servants de messe — Secteur Père Francis Yapo Yapo d’Adzopé, diocèse d’Agboville.';
    ?><!doctype html>
<html lang="fr" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> · Servants de messe — Secteur Père Francis Yapo Yapo</title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#0B2A4A">
<link rel="icon" href="<?= e(asset('assets/img/logo.jpg')) ?>">
<script>document.documentElement.className = 'js';</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<?php if (!empty($o['preload'])): ?><link rel="preload" as="image" href="<?= e($o['preload']) ?>" fetchpriority="high"><?php endif; ?>
</head>
<body class="zone-<?= e($zone) ?><?= !empty($o['classe']) ? ' ' . e($o['classe']) : '' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<span class="sentinelle-haut" aria-hidden="true"></span>
<header class="topbar">
  <div class="wrap topbar-in">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" width="44" height="44">
      <span><strong>Servants de messe</strong><small>Secteur Père Francis Yapo Yapo</small></span>
    </a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu"><span class="i-ouvrir"><?= icone('menu', 22) ?></span><span class="i-fermer"><?= icone('fermer', 22) ?></span><span class="sr">Menu</span></button>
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
      if (admin_connecte() && !in_array($zone, ['suivi', 'formateur'], true)) {
          echo cloche(messages_non_lus('vers_suivi'), 'suivi/messages.php');
      }
      ?>
    </nav>
  </div>
  <?php if ($zone === 'formateur' && ($p = formateur_paroisse())): ?>
  <div class="subbar"><div class="wrap subbar-in">
    <?= subbar_entete(icone('cadenas', 16) . ' Espace formateurs · <strong>' . e($p['nom']) . '</strong>', cloche(messages_non_lus('vers_paroisse', (int)$p['id']), 'formateur/messages.php'), 'nav-espace') ?>
    <nav id="nav-espace" aria-label="Espace formateurs">
      <?php $nl = messages_non_lus('vers_paroisse', (int)$p['id']);
      foreach (['formateur/index.php' => 'Les niveaux', 'formateur/messages.php' => 'Messages', 'formateur/cahier.php' => 'Cahier de suivi', 'formateur/comptes-rendus.php' => 'Comptes rendus', 'formateur/import.php' => 'Importer la liste', 'formateur/renvois.php' => 'Servants renvoyés'] as $h => $t): ?>
        <a href="<?= e(url($h)) ?>"<?= basename($_SERVER['SCRIPT_NAME'] ?? '') === basename($h) ? ' aria-current="page"' : '' ?>><?= e($t) ?><?= $h === 'formateur/messages.php' && $nl ? ' <b class="tab-compte">' . $nl . '</b>' : '' ?></a>
      <?php endforeach; ?>
      <form method="post" action="<?= e(url('deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Se déconnecter</button></form>
    </nav>
  </div></div>
  <?php elseif ($zone === 'membre' && ($m = membre_connecte())): ?>
  <div class="subbar"><div class="wrap subbar-in">
    <?= subbar_entete(icone('utilisateur', 16) . ' Espace membre · <strong>' . e($m['nom'] . ' ' . $m['prenoms']) . '</strong>', '', 'nav-espace') ?>
    <nav id="nav-espace" aria-label="Espace membre"><form method="post" action="<?= e(url('deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Se déconnecter</button></form></nav>
  </div></div>
  <?php elseif ($zone === 'suivi' && acces_suivi()): $nls = messages_non_lus('vers_suivi'); ?>
  <div class="subbar subbar-suivi"><div class="wrap subbar-in">
    <?= subbar_entete(icone('photo', 16) . ' Espace suivi des paroisses · <strong>' . e(auteur_suivi()) . '</strong>', cloche($nls, 'suivi/messages.php'), 'nav-espace') ?>
    <nav id="nav-espace" aria-label="Espace suivi">
      <a href="<?= e(url('suivi/index.php')) ?>">Les paroisses</a>
      <a href="<?= e(url('suivi/messages.php')) ?>"<?= basename($_SERVER['SCRIPT_NAME'] ?? '') === 'messages.php' ? ' aria-current="page"' : '' ?>>Messages<?= $nls ? ' <b class="tab-compte">' . $nls . '</b>' : '' ?></a>
      <a href="<?= e(url('suivi/index.php#publication')) ?>">Publication</a>
      <a href="<?= e(url('suivi/index.php#libres')) ?>">Samedis sans séance</a>
      <a href="<?= e(url('suivi/profil.php')) ?>">Mon profil</a>
      <form method="post" action="<?= e(url('suivi/deconnexion.php')) ?>"><?= csrf_field() ?><button class="link">Se déconnecter</button></form>
    </nav>
  </div></div>
  <?php endif; ?>
</header>
<?php
    if ($ZONE_PAGE === 'admin-shell') {
        $courant = 'admin/' . basename($_SERVER['SCRIPT_NAME'] ?? '');
        echo '<div class="admin-shell"><aside class="admin-nav" aria-label="Menu de l’administration">';
        echo '<button type="button" class="admin-nav-btn" aria-expanded="false" aria-controls="admin-menu"><span class="i-ouvrir">' . icone('menu', 18) . '</span><span class="i-fermer">' . icone('fermer', 18) . '</span> Menu de l’administration</button>';
        echo '<nav id="admin-menu" class="admin-menu">';
        foreach (MENU_ADMIN as $groupe => $items) {
            if ($groupe !== '') echo '<span class="admin-groupe">' . e($groupe) . '</span>';
            foreach ($items as [$h, $t, $ic]) {
                echo '<a href="' . e(url($h)) . '"' . ($courant === $h ? ' aria-current="page"' : '') . '>' . icone($ic, 18) . '<span>' . e($t) . '</span></a>';
            }
        }
        echo '<span class="admin-groupe"></span><a href="' . e(url('index.php')) . '">' . icone('oeil', 18) . '<span>Voir le site</span></a>';
        echo '<form method="post" action="' . e(url('admin/deconnexion.php')) . '">' . csrf_field() . '<button class="link">' . icone('cadenas', 18) . '<span>Quitter l’administration</span></button></form>';
        echo '<span class="admin-version">Version du site : ' . e(VERSION_SITE) . '</span>';
        echo '<button type="button" class="admin-nav-fermer" data-ferme="admin-menu">' . icone('fermer', 18) . '<span>Fermer le menu</span></button>';
        echo '</nav></aside><div class="admin-main">';
    }
    $f = flashes();
    if ($zone === 'formateur' && !array_filter($f, fn($x) => $x[0] === 'err') && ($pp = formateur_paroisse()) && ($r = rappel_cahier((int)$pp['id']))) {
        $f[] = [$r[0] === 'info' ? 'ok' : $r[0], $r[1]];
    }
    // Prévenir qu’un message attend (sauf sur la page des messages elle-même)
    $surMessages = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'messages.php';
    if (!$surMessages && $zone === 'formateur' && ($pp = formateur_paroisse()) && ($n = messages_non_lus('vers_paroisse', (int)$pp['id']))) {
        $f[] = ['info', "Vous avez $n nouveau(x) message(s) du responsable du suivi : ouvrez « Messages »."];
    } elseif (!$surMessages && $zone === 'suivi' && acces_suivi() && ($n = messages_non_lus('vers_suivi'))) {
        $f[] = ['info', "Les paroisses vous ont envoyé $n nouveau(x) message(s) : ouvrez « Messages »."];
    }
    if ($f) {
        echo '<div class="wrap flashes" role="status">';
        foreach ($f as [$t, $msg]) {
            echo '<div class="flash flash-' . e($t) . '">' . icone($t === 'ok' ? 'check' : ($t === 'info' ? 'cloche' : 'cadenas'), 18) . '<span>' . e($msg) . '</span></div>';
        }
        echo '</div>';
    }
    echo '<div id="contenu"></div>';
}

/** Cloche : messages non lus de l’espace (paroisse ou suivi). */
function cloche(int $n, string $href): string
{
    $lab = $n ? $n . ' nouveau' . ($n > 1 ? 'x' : '') . ' message' . ($n > 1 ? 's' : '') : 'Aucun nouveau message';
    return '<a class="cloche' . ($n ? ' sonne' : '') . '" href="' . e(url($href)) . '" aria-label="' . e($lab) . '" title="' . e($lab) . '">' . icone('cloche', 20)
        . ($n ? '<b class="cloche-compte" aria-hidden="true">' . ($n > 99 ? '99+' : $n) . '</b>' : '') . '</a>';
}

/** En-tête de page commun : titre, phrase d’explication, actions éventuelles à droite. */
function entete_page(string $titre, string $explication = '', string $surtitre = '', string $actions = ''): string
{
    return '<header class="page-title">'
        . ($surtitre !== '' ? '<span class="kicker">' . e($surtitre) . '</span>' : '')
        . '<div class="page-title-ligne"><h1>' . e($titre) . '</h1>' . ($actions !== '' ? '<div class="row">' . $actions . '</div>' : '') . '</div>'
        . ($explication !== '' ? '<p>' . e($explication) . '</p>' : '')
        . '</header>';
}

function page_footer(): void
{
    global $ZONE_PAGE;
    if ($ZONE_PAGE === 'admin-shell') {
        echo '</div></div>';
    }
    $tel = texte('contact_tel');
    $mail = texte('contact_mail');
    $adresse = texte('contact_adresse');
    $horaires = texte('contact_horaires');
    $reseaux = array_filter([
        'facebook' => ['Facebook', texte('reseau_facebook')],
        'whatsapp' => ['WhatsApp', texte('reseau_whatsapp')],
        'youtube' => ['YouTube', texte('reseau_youtube')],
        'tiktok' => ['TikTok', texte('reseau_tiktok')],
    ], fn($r) => preg_match('#^https?://#i', $r[1]));
    $public = !in_array($ZONE_PAGE, ['admin-shell'], true);
    ?>
<footer class="footer<?= $public ? '' : ' footer-court' ?>">
  <svg class="footer-vague" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 60V28c180-24 360-30 540-12s360 26 540 8 270-26 360-14v50z"/></svg>
  <div class="wrap footer-in">
    <div class="footer-brand">
      <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" width="76" height="76" loading="lazy">
      <div>
        <strong><?= e(texte('pied_nom')) ?></strong>
        <?php foreach (['pied_ligne1', 'pied_ligne2'] as $l): if (texte($l) !== ''): ?><span><?= e(texte($l)) ?></span><?php endif; endforeach; ?>
      </div>
    </div>
    <div class="footer-col">
      <strong>Contact</strong>
      <?php if ($adresse !== ''): ?><span class="footer-ligne"><?= icone('lieu', 16) ?><?= e($adresse) ?></span><?php endif; ?>
      <?php if ($tel !== ''): ?><a class="footer-ligne" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $tel)) ?>"><?= icone('telephone', 16) ?><?= e($tel) ?></a><?php endif; ?>
      <?php if ($mail !== ''): ?><a class="footer-ligne" href="mailto:<?= e($mail) ?>"><?= icone('mail', 16) ?><?= e($mail) ?></a><?php endif; ?>
      <?php if ($horaires !== ''): ?><span class="footer-ligne"><?= icone('horloge', 16) ?><span><?= nl2br(e($horaires)) ?></span></span><?php endif; ?>
    </div>
    <nav class="footer-col" aria-label="Pied de page">
      <strong>Le site</strong>
      <a href="<?= e(url('index.php')) ?>">Accueil</a>
      <a href="<?= e(url('nouvelles.php')) ?>">Nouvelles</a>
      <a href="<?= e(url('paroisses.php')) ?>">Paroisses</a>
      <a href="<?= e(url('classement.php')) ?>">Classement général</a>
      <a href="<?= e(url('tableau-honneur.php')) ?>">Tableau d’honneur</a>
    </nav>
    <?php if ($reseaux): ?>
    <div class="footer-col">
      <strong>Nous suivre</strong>
      <div class="reseaux">
        <?php foreach ($reseaux as $k => [$nom, $lien]): ?><a href="<?= e($lien) ?>" rel="noopener" target="_blank" aria-label="<?= e($nom) ?> (nouvel onglet)"><?= icone($k, 20) ?></a><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <div class="wrap footer-bas">© <?= date('Y') ?> <?= e(texte('pied_copyright')) ?></div>
</footer>
<a class="haut-de-page" href="#contenu" aria-label="Revenir en haut de la page">
  <span class="anneau" aria-hidden="true"><span class="moitie moitie-d"><i></i></span><span class="moitie moitie-g"><i></i></span></span>
  <?= icone('haut', 20) ?>
</a>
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

/** Signatures du bulletin : l’aumônier et le responsable de la paroisse (renseignés par les formateurs). */
function signatures_paroisse(array $paroisse): string
{
    $h = '<section class="signatures" style="grid-template-columns:repeat(2,1fr)">';
    foreach ([['L’Aumônier de paroisse', $paroisse['aumonier'] ?? ''], ['Le Responsable de paroisse', $paroisse['responsable'] ?? '']] as [$role, $nom]) {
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

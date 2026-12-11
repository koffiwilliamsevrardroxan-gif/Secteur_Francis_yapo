<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

/** Qui demande le document ? */
function qui_imprime(): array
{
    if (admin_connecte()) return ['role' => 'admin'];
    if ($p = formateur_paroisse()) return ['role' => 'formateur', 'paroisse' => $p];
    if ($m = membre_connecte()) {
        // Document d’une année passée : on reprend le niveau qu’avait le membre cette année-là.
        $s = get('s') ? semestre((int)get('s')) : null;
        $an = $s ? $s['annee'] : (preg_match('/^\d{4}-\d{4}$/', get('a')) ? get('a') : null);
        if ($an && ($niv = val('SELECT niveau FROM inscriptions WHERE membre_id = ? AND annee = ?', [$m['id'], $an]))) $m['niveau'] = $niv;
        return ['role' => 'membre', 'membre' => $m];
    }
    return ['role' => null];
}

/** Paroisse visée : celle demandée (?p=), sinon celle du formateur connecté sur cet appareil. */
function paroisse_contexte(): int
{
    if ((int)get('p') > 0) return (int)get('p');
    $f = formateur_paroisse();
    return $f ? (int)$f['id'] : 0;
}

/** Page de choix quand aucune paroisse n’est précisée (administrateur). */
function choisir_paroisse(string $titre): never
{
    page_header($titre, ['zone' => 'admin']);
    echo '<main class="wrap section stack"><h1>' . e($titre) . '</h1><p class="muted">Choisissez la paroisse à imprimer.</p><div class="admin-tiles">';
    $q = $_GET;
    foreach (paroisses() as $p) {
        $q['p'] = $p['id'];
        echo '<a class="tile" href="?' . e(http_build_query($q)) . '"><strong>' . e($p['nom']) . '</strong><span class="muted small">' . icone('imprimer', 14) . ' Imprimer</span></a>';
    }
    echo '</div></main>';
    page_footer();
    exit;
}

function refuser(string $msg): never
{
    http_response_code(403);
    page_header('Accès refusé');
    echo '<main class="wrap section"><div class="empty"><h1>Document non disponible</h1><p>' . e($msg) . '</p><p><a class="btn" href="' . e(url('index.php')) . '">Retour à l’accueil</a></p></div></main>';
    page_footer();
    exit;
}

function semestre_demande(): array
{
    $s = semestre((int)get('s'));
    if (!$s) refuser('Semestre introuvable.');
    return $s;
}

/** « Prénoms NOM » : les prénoms en entier, le nom en capitales. */
function nom_complet(string $nom, string $prenoms): string
{
    return trim(prenoms_propres($prenoms) . ' ' . mb_strtoupper(trim($nom)));
}

/** Nom et prénoms écrits séparément sous le nom calligraphié, pour éviter toute confusion. */
function ligne_nom_prenoms(string $nom, string $prenoms): string
{
    return '<p class="nom-prenoms"><span>Nom : <b>' . e(mb_strtoupper(trim($nom))) . '</b></span><span>Prénoms : <b>' . e(prenoms_propres($prenoms) ?: '—') . '</b></span></p>';
}

/** Nom et prénoms sur deux lignes étiquetées, pour le badge. */
function badge_nom_prenoms(string $nom, string $prenoms): string
{
    return '<span class="nm"><small>Nom</small>' . e(mb_strtoupper(trim($nom))) . '</span><span class="nm nm-p"><small>Prénoms</small>' . e(prenoms_propres($prenoms) ?: '—') . '</span>';
}

/** Une page A4 avec le badge, imprimée juste après le diplôme. */
function page_badge(string $badge, string $legende): string
{
    return '<section class="page"><p class="meta" style="margin:0">' . e($legende) . ' · à découper</p><div class="badges badge-seul">' . $badge . '</div></section>';
}

/** Diplôme créé par l’administrateur : nom, prénoms, paroisse, motif, année, date. */
function bloc_diplome_libre(array $d): string
{
    $aum = $d['paroisse_id'] ? (string)val('SELECT aumonier FROM paroisses WHERE id = ?', [$d['paroisse_id']]) : '';
    ob_start(); ?>
<section class="page paysage cert">
  <div class="b1"></div><div class="b2"></div><div class="orn o1"></div><div class="orn o2"></div><div class="orn o3"></div><div class="orn o4"></div>
  <div class="cert-in">
    <div class="cert-top"><img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt=""><div><span class="doc-kicker">Diocèse d’Agboville</span><strong class="doc-org">Secteur Père Francis Yapo Yapo d’Adzopé</strong><span class="doc-sub">Coordination sectorielle des servants de messe</span></div></div>
    <h1>DIPLÔME D’HONNEUR</h1>
    <span class="sub">Année de formation <?= e($d['annee']) ?></span>
    <span class="intro">La coordination sectorielle décerne ce diplôme à</span>
    <span class="name"><?= e(nom_complet($d['nom'], $d['prenoms'])) ?></span>
    <?= ligne_nom_prenoms($d['nom'], $d['prenoms']) ?>
    <span class="rule"></span>
    <p class="body"><?= e($d['motif']) ?>, en reconnaissance de son engagement au service de l’autel.</p>
    <p class="detail"><?= $d['paroisse_nom'] !== '' ? 'Paroisse ' . e($d['paroisse_nom']) : '' ?></p>
    <p class="verse">« Tout ce que vous faites, faites-le de bon cœur, comme pour le Seigneur. » — Col 3, 23</p>
    <div class="sigrow">
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>L’Aumônier sectoriel</strong><span><?= e(reglage('nom_aumonier_sectoriel', '')) ?></span></div>
      <div><?= medaille(1, 110) ?></div>
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>L’Aumônier de paroisse</strong><span><?= e($aum) ?></span></div>
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>Le Formateur sectoriel</strong><span><?= e(reglage('nom_formateur_sectoriel', '')) ?></span></div>
    </div>
    <span class="numero">Fait à Adzopé, le <?= e(date_longue($d['date_diplome'])) ?> · N° DIP-<?= e(str_replace('-', '', $d['annee'])) ?>-L<?= str_pad((string)$d['id'], 4, '0', STR_PAD_LEFT) ?></span>
  </div>
</section>
<?php return (string)ob_get_clean();
}

function bloc_badge_libre(array $d): string
{
    return '<div class="badge"><div class="l">' . medaille(1, 72) . '<span>DIPLÔMÉ</span></div><div class="r">'
        . '<div class="org"><img src="' . e(asset('assets/img/logo.jpg')) . '" alt=""><span>Diocèse d’Agboville<br><b>Secteur Père Francis Yapo Yapo d’Adzopé</b></span></div>'
        . '<span class="pa" style="font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8A6A1F;margin-top:1mm">Diplôme d’honneur · ' . e($d['annee']) . '</span>'
        . badge_nom_prenoms($d['nom'], $d['prenoms']) . '<span class="ti">' . e($d['motif']) . '</span>'
        . '<span class="pa">' . e($d['paroisse_nom']) . ' · ' . e(date_fr($d['date_diplome'])) . '</span></div></div>';
}

function bloc_diplome(array $m, array $sem, int $rang): string
{
    $titre = $rang === 1 ? 'Major du ' . NIVEAUX[$m['niveau']] : rang_label($rang) . ' du ' . NIVEAUX[$m['niveau']];
    $aum = (string)val('SELECT aumonier FROM paroisses WHERE id = ?', [$m['paroisse_id']]);
    ob_start(); ?>
<section class="page paysage cert">
  <div class="b1"></div><div class="b2"></div><div class="orn o1"></div><div class="orn o2"></div><div class="orn o3"></div><div class="orn o4"></div>
  <div class="cert-in">
    <div class="cert-top"><img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt=""><div><span class="doc-kicker">Diocèse d’Agboville</span><strong class="doc-org">Secteur Père Francis Yapo Yapo d’Adzopé</strong><span class="doc-sub">Coordination sectorielle des servants de messe</span></div></div>
    <h1>DIPLÔME D’HONNEUR</h1>
    <span class="sub">Lauréat du secteur</span>
    <span class="intro">La coordination sectorielle décerne ce diplôme à</span>
    <span class="name"><?= e(nom_complet($m['nom'], $m['prenoms'])) ?></span>
    <?= ligne_nom_prenoms($m['nom'], $m['prenoms']) ?>
    <span class="rule"></span>
    <p class="body"><?= e($titre) ?> du secteur pour le <?= e(mb_strtolower(semestre_label($sem))) ?>, en reconnaissance de son travail, de sa régularité et de son engagement au service de l’autel.</p>
    <p class="detail">Paroisse <?= e($m['paroisse_nom']) ?> · Moyenne <?= fmt_note($m['moyenne']) ?> sur 20</p>
    <p class="verse">« Tout ce que vous faites, faites-le de bon cœur, comme pour le Seigneur. » — Col 3, 23</p>
    <div class="sigrow">
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>L’Aumônier sectoriel</strong><span><?= e(reglage('nom_aumonier_sectoriel', '')) ?></span></div>
      <div><?= medaille($rang, 110) ?></div>
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>L’Aumônier de paroisse</strong><span><?= e($aum) ?></span></div>
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>Le Formateur sectoriel</strong><span><?= e(reglage('nom_formateur_sectoriel', '')) ?></span></div>
    </div>
    <span class="numero">Fait à Adzopé, le <?= e(date_longue($sem['cloture_le'] ?? $sem['date_fin'])) ?> · N° DIP-<?= e(str_replace('-', '', $sem['annee'])) ?>-S<?= (int)$sem['numero'] ?>-<?= e($m['identifiant']) ?></span>
  </div>
</section>
<?php return (string)ob_get_clean();
}

function bloc_badge(array $m, array $sem, int $rang): string
{
    $titre = $rang === 1 ? 'Major du ' . NIVEAUX[$m['niveau']] : rang_label($rang) . ' du ' . NIVEAUX[$m['niveau']];
    return '<div class="badge"><div class="l">' . medaille($rang, 72) . '<span>LAURÉAT</span></div><div class="r">'
        . '<div class="org"><img src="' . e(asset('assets/img/logo.jpg')) . '" alt=""><span>Diocèse d’Agboville<br><b>Secteur Père Francis Yapo Yapo d’Adzopé</b></span></div>'
        . '<span class="pa" style="font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8A6A1F;margin-top:1mm">Tableau d’honneur · ' . e(semestre_label($sem)) . '</span>'
        . badge_nom_prenoms($m['nom'], $m['prenoms']) . '<span class="ti">' . e($titre) . ' du secteur</span>'
        . '<span class="pa">' . e($m['paroisse_nom']) . ' · Moyenne ' . fmt_note($m['moyenne']) . ' / 20 · ' . e(date_fr($sem['cloture_le'] ?? $sem['date_fin'])) . '</span>'
        . '<span class="id">' . e($m['identifiant']) . '</span></div></div>';
}

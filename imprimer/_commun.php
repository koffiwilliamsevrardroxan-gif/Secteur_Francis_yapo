<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

/** Qui demande le document ? */
function qui_imprime(): array
{
    if (admin_connecte()) return ['role' => 'admin'];
    if ($p = formateur_paroisse()) return ['role' => 'formateur', 'paroisse' => $p];
    if ($m = membre_connecte()) {
        // Document d’un semestre passé : on reprend le niveau qu’avait le servant cette année-là.
        $s = get('s') ? semestre((int)get('s')) : null;
        $an = $s ? $s['annee'] : (preg_match('/^\d{4}-\d{4}$/', get('a')) ? get('a') : null);
        if ($an) $m['niveau'] = niveau_membre_annee($m, $an);
        return ['role' => 'membre', 'membre' => $m];
    }
    return ['role' => null];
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
    <span class="name"><?= e(prenoms_propres($m['prenoms']) . ' ' . mb_convert_case($m['nom'], MB_CASE_TITLE)) ?></span>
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
    <span class="numero">Fait à Adzopé, le <?= e(date_fr($sem['cloture_le'] ?? $sem['date_fin'])) ?> · N° DIP-<?= e(str_replace('-', '', $sem['annee'])) ?>-S<?= (int)$sem['numero'] ?>-<?= e($m['identifiant']) ?></span>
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
        . '<span class="nm">' . e($m['nom'] . ' ' . $m['prenoms']) . '</span><span class="ti">' . e($titre) . ' du secteur</span>'
        . '<span class="pa">' . e($m['paroisse_nom']) . ' · Moyenne ' . fmt_note($m['moyenne']) . ' / 20</span>'
        . '<span class="id">' . e($m['identifiant']) . '</span></div></div>';
}

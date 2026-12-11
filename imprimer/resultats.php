<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

if (qui_imprime()['role'] !== 'admin') refuser('Réservé à l’administrateur.');
$annee = get('a');
if (!in_array($annee, annees(), true)) refuser('Année introuvable.');
$vue = isset(PERIODES[get('v')]) ? get('v') : 'AN';
$mode = in_array(get('mode'), ['decisions', 'classement', 'laureats'], true) ? get('mode') : 'classement';
if ($mode === 'decisions') $vue = 'AN';
$pid = (int)get('p');
$dec = isset(DECISIONS[get('d')]) ? get('d') : '';
$rows = resultats($annee, $vue, ['paroisse' => $pid]);
$periode = $vue === 'AN' ? 'Année de formation ' . $annee : PERIODES[$vue] . ' · ' . $annee;
$arch = archive_le($annee, $vue);
$pied = 'Fait à Adzopé, le ' . date('d/m/Y');
$source = $arch ? 'Archive du ' . date_fr($arch) : 'Résultats calculés le ' . date('d/m/Y');
$nomComplet = fn(array $r) => '<b>' . e($r['nom']) . '</b> ' . e($r['prenoms']);

$titres = ['decisions' => ($dec === 'admis' ? 'Liste des admis' : ($dec === 'ajourne' ? 'Liste des ajournés' : 'Admis et ajournés')), 'classement' => 'Classement complet', 'laureats' => 'Lauréats'];
doc_header($titres[$mode] . ' · ' . $periode);

if (!$rows) {
    echo '<section class="page">' . doc_entete_secteur() . '<div class="doc-title">' . e(mb_strtoupper($titres[$mode])) . '<small>' . e($periode) . '</small></div><p class="meta">Aucun résultat pour cette période.</p></section>';
    doc_footer();
    exit;
}

if ($mode === 'decisions'):
    $parP = [];
    foreach ($rows as $r) $parP[$r['paroisse_id']][] = $r;
    foreach (paroisses() as $p):
        if (empty($parP[$p['id']])) continue;
        $lst = $parP[$p['id']];
        usort($lst, fn($a, $b) => strcmp($a['nom'] . ' ' . $a['prenoms'], $b['nom'] . ' ' . $b['prenoms']));
        $groupes = $dec ? [$dec] : ['admis', 'ajourne'];
?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title"><?= e(mb_strtoupper($titres['decisions'])) ?><small>Paroisse <?= e($p['nom']) ?> · <?= e($periode) ?></small></div>
  <?php foreach (NIVEAUX as $niv => $nomNiv):
      $duNiveau = array_values(array_filter($lst, fn($r) => $r['niveau'] === $niv));
      if (!$duNiveau) continue; ?>
    <h3 class="doc-h3"><?= e($nomNiv) ?></h3>
    <?php foreach ($groupes as $g): $ls = array_values(array_filter($duNiveau, fn($r) => $r['decision'] === $g)); ?>
      <table class="doc" style="margin-bottom:4mm">
        <thead><tr><th colspan="5" class="doc-groupe <?= $g ?>"><?= e($g === 'admis' ? 'Admis au niveau supérieur' : 'Ajournés') ?> (<?= count($ls) ?>)</th></tr>
          <tr><th class="c" style="width:10mm">N°</th><th>Nom et prénoms</th><th style="width:32mm">Identifiant</th><th class="num" style="width:30mm">Moyenne annuelle</th><th style="width:38mm">Observation</th></tr></thead>
        <tbody>
        <?php foreach ($ls as $i => $r): ?>
          <tr><td class="c"><?= $i + 1 ?></td><td><?= $nomComplet($r) ?></td><td><?= e($r['identifiant']) ?></td><td class="num"><b><?= fmt_note($r['finale']) ?></b></td><td><?= $r['rattrapage'] !== null ? 'Après rattrapage' : ($g === 'ajourne' && $r['moyenne'] !== null ? 'Sans rattrapage' : '') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$ls): ?><tr><td colspan="5" class="c">Aucun</td></tr><?php endif; ?>
        </tbody>
      </table>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <p class="meta">Moyenne annuelle = (semestre 1 + semestre 2) ÷ 2. Admis à partir de <?= (int)MOYENNE_PASSAGE ?> sur 20. La note de rattrapage remplace la moyenne annuelle. <?= e($source) ?>.</p>
  <?= signatures_secteur($p['aumonier'] ?? '') ?>
  <div class="doc-foot"><span><?= e($pied) ?></span><span><?= e($p['nom']) ?></span></div>
</section>
<?php endforeach;

elseif ($mode === 'classement'):
    foreach (NIVEAUX as $niv => $nomNiv):
        $ls = array_values(array_filter($rows, fn($r) => $r['niveau'] === $niv));
        if (!$ls) continue; ?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title">CLASSEMENT COMPLET<small><?= e($nomNiv) ?> · <?= e($periode) ?><?= $pid ? ' · ' . e($ls[0]['paroisse_nom']) : ' · Tout le secteur' ?></small></div>
  <table class="doc">
    <thead><tr><th class="c" style="width:16mm">Rang</th><th>Nom et prénoms</th><th>Paroisse</th>
      <?php if ($vue === 'AN'): ?><th class="num" style="width:14mm">S1</th><th class="num" style="width:14mm">S2</th><th class="num" style="width:20mm">Annuelle</th><th style="width:24mm">Décision</th>
      <?php else: ?><th class="num" style="width:24mm">Moyenne</th><th style="width:26mm">Mention</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($ls as $r): ?>
      <tr class="<?= $r['rang'] !== null && $r['rang'] <= 3 ? 'top' : '' ?>"><td class="c"><b><?= rang_label($r['rang'], $r['exaequo']) ?></b></td><td><?= $nomComplet($r) ?></td><td><?= e($r['paroisse_nom']) ?></td>
      <?php if ($vue === 'AN'): ?><td class="num"><?= fmt_note($r['s1']) ?></td><td class="num"><?= fmt_note($r['s2']) ?></td><td class="num"><b><?= fmt_note($r['finale'] ?? $r['moyenne']) ?></b></td><td><?= e($r['decision'] ? DECISIONS[$r['decision']] : 'En attente') ?></td>
      <?php else: ?><td class="num"><b><?= fmt_note($r['moyenne']) ?></b></td><td><?= e($r['rang'] === null ? 'Non classé' : mention($r['moyenne'])) ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="meta">Ex æquo : même rang, ordre alphabétique. NC : non classé. <?= e($source) ?>.</p>
  <div class="doc-foot"><span><?= e($pied) ?></span><span><?= e($nomNiv) ?></span></div>
</section>
<?php endforeach;

else: ?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title">LAURÉATS DU SECTEUR<small><?= e($periode) ?></small></div>
  <?php foreach (laureats($rows) as $niv => $ls): if (!$ls) continue; ?>
    <h3 class="doc-h3"><?= e(NIVEAUX[$niv]) ?></h3>
    <table class="doc" style="margin-bottom:4mm">
      <thead><tr><th class="c" style="width:22mm">Rang</th><th>Nom et prénoms</th><th>Paroisse</th><th class="num" style="width:28mm">Moyenne</th></tr></thead>
      <tbody><?php foreach ($ls as $r): ?><tr class="top"><td class="c"><?= medaille((int)$r['rang'], 26) ?></td><td><?= $nomComplet($r) ?></td><td><?= e($r['paroisse_nom']) ?></td><td class="num"><b><?= fmt_note($r['moyenne']) ?></b></td></tr><?php endforeach; ?></tbody>
    </table>
  <?php endforeach; ?>
  <p class="meta"><?= e($source) ?>.</p>
  <?= signatures_secteur() ?>
  <div class="doc-foot"><span><?= e($pied) ?></span><span>Tableau des lauréats</span></div>
</section>
<?php endif;
doc_footer();

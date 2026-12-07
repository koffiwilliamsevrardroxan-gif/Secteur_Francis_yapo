<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
$annee = get('a');
if (!val('SELECT 1 FROM semestres WHERE annee = ?', [$annee])) refuser('Année inconnue.');
$part = in_array(get('part'), ['resultats', 'laureats', 'activites'], true) ? get('part') : 'resultats';
$fp = (int)get('p');
if ($qui['role'] === 'formateur') {
    // Une paroisse imprime la liste annuelle de ses propres membres, une fois l’année close
    if ($part !== 'resultats') refuser('Réservé à l’administrateur.');
    if (!annee_cloturee($annee)) refuser('La liste des admis et ajournés est disponible quand les deux semestres de ' . $annee . ' sont clôturés.');
    $fp = (int)$qui['paroisse']['id'];
} elseif ($qui['role'] !== 'admin') {
    refuser('Réservé à l’administrateur et aux formateurs.');
} elseif (get('p') !== 'tous') {
    $fp = paroisse_contexte();
}
$bilan = bilan_annee($annee);
$fn = isset(NIVEAUX[get('n')]) ? get('n') : '';
$titres = ['resultats' => 'ADMIS ET AJOURNÉS', 'laureats' => 'LAURÉATS DE L’ANNÉE', 'activites' => 'ACTIVITÉS RÉALISÉES'];
doc_header(ucfirst(mb_strtolower($titres[$part])) . ' · ' . $annee);

if ($part === 'resultats'):
    $res = array_values(array_filter($bilan['resultats'], fn($r) => (!$fp || (int)$r['paroisse_id'] === $fp) && (!$fn || $r['niveau'] === $fn)));
    $pNom = $fp ? (string)val('SELECT nom FROM paroisses WHERE id = ?', [$fp]) : '';
    foreach (NIVEAUX as $code => $nom):
        $l = array_values(array_filter($res, fn($r) => $r['niveau'] === $code));
        if (!$l) continue; ?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title"><?= $titres[$part] ?><small><?= e($nom) ?> · Année <?= e($annee) ?><?= $pNom ? ' · Paroisse ' . e($pNom) : '' ?></small></div>
  <?php foreach (['admis' => 'Admis', 'ajourne' => 'Ajournés', 'attente' => 'En attente'] as $dec => $lab): $g = array_values(array_filter($l, fn($r) => $r['decision'] === $dec)); if (!$g) continue; ?>
    <h2 class="section"><?= e($lab) ?> (<?= count($g) ?>)</h2>
    <table class="doc">
      <thead><tr><th>Nom</th><th>Prénoms</th><?= $pNom ? '' : '<th>Paroisse</th>' ?><th class="num">S1</th><th class="num">S2</th><th class="num">Annuelle</th><th>Décision</th></tr></thead>
      <tbody>
      <?php foreach ($g as $r): ?>
        <tr><td><b><?= e($r['nom']) ?></b></td><td><?= e($r['prenoms'] ?: '—') ?></td><?= $pNom ? '' : '<td>' . e($r['paroisse_nom']) . '</td>' ?><td class="num"><?= fmt_note($r['s1']) ?></td><td class="num"><?= fmt_note($r['s2']) ?></td>
          <td class="num"><b><?= fmt_note($r['finale']) ?></b><?= $r['rattrapage'] !== null ? '*' : '' ?></td><td class="tag-<?= $dec ?>"><?= e(libelle_decision($dec, $r['niveau'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endforeach; ?>
  <p class="meta">Moyenne de passage : <?= fmt_saisie($bilan['seuil']) ?> sur 20. * après rattrapage.</p>
  <?php if ($pNom): ?><div class="signatures" style="grid-template-columns:repeat(2,1fr)"><div><strong>Les formateurs de la paroisse</strong><span class="sig-space"></span><span class="sig-line"></span></div><div><strong>L’Aumônier de paroisse</strong><span class="sig-space"></span><span class="sig-line"></span><span><?= e((string)val('SELECT aumonier FROM paroisses WHERE id = ?', [$fp])) ?></span></div></div><?php endif; ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span><?= $bilan['archive'] ? 'Résultats archivés le ' . e(date_fr($bilan['archive']['archive_le'])) : 'Résultats provisoires tant que l’année n’est pas archivée' ?></span></div>
</section>
<?php endforeach;
    if (!$res): ?><section class="page"><?= doc_entete_secteur() ?><p class="meta">Aucun résultat pour ces filtres.</p></section><?php endif;

elseif ($part === 'laureats'): ?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title"><?= $titres[$part] ?><small>Année <?= e($annee) ?> · moyenne des semestres 1 et 2</small></div>
  <?php foreach (NIVEAUX as $code => $nom): $top = $bilan['laureats'][$code] ?? []; ?>
    <div class="th-level">
      <h2><?= e($nom) ?></h2>
      <?php if (!$top): ?><p class="meta">Aucun lauréat.</p><?php endif; ?>
      <?php foreach ($top as $m): ?>
        <div class="th-row"><?= medaille((int)$m['rang'], 40) ?><div><b style="font-size:14px"><?= e(trim($m['nom'] . ' ' . $m['prenoms'])) ?></b><br><span class="meta"><?= e($m['paroisse_nom']) ?> · S1 <?= fmt_note($m['s1']) ?> · S2 <?= fmt_note($m['s2']) ?></span></div><b style="color:#0D6EDB;font-size:15px"><?= fmt_note($m['annuelle']) ?> / 20</b></div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?= signatures_secteur() ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span>Lauréats de l’année <?= e($annee) ?></span></div>
</section>
<?php else:
    $acts = activites_annee($annee); ?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title"><?= $titres[$part] ?><small>Année <?= e($annee) ?> · <?= count($acts) ?> activité(s) approuvée(s)</small></div>
  <table class="doc">
    <thead><tr><th style="width:24mm">Date</th><th>Activité</th><th>Lieu</th><th>Paroisse</th></tr></thead>
    <tbody>
    <?php foreach ($acts as $c): ?><tr><td><?= e(date_fr($c['date_activite'])) ?></td><td><b><?= e($c['titre']) ?></b></td><td><?= e($c['lieu'] ?: '—') ?></td><td><?= e($c['paroisse_nom']) ?></td></tr><?php endforeach; ?>
    <?php if (!$acts): ?><tr><td colspan="4">Aucune activité approuvée pour cette année.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span>Bilan des activités <?= e($annee) ?></span></div>
</section>
<?php endif;
doc_footer();

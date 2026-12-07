<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
if (!$qui['role']) refuser('Connectez-vous pour imprimer un bulletin.');
$sem = semestre_demande();
$sid = (int)$sem['id'];
$admin = $qui['role'] === 'admin';
if ($sem['statut'] !== 'cloture' && !$admin) refuser('Les bulletins sont disponibles après la clôture du semestre par l’administrateur.');

// Qui imprimer ?
$filtre = [];
if ($qui['role'] === 'membre') {
    $filtre = ['membre' => $qui['membre']['id']];
} else {
    if ($qui['role'] === 'formateur') $filtre['paroisse'] = $qui['paroisse']['id'];
    elseif (get('p') !== 'tous' && paroisse_contexte() && !get('m')) $filtre['paroisse'] = paroisse_contexte();
    if (get('n') && isset(NIVEAUX[get('n')])) $filtre['niveau'] = get('n');
    if (get('m')) $filtre['membre'] = (int)get('m');
    if (!$admin && empty($filtre['niveau']) && empty($filtre['membre'])) $filtre['paroisse'] = $qui['paroisse']['id'];
}
$liste = membres_avec_notes($sid, $filtre + ['envoyes' => true]);
if (!$liste) refuser('Aucun bulletin : les notes de ce niveau n’ont pas encore été envoyées aux membres.');
usort($liste, fn($a, $b) => [$a['paroisse_id'], array_search($a['niveau'], array_keys(NIVEAUX)), $a['nom'], $a['prenoms']] <=> [$b['paroisse_id'], array_search($b['niveau'], array_keys(NIVEAUX)), $b['nom'], $b['prenoms']]);

$cacheRangs = [];
doc_header(count($liste) > 1 ? 'Bulletins · ' . semestre_label($sem) : 'Bulletin · ' . $liste[0]['nom'] . ' ' . $liste[0]['prenoms']);
foreach ($liste as $m):
    $r = rangs_membre($m, $sid);
    $par = one('SELECT * FROM paroisses WHERE id = ?', [$m['paroisse_id']]) ?? [];
    $pts = 0; $coef = 0;
?>
<section class="page">
  <div class="frame"></div>
  <?= doc_entete_secteur() ?>
  <div style="display:flex;justify-content:space-between;align-items:flex-end">
    <h1 class="doc-title" style="text-align:left">BULLETIN DE NOTES</h1>
    <div class="doc-side"><?= e('Année ' . $sem['annee']) ?><strong>Semestre <?= (int)$sem['numero'] ?></strong>du <?= e(date_fr($sem['date_debut'])) ?> au <?= e(date_fr($sem['date_fin'])) ?></div>
  </div>
  <div class="ident">
    <div><span>Nom et prénoms</span><b><?= e($m['nom'] . ' ' . $m['prenoms']) ?></b></div>
    <div><span>Paroisse</span><b><?= e($m['paroisse_nom']) ?></b></div>
    <div><span>Niveau</span><b><?= e(NIVEAUX[$m['niveau']]) ?></b></div>
    <div><span>Identifiant</span><b><?= e($m['identifiant']) ?></b></div>
  </div>
  <table class="doc">
    <thead><tr><th>Évaluation</th><th class="c">Coef.</th><th class="num">Note / 20</th><th class="num">Points</th><th>Observation</th></tr></thead>
    <tbody>
    <?php foreach (['I' => NB_INTERROS, 'D' => NB_DEVOIRS] as $t => $nb): for ($i = 1; $i <= $nb; $i++): $c = $m[$t][$i]; if ($c === null) continue; $k = $t === 'I' ? 1 : COEF_DEVOIR; ?>
      <tr><td><b><?= $t === 'I' ? 'Interrogation' : 'Devoir' ?> <?= $i ?></b></td><td class="c"><?= $k ?></td>
        <td class="num"><b><?= $c['abs'] ? 'ABS' : fmt_saisie($c['val']) ?></b></td>
        <td class="num"><?= $c['abs'] || $c['val'] === null ? '—' : fmt_saisie($c['val'] * $k) ?></td>
        <td><?= $c['abs'] ? 'Absence en attente de rattrapage' : '' ?></td></tr>
      <?php if (!$c['abs'] && $c['val'] !== null) { $pts += $c['val'] * $k; $coef += $k; } ?>
    <?php endfor; endforeach; ?>
    </tbody>
    <tfoot><tr><td>Total</td><td class="c"><?= $coef ?></td><td></td><td class="num"><?= fmt_saisie($pts) ?></td><td></td></tr></tfoot>
  </table>
  <div class="results">
    <div class="main"><span>Moyenne</span><strong><?= fmt_note($m['moyenne']) ?><small style="font-size:12px;color:#4F5E73"> / 20</small></strong></div>
    <div><span>Rang paroisse</span><strong><?= rang_label($r['paroisse'], $r['exaequo']) ?> <small style="font-size:12px;color:#4F5E73">/ <?= (int)$r['paroisse_total'] ?></small></strong></div>
    <div><span>Rang secteur</span><strong><?= rang_label($r['secteur']) ?> <small style="font-size:12px;color:#4F5E73">/ <?= (int)$r['secteur_total'] ?></small></strong></div>
    <div><span>Mention</span><strong style="font-size:18px"><?= e(mention($m['moyenne'])) ?></strong></div>
  </div>
  <div class="meta">
    <span>Moyenne du niveau (paroisse) : <b><?= fmt_note($r['moy_niveau']) ?></b></span>
    <span>Plus forte : <b><?= fmt_note($r['max']) ?></b></span>
    <span>Plus faible : <b><?= fmt_note($r['min']) ?></b></span>
    <span>Passage au niveau supérieur : <b><?= fmt_saisie(moyenne_passage()) ?> de moyenne annuelle</b></span>
  </div>
  <?php if ((int)$sem['numero'] === 2): $a = annuel_membre($m, $sem['annee']);
      $dec = $a['finale'] === null ? 'attente' : ($a['passe'] ? 'admis' : 'ajourne'); ?>
    <div class="bilan-annee">
      <h2>Bilan de l’année <?= e($sem['annee']) ?></h2>
      <table class="doc">
        <thead><tr><th>Moyenne du semestre 1</th><th>Moyenne du semestre 2</th><th>Moyenne annuelle</th><th>Décision finale</th></tr></thead>
        <tbody><tr>
          <td class="num"><b><?= fmt_note($a['s1']) ?></b> / 20</td>
          <td class="num"><b><?= fmt_note($a['s2']) ?></b> / 20</td>
          <td class="num"><b><?= fmt_note($a['finale']) ?></b> / 20<?= $a['rattrapage'] !== null ? '<br><small>après rattrapage</small>' : '' ?></td>
          <td class="decision decision-<?= $dec ?>"><b><?= e(libelle_decision($dec, $m['niveau'])) ?></b></td>
        </tr></tbody>
      </table>
    </div>
  <?php endif; ?>
  <div class="appre"><span>Appréciation</span></div>
  <?= signatures_paroisse($par) ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= e(date_fr($sem['cloture_le'] ?? date('Y-m-d'))) ?></span><span>Notes sur 20 · Interrogations coef. 1, devoirs coef. 2</span></div>
</section>
<?php endforeach;
doc_footer();

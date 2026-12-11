<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

if (qui_imprime()['role'] !== 'admin') refuser('Réservé à l’administrateur.');
$sem = semestre_demande();
$sid = (int)$sem['id'];
doc_header('Classement général · ' . semestre_label($sem));
?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title">CLASSEMENT GÉNÉRAL<small><?= e(semestre_label($sem)) ?> · les 3 premiers de chaque niveau</small></div>
  <table class="doc">
    <thead><tr><th style="width:30mm">Niveau</th><th class="c" style="width:20mm">Rang</th><th>Nom et prénoms</th><th>Paroisse</th><th class="num">Moyenne / 20</th></tr></thead>
    <tbody>
    <?php foreach (NIVEAUX as $code => $nom): $top = premiers_secteur($sid, $code); if (!$top): ?>
      <tr><td><b><?= e(NIVEAUX_COURTS[$code]) ?></b></td><td colspan="4">Aucun servant classé</td></tr>
    <?php endif; foreach ($top as $i => $m): ?>
      <tr class="top"><td><?= $i === 0 ? '<b>' . e(NIVEAUX_COURTS[$code]) . '</b>' : '' ?></td><td class="c"><b><?= e(rang_label((int)$m['rang'], (bool)$m['exaequo'])) ?></b></td><td><b><?= e($m['nom']) ?></b> <?= e($m['prenoms']) ?></td><td><?= e($m['paroisse_nom']) ?></td><td class="num"><b><?= fmt_note($m['moyenne']) ?></b></td></tr>
    <?php endforeach; endforeach; ?>
    </tbody>
  </table>
  <h2 class="section">Classement des paroisses</h2>
  <table class="doc">
    <thead><tr><th class="c" style="width:20mm">Rang</th><th>Paroisse</th><th class="c">Servants classés</th><th class="num">Moyenne / 20</th></tr></thead>
    <tbody>
    <?php foreach (classement_paroisses($sid) as $p): ?>
      <tr><td class="c"><b><?= e(rang_label($p['rang'], (bool)$p['exaequo'])) ?></b></td><td><?= e($p['nom']) ?></td><td class="c"><?= (int)$p['n'] ?></td><td class="num"><b><?= fmt_note($p['moyenne']) ?></b></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= signatures_secteur() ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span><?= publie($sid, 'general') ? 'Classement publié' : 'Document interne (non publié)' ?></span></div>
</section>
<?php doc_footer();

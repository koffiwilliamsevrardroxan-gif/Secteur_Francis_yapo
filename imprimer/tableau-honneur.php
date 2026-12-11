<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
$sem = semestre_demande();
$sid = (int)$sem['id'];
if ($qui['role'] === 'membre') {
    $moi = membres_avec_notes($sid, ['membre' => $qui['membre']['id']])[0] ?? null;
    if (!$moi || !rang_laureat($moi, $sid)) refuser('L’impression du tableau d’honneur est réservée à l’administrateur et aux lauréats.');
} elseif ($qui['role'] !== 'admin') {
    refuser('L’impression du tableau d’honneur est réservée à l’administrateur et aux lauréats.');
}
doc_header('Tableau d’honneur · ' . semestre_label($sem));
?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title">TABLEAU D’HONNEUR<small><?= e(semestre_label($sem)) ?> · les 3 premiers de chaque niveau</small></div>
  <?php foreach (NIVEAUX as $code => $nom): $top = premiers_secteur($sid, $code); ?>
    <div class="th-level">
      <h2><?= e($nom) ?></h2>
      <?php if (!$top): ?><p class="meta">Aucun lauréat.</p><?php endif; ?>
      <?php foreach ($top as $m): ?>
        <div class="th-row"><?= medaille((int)$m['rang'], 40) ?><div><b style="font-size:14px"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></b><br><span class="meta"><?= e($m['paroisse_nom']) ?></span></div><b style="color:#0D6EDB;font-size:15px"><?= fmt_note($m['moyenne']) ?> / 20</b></div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?php $cp = classement_paroisses($sid); if ($cp && $cp[0]['rang'] === 1): ?>
    <p class="meta" style="font-size:13px">Paroisse lauréate : <b><?= e($cp[0]['nom']) ?></b> (<?= fmt_note($cp[0]['moyenne']) ?> / 20)</p>
  <?php endif; ?>
  <?= signatures_secteur() ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span>Coordination sectorielle des servants de messe</span></div>
</section>
<?php doc_footer();

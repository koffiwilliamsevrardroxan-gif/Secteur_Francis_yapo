<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
$sem = semestre_demande();
$sid = (int)$sem['id'];
$liste = [];
if ($qui['role'] === 'admin') {
    foreach (array_keys(NIVEAUX) as $n) foreach (premiers_secteur($sid, $n) as $m) $liste[] = $m;
} elseif ($qui['role'] === 'membre') {
    $moi = membres_avec_notes($sid, ['membre' => $qui['membre']['id']])[0] ?? null;
    if (!$moi || !rang_laureat($moi, $sid)) refuser('Le badge est réservé aux lauréats, après publication du tableau d’honneur.');
    foreach (premiers_secteur($sid, $moi['niveau']) as $m) if ((int)$m['id'] === (int)$moi['id']) $liste[] = $m;
} else {
    refuser('Réservé à l’administrateur et aux lauréats.');
}
if (!$liste) refuser('Aucun lauréat pour ce semestre.');
doc_header('Badges de lauréat · ' . semestre_label($sem));
foreach (array_chunk($liste, 8) as $lot): ?>
<section class="page">
  <p class="meta" style="margin:0">Badges de lauréat · <?= e(semestre_label($sem)) ?> · à découper</p>
  <div class="badges"><?php foreach ($lot as $m) echo bloc_badge($m, $sem, (int)$m['rang']); ?></div>
</section>
<?php endforeach;
doc_footer();

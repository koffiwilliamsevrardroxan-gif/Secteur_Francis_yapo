<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

if (qui_imprime()['role'] !== 'admin') refuser('Réservé à l’administrateur.');
$annee = get('a');
$toutes = !in_array($annee, annees(), true);
[$du, $au] = $toutes ? ['1900-01-01', '2999-12-31'] : bornes_annee($annee);
$liste = array_reverse(activites_periode($du, $au, ['org' => get('o'), 'type' => get('t'), 'comptes_rendus' => get('cr', '1') === '1']));
$periode = $toutes ? 'Toutes les années' : 'Année ' . $annee . ' (du ' . date_fr($du) . ' au ' . date_fr($au) . ')';
$parType = [];
foreach ($liste as $a) $parType[$a['type']] = ($parType[$a['type']] ?? 0) + 1;
arsort($parType);
$photos = function (array $a): array {
    $r = $a['source'] === 'registre'
        ? array_map(fn($p) => photo_url($p['fichier'], 'activites'), all('SELECT fichier FROM activite_photos WHERE activite_id = ? ORDER BY id LIMIT 3', [$a['id']]))
        : array_map(fn($p) => photo_url($p['fichier'], 'comptes-rendus'), all("SELECT fichier FROM photos_envoyees WHERE type = 'cr' AND ref_id = ? ORDER BY id LIMIT 3", [$a['id']]));
    return array_filter($r);
};

doc_header('Rapport des activités · ' . $periode);
?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title">RAPPORT DES ACTIVITÉS<small><?= e($periode) ?></small></div>
  <p class="meta"><span><b><?= count($liste) ?></b> activité(s)</span><span><b><?= array_sum(array_map(fn($a) => (int)$a['participants'], $liste)) ?></b> participants déclarés</span>
    <?php foreach ($parType as $t => $n): ?><span><?= e($t) ?> : <b><?= $n ?></b></span><?php endforeach; ?></p>

  <table class="doc" style="margin:4mm 0 6mm">
    <thead><tr><th style="width:24mm">Date</th><th>Activité</th><th style="width:30mm">Type</th><th>Lieu</th><th>Organisée par</th><th class="num" style="width:16mm">Partic.</th></tr></thead>
    <tbody><?php foreach ($liste as $a): ?><tr><td><?= e(dates_activite($a)) ?></td><td><b><?= e($a['nom']) ?></b></td><td><?= e($a['type']) ?></td><td><?= e($a['lieu']) ?></td><td><?= e($a['organisateur']) ?></td><td class="num"><?= $a['participants'] === null ? '' : (int)$a['participants'] ?></td></tr><?php endforeach; ?>
    <?php if (!$liste): ?><tr><td colspan="6" class="c">Aucune activité enregistrée sur cette période.</td></tr><?php endif; ?></tbody>
  </table>

  <?php foreach ($liste as $a): if (!$a['description'] && !$a['bilan']) continue; ?>
    <div class="activite-doc">
      <h4><?= e($a['nom']) ?></h4>
      <div class="infos"><span><b>Date :</b> <?= e(dates_activite($a)) ?></span><span><b>Lieu :</b> <?= e($a['lieu']) ?></span><span><b>Organisée par :</b> <?= e($a['organisateur']) ?></span>
        <?php if ($a['responsable']): ?><span><b>Responsable :</b> <?= e($a['responsable']) ?></span><?php endif; ?>
        <?php if ($a['participants'] !== null): ?><span><b>Participants :</b> <?= (int)$a['participants'] ?><?= $a['public_vise'] ? ' (' . e($a['public_vise']) . ')' : '' ?></span><?php endif; ?></div>
      <?php if ($a['description']): ?><p><?= nl2br(e($a['description'])) ?></p><?php endif; ?>
      <?php if ($a['bilan']): ?><p><b>Bilan :</b> <?= nl2br(e($a['bilan'])) ?></p><?php endif; ?>
      <?php if ($ph = $photos($a)): ?><div style="display:flex;gap:3mm;margin-top:2mm"><?php foreach ($ph as $u): ?><img src="<?= e($u) ?>" alt="" style="width:48mm;height:34mm;object-fit:cover;border-radius:2mm"><?php endforeach; ?></div><?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?= signatures_secteur() ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span>Rapport des activités</span></div>
</section>
<?php doc_footer();

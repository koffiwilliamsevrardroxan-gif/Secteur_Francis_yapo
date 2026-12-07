<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$liste = paroisses();
page_header('Paroisses', ['actif' => 'paroisses']);
?>
<main class="wrap section">
  <?= entete_page('Nos paroisses') ?>
  <?php if (!$liste): ?>
    <div class="empty"><?= icone('eglise', 36) ?><p>Aucune paroisse enregistrée pour l’instant.</p></div>
  <?php else: ?>
  <div class="grid g4">
    <?php foreach ($liste as $i => $p): ?>
      <a class="parish carte-vivante" href="<?= e(url('paroisse.php?p=' . $p['id'])) ?>" data-reveal style="--i:<?= $i % 4 ?>">
        <div class="parish-img"><?= visuel_paroisse($p) ?></div>
        <div class="parish-body">
          <strong><?= e($p['nom']) ?></strong>
          <?php if ($p['aumonier']): ?><span class="muted small"><?= e($p['aumonier']) ?></span><?php endif; ?>
          <span class="parish-cta">Découvrir <?= icone('fleche', 15) ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
<?php page_footer();

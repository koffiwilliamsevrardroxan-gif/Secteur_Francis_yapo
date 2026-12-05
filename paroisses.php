<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$counts = [];
foreach (all("SELECT paroisse_id, COUNT(*) c FROM membres WHERE statut = 'actif' GROUP BY paroisse_id") as $r) {
    $counts[$r['paroisse_id']] = (int)$r['c'];
}
page_header('Paroisses', ['actif' => 'paroisses']);
?>
<main class="wrap section">
  <div class="page-title">
    <span class="kicker">Secteur Père Francis Yapo Yapo d’Adzopé</span>
    <h1>Les paroisses du secteur</h1>
    <p>Chaque paroisse a son espace privé, réservé à ses formateurs. Cliquez sur votre paroisse : le mot de passe des formateurs vous sera demandé.</p>
  </div>
  <div class="grid g4">
    <?php foreach (paroisses() as $p): ?>
      <a class="parish" href="<?= e(url('formateur/connexion.php?p=' . $p['id'])) ?>">
        <div class="parish-img"><?php if ($p['photo']): ?><img src="<?= e(photo_url($p['photo'], 'paroisses')) ?>" alt="Photo de la paroisse <?= e($p['nom']) ?>" loading="lazy"><?php else: ?><?= icone('eglise', 48) ?><?php endif; ?></div>
        <div class="parish-body">
          <strong><?= e($p['nom']) ?></strong>
          <span class="muted small"><?= $counts[$p['id']] ?? 0 ?> servants · 4 niveaux</span>
          <span class="parish-cta"><?= icone('cadenas', 15) ?> Espace formateurs</span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</main>
<?php page_footer();

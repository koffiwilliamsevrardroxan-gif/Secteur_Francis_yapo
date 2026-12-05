<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$publies = array_values(array_filter(semestres(), fn($s) => publie((int)$s['id'], 'honneur')));
$sem = null;
if ($publies) {
    $sid = (int)get('s');
    foreach ($publies as $s) if ((int)$s['id'] === $sid) $sem = $s;
    $sem = $sem ?? $publies[0];
}
page_header('Tableau d’honneur', ['actif' => 'honneur']);
?>
<section class="honor-hero">
  <div class="wrap stack" style="align-items:center;gap:10px">
    <span style="color:var(--gold)"><?= icone('trophee', 52) ?></span>
    <span class="kicker">Félicitations à nos lauréats</span>
    <h1>Tableau d’honneur du secteur</h1>
    <p style="color:#D6E8FA"><?= $sem ? e(semestre_label($sem)) . ' · les 3 premiers de chaque niveau, toutes paroisses confondues' : 'Bientôt disponible' ?></p>
  </div>
</section>
<main class="wrap section">
<?php if (!$sem): ?>
  <div class="empty"><h2>Le tableau d’honneur n’est pas encore publié</h2><p>Il sera publié par l’administration à la fin du semestre.</p></div>
<?php else: $sid = (int)$sem['id']; ?>
  <div class="row between" style="margin-bottom:24px">
    <?= select_semestre($sem, [], true, 'honneur') ?>
    <?php if (admin_connecte()): ?><a class="btn btn-ghost" href="<?= e(url('imprimer/tableau-honneur.php?s=' . $sid)) ?>"><?= icone('imprimer', 18) ?> Imprimer le tableau d’honneur</a><?php endif; ?>
  </div>
  <div class="stack" style="gap:36px">
  <?php foreach (NIVEAUX as $code => $nom): $top = premiers_secteur($sid, $code); ?>
    <section class="level-block">
      <div class="level-title"><h2><?= e($nom) ?></h2></div>
      <?php if (!$top): ?><p class="muted">Aucun lauréat pour ce niveau.</p><?php else: ?>
      <div class="grid g3">
        <?php foreach ($top as $m): ?>
          <article class="laureat<?= $m['rang'] === 1 ? ' p1' : '' ?>">
            <?= medaille((int)$m['rang'], 64) ?>
            <div class="stack" style="gap:3px">
              <span class="kicker" style="color:<?= $m['rang'] === 1 ? 'var(--orange-600)' : 'var(--muted)' ?>"><?= $m['rang'] === 1 ? 'Major du niveau' : ($m['rang'] === 2 ? 'Deuxième' : 'Troisième') ?></span>
              <strong style="font-size:1.12rem"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></strong>
              <span class="muted small"><?= e($m['paroisse_nom']) ?></span>
              <strong style="color:var(--blue-600);font-size:1.3rem"><?= fmt_note($m['moyenne']) ?> / 20</strong>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
  <?php $cp = classement_paroisses($sid); if ($cp && $cp[0]['rang'] === 1): ?>
    <section class="notice dark" style="padding:22px 24px">
      <span style="color:var(--gold)"><?= icone('trophee', 28) ?></span>
      <div><span class="kicker" style="color:var(--gold)">Paroisse lauréate</span><h2 style="color:#fff;margin-top:4px"><?= e($cp[0]['nom']) ?></h2><p>Meilleure moyenne du secteur : <?= fmt_note($cp[0]['moyenne']) ?> sur 20.</p></div>
    </section>
  <?php endif; ?>
    <p class="muted small center">Les lauréats impriment leur diplôme, leur badge et ce tableau d’honneur depuis leur espace membre.</p>
  </div>
<?php endif; ?>
</main>
<?php page_footer();

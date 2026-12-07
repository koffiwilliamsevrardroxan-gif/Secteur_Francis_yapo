<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$publies = array_values(array_filter(semestres(), fn($s) => publie((int)$s['id'], 'general')));
$sem = null;
if ($publies) {
    $sid = (int)get('s');
    foreach ($publies as $s) if ((int)$s['id'] === $sid) $sem = $s;
    $sem = $sem ?? $publies[0];
}

/** Initiales pour le médaillon du lauréat. */
function initiales(string $nom, string $prenoms): string
{
    return mb_strtoupper(mb_substr(trim($nom), 0, 1) . mb_substr(trim($prenoms), 0, 1));
}

page_header('Classement général', ['actif' => 'classement', 'classe' => 'entete-transparente']);
?>
<section class="classement-hero">
  <div class="classement-rayons" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
  <div class="wrap classement-hero-in">
    <span class="classement-trophee" aria-hidden="true"><?= icone('trophee', 46) ?></span>
    <h1>Classement général</h1>
    <?php if ($sem): ?>
      <p class="classement-sem"><?= e(semestre_label($sem)) ?></p>
      <div class="classement-filtre"><?= select_semestre($sem, [], true, 'general') ?></div>
      <nav class="classement-niveaux" aria-label="Aller à un niveau">
        <?php foreach (NIVEAUX as $code => $nom): ?><a href="#niv-<?= e($code) ?>"><?= e(NIVEAUX_COURTS[$code]) ?></a><?php endforeach; ?>
        <a href="#paroisses">Paroisses</a>
      </nav>
    <?php endif; ?>
  </div>
</section>

<main class="wrap section classement">
<?php if (!$sem): ?>
  <div class="empty"><?= icone('trophee', 40) ?><h2>Bientôt disponible</h2><p>Le classement paraîtra à la fin du semestre.</p></div>
<?php else: $sid = (int)$sem['id']; ?>
  <?php foreach (NIVEAUX as $code => $nom): $top = premiers_secteur($sid, $code); ?>
    <section class="niveau-bloc" id="niv-<?= e($code) ?>" aria-labelledby="t-<?= e($code) ?>">
      <header class="niveau-tete" data-reveal>
        <h2 id="t-<?= e($code) ?>"><?= e($nom) ?></h2>
      </header>
      <?php if (!$top): ?>
        <p class="muted niveau-vide">Pas encore de servants classés à ce niveau.</p>
      <?php else: ?>
      <ol class="podium-scene" role="list">
        <?php foreach ($top as $m): $r = (int)$m['rang']; ?>
          <li class="podium-place rang-<?= min($r, 3) ?>">
            <div class="podium-perso">
              <div class="podium-medaille"><?= medaille($r, $r === 1 ? 64 : 52) ?></div>
              <span class="podium-avatar" aria-hidden="true"><?= e(initiales($m['nom'], $m['prenoms'])) ?></span>
              <strong class="podium-nom"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></strong>
              <span class="podium-paroisse"><?= e($m['paroisse_nom']) ?></span>
              <span class="podium-moyenne"><b data-compte="<?= e(number_format((float)$m['moyenne'], 2, '.', '')) ?>" data-dec="2"><?= fmt_note($m['moyenne']) ?></b><small>/ 20</small></span>
            </div>
            <div class="podium-socle"><span><?= e(rang_label($r, (bool)$m['exaequo'])) ?></span></div>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

  <?php $cp = classement_paroisses($sid); ?>
  <section class="niveau-bloc" id="paroisses" aria-labelledby="t-paroisses">
    <header class="niveau-tete" data-reveal><h2 id="t-paroisses">Classement des paroisses</h2></header>
    <ol class="palmares" role="list">
      <?php foreach ($cp as $i => $p): $r = $p['rang']; ?>
        <li class="palmares-ligne<?= $r !== null && $r <= 3 ? ' podium-' . $r : '' ?>" data-reveal style="--i:<?= min($i, 9) ?>">
          <span class="palmares-rang"><?= $r !== null && $r <= 3 ? medaille((int)$r, 38) : '<b>' . e(rang_label($r)) . '</b>' ?></span>
          <span class="palmares-nom"><strong><?= e($p['nom']) ?></strong><small><?= (int)$p['n'] ?> servant(s) classé(s)<?= !empty($p['exaequo']) ? ' · ex æquo' : '' ?></small></span>
          <span class="palmares-barre" aria-hidden="true"><i style="--p:<?= $p['moyenne'] !== null ? round($p['moyenne'] / 20, 3) : 0 ?>"></i></span>
          <span class="palmares-moyenne"><?= $p['moyenne'] !== null ? fmt_note($p['moyenne']) : '—' ?><small> / 20</small></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
<?php endif; ?>
</main>
<?php page_footer();

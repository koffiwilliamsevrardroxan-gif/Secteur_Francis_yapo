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
page_header('Classement général', ['actif' => 'classement']);
?>
<main class="wrap section">
  <div class="row between" style="align-items:flex-end;margin-bottom:24px">
    <div class="page-title" style="margin:0">
      <span class="kicker">Publié par l’administration du secteur</span>
      <h1>Classement général</h1>
      <p>Les 3 premiers de chaque niveau dans tout le secteur, et le classement des paroisses.</p>
    </div>
    <?= $sem ? select_semestre($sem, [], true, 'general') : '' ?>
  </div>

<?php if (!$sem): ?>
  <div class="empty"><?= icone('trophee', 40) ?><h2>Classement général bientôt disponible</h2><p>Il sera publié par l’administration à la fin du semestre.</p></div>
<?php else: $sid = (int)$sem['id']; ?>
  <div class="stack" style="gap:36px">
  <?php foreach (NIVEAUX as $code => $nom): $top = premiers_secteur($sid, $code); ?>
    <section class="level-block">
      <div class="level-title"><h2><?= e($nom) ?></h2></div>
      <?php if (!$top): ?><p class="muted">Pas encore de membres classés.</p><?php else: ?>
      <div class="podium">
        <?php foreach ($top as $m): ?>
          <div class="place<?= $m['rang'] === 1 ? ' p1' : '' ?>">
            <?= medaille((int)$m['rang'], 56) ?>
            <strong style="font-size:1.08rem"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></strong>
            <span class="muted small"><?= e($m['paroisse_nom']) ?></span>
            <span class="avg"><?= fmt_note($m['moyenne']) ?><small class="muted" style="font-size:.9rem"> / 20</small></span>
            <span class="small"><?= rang_label((int)$m['rang'], $m['exaequo']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

    <section class="card">
      <div class="card-head"><div><h2>Classement des paroisses</h2><p class="muted small">Quelle paroisse est la plus forte ? Moyenne des moyennes de ses servants classés · <?= e(semestre_label($sem)) ?></p></div></div>
      <div class="table-wrap"><table class="t"><thead><tr><th>Rang</th><th>Paroisse</th><th class="num">Servants classés</th><th style="width:34%">Moyenne</th></tr></thead><tbody>
      <?php foreach (classement_paroisses($sid) as $p): ?>
        <tr class="<?= $p['rang'] === 1 ? 'first' : '' ?>">
          <td class="strong"><?= rang_label($p['rang'], $p['exaequo']) ?></td>
          <td class="strong"><?= e($p['nom']) ?></td>
          <td class="num"><?= (int)$p['n'] ?></td>
          <td><div class="row" style="gap:10px;flex-wrap:nowrap"><div class="bar" style="flex:1"><span style="width:<?= $p['moyenne'] !== null ? round($p['moyenne'] * 5, 1) : 0 ?>%"></span></div><strong style="min-width:52px;text-align:right"><?= fmt_note($p['moyenne']) ?></strong></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    </section>
  </div>
<?php endif; ?>
</main>
<?php page_footer();

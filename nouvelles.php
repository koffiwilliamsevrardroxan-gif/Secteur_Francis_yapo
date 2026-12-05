<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$f = get('f', 'tout');
if (!in_array($f, ['tout', 'a_venir', 'realisee', 'renvois'], true)) $f = 'tout';

$where = "statut = 'en_ligne'";
if ($f === 'a_venir') $where .= " AND type IN ('a_venir','annonce')";
if ($f === 'realisee') $where .= " AND type = 'realisee'";
$items = $f === 'renvois' ? [] : all("SELECT * FROM nouvelles WHERE $where ORDER BY date_evt DESC");
$prochaine = one("SELECT * FROM nouvelles WHERE statut = 'en_ligne' AND type = 'a_venir' AND date_evt >= ? ORDER BY date_evt LIMIT 1", [date('Y-m-d')]);

$renvoisPublies = publie(0, 'renvois');
$renvois = $renvoisPublies ? all("SELECT r.*, m.nom, m.prenoms, m.niveau, p.nom AS paroisse FROM renvois r JOIN membres m ON m.id = r.membre_id JOIN paroisses p ON p.id = m.paroisse_id WHERE r.statut = 'valide' ORDER BY r.date_renvoi DESC") : [];

page_header('Nouvelles', ['actif' => 'nouvelles']);
$TYPES = ['a_venir' => ['À venir', 'pill-info'], 'realisee' => ['Réalisée', 'pill-ok'], 'annonce' => ['Annonce', 'pill-orange']];
?>
<main class="wrap section">
  <div class="row between" style="align-items:flex-end;margin-bottom:24px">
    <div class="page-title" style="margin:0">
      <span class="kicker">Diocèse d’Agboville · Secteur Père Francis Yapo Yapo</span>
      <h1>Nouvelles du secteur</h1>
      <p>Activités réalisées et à venir, annonces officielles de la coordination.</p>
    </div>
    <nav class="tabs" aria-label="Rubriques">
      <?php foreach (['tout' => 'Toutes', 'a_venir' => 'À venir', 'realisee' => 'Réalisées', 'renvois' => 'Servants renvoyés'] as $k => $t): ?>
        <a class="tab" href="?f=<?= e($k) ?>"<?= $f === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>

  <?php if ($f !== 'renvois' && $f !== 'realisee' && $prochaine): ?>
    <section class="next" style="margin-bottom:24px">
      <div class="date"><b><?= date('d', strtotime($prochaine['date_evt'])) ?></b><span><?= e(mb_substr(explode(' ', date_longue($prochaine['date_evt']))[1], 0, 4)) ?>.</span></div>
      <div class="stack" style="gap:6px;flex:1 1 400px">
        <span class="kicker" style="color:var(--gold)">Prochaine activité</span>
        <h3><?= e($prochaine['titre']) ?></h3>
        <span style="color:#D6E8FA"><?= e(date_longue($prochaine['date_evt'])) ?><?= $prochaine['lieu'] ? ' · ' . e($prochaine['lieu']) : '' ?></span>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($f !== 'renvois'): ?>
    <?php if (!$items): ?>
      <div class="empty"><h2>Aucune nouvelle pour le moment</h2><p>Revenez bientôt.</p></div>
    <?php else: ?>
    <div class="grid g3">
      <?php foreach ($items as $n): [$tl, $tc] = $TYPES[$n['type']]; ?>
        <article class="news" id="n<?= (int)$n['id'] ?>">
          <div class="news-img"><?php if ($n['image']): ?><img src="<?= e(photo_url($n['image'], 'nouvelles')) ?>" alt="" loading="lazy"><?php else: ?><?= icone('photo', 36) ?><?php endif; ?><span class="pill <?= $tc ?>"><?= $tl ?></span></div>
          <div class="news-body">
            <span class="news-date"><?= icone('calendrier', 14) ?> <?= e(date_longue($n['date_evt'])) ?></span>
            <h3><?= e($n['titre']) ?></h3>
            <?php if ($n['lieu']): ?><span class="muted small"><?= e($n['lieu']) ?></span><?php endif; ?>
            <?php if ($n['description']): ?><p style="color:var(--ink-2)"><?= nl2br(e($n['description'])) ?></p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($f === 'renvois' || ($f === 'tout' && $renvois)): ?>
    <section class="card" style="margin-top:28px">
      <div class="card-head"><h2>Liste des servants de messe renvoyés</h2><?php if ($renvoisPublies): ?><span class="muted small">Publiée par l’administration le <?= e(date_fr($renvoisPublies)) ?></span><?php endif; ?></div>
      <?php if (!$renvois): ?>
        <p class="muted">Aucune liste publiée.</p>
      <?php else: ?>
      <div class="table-wrap"><table class="t"><thead><tr><th>Nom et prénoms</th><th>Paroisse</th><th>Niveau</th><th>Date du renvoi</th></tr></thead><tbody>
        <?php foreach ($renvois as $r): ?>
          <tr><td class="strong"><?= e($r['nom'] . ' ' . $r['prenoms']) ?></td><td><?= e($r['paroisse']) ?></td><td><?= e(NIVEAUX[$r['niveau']]) ?></td><td><?= e(date_fr($r['date_renvoi'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</main>
<?php page_footer();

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

page_header('Nouvelles', ['actif' => 'nouvelles', 'classe' => 'entete-transparente']);
$TYPES = ['a_venir' => ['À venir', 'pill-info'], 'realisee' => ['Réalisée', 'pill-ok'], 'annonce' => ['Annonce', 'pill-orange']];
?>
<section class="classement-hero nouvelles-hero">
  <div class="classement-rayons" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
  <div class="wrap classement-hero-in">
    <h1>Nouvelles du secteur</h1>
    <p class="classement-sem">Activités, annonces et récits des paroisses</p>
    <nav class="tabs tabs-verre" aria-label="Rubriques">
      <?php foreach (['tout' => 'Toutes', 'a_venir' => 'À venir', 'realisee' => 'Réalisées', 'renvois' => 'Servants renvoyés'] as $k => $t): ?>
        <a class="tab" href="?f=<?= e($k) ?>"<?= $f === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>

<main class="wrap section nouvelles">
  <?php if ($f !== 'renvois' && $f !== 'realisee' && $prochaine):
      $dans = (int)round((strtotime($prochaine['date_evt']) - strtotime(date('Y-m-d'))) / 86400); ?>
    <section class="prochaine" aria-labelledby="t-prochaine">
      <div class="prochaine-date" aria-hidden="true"><b><?= date('j', strtotime($prochaine['date_evt'])) ?></b><span><?= e(mois_court($prochaine['date_evt'])) ?></span></div>
      <div class="prochaine-texte">
        <span class="prochaine-quand"><?= $dans <= 0 ? 'Aujourd’hui' : ($dans === 1 ? 'Demain' : 'Dans ' . $dans . ' jours') ?></span>
        <h2 id="t-prochaine"><?= e($prochaine['titre']) ?></h2>
        <p><?= e(date_longue($prochaine['date_evt'])) ?><?= $prochaine['lieu'] ? ' · ' . e($prochaine['lieu']) : '' ?></p>
      </div>
      <a class="btn btn-orange btn-sm" href="#n<?= (int)$prochaine['id'] ?>">Lire l’annonce</a>
    </section>
  <?php endif; ?>

  <?php if ($f !== 'renvois'): ?>
    <?php if (!$items): ?>
      <div class="empty"><?= icone('calendrier', 40) ?><h2>Aucune nouvelle pour le moment</h2><p>Revenez bientôt.</p></div>
    <?php else: ?>
    <div class="nouvelles-grille">
      <?php foreach ($items as $n): [$tl, $tc] = $TYPES[$n['type']]; ?>
        <article class="news" id="n<?= (int)$n['id'] ?>">
          <div class="news-img">
            <?php if ($n['image']): ?><img src="<?= e(photo_url($n['image'], 'nouvelles')) ?>" alt="" loading="lazy"><?php else: ?><?= icone('photo', 36) ?><?php endif; ?>
            <span class="news-pastille" aria-hidden="true"><b><?= date('j', strtotime($n['date_evt'])) ?></b><?= e(mois_court($n['date_evt'])) ?></span>
            <span class="pill <?= $tc ?>"><?= $tl ?></span>
          </div>
          <div class="news-body">
            <span class="news-date"><?= icone('calendrier', 14) ?> <?= e(date_longue($n['date_evt'])) ?><?= $n['lieu'] ? ' · ' . e($n['lieu']) : '' ?></span>
            <h3><?= e($n['titre']) ?></h3>
            <?php if ($n['description']): ?><p><?= nl2br(e($n['description'])) ?></p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($f === 'renvois' || ($f === 'tout' && $renvois)): ?>
    <section class="card renvois-carte">
      <div class="card-head"><h2>Servants de messe renvoyés</h2><?php if ($renvoisPublies): ?><span class="muted small">Liste du <?= e(date_fr($renvoisPublies)) ?></span><?php endif; ?></div>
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

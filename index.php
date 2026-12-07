<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$nbParoisses = (int)val('SELECT COUNT(*) FROM paroisses');
$nbMembres = (int)val("SELECT COUNT(*) FROM membres WHERE statut = 'actif'");
$texte = reglage('accueil_texte', '');
$nouvelles = all("SELECT * FROM nouvelles WHERE statut = 'en_ligne' ORDER BY date_evt DESC LIMIT 3");
$photos = all('SELECT * FROM galerie ORDER BY cree_le DESC LIMIT 12');

// Photos du bandeau : celles choisies par l’administrateur, sinon les photos des paroisses
$slides = [];
foreach (all('SELECT * FROM bandeau ORDER BY ordre, id') as $b) {
    $slides[] = ['src' => photo_url($b['fichier'], 'bandeau'), 'legende' => (string)$b['legende']];
}
if (!$slides) {
    foreach (all("SELECT nom, photo FROM paroisses WHERE photo IS NOT NULL AND photo <> '' ORDER BY ordre, nom") as $p) {
        $slides[] = ['src' => photo_url($p['photo'], 'paroisses'), 'legende' => $p['nom']];
    }
}

page_header('Accueil', ['actif' => 'accueil']);
?>
<section class="hero hero-accueil<?= $slides ? ' has-slides' : '' ?>"<?= $slides ? ' data-diaporama' : '' ?>>
  <?php if ($slides): ?>
  <div class="slides" aria-hidden="true">
    <?php foreach ($slides as $i => $sl): ?>
      <figure class="slide<?= $i === 0 ? ' is-on' : '' ?>" data-legende="<?= e($sl['legende']) ?>"><img src="<?= e($sl['src']) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async"></figure>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="hero-veil" aria-hidden="true"></div>

  <div class="wrap hero-centre">
    <img class="hero-logo" src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="Logo de la coordination sectorielle des servants de messe, secteur Père Francis Yapo Yapo d’Adzopé" width="240" height="240">
    <h1>Coordination sectorielle des servants de messe</h1>
    <p class="hero-secteur">Secteur Père Francis Yapo Yapo d’Adzopé, diocèse d’Agboville</p>
    <p class="lead">Dix paroisses, une même mission : servir le Seigneur à l’autel avec joie, se former et grandir ensemble dans la foi.</p>
    <div class="hero-cta">
      <a class="btn btn-light" href="<?= e(url('paroisses.php')) ?>">Découvrir nos paroisses</a>
      <a class="btn btn-ghost" href="<?= e(url('nouvelles.php')) ?>">Lire les nouvelles</a>
    </div>
  </div>

  <?php if ($slides): ?>
  <div class="wrap hero-pied">
    <p class="slide-legende" aria-live="polite"><?= e($slides[0]['legende']) ?></p>
    <?php if (count($slides) > 1): ?>
    <div class="slide-commandes">
      <div class="slide-points" role="group" aria-label="Choisir la photo">
        <?php foreach ($slides as $i => $sl): ?><button type="button" class="slide-point<?= $i === 0 ? ' is-on' : '' ?>" aria-label="<?= e($sl['legende'] ?: 'Photo ' . ($i + 1)) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span></span></button><?php endforeach; ?>
      </div>
      <button type="button" class="slide-pause" aria-label="Mettre le défilement en pause" aria-pressed="false">
        <svg class="ico-pause" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/></svg>
        <svg class="ico-lecture" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
      </button>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <svg class="wave" viewBox="0 0 1440 48" preserveAspectRatio="none" aria-hidden="true"><path d="M0 48h1440V18c-240 26-480 30-720 14S240 0 0 22z" fill="#F6FAFE"/></svg>
</section>

<main class="wrap">
  <section class="stats" aria-label="Chiffres clés">
    <div class="stat"><strong><?= $nbParoisses ?></strong><span>paroisses</span></div>
    <div class="stat"><strong><?= $nbMembres ?></strong><span>servants de messe en formation</span></div>
    <div class="stat"><strong>4</strong><span>niveaux de formation</span></div>
    <div class="stat"><strong>2</strong><span>semestres par an</span></div>
  </section>

  <section class="section grid g2" style="align-items:start">
    <div class="stack">
      <span class="kicker">Qui sommes-nous ?</span>
      <h2 style="font-size:clamp(1.6rem,3vw,2.2rem);font-weight:800">Servir, se former, grandir ensemble</h2>
      <?php foreach (preg_split('/\n\s*\n/', trim((string)$texte)) as $para): if (trim($para) === '') continue; ?>
        <p style="font-size:1.05rem;color:var(--ink-2)"><?= nl2br(e(trim($para))) ?></p>
      <?php endforeach; ?>
    </div>
    <div class="stack">
      <div class="pillar"><span class="n">1</span><div><strong>Servir</strong><p class="muted">Assurer avec dignité le service de l’autel dans chaque paroisse.</p></div></div>
      <div class="pillar"><span class="n">2</span><div><strong>Se former</strong><p class="muted">Quatre niveaux de formation, évalués chaque semestre par interrogations et devoirs.</p></div></div>
      <div class="pillar"><span class="n">3</span><div><strong>Grandir ensemble</strong><p class="muted">Récollections, pèlerinages et rencontres entre les paroisses du secteur.</p></div></div>
    </div>
  </section>

  <section class="section" style="padding-top:0">
    <div class="section-head"><h2>Nos <?= $nbParoisses ?> paroisses</h2><a href="<?= e(url('paroisses.php')) ?>">Voir les paroisses →</a></div>
    <div class="chips">
      <?php foreach (paroisses() as $p): ?><a class="chip" href="<?= e(url('paroisses.php')) ?>"><?= e($p['nom']) ?></a><?php endforeach; ?>
    </div>
  </section>

  <?php if ($nouvelles): ?>
  <section class="section" style="padding-top:0">
    <div class="section-head"><h2>Dernières nouvelles</h2><a href="<?= e(url('nouvelles.php')) ?>">Toutes les nouvelles →</a></div>
    <div class="grid g3">
      <?php foreach ($nouvelles as $n): ?>
        <a class="news" href="<?= e(url('nouvelles.php#n' . $n['id'])) ?>" style="text-decoration:none;color:inherit">
          <div class="news-img"><?php if ($n['image']): ?><img src="<?= e(photo_url($n['image'], 'nouvelles')) ?>" alt=""><?php else: ?><?= icone('calendrier', 36) ?><?php endif; ?></div>
          <div class="news-body"><span class="news-date"><?= icone('calendrier', 14) ?> <?= e(date_longue($n['date_evt'])) ?></span><h3><?= e($n['titre']) ?></h3></div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($photos): ?>
  <section class="section" style="padding-top:0">
    <div class="section-head"><h2>En images</h2></div>
    <div class="gallery">
      <?php foreach ($photos as $ph): ?>
        <figure><img src="<?= e(photo_url($ph['fichier'], 'galerie')) ?>" alt="<?= e($ph['legende'] ?: 'Photo du secteur') ?>" loading="lazy"><?php if ($ph['legende']): ?><figcaption><?= e($ph['legende']) ?></figcaption><?php endif; ?></figure>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

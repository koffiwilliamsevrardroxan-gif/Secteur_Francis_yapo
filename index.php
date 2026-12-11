<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$paroisses = paroisses();

// Photos du bandeau : celles de l’administration, sinon celles des paroisses
$slides = [];
foreach (photos_section('bandeau') as $b) {
    $slides[] = ['src' => url_photo_accueil($b['fichier']), 'legende' => (string)$b['legende']];
}
if (!$slides) {
    foreach ($paroisses as $p) {
        if ($p['photo']) $slides[] = ['src' => photo_url($p['photo'], 'paroisses'), 'legende' => $p['nom']];
    }
}
$duree = reglage_int('bandeau_duree', 3, 20);

/** Bande qui défile en continu : la liste est doublée (copie masquée aux lecteurs d’écran) pour boucler sans saut. */
function defile(array $items, callable $carte, string $sens, string $nom, string $classe = ''): string
{
    $h = '<div class="bande bande-' . e($sens) . ' ' . e($classe) . ' thumbs" style="--n:' . count($items) . '" data-bande>';
    $h .= '<div class="bande-piste">';
    foreach ($items as $it) $h .= $carte($it, false);
    foreach ($items as $it) $h .= $carte($it, true);
    $h .= '</div></div>';
    $h .= '<button type="button" class="bande-pause" aria-label="' . e('Arrêter le défilement : ' . $nom) . '" data-pause-bande>'
        . '<svg class="ico-pause" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/></svg>'
        . '<svg class="ico-lecture" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"/></svg><span>Arrêter</span></button>';
    return $h;
}

/** Bouton qui ouvre une photo en grand. */
function bouton_photo(array $ph, bool $double, string $alt): string
{
    $u = url_photo_accueil($ph['fichier']);
    $leg = (string)$ph['legende'];
    return '<button type="button" class="thumb" data-full="' . e($u) . '" data-legende="' . e($leg) . '"' . ($double ? ' data-dup tabindex="-1"' : ' aria-label="' . e('Agrandir : ' . ($leg ?: 'photo')) . '"') . '>'
        . '<img src="' . e($u) . '" alt="' . ($double ? '' : e($alt)) . '" loading="lazy" decoding="async"></button>';
}

function vague(string $classe = ''): string
{
    return '<div class="vague ' . e($classe) . '" aria-hidden="true"><svg viewBox="0 0 2880 70" preserveAspectRatio="none"><path d="M0 40c240-30 480-30 720 0s480 30 720 0 480-30 720 0 480 30 720 0v30H0z"/></svg></div>';
}

function titre_anime(string $titre, string $niveau = 'h2', string $id = ''): string
{
    return '<' . $niveau . ' class="titre-section"' . ($id ? ' id="' . e($id) . '"' : '') . ' data-reveal>' . e($titre) . '</' . $niveau . '>';
}

page_header('Accueil', ['actif' => 'accueil', 'classe' => 'page-accueil entete-transparente', 'preload' => $slides[0]['src'] ?? null]);
$mots = preg_split('/\s+/', trim(texte('bandeau_titre')));
?>
<section class="hero hero-accueil<?= $slides ? ' has-slides' : '' ?>" aria-label="Présentation"<?= $slides ? ' data-diaporama style="--duree:' . $duree . 's"' : '' ?> data-duree="<?= $duree * 1000 ?>">
  <?php if ($slides): ?>
  <div class="slides" aria-hidden="true">
    <?php foreach ($slides as $i => $sl): ?>
      <figure class="slide<?= $i === 0 ? ' is-on' : '' ?>" data-legende="<?= e($sl['legende']) ?>"><img src="<?= e($sl['src']) ?>" alt="" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async"></figure>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="hero-veil" aria-hidden="true"></div>
  <div class="hero-rayons" aria-hidden="true"><i></i><i></i><i></i></div>

  <div class="wrap hero-centre">
    <div class="hero-halo">
      <img class="hero-logo" src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="Logo de la coordination sectorielle des servants de messe, secteur Père Francis Yapo Yapo d’Adzopé" width="232" height="232">
    </div>
    <h1 class="hero-titre"><?php foreach ($mots as $i => $m): ?><span class="mot" style="--i:<?= $i ?>"><?= e($m) ?></span> <?php endforeach; ?></h1>
    <p class="hero-secteur"><?= e(texte('bandeau_sous_titre')) ?></p>
    <div class="hero-cta">
      <?php if (texte('bandeau_bouton1') !== ''): ?><a class="btn btn-orange btn-lumiere" href="<?= e(url('paroisses.php')) ?>"><?= e(texte('bandeau_bouton1')) ?></a><?php endif; ?>
      <?php if (texte('bandeau_bouton2') !== ''): ?><a class="btn btn-verre" href="<?= e(url('nouvelles.php')) ?>"><?= e(texte('bandeau_bouton2')) ?></a><?php endif; ?>
    </div>
  </div>

  <div class="wrap hero-pied">
    <?php if ($slides): ?>
    <p class="slide-legende" aria-live="polite"><?= e($slides[0]['legende']) ?></p>
    <?php if (count($slides) > 1): ?>
    <div class="slide-commandes">
      <div class="slide-points" role="group" aria-label="Choisir la photo du bandeau">
        <?php foreach ($slides as $i => $sl): ?><button type="button" class="slide-point<?= $i === 0 ? ' is-on' : '' ?>" aria-label="<?= e($sl['legende'] ?: 'Photo ' . ($i + 1)) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span></span></button><?php endforeach; ?>
      </div>
      <button type="button" class="slide-pause" aria-label="Arrêter le défilement des photos">
        <svg class="ico-pause" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/></svg>
        <svg class="ico-lecture" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
      </button>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
  <a class="hero-descendre" href="#decouvrir" aria-label="Descendre vers la suite de la page"><?= icone('bas', 22) ?></a>
  <?= vague('vague-hero') ?>
</section>

<main id="decouvrir">
<?php foreach (array_keys(SECTIONS_ACCUEIL) as $section): if (!section_visible($section)) continue; switch ($section):

  case 'paroisses': if (!$paroisses) break; ?>
  <section class="section-accueil section-paroisses section-lumiere" aria-labelledby="t-paroisses">
    <div class="section-rayons" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap section-tete">
      <?= titre_anime(titre_section('paroisses'), 'h2', 't-paroisses') ?>
      <?php if (texte('paroisses_intro') !== ''): ?><p data-reveal><?= e(texte('paroisses_intro')) ?></p><?php endif; ?>
    </div>
    <div class="bande-zone" data-reveal>
      <?= defile($paroisses, function (array $p, bool $double): string {
          return '<a class="paroisse-carte" href="' . e(url('paroisse.php?p=' . $p['id'])) . '"' . ($double ? ' aria-hidden="true" tabindex="-1"' : '') . '>'
              . '<span class="paroisse-carte-photo">' . visuel_paroisse($p, 'paroisse-carte-visuel') . '</span>'
              . '<span class="paroisse-carte-texte"><strong>' . e($p['nom']) . '</strong>'
              . ($p['aumonier'] ? '<span>' . e($p['aumonier']) . '</span>' : '')
              . '<span class="paroisse-carte-lien">Découvrir ' . icone('fleche', 15) . '</span></span></a>';
      }, 'gauche', 'nos paroisses', 'bande-paroisses') ?>
    </div>
    <p class="wrap section-lien" data-reveal><a class="btn btn-ghost" href="<?= e(url('paroisses.php')) ?>">Toutes les paroisses</a></p>
  </section>
  <?php break;

  case 'activites':
    // Les 4 dernières activités : comptes rendus publiés par le suivi, complétés au besoin par les photos de l’administration
    $activites = [];
    foreach (all("SELECT c.titre, c.date_activite, c.lieu, p.nom AS paroisse_nom, (SELECT fichier FROM photos_envoyees ph WHERE ph.type = 'cr' AND ph.ref_id = c.id ORDER BY ph.id LIMIT 1) AS fichier
        FROM comptes_rendus c JOIN paroisses p ON p.id = c.paroisse_id WHERE c.publie_le IS NOT NULL AND c.statut = 'approuve'
        HAVING fichier IS NOT NULL ORDER BY c.date_activite DESC, c.publie_le DESC LIMIT 4") as $c) {
        $activites[] = ['url' => photo_url($c['fichier'], 'comptes-rendus'), 'legende' => $c['titre'], 'detail' => $c['paroisse_nom'] . ' · ' . date_longue($c['date_activite'])];
    }
    if (count($activites) < 4) {
        foreach (array_slice(array_reverse(photos_section('activites')), 0, 4 - count($activites)) as $ph) {
            $activites[] = ['url' => url_photo_accueil($ph['fichier']), 'legende' => (string)$ph['legende'], 'detail' => ''];
        }
    }
    if (!$activites) break; ?>
  <section class="section-accueil section-activites section-lumiere" aria-labelledby="t-activites">
    <div class="section-rayons" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap">
      <div class="section-tete">
        <?= titre_anime(titre_section('activites'), 'h2', 't-activites') ?>
        <?php if (texte('activites_intro') !== ''): ?><p data-reveal><?= e(texte('activites_intro')) ?></p><?php endif; ?>
      </div>
      <div class="activites thumbs">
        <?php foreach ($activites as $i => $ph): ?>
          <figure class="activite-carte" data-reveal style="--i:<?= $i % 4 ?>;--k:<?= $i ?>">
            <div class="activite-photo"><button type="button" class="thumb" data-full="<?= e($ph['url']) ?>" data-legende="<?= e($ph['legende']) ?>" aria-label="<?= e('Agrandir : ' . ($ph['legende'] ?: 'photo')) ?>"><img src="<?= e($ph['url']) ?>" alt="<?= e($ph['legende']) ?>" loading="lazy" decoding="async"></button></div>
            <?php if ($ph['legende'] !== ''): ?><figcaption><?= e($ph['legende']) ?><?php if ($ph['detail'] !== ''): ?><small><?= e($ph['detail']) ?></small><?php endif; ?></figcaption><?php endif; ?>
          </figure>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php break;

  case 'bureau': $bureau = photos_section('bureau'); if (!$bureau) break; ?>
  <?= vague('vague-vers-nuit') ?>
  <section class="section-accueil section-nuit section-bureau section-lumiere" aria-labelledby="t-bureau">
    <div class="section-rayons" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap section-tete">
      <?= titre_anime(titre_section('bureau'), 'h2', 't-bureau') ?>
      <?php if (texte('bureau_intro') !== ''): ?><p data-reveal><?= nl2br(e(texte('bureau_intro'))) ?></p><?php endif; ?>
    </div>
    <div class="bande-zone">
      <?= defile($bureau, function (array $ph, bool $double): string {
          [$nom, $role] = array_pad(array_map('trim', explode(',', (string)$ph['legende'], 2)), 2, '');
          $role = mb_strtoupper(mb_substr($role, 0, 1)) . mb_substr($role, 1);
          return '<figure class="membre-carte"' . ($double ? ' aria-hidden="true"' : '') . '>'
              . '<div class="membre-photo">' . bouton_photo($ph, $double, $nom) . '</div>'
              . ($nom !== '' ? '<figcaption><strong>' . e($nom) . '</strong>' . ($role !== '' ? '<span>' . e($role) . '</span>' : '') . '</figcaption>' : '')
              . '</figure>';
      }, 'gauche', 'bureau sectoriel', 'bande-bureau') ?>
    </div>
  </section>
  <?= vague('vague-depuis-nuit') ?>
  <?php break;

  case 'aubes': $aubes = photos_section('aubes'); if (!$aubes) break; ?>
  <section class="section-accueil section-aubes section-lumiere" aria-labelledby="t-aubes">
    <div class="section-rayons" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap section-tete">
      <?= titre_anime(titre_section('aubes'), 'h2', 't-aubes') ?>
      <?php if (texte('aubes_intro') !== ''): ?><p data-reveal><?= e(texte('aubes_intro')) ?></p><?php endif; ?>
    </div>
    <div class="bande-zone">
      <?= defile($aubes, function (array $ph, bool $double): string {
          return '<figure class="aube-carte"' . ($double ? ' aria-hidden="true"' : '') . '>'
              . '<div class="aube-photo">' . bouton_photo($ph, $double, (string)$ph['legende']) . '</div>'
              . ((string)$ph['legende'] !== '' ? '<figcaption>' . e($ph['legende']) . '</figcaption>' : '')
              . '</figure>';
      }, 'droite', 'prises d’aubes', 'bande-aubes') ?>
    </div>
  </section>
  <?php break;

  case 'qui': ?>
  <section class="section-accueil section-qui section-lumiere" aria-labelledby="t-qui">
    <div class="section-rayons" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap qui">
      <div class="qui-texte">
        <?= titre_anime(titre_section('qui'), 'h2', 't-qui') ?>
        <?php foreach (preg_split('/\n\s*\n/', trim(texte('accueil_texte'))) as $para): if (trim($para) === '') continue; ?>
          <p data-reveal><?= nl2br(e(trim($para))) ?></p>
        <?php endforeach; ?>
      </div>
      <ul class="piliers" role="list">
        <?php foreach (piliers() as $i => [$t, $d]): if (trim((string)$t) === '') continue; ?>
          <li class="pilier" data-reveal style="--i:<?= $i ?>">
            <span class="pilier-ico"><?= icone(['croix', 'journal', 'eglise'][$i % 3], 22) ?></span>
            <div><strong><?= e($t) ?></strong><p><?= e($d) ?></p></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
  <?php break;

  case 'chiffres': $chiffres = chiffres_accueil(); if (!$chiffres) break; ?>
  <section class="wrap chiffres-zone" aria-labelledby="t-chiffres">
    <h2 class="sr" id="t-chiffres"><?= e(titre_section('chiffres')) ?></h2>
    <div class="chiffres" style="--n:<?= count($chiffres) ?>">
      <?php foreach ($chiffres as $i => $c): $num = preg_match('/^\d{1,7}$/', $c['valeur']); ?>
        <div class="chiffre" data-reveal style="--i:<?= $i ?>">
          <strong<?= $num ? ' data-compte="' . (int)$c['valeur'] . '"' : '' ?> style="--l:<?= mb_strlen($c['valeur']) ?>"><?= e($c['valeur']) ?></strong>
          <span><?= e($c['libelle']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php break;

  case 'nouvelles': $nouvelles = all("SELECT * FROM nouvelles WHERE statut = 'en_ligne' ORDER BY date_evt DESC LIMIT 3"); ?>
  <section class="section-accueil" aria-labelledby="t-nouvelles">
    <div class="wrap">
      <div class="section-tete section-tete-ligne">
        <?= titre_anime(titre_section('nouvelles'), 'h2', 't-nouvelles') ?>
        <?php if ($nouvelles): ?><a class="lien-fleche" href="<?= e(url('nouvelles.php')) ?>">Toutes les nouvelles <?= icone('fleche', 16) ?></a><?php endif; ?>
      </div>
      <?php if (!$nouvelles): ?>
        <div class="empty" data-reveal><?= icone('calendrier', 32) ?><p>Aucune nouvelle pour l’instant.</p></div>
      <?php else: ?>
      <div class="grid g3">
        <?php foreach ($nouvelles as $i => $n): ?>
          <a class="news carte-vivante" href="<?= e(url('nouvelles.php#n' . $n['id'])) ?>" data-reveal style="--i:<?= $i ?>">
            <div class="news-img"><?php if ($n['image']): ?><img src="<?= e(photo_url($n['image'], 'nouvelles')) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><?= icone('calendrier', 36) ?><?php endif; ?></div>
            <div class="news-body"><span class="news-date"><?= icone('calendrier', 14) ?> <?= e(date_longue($n['date_evt'])) ?></span><h3><?= e($n['titre']) ?></h3><?php if ($n['lieu']): ?><span class="muted small"><?= e($n['lieu']) ?></span><?php endif; ?></div>
          </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php break;
endswitch; endforeach; ?>
</main>
<?php page_footer();

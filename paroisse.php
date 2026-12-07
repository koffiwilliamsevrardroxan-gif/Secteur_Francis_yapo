<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$p = one('SELECT * FROM paroisses WHERE id = ?', [(int)get('p')]);
if (!$p) {
    not_found();
}
$nb = (int)val("SELECT COUNT(*) FROM membres WHERE paroisse_id = ? AND statut = 'actif'", [$p['id']]);
$parNiveau = [];
foreach (all("SELECT niveau, COUNT(*) c FROM membres WHERE paroisse_id = ? AND statut = 'actif' GROUP BY niveau", [$p['id']]) as $r) {
    $parNiveau[$r['niveau']] = (int)$r['c'];
}
page_header($p['nom'], ['actif' => 'paroisses', 'classe' => 'entete-transparente','description' => 'Paroisse ' . $p['nom'] . ' — servants de messe du secteur Père Francis Yapo Yapo d’Adzopé.']);
?>
<main class="fiche-paroisse">
  <section class="fiche-hero">
    <div class="fiche-photo"><?= visuel_paroisse($p, 'fiche-visuel', false) ?></div>
    <div class="fiche-voile" aria-hidden="true"></div>
    <div class="wrap fiche-texte">
      <a class="fiche-retour" href="<?= e(url('paroisses.php')) ?>">← Toutes les paroisses</a>
      <h1><?= e($p['nom']) ?></h1>
    </div>
  </section>
  <div class="wrap section">
    <dl class="fiche-infos">
      <div data-reveal style="--i:0"><dt>Aumônier</dt><dd><?= $p['aumonier'] ? e($p['aumonier']) : '<span class="muted">Non renseigné</span>' ?></dd></div>
      <div data-reveal style="--i:1"><dt>Servants</dt><dd><?= $nb ?></dd></div>
    </dl>
    <?php if ($nb): ?>
    <section class="card stack fiche-niveaux" data-reveal>
      <h2>Répartition par niveau</h2>
      <div class="hbars">
        <?php foreach (NIVEAUX as $code => $nom): $c = $parNiveau[$code] ?? 0; ?>
          <div class="hbar"><span class="lab"><?= e($nom) ?></span><div class="bar bar-p"><span style="--p:<?= $nb ? round($c / $nb, 3) : 0 ?>"></span></div><strong><?= $c ?></strong></div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
    <p class="fiche-formateurs" data-reveal><a class="btn btn-ghost" href="<?= e(url('formateur/connexion.php?p=' . $p['id'])) ?>"><?= icone('cle', 18) ?> Espace des formateurs</a></p>
  </div>
</main>
<?php page_footer();

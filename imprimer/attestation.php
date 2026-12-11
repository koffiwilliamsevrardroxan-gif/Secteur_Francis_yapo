<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
$annee = get('a');
if (!preg_match('/^\d{4}-\d{4}$/', $annee)) refuser('Année inconnue.');
$cands = [];
if ($qui['role'] === 'admin') {
    // Niveau de l’année demandée : après le passage au niveau supérieur, l’historique garde l’ancien niveau.
    $cands = all("SELECT m.*, p.nom AS paroisse_nom FROM membres m JOIN paroisses p ON p.id = m.paroisse_id
        LEFT JOIN membres_historique h ON h.membre_id = m.id AND h.annee = ?
        WHERE COALESCE(h.niveau, m.niveau) = 'N3' AND (m.statut = 'actif' OR (m.statut = 'termine' AND h.membre_id IS NOT NULL)) ORDER BY p.ordre, m.nom", [$annee]);
} elseif ($qui['role'] === 'membre' && $qui['membre']['niveau'] === 'N3') {
    $cands = [$qui['membre']];
} else {
    refuser('Réservé à l’administrateur et aux membres ayant terminé le Niveau 3.');
}
$liste = [];
foreach ($cands as $m) {
    $a = annuel_membre($m, $annee);
    if ($a['passe']) $liste[] = [$m, $a];
}
if (!$liste) refuser('Aucune attestation : le Niveau 3 doit être réussi (11 de moyenne annuelle).');
doc_header('Attestations de fin de formation · ' . $annee);
foreach ($liste as [$m, $a]):
    $aum = (string)val('SELECT aumonier FROM paroisses WHERE id = ?', [$m['paroisse_id']]); ?>
<section class="page paysage cert">
  <div class="b1"></div><div class="b2"></div><div class="orn o1"></div><div class="orn o2"></div><div class="orn o3"></div><div class="orn o4"></div>
  <div class="cert-in">
    <div class="cert-top"><img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt=""><div><span class="doc-kicker">Diocèse d’Agboville</span><strong class="doc-org">Secteur Père Francis Yapo Yapo d’Adzopé</strong><span class="doc-sub">Coordination sectorielle des servants de messe</span></div></div>
    <h1>ATTESTATION</h1>
    <span class="sub">de fin de formation</span>
    <span class="intro">La coordination sectorielle atteste que</span>
    <span class="name"><?= e(prenoms_propres($m['prenoms']) . ' ' . mb_convert_case($m['nom'], MB_CASE_TITLE)) ?></span>
    <span class="rule"></span>
    <p class="body">a suivi avec succès les quatre niveaux de la formation des servants de messe et achevé le Niveau 3 avec une moyenne annuelle de <?= fmt_note($a['finale']) ?> sur 20.</p>
    <p class="detail">Paroisse <?= e($m['paroisse_nom']) ?> · Année de formation <?= e($annee) ?> · Mention <?= e(mention($a['finale'])) ?></p>
    <p class="verse">« Me voici, Seigneur, je viens faire ta volonté. » — Ps 39</p>
    <div class="sigrow">
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>L’Aumônier sectoriel</strong><span><?= e(reglage('nom_aumonier_sectoriel', '')) ?></span></div>
      <div><img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" style="width:30mm;height:30mm;object-fit:contain"></div>
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>L’Aumônier de paroisse</strong><span><?= e($aum) ?></span></div>
      <div><span class="sig-space" style="height:12mm"></span><span class="sig-line"></span><strong>Le Formateur sectoriel</strong><span><?= e(reglage('nom_formateur_sectoriel', '')) ?></span></div>
    </div>
    <span class="numero">Fait à Adzopé, le <?= date('d/m/Y') ?> · N° ATT-<?= e(str_replace('-', '', $annee)) ?>-<?= e($m['identifiant']) ?></span>
  </div>
</section>
<?php endforeach;
doc_footer();

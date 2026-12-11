<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
if (!in_array($qui['role'], ['admin', 'formateur'], true)) refuser('Réservé aux formateurs et à l’administrateur.');
$sem = semestre_demande();
$sid = (int)$sem['id'];
$niveau = get('n');
if ($niveau !== 'tous' && !isset(NIVEAUX[$niveau])) refuser('Niveau inconnu.');
$pid = $qui['role'] === 'formateur' ? (int)$qui['paroisse']['id'] : paroisse_contexte();
$p = $pid ? one('SELECT * FROM paroisses WHERE id = ?', [$pid]) : null;
if (!$p) choisir_paroisse('Fiche de classement');
// « tous » : une fiche par niveau dont les notes sont envoyées
$niveaux = $niveau === 'tous' ? array_keys(NIVEAUX) : [$niveau];
if ($qui['role'] === 'formateur') {
    $niveaux = array_values(array_filter($niveaux, fn($n) => etat_niveau($pid, $n, $sid) === 'envoye'));
    if (!$niveaux) refuser('Envoyez d’abord les notes aux membres pour imprimer le classement.');
}
doc_header('Classement · ' . ($niveau === 'tous' ? 'tous les niveaux' : NIVEAUX[$niveau]) . ' · ' . $p['nom']);
foreach ($niveaux as $niveau):
$liste = classer(membres_avec_notes($sid, ['paroisse' => $pid, 'niveau' => $niveau]));
?>
<section class="page">
  <?= doc_entete_secteur() ?>
  <div class="doc-title">CLASSEMENT<small><?= e(NIVEAUX[$niveau]) ?> · Paroisse <?= e($p['nom']) ?> · <?= e(semestre_label($sem)) ?></small></div>
  <table class="doc">
    <thead><tr><th class="c" style="width:22mm">Rang</th><th>Nom et prénoms</th><th class="num" style="width:30mm">Moyenne / 20</th><th style="width:32mm">Mention</th></tr></thead>
    <tbody>
    <?php foreach ($liste as $m): ?>
      <tr class="<?= $m['rang'] !== null && $m['rang'] <= 3 ? 'top' : '' ?>"><td class="c"><b><?= rang_label($m['rang'], $m['exaequo']) ?></b></td><td><b><?= e($m['nom']) ?></b> <?= e($m['prenoms']) ?></td><td class="num"><b><?= fmt_note($m['moyenne']) ?></b></td><td><?= e($m['rang'] === null ? 'Non classé' : mention($m['moyenne'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="meta">Moyenne = (interrogations × 1 + devoirs × 2) ÷ total des coefficients. Ex æquo : même rang, ordre alphabétique. NC : non classé (moins de 2 interrogations et 1 devoir).</p>
  <div class="signatures" style="grid-template-columns:repeat(2,1fr)">
    <div><strong>Les formateurs de la paroisse</strong><span class="sig-space"></span><span class="sig-line"></span></div>
    <div><strong>L’Aumônier de paroisse</strong><span class="sig-space"></span><span class="sig-line"></span><span><?= e($p['aumonier'] ?? '') ?></span></div>
  </div>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= date('d/m/Y') ?></span><span>Fiche à afficher dans la paroisse</span></div>
</section>
<?php endforeach;
doc_footer();

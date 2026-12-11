<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
if (!$qui['role']) refuser('Connectez-vous pour imprimer un bulletin annuel.');
$annee = get('a');
if (!val('SELECT 1 FROM semestres WHERE annee = ?', [$annee])) refuser('Année inconnue.');
if (!annee_cloturee($annee)) refuser('Le bulletin annuel est disponible quand les deux semestres de ' . $annee . ' sont clôturés.');

$bilan = bilan_annee($annee);
$tous = $bilan['resultats'];
$rangs = rangs_annuels($tous);
$liste = $tous;
if ($qui['role'] === 'membre') {
    $liste = array_filter($tous, fn($r) => (int)$r['id'] === (int)$qui['membre']['id']);
} else {
    $pid = $qui['role'] === 'formateur' ? (int)$qui['paroisse']['id'] : paroisse_contexte();
    if (get('m')) $liste = array_filter($liste, fn($r) => (int)$r['id'] === (int)get('m'));
    if ($pid) $liste = array_filter($liste, fn($r) => (int)$r['paroisse_id'] === $pid);
    elseif ($qui['role'] === 'admin' && !get('m')) choisir_paroisse('Bulletins annuels ' . $annee);
    if (isset(NIVEAUX[get('n')])) $liste = array_filter($liste, fn($r) => $r['niveau'] === get('n'));
}
$liste = array_values($liste);
if (!$liste) refuser('Aucun bulletin annuel pour cette sélection.');
$sems = all('SELECT * FROM semestres WHERE annee = ? ORDER BY numero', [$annee]);

doc_header(count($liste) > 1 ? 'Bulletins annuels · ' . $annee : 'Bulletin annuel · ' . $liste[0]['nom'] . ' ' . $liste[0]['prenoms']);
foreach ($liste as $r):
    $par = one('SELECT * FROM paroisses WHERE id = ?', [$r['paroisse_id']]) ?? [];
    [$rg, $tot, $exa] = $rangs[(int)$r['id']] ?? [null, 0, false];
?>
<section class="page">
  <div class="frame"></div>
  <?= doc_entete_secteur() ?>
  <div style="display:flex;justify-content:space-between;align-items:flex-end">
    <h1 class="doc-title" style="text-align:left">BULLETIN ANNUEL</h1>
    <div class="doc-side">Année de formation<strong><?= e($annee) ?></strong>semestres 1 et 2</div>
  </div>
  <div class="ident ident-3">
    <div><span>Nom</span><b><?= e($r['nom']) ?></b></div>
    <div><span>Prénoms</span><b><?= e($r['prenoms'] !== '' ? $r['prenoms'] : '—') ?></b></div>
    <div><span>Identifiant</span><b><?= e($r['identifiant']) ?></b></div>
    <div><span>Paroisse</span><b><?= e($r['paroisse_nom']) ?></b></div>
    <div><span>Niveau de l’année</span><b><?= e(NIVEAUX[$r['niveau']]) ?></b></div>
    <div><span>Moyenne de passage</span><b><?= fmt_saisie($bilan['seuil']) ?> / 20</b></div>
  </div>
  <table class="doc">
    <thead><tr><th>Période</th><th>Dates</th><th class="num">Moyenne / 20</th><th>Mention</th></tr></thead>
    <tbody>
    <?php foreach ($sems as $s): $mo = $r['s' . (int)$s['numero']]; ?>
      <tr><td><b>Semestre <?= (int)$s['numero'] ?></b></td><td>du <?= e(date_fr($s['date_debut'])) ?> au <?= e(date_fr($s['date_fin'])) ?></td><td class="num"><b><?= fmt_note($mo) ?></b></td><td><?= e(mention($mo)) ?></td></tr>
    <?php endforeach; ?>
    <?php if ($r['rattrapage'] !== null): ?><tr><td><b>Rattrapage</b></td><td>note de l’examen de rattrapage</td><td class="num"><b><?= fmt_note($r['rattrapage']) ?></b></td><td></td></tr><?php endif; ?>
    </tbody>
  </table>
  <div class="results">
    <div class="main"><span>Moyenne annuelle</span><strong><?= fmt_note($r['finale']) ?><small style="font-size:12px;color:#4F5E73"> / 20</small></strong></div>
    <div><span>Rang dans la paroisse</span><strong><?= rang_label($rg, (bool)$exa) ?> <small style="font-size:12px;color:#4F5E73">/ <?= (int)$tot ?></small></strong></div>
    <div><span>Mention</span><strong style="font-size:18px"><?= e(mention($r['finale'])) ?></strong></div>
    <div><span>Décision</span><strong style="font-size:15px" class="tag-<?= e($r['decision']) ?>"><?= e(libelle_decision($r['decision'], $r['niveau'])) ?></strong></div>
  </div>
  <div class="bilan-annee"><h2>Décision finale</h2>
    <p style="margin:0;font-size:13px"><?= $r['decision'] === 'admis' ? 'Le conseil des formateurs déclare ' . e(trim($r['prenoms'] . ' ' . $r['nom'])) . ' <b>' . e(str_replace('Admis', 'admis', libelle_decision('admis', $r['niveau']))) . '</b>.' : e(trim($r['prenoms'] . ' ' . $r['nom'])) . ' est <b>ajourné(e)</b> et reprend le ' . e(NIVEAUX[$r['niveau']]) . ' l’an prochain.' ?></p></div>
  <div class="appre"><span>Appréciation</span></div>
  <?= signatures_paroisse($par) ?>
  <div class="doc-foot"><span>Fait à Adzopé, le <?= e(date_fr($sems[1]['cloture_le'] ?? date('Y-m-d'))) ?></span><span>Bulletin annuel · <?= e($annee) ?></span></div>
</section>
<?php endforeach;
doc_footer();

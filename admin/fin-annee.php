<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$annees = array_column(all('SELECT DISTINCT annee FROM semestres ORDER BY annee DESC'), 'annee');
$courant = semestre_courant();
$annee = in_array(get('a', post('a')), $annees, true) ? get('a', post('a')) : ($courant['annee'] ?? ($annees[0] ?? ''));

if (is_post()) {
    require_post();
    $act = post('action');
    try {
        if ($act === 'seuil') {
            $v = round((float)str_replace(',', '.', post('seuil')), 2);
            if ($v <= 0 || $v > 20) throw new RuntimeException('La moyenne de passage va de 0 à 20.');
            set_reglage('moyenne_passage', (string)$v);
            journal('Administrateur', 'moyenne de passage', fmt_saisie($v) . ' / 20');
            flash('Moyenne de passage : ' . fmt_saisie($v) . ' sur 20. Les décisions des années non archivées sont recalculées.');
        } elseif ($act === 'archiver') {
            $nb = archiver_annee($annee);
            flash("Année $annee archivée : {$nb['admis']} membre(s) passent au niveau supérieur, {$nb['termine']} terminent la formation, {$nb['ajourne']} restent à leur niveau."
                . (!empty($nb['suivante']) ? " L’année {$nb['suivante']} est prête : ouvrez son semestre 1 dans « Semestres »." : ''));
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/fin-annee.php?a=' . urlencode($annee) . '&v=' . urlencode(post('v', 'resultats')));
}

$vue = in_array(get('v'), ['resultats', 'laureats', 'activites'], true) ? get('v') : 'resultats';
$fp = (int)get('p');
$fn = isset(NIVEAUX[get('n')]) ? get('n') : '';
$sems = $annee ? all('SELECT * FROM semestres WHERE annee = ? ORDER BY numero', [$annee]) : [];
$s2clos = count($sems) >= 2 && $sems[1]['statut'] === 'cloture';
$bilan = $annee ? bilan_annee($annee) : ['archive' => null, 'resultats' => [], 'laureats' => [], 'seuil' => moyenne_passage()];
$res = array_values(array_filter($bilan['resultats'], fn($r) => (!$fp || (int)$r['paroisse_id'] === $fp) && (!$fn || $r['niveau'] === $fn)));
$compte = ['admis' => 0, 'ajourne' => 0, 'attente' => 0];
foreach ($res as $r) $compte[$r['decision']]++;
$activites = $annee ? activites_annee($annee) : [];
$registre = [];
if ($annee) { [$du, $au] = bornes_annee($annee); $registre = activites_periode($du, $au); }
$u = fn(string $p) => e(url($p));
$imp = 'imprimer/annee.php?a=' . urlencode($annee);

page_header('Fin d’année', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Fin d’année', 'Admis et ajournés, lauréats des deux semestres, activités réalisées pour votre bilan ; puis archivage de l’année : chacun passe au niveau suivant selon sa décision.', 'Formation',
      '<form method="get" class="filters"><input type="hidden" name="v" value="' . e($vue) . '"><label>Année<select name="a" onchange="this.form.submit()">' . implode('', array_map(fn($x) => '<option' . ($x === $annee ? ' selected' : '') . '>' . e($x) . '</option>', $annees)) . '</select></label><noscript><button class="btn btn-sm">Afficher</button></noscript></form>') ?>

  <?php if (!$annee): ?>
    <div class="empty"><h2>Aucune année</h2><p>Créez une année de formation dans « Semestres ».</p></div>
  <?php else: ?>

  <section class="alertes" aria-label="Résumé de l’année">
    <div class="alerte verte"><span class="small strong"><?= icone('check', 16) ?> Admis</span><strong><?= $compte['admis'] ?></strong><span class="small muted">Moyenne annuelle ≥ <?= fmt_saisie($bilan['seuil']) ?></span></div>
    <div class="alerte rouge"><span class="small strong"><?= icone('cadenas', 16) ?> Ajournés</span><strong><?= $compte['ajourne'] ?></strong><span class="small muted">Restent à leur niveau l’an prochain</span></div>
    <div class="alerte <?= $compte['attente'] ? 'orange' : 'verte' ?>"><span class="small strong"><?= icone('horloge', 16) ?> En attente</span><strong><?= $compte['attente'] ?></strong><span class="small muted"><?= $s2clos ? 'Aucun' : 'Décision après la clôture du semestre 2' ?></span></div>
    <div class="alerte <?= $bilan['archive'] ? 'verte' : 'orange' ?>"><span class="small strong"><?= icone('journal', 16) ?> Archivage</span><strong style="font-size:1.2rem"><?= $bilan['archive'] ? 'Archivée' : 'Non archivée' ?></strong><span class="small muted"><?= $bilan['archive'] ? 'Le ' . e(date_fr($bilan['archive']['archive_le'], true)) . ' · résultats figés' : 'Résultats calculés en direct' ?></span></div>
  </section>

  <div class="grid g2">
    <form method="post" class="card stack" id="seuil">
      <?= csrf_field() ?><input type="hidden" name="action" value="seuil"><input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="v" value="<?= e($vue) ?>">
      <div><h2>Moyenne de passage</h2><p class="muted small">Moyenne annuelle ((semestre 1 + semestre 2) ÷ 2, ou note de rattrapage) à atteindre pour passer au niveau supérieur. Elle s’imprime sur les bulletins.</p></div>
      <div class="row" style="align-items:flex-end">
        <div class="field"><label for="seuil-v">Moyenne exigée, sur 20</label><input id="seuil-v" name="seuil" inputmode="decimal" class="note-seule" data-sans-abs maxlength="5" required value="<?= e(fmt_saisie(moyenne_passage())) ?>" style="max-width:130px"></div>
        <button class="btn">Enregistrer</button>
      </div>
      <?php if ($bilan['archive']): ?><p class="muted small">Cette année est archivée avec <?= fmt_saisie($bilan['seuil']) ?> de moyenne : ses décisions ne changent plus.</p><?php endif; ?>
    </form>

    <div class="card stack">
      <div><h2>Archiver l’année <?= e($annee) ?></h2>
      <p class="muted small">Fige les résultats et les lauréats, puis met les niveaux à jour : les admis passent au niveau suivant (Niveau 1 Préparatoire → Niveau 1 Ancienneté → Niveau 2 → Niveau 3), les admis du Niveau 3 terminent la formation, les ajournés restent à leur niveau. L’année suivante est créée.</p></div>
      <?php if ($bilan['archive']): ?>
        <div class="notice ok"><div><strong>Année archivée</strong> le <?= e(date_fr($bilan['archive']['archive_le'], true)) ?>. Les niveaux des membres ont été mis à jour.</div></div>
      <?php elseif (!$s2clos): ?>
        <div class="notice warn"><div>Clôturez d’abord le semestre 2 dans « Semestres » : les résultats doivent être définitifs.</div></div>
      <?php else: ?>
        <form method="post" data-confirm="Archiver l’année <?= e($annee) ?> ? Les <?= $compte['admis'] ?> admis passent au niveau suivant. Cette opération ne s’annule pas."><?= csrf_field() ?><input type="hidden" name="action" value="archiver"><input type="hidden" name="a" value="<?= e($annee) ?>">
          <button class="btn btn-orange"><?= icone('journal', 18) ?> Archiver et passer à l’année suivante</button></form>
      <?php endif; ?>
    </div>
  </div>

  <section class="card stack" id="impressions-paroisses">
    <div><h2>Impressions par paroisse</h2><p class="muted small"><?= annee_cloturee($annee) ? 'Bulletin annuel de chaque membre (deux moyennes et décision finale) et liste des admis et ajournés.' : 'Disponibles quand les deux semestres de ' . e($annee) . ' sont clôturés.' ?></p></div>
    <?php if (annee_cloturee($annee)): ?>
    <div class="row" style="gap:10px">
      <a class="btn btn-ghost btn-sm" href="<?= $u($imp . '&part=resultats&p=tous') ?>"><?= icone('imprimer', 14) ?> Admis et ajournés, toutes les paroisses (PDF)</a>
      <a class="btn btn-ghost btn-sm" href="<?= $u('admin/export.php?type=annee_decisions&a=' . urlencode($annee)) ?>"><?= icone('excel', 14) ?> Admis et ajournés par paroisse (Excel)</a>
      <a class="btn btn-ghost btn-sm" href="<?= $u('admin/export.php?type=annee_classement&a=' . urlencode($annee)) ?>"><?= icone('excel', 14) ?> Classement annuel complet (Excel)</a>
    </div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><th>Admis et ajournés</th><th>Bulletins annuels</th></tr></thead><tbody>
      <?php foreach (paroisses() as $p): ?><tr><td class="strong"><?= e($p['nom']) ?></td>
        <td class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="<?= $u($imp . '&part=resultats&p=' . $p['id']) ?>"><?= icone('imprimer', 14) ?> PDF</a><a class="btn btn-ghost btn-sm" href="<?= $u('admin/export.php?type=annee_decisions&a=' . urlencode($annee) . '&p=' . $p['id']) ?>"><?= icone('excel', 14) ?> Excel</a></td>
        <td><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/bulletin-annuel.php?a=' . urlencode($annee) . '&p=' . $p['id']) ?>"><?= icone('imprimer', 14) ?> Bulletins annuels</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>

  <nav class="tabs" aria-label="Rubriques de fin d’année">
    <?php foreach (['resultats' => 'Admis et ajournés', 'laureats' => 'Lauréats de l’année', 'activites' => 'Activités réalisées'] as $k => $t): ?>
      <a class="tab" href="?a=<?= e(urlencode($annee)) ?>&v=<?= $k ?>"<?= $vue === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?><?= $k === 'activites' && ($activites || $registre) ? ' <b class="tab-compte">' . (count($activites) + count($registre)) . '</b>' : '' ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if ($vue === 'resultats'): ?>
    <form method="get" class="card filters">
      <input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="v" value="resultats">
      <label>Paroisse<select name="p"><option value="">Toutes</option><?php foreach (paroisses() as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$p['id'] === $fp ? ' selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></label>
      <label>Niveau<select name="n"><option value="">Tous</option><?php foreach (NIVEAUX as $c => $t): ?><option value="<?= $c ?>"<?= $c === $fn ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
      <button class="btn btn-sm">Filtrer</button>
      <a class="btn btn-ghost btn-sm" style="margin-left:auto" href="<?= $u($imp . '&part=resultats&p=' . ($fp ?: 'tous') . '&n=' . $fn) ?>"><?= icone('imprimer', 14) ?> Imprimer / PDF</a>
    </form>
    <?php foreach (NIVEAUX as $code => $nom): $l = array_values(array_filter($res, fn($r) => $r['niveau'] === $code)); if (!$l) continue; ?>
      <section class="card">
        <div class="card-head"><h2><?= e($nom) ?></h2><span class="muted small"><?= count(array_filter($l, fn($r) => $r['decision'] === 'admis')) ?> admis · <?= count(array_filter($l, fn($r) => $r['decision'] === 'ajourne')) ?> ajourné(s)</span></div>
        <div class="table-wrap"><table class="t"><thead><tr><th>Nom et prénoms</th><th>Paroisse</th><th class="num">Semestre 1</th><th class="num">Semestre 2</th><th class="num">Annuelle</th><th class="num">Rattrapage</th><th>Décision</th></tr></thead><tbody>
          <?php foreach ($l as $r): ?>
            <tr><td><strong><?= e($r['nom']) ?></strong> <?= e($r['prenoms']) ?></td><td class="small"><?= e($r['paroisse_nom']) ?></td>
              <td class="num"><?= fmt_note($r['s1']) ?></td><td class="num"><?= fmt_note($r['s2']) ?></td><td class="num strong"><?= fmt_note($r['annuelle']) ?></td><td class="num"><?= fmt_note($r['rattrapage']) ?></td>
              <td><span class="pill <?= ['admis' => 'pill-ok', 'ajourne' => 'pill-err', 'attente' => 'pill-grey'][$r['decision']] ?>"><?= e(libelle_decision($r['decision'], $r['niveau'])) ?></span></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
      </section>
    <?php endforeach; ?>
    <?php if (!$res): ?><div class="empty"><p>Aucun membre pour ces filtres.</p></div><?php endif; ?>

  <?php elseif ($vue === 'laureats'): ?>
    <div class="row between"><p class="muted" style="margin:0">Les 3 meilleures moyennes annuelles (semestre 1 + semestre 2) de chaque niveau du secteur.</p><a class="btn btn-ghost btn-sm" href="<?= $u($imp . '&part=laureats') ?>"><?= icone('imprimer', 14) ?> Imprimer / PDF</a></div>
    <div class="grid g2">
      <?php foreach (NIVEAUX as $code => $nom): $top = $bilan['laureats'][$code] ?? []; ?>
        <section class="card stack">
          <h2><?= e($nom) ?></h2>
          <?php if (!$top): ?><p class="muted">Pas encore de moyenne annuelle.</p><?php endif; ?>
          <?php foreach ($top as $m): ?>
            <div class="row" style="gap:12px;flex-wrap:nowrap"><?= medaille((int)$m['rang'], 44) ?><div style="flex:1"><strong><?= e(trim($m['nom'] . ' ' . $m['prenoms'])) ?></strong><br><span class="muted small"><?= e($m['paroisse_nom']) ?> · S1 <?= fmt_note($m['s1']) ?> · S2 <?= fmt_note($m['s2']) ?></span></div><strong style="color:var(--blue-600)"><?= fmt_note($m['annuelle']) ?></strong></div>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    </div>
    <?php if ($sems): ?><p class="small">Lauréats de chaque semestre : <?php foreach ($sems as $s): ?><a class="btn btn-ghost btn-sm" href="<?= $u('admin/historique.php?a=' . urlencode($annee) . '&s=' . $s['id']) ?>"><?= e(semestre_label($s)) ?></a> <?php endforeach; ?></p><?php endif; ?>

  <?php else: ?>
    <div class="row between"><p class="muted" style="margin:0">Activités du registre (date, lieu, organisateur, participants) de l’année <?= e($annee) ?>.</p>
      <div class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="<?= $u('admin/activites.php?a=' . urlencode($annee)) ?>"><?= icone('plus', 14) ?> Ajouter ou modifier</a><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/activites.php?a=' . urlencode($annee)) ?>"><?= icone('imprimer', 14) ?> Rapport PDF</a><a class="btn btn-ghost btn-sm" href="<?= $u('admin/export.php?type=activites&a=' . urlencode($annee)) ?>"><?= icone('excel', 14) ?> Excel</a></div></div>
    <?php if (!$registre): ?><div class="empty"><p>Aucune activité dans le registre pour cette année. Ajoutez-les dans « Activités réalisées ».</p></div><?php else: ?>
    <div class="card"><div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Activité</th><th>Type</th><th>Lieu</th><th>Organisée par</th><th class="num">Participants</th></tr></thead><tbody>
      <?php foreach ($registre as $c): ?><tr><td style="white-space:nowrap"><?= e(dates_activite($c)) ?></td><td><strong><?= e($c['nom']) ?></strong></td><td class="small"><?= e($c['type']) ?></td><td><?= e($c['lieu']) ?></td><td class="small"><?= e($c['organisateur']) ?></td><td class="num"><?= $c['participants'] === null ? '—' : (int)$c['participants'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <?php endif; ?>
    <div class="row between"><p class="muted" style="margin:0">Comptes rendus approuvés entre la rentrée et la fin du semestre 2, pour votre bilan.</p><a class="btn btn-ghost btn-sm" href="<?= $u($imp . '&part=activites') ?>"><?= icone('imprimer', 14) ?> Imprimer / PDF</a></div>
    <?php if (!$activites): ?><div class="empty"><?= icone('calendrier', 36) ?><p>Aucune activité approuvée pour cette année.</p></div><?php else: ?>
    <div class="card"><div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Activité</th><th>Lieu</th><th>Paroisse</th></tr></thead><tbody>
      <?php foreach ($activites as $c): ?><tr><td style="white-space:nowrap"><?= e(date_fr($c['date_activite'])) ?></td><td><strong><?= e($c['titre']) ?></strong><?php if ($c['description']): ?><br><span class="muted small"><?= e(mb_strimwidth((string)$c['description'], 0, 140, '…')) ?></span><?php endif; ?></td><td><?= e($c['lieu'] ?: '—') ?></td><td class="small"><?= e($c['paroisse_nom']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <?php endif; ?>
  <?php endif; ?>
  <?php endif; ?>
</main>
<?php page_footer();

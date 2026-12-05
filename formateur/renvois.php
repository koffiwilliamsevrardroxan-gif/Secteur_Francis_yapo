<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$p = exiger_formateur();
verifier_blocage($p);
$pid = (int)$p['id'];
$MOTIFS = ['Absences répétées', 'Indiscipline', 'Abandon', 'Autre'];

if (is_post()) {
    require_post();
    $m = one("SELECT * FROM membres WHERE id = ? AND paroisse_id = ? AND statut = 'actif'", [(int)post('membre'), $pid]);
    $motif = in_array(post('motif'), $MOTIFS, true) ? post('motif') : 'Autre';
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) ? post('date') : date('Y-m-d');
    if ($m) {
        if (val("SELECT 1 FROM renvois WHERE membre_id = ? AND statut = 'propose'", [$m['id']])) {
            flash('Un renvoi est déjà proposé pour ce membre.', 'warn');
        } else {
            q('INSERT INTO renvois (membre_id, motif, observation, date_renvoi, propose_le) VALUES (?, ?, ?, ?, ?)', [$m['id'], $motif, mb_substr(post('observation'), 0, 2000), $date, now()]);
            journal('Formateurs ' . $p['code'], 'renvoi proposé', $m['identifiant'] . ' · ' . $motif);
            flash('Renvoi envoyé à l’administrateur pour validation.');
        }
    }
    redirect('formateur/renvois.php');
}

$membres = all("SELECT * FROM membres WHERE paroisse_id = ? AND statut = 'actif' ORDER BY niveau, nom, prenoms", [$pid]);
$liste = all('SELECT r.*, m.nom, m.prenoms, m.niveau FROM renvois r JOIN membres m ON m.id = r.membre_id WHERE m.paroisse_id = ? ORDER BY r.propose_le DESC', [$pid]);
$ST = ['propose' => ['En attente de l’administrateur', 'pill-warn'], 'valide' => ['Validé par l’administrateur', 'pill-info'], 'refuse' => ['Refusé', 'pill-grey']];
page_header('Servants renvoyés', ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:22px">
  <div class="page-title" style="margin:0">
    <h1>Servants de messe renvoyés</h1>
    <p>Le formateur propose un renvoi. L’administrateur le valide, puis lui seul publie la liste dans « Nouvelles ».</p>
  </div>
  <form method="post" class="card stack">
    <?= csrf_field() ?>
    <h2>Proposer un renvoi</h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:2 1 260px"><label for="mb">Servant de messe</label><select id="mb" name="membre" required><?php foreach ($membres as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['nom'] . ' ' . $m['prenoms'] . ' · ' . NIVEAUX_COURTS[$m['niveau']]) ?></option><?php endforeach; ?></select></div>
      <div class="field" style="flex:1 1 200px"><label for="mo">Motif</label><select id="mo" name="motif"><?php foreach ($MOTIFS as $mo): ?><option><?= e($mo) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="dt">Date</label><input id="dt" type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="field"><label for="ob">Observation (visible uniquement par l’administrateur)</label><textarea id="ob" name="observation" rows="2"></textarea></div>
    <div><button class="btn"><?= icone('envoyer', 18) ?> Envoyer à l’administrateur</button></div>
  </form>
  <section class="card">
    <div class="card-head"><h2>Renvois de la paroisse</h2></div>
    <?php if (!$liste): ?><p class="muted">Aucun renvoi.</p><?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Servant</th><th>Niveau</th><th>Motif</th><th>Date</th><th>Statut</th></tr></thead><tbody>
      <?php foreach ($liste as $r): [$tl, $tc] = $ST[$r['statut']]; ?>
        <tr><td class="strong"><?= e($r['nom'] . ' ' . $r['prenoms']) ?></td><td><?= e(NIVEAUX_COURTS[$r['niveau']]) ?></td><td><?= e($r['motif']) ?></td><td><?= e(date_fr($r['date_renvoi'])) ?></td><td><span class="pill <?= $tc ?>"><?= e($tl) ?></span></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
</main>
<?php page_footer();

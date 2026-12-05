<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$sem = semestre((int)get('s', post('s'))) ?? semestre_courant();
$sid = $sem ? (int)$sem['id'] : 0;

if (is_post()) {
    require_post();
    $a = post('action');
    if (in_array($a, ['general', 'honneur', 'renvois'], true)) {
        $cible = $a === 'renvois' ? 0 : $sid;
        if (publie($cible, $a)) {
            q('DELETE FROM publications WHERE semestre_id = ? AND type = ?', [$cible, $a]);
            journal('Administrateur', 'publication retirée', $a . ($cible ? ' · ' . semestre_label($sem) : ''));
            flash('Publication retirée : ce n’est plus visible par le public.', 'warn');
        } else {
            q('INSERT INTO publications (semestre_id, type, publie_le) VALUES (?, ?, ?)', [$cible, $a, now()]);
            journal('Administrateur', 'publication', $a . ($cible ? ' · ' . semestre_label($sem) : ''));
            flash('Publié : visible par tous.');
        }
    }
    if (in_array($a, ['valider', 'refuser', 'annuler'], true)) {
        $r = one('SELECT * FROM renvois WHERE id = ?', [(int)post('renvoi')]);
        if ($r) {
            if ($a === 'valider') {
                q("UPDATE renvois SET statut = 'valide', valide_le = ? WHERE id = ?", [now(), $r['id']]);
                q("UPDATE membres SET statut = 'renvoye' WHERE id = ?", [$r['membre_id']]);
                flash('Renvoi validé : l’identifiant du servant est désactivé et il sort des classements.');
            } elseif ($a === 'refuser') {
                q("UPDATE renvois SET statut = 'refuse', valide_le = ? WHERE id = ?", [now(), $r['id']]);
                flash('Renvoi refusé.');
            } else {
                q("UPDATE renvois SET statut = 'propose', valide_le = NULL WHERE id = ?", [$r['id']]);
                q("UPDATE membres SET statut = 'actif' WHERE id = ? AND statut = 'renvoye'", [$r['membre_id']]);
                flash('Décision annulée : le servant est de nouveau actif.', 'warn');
            }
            journal('Administrateur', 'renvoi ' . $a, (string)$r['membre_id']);
        }
    }
    redirect('admin/publications.php?s=' . $sid);
}

$renvois = all("SELECT r.*, m.nom, m.prenoms, m.niveau, m.identifiant, p.nom AS paroisse FROM renvois r JOIN membres m ON m.id = r.membre_id JOIN paroisses p ON p.id = m.paroisse_id ORDER BY FIELD(r.statut, 'propose', 'valide', 'refuse'), r.propose_le DESC");
page_header('Publications', ['zone' => 'admin']);

$bloc = function (string $type, string $titre, string $desc, string $voir) use ($sid, $sem) {
    $cible = $type === 'renvois' ? 0 : $sid;
    $on = publie($cible, $type);
    ob_start(); ?>
    <div class="pub<?= $on ? ' on' : '' ?>">
      <div class="stack" style="gap:4px;flex:1 1 360px">
        <strong style="font-size:1.08rem"><?= e($titre) ?></strong>
        <span class="small"><?= $on ? 'Publié le ' . e(date_fr($on, true)) . ' : visible par tous.' : e($desc) ?></span>
      </div>
      <div class="row">
        <a class="btn btn-ghost btn-sm" href="<?= e(url($voir)) ?>">Voir</a>
        <form method="post" <?= $on ? '' : 'data-confirm="Publier ? Ce sera visible par tout le monde."' ?>><?= csrf_field() ?><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="<?= e($type) ?>"><button class="btn <?= $on ? 'btn-danger' : '' ?> btn-sm"><?= $on ? 'Retirer' : 'Publier' ?></button></form>
      </div>
    </div>
    <?php return (string)ob_get_clean();
};
?>
<main class="wrap section stack" style="gap:24px">
  <div class="row between" style="align-items:flex-end">
    <div class="page-title" style="margin:0"><span class="kicker">Vous seul publiez</span><h1>Publications</h1><p>Ce que vous publiez devient visible par tous. Le classement détaillé des paroisses n’est jamais publié.</p></div>
    <?= $sem ? select_semestre($sem) : '' ?>
  </div>
  <?php if ($sem): ?>
    <?php if ($sem['statut'] !== 'cloture'): ?><div class="notice warn"><div><strong>Conseil :</strong> clôturez d’abord le semestre (tableau de bord) pour que les notes soient définitives avant de publier.</div></div><?php endif; ?>
    <?= $bloc('general', 'Classement général · ' . semestre_label($sem), 'Non publié. Contient les 3 premiers de chaque niveau et le classement des paroisses.', 'classement.php') ?>
    <?= $bloc('honneur', 'Tableau d’honneur · ' . semestre_label($sem), 'Non publié. Les 3 lauréats de chaque niveau ; ils pourront imprimer diplôme et badge.', 'tableau-honneur.php') ?>
  <?php endif; ?>
  <?= $bloc('renvois', 'Liste des servants renvoyés', 'Non publiée. ' . count(array_filter($renvois, fn($r) => $r['statut'] === 'valide')) . ' renvoi(s) validé(s).', 'nouvelles.php?f=renvois') ?>

  <section class="card">
    <div class="card-head"><h2>Renvois proposés par les formateurs</h2></div>
    <?php if (!$renvois): ?><p class="muted">Aucune proposition.</p><?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Servant</th><th>Paroisse</th><th>Motif</th><th>Observation</th><th>Statut</th><th style="text-align:right">Décision</th></tr></thead><tbody>
      <?php foreach ($renvois as $r): ?>
        <tr>
          <td><strong><?= e($r['nom'] . ' ' . $r['prenoms']) ?></strong><br><span class="muted small"><?= e(NIVEAUX_COURTS[$r['niveau']]) ?> · <span class="code"><?= e($r['identifiant']) ?></span></span></td>
          <td><?= e($r['paroisse']) ?></td><td><?= e($r['motif']) ?><br><span class="muted small"><?= e(date_fr($r['date_renvoi'])) ?></span></td>
          <td class="small"><?= nl2br(e((string)$r['observation'])) ?></td>
          <td><?= $r['statut'] === 'propose' ? '<span class="pill pill-warn">À valider</span>' : ($r['statut'] === 'valide' ? '<span class="pill pill-info">Validé</span>' : '<span class="pill pill-grey">Refusé</span>') ?></td>
          <td style="text-align:right;white-space:nowrap">
            <?php foreach ($r['statut'] === 'propose' ? ['valider' => 'Valider', 'refuser' => 'Refuser'] : ['annuler' => 'Annuler la décision'] as $act => $lab): ?>
              <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="renvoi" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm <?= $act === 'valider' ? '' : 'btn-ghost' ?>"><?= e($lab) ?></button></form>
            <?php endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
</main>
<?php page_footer();

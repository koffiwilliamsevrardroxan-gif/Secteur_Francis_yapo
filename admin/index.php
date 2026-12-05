<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

if (is_post()) {
    require_post();
    $s = semestre((int)post('id'));
    $a = post('action');
    if ($a === 'cloturer' && $s) {
        q("UPDATE semestres SET statut = 'cloture', cloture_le = ? WHERE id = ?", [now(), $s['id']]);
        journal('Administrateur', 'semestre clôturé', semestre_label($s));
        flash(semestre_label($s) . ' clôturé : plus aucune saisie, les bulletins sont disponibles.');
    } elseif ($a === 'ouvrir' && $s) {
        if (val("SELECT 1 FROM semestres WHERE statut = 'en_cours' AND id <> ?", [$s['id']])) {
            flash('Un autre semestre est déjà en cours : clôturez-le d’abord.', 'err');
        } else {
            q("UPDATE semestres SET statut = 'en_cours', cloture_le = NULL WHERE id = ?", [$s['id']]);
            if ($s['date_fin'] < date('Y-m-d')) {
                q('UPDATE semestres SET date_fin = ? WHERE id = ?', [date('Y-m-d', time() + 14 * 86400), $s['id']]);
                flash('La date de fin était passée : elle a été repoussée de 2 semaines. Modifiez-la si besoin.', 'warn');
            }
            journal('Administrateur', 'semestre ouvert', semestre_label($s));
            flash(semestre_label($s) . ' ouvert à la saisie.');
        }
    } elseif ($a === 'dates' && $s) {
        $d = post('debut'); $f = post('fin');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && $d < $f) {
            q('UPDATE semestres SET date_debut = ?, date_fin = ? WHERE id = ?', [$d, $f, $s['id']]);
            flash('Dates enregistrées.');
        } else {
            flash('Dates invalides : la fin doit être après le début.', 'err');
        }
    } elseif ($a === 'annee') {
        $an = post('annee');
        if (preg_match('/^(\d{4})-(\d{4})$/', $an, $mm) && (int)$mm[2] === (int)$mm[1] + 1) {
            q("INSERT IGNORE INTO semestres (annee, numero, date_debut, date_fin) VALUES (?, 1, ?, ?)", [$an, $mm[1] . '-10-01', $mm[2] . '-02-28']);
            q("INSERT IGNORE INTO semestres (annee, numero, date_debut, date_fin) VALUES (?, 2, ?, ?)", [$an, $mm[2] . '-03-01', $mm[2] . '-07-31']);
            flash("Année $an créée avec ses 2 semestres. Vérifiez les dates.");
        } else {
            flash('Écrivez l’année sous la forme 2027-2028.', 'err');
        }
    }
    redirect('admin/index.php');
}

$courant = semestre_courant();
$par = paroisses();
page_header('Administration', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <div class="page-title" style="margin:0"><span class="kicker">Administration du secteur</span><h1>Tableau de bord</h1></div>

  <?php
  $nCr = (int)val('SELECT COUNT(*) FROM comptes_rendus WHERE lu_le IS NULL');
  $nCa = (int)val('SELECT COUNT(*) FROM cahiers WHERE lu_le IS NULL');
  $bloquees = array_filter(paroisses(), fn($p) => paroisse_bloquee((int)$p['id']));
  if ($nCr || $nCa || $bloquees): ?>
  <section class="notice" style="align-items:center">
    <span style="color:var(--blue-600)"><?= icone('envoyer', 26) ?></span>
    <div style="flex:1">
      <strong>Notifications :</strong>
      <?= $nCa ? $nCa . ' nouveau(x) cahier(s) de suivi' : '' ?><?= $nCa && $nCr ? ' · ' : '' ?><?= $nCr ? $nCr . ' nouveau(x) compte(s) rendu(s)' : '' ?>
      <?php if ($bloquees): ?><br><span style="color:var(--err)"><?= icone('cadenas', 13) ?> Paroisse(s) bloquée(s) faute de cahier : <?= e(implode(', ', array_column($bloquees, 'nom'))) ?></span><?php endif; ?>
    </div>
    <a class="btn btn-sm" href="<?= e(url('admin/suivi.php')) ?>">Voir</a>
  </section>
  <?php endif; ?>

  <section class="admin-tiles">
    <a class="tile" href="<?= e(url('admin/publications.php')) ?>"><span class="tag">Publier</span><strong>Publications</strong><span class="muted small">Classement général, tableau d’honneur, renvoyés</span></a>
    <a class="tile" href="<?= e(url('admin/bilan.php')) ?>"><span class="tag">PDF</span><strong>Bilan du semestre</strong><span class="muted small">Statistiques et graphiques</span></a>
    <a class="tile" href="<?= e(url('admin/exports.php')) ?>"><span class="tag xl">PDF · Excel</span><strong>Impressions et exports</strong><span class="muted small">Bulletins, diplômes, classements, notes</span></a>
    <a class="tile" href="<?= e(url('admin/suivi.php')) ?>"><span class="tag">Paroisses</span><strong>Cahiers et comptes rendus</strong><span class="muted small">Photos du samedi, activités, blocages</span></a>
    <a class="tile" href="<?= e(url('admin/nouvelles.php')) ?>"><span class="tag">Site</span><strong>Nouvelles</strong><span class="muted small">Activités et annonces</span></a>
    <a class="tile" href="<?= e(url('admin/paroisses.php')) ?>"><span class="tag">Site</span><strong>Paroisses</strong><span class="muted small">Photos, codes, mots de passe</span></a>
    <a class="tile" href="<?= e(url('admin/reglages.php')) ?>"><span class="tag">Site</span><strong>Réglages</strong><span class="muted small">Accueil, signatures, clé secrète</span></a>
  </section>

  <section class="card stack">
    <div class="card-head" style="margin:0"><h2>Semestres</h2><span class="muted small">Une année = 2 semestres. Clôture automatique à la date de fin.</span></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Semestre</th><th>Dates</th><th>Statut</th><th style="text-align:right">Action</th></tr></thead><tbody>
    <?php foreach (semestres() as $s): ?>
      <tr>
        <td class="strong"><?= e(semestre_label($s)) ?></td>
        <td>
          <form method="post" class="row" style="gap:6px;flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="action" value="dates"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <input type="date" name="debut" value="<?= e($s['date_debut']) ?>" aria-label="Début" style="padding:7px 8px;width:auto"><input type="date" name="fin" value="<?= e($s['date_fin']) ?>" aria-label="Fin" style="padding:7px 8px;width:auto"><button class="btn btn-ghost btn-sm">OK</button></form>
        </td>
        <td><?= $s['statut'] === 'en_cours' ? '<span class="pill pill-ok">En cours</span>' : ($s['statut'] === 'cloture' ? '<span class="pill pill-grey">Clôturé le ' . e(date_fr($s['cloture_le'])) . '</span>' : '<span class="pill pill-info">À venir</span>') ?></td>
        <td style="text-align:right">
          <form method="post" <?= $s['statut'] === 'en_cours' ? 'data-confirm="Clôturer ce semestre ? Plus aucune note ne pourra être saisie ni modifiée."' : '' ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <?php if ($s['statut'] === 'en_cours'): ?><input type="hidden" name="action" value="cloturer"><button class="btn btn-sm"><?= icone('cadenas', 15) ?> Clôturer</button>
            <?php else: ?><input type="hidden" name="action" value="ouvrir"><button class="btn btn-ghost btn-sm"><?= $s['statut'] === 'cloture' ? 'Rouvrir' : 'Ouvrir maintenant' ?></button><?php endif; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <form method="post" class="row" style="align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="action" value="annee">
      <div class="field"><label for="an">Nouvelle année de formation</label><input id="an" name="annee" placeholder="<?= (int)date('Y') + 1 ?>-<?= (int)date('Y') + 2 ?>" pattern="\d{4}-\d{4}" required></div>
      <button class="btn btn-ghost">Créer l’année et ses 2 semestres</button>
    </form>
  </section>

  <?php if ($courant): $sid = (int)$courant['id']; if (get('s') && ($x = semestre((int)get('s')))) { $courant = $x; $sid = (int)$x['id']; } ?>
  <section class="card stack">
    <div class="card-head" style="margin:0"><div><h2>Suivi des paroisses</h2><p class="muted small"><?= e(semestre_label($courant)) ?> · où en est chaque niveau</p></div><?= select_semestre($courant) ?></div>
    <?php
    $etats = [];
    foreach (all('SELECT * FROM niveaux_etat WHERE semestre_id = ?', [$sid]) as $r) $etats[$r['paroisse_id']][$r['niveau']] = $r['etat'];
    $nb = [];
    foreach (all("SELECT paroisse_id, niveau, COUNT(*) c FROM membres WHERE statut = 'actif' GROUP BY paroisse_id, niveau") as $r) $nb[$r['paroisse_id']][$r['niveau']] = (int)$r['c'];
    ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><?php foreach (NIVEAUX_COURTS as $t): ?><th style="text-align:center"><?= e($t) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($par as $p): ?>
        <tr><td class="strong"><span class="code muted"><?= e($p['code']) ?></span> <?= e($p['nom']) ?></td>
        <?php foreach (array_keys(NIVEAUX) as $n): $c = $nb[$p['id']][$n] ?? 0; ?>
          <td style="text-align:center"><?= $c ? badge_etat($etats[$p['id']][$n] ?? 'saisie') . '<br><span class="muted small">' . $c . ' membres</span>' : '<span class="muted small">—</span>' ?></td>
        <?php endforeach; ?></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

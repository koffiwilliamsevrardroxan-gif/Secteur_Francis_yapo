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
        archiver_semestre($s);
        journal('Administrateur', 'semestre clôturé', semestre_label($s));
        flash(semestre_label($s) . ' clôturé et archivé : plus aucune saisie, les bulletins sont disponibles.');
    } elseif ($a === 'ouvrir' && $s) {
        if (passage_fait($s['annee'])) {
            flash('Les servants de ' . $s['annee'] . ' sont déjà passés au niveau supérieur : ce semestre ne peut plus être rouvert. Il reste consultable dans « Résultats et archives ».', 'err');
        } elseif (val("SELECT 1 FROM semestres WHERE statut = 'en_cours' AND id <> ?", [$s['id']])) {
            flash('Un autre semestre est déjà en cours : clôturez-le d’abord.', 'err');
        } else {
            q("UPDATE semestres SET statut = 'en_cours', cloture_le = NULL WHERE id = ?", [$s['id']]);
            // Les archives de ce semestre et de l’année ne sont plus à jour : elles seront refaites à la clôture.
            q("DELETE FROM archives WHERE annee = ? AND periode IN (?, 'AN')", [$s['annee'], 'S' . $s['numero']]);
            q("DELETE FROM archive_resultats WHERE annee = ? AND periode IN (?, 'AN')", [$s['annee'], 'S' . $s['numero']]);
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
            flash('Dates de ' . semestre_label($s) . ' enregistrées.');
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
    redirect('admin/semestres.php');
}

page_header('Semestres', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Semestres', 'Une année de formation compte deux semestres. Les formateurs saisissent les notes pendant le semestre en cours ; à la date de fin, il se clôture tout seul et les bulletins deviennent imprimables.', 'Formation') ?>
  <section class="card stack">
    <h2>Calendrier des semestres</h2>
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
</main>
<?php page_footer();

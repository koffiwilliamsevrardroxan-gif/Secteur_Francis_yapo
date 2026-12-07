<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$p = exiger_formateur();
$pid = (int)$p['id'];

$samedis = samedis_paroisse($pid);
$aEnvoyer = array_values(array_filter($samedis, fn($s) => in_array($s['etat'], ['aujourdhui', 'retard', 'bloquant', 'rejete'], true)));

if (is_post()) {
    require_post();
    $sam = post('samedi');
    $ok = false;
    foreach ($samedis as $s) if ($s['samedi'] === $sam && $s['etat'] !== 'libre') $ok = true;
    if (!$ok) {
        flash('Choisissez un samedi de la liste.', 'err');
        redirect('formateur/cahier.php');
    }
    if (empty($_FILES['photos']['name'][0])) {
        flash('Ajoutez au moins une photo du cahier.', 'err');
        redirect('formateur/cahier.php');
    }
    try {
        db()->beginTransaction();
        $id = val('SELECT id FROM cahiers WHERE paroisse_id = ? AND samedi = ?', [$pid, $sam]);
        if (!$id) {
            q('INSERT INTO cahiers (paroisse_id, samedi, commentaire, cree_le) VALUES (?, ?, ?, ?)', [$pid, $sam, mb_substr(post('commentaire'), 0, 2000), now()]);
            $id = (int)db()->lastInsertId();
        } else {
            // Nouvel envoi (après un rejet ou pour compléter) : les nouvelles photos remplacent les anciennes
            foreach (photos_de('cahier', (int)$id) as $old) {
                @unlink(ROOT_DIR . '/uploads/cahiers/' . $old['fichier']);
            }
            q("DELETE FROM photos_envoyees WHERE type = 'cahier' AND ref_id = ?", [$id]);
            q("UPDATE cahiers SET commentaire = ?, cree_le = ?, lu_le = NULL, statut = 'en_attente', commentaire_suivi = NULL, decide_le = NULL WHERE id = ?", [mb_substr(post('commentaire'), 0, 2000), now(), $id]);
        }
        $n = enregistrer_photos('photos', 'cahier', (int)$id, 'cahiers');
        db()->commit();
        journal('Formateurs ' . $p['code'], 'cahier de suivi envoyé', date_fr($sam) . " · $n photo(s)");
        flash("Cahier du samedi " . date_fr($sam) . " envoyé ($n photo(s)). Merci !" . (paroisse_bloquee($pid) ? '' : ' Votre espace des notes est accessible.'));
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash($e->getMessage(), 'err');
    }
    redirect('formateur/cahier.php');
}

$ETAT = [
    'envoye' => ['Envoyé', 'pill-ok'], 'libre' => ['Pas de séance', 'pill-grey'], 'aujourdhui' => ['À envoyer aujourd’hui', 'pill-info'],
    'retard' => ['En retard', 'pill-warn'], 'bloquant' => ['Non envoyé : espace bloqué', 'pill-err'], 'rejete' => ['Rejeté : à renvoyer', 'pill-err'],
    'manquant' => ['Non envoyé', 'pill-warn'], 'excuse' => ['Excusé par l’administration', 'pill-grey'],
];
$DEC = ['en_attente' => ['En attente de validation', 'pill-orange'], 'approuve' => ['Approuvé', 'pill-ok'], 'rejete' => ['Rejeté', 'pill-err']];
page_header('Cahier de suivi', ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:22px">
  <div class="page-title" style="margin:0">
    <span class="kicker">Chaque samedi</span>
    <h1>Cahier de suivi</h1>
    <p>Après chaque séance du samedi, prenez en photo le cahier de suivi (ce qui a été fait) et envoyez-le ici. Un samedi oublié peut être rattrapé pendant <?= delai_cahier_manque() ?> jour(s)<?= blocage_actif() ? ' ; après, l’espace des notes est bloqué jusqu’à l’envoi' : '' ?>. Un cahier rejeté doit être renvoyé sous <?= delai_cahier_rejete() ?> jour(s).</p>
  </div>

  <?php if (!$samedis): $premier = premier_samedi_suivi(); ?>
    <?php if ($premier === null): ?>
      <div class="notice"><div>Aucun semestre en cours : rien à envoyer pour l’instant.</div></div>
    <?php else: ?>
      <div class="notice"><?= icone('calendrier', 22) ?><div><strong>Le suivi du cahier commence le samedi <?= e(date_longue($premier)) ?>.</strong> Ce jour-là, après la séance, vous pourrez envoyer la photo du cahier ici. Rien à envoyer d’ici là.</div></div>
    <?php endif; ?>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?>
    <h2>Envoyer la photo du cahier</h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 240px"><label for="sa">Séance du samedi</label>
        <select id="sa" name="samedi">
          <?php foreach ($aEnvoyer ?: $samedis as $s): if ($s['etat'] === 'libre') continue; ?>
            <option value="<?= e($s['samedi']) ?>"><?= e(date_longue($s['samedi'])) ?> — <?= e($ETAT[$s['etat']][0]) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <label class="drop" style="flex:2 1 300px"><?= icone('photo', 28) ?><span>Prendre ou choisir les photos du cahier (une ou plusieurs)</span><input type="file" name="photos[]" accept="image/*" capture="environment" multiple required></label>
    </div>
    <div class="field"><label for="co">Commentaire (facultatif) : leçon du jour, présents, remarques…</label><textarea id="co" name="commentaire" rows="2"></textarea></div>
    <div><button class="btn"><?= icone('envoyer', 18) ?> Envoyer au responsable du suivi</button></div>
  </form>

  <section class="card">
    <div class="card-head"><h2>Suivi des samedis</h2><span class="muted small">Semestre en cours</span></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Samedi</th><th>État</th><th>Dernier délai</th><th>Photos envoyées</th><th>Réponse du suivi</th></tr></thead><tbody>
      <?php foreach ($samedis as $s): [$tl, $tc] = $ETAT[$s['etat']]; ?>
        <tr>
          <td class="strong"><?= e(date_longue($s['samedi'])) ?></td>
          <td><span class="pill <?= $tc ?>"><?= e($tl) ?></span><?= $s['motif'] ? ' <span class="muted small">' . e($s['motif']) . '</span>' : '' ?></td>
          <td class="muted"><?= $s['etat'] === 'rejete' ? 'renvoyer avant le ' . e(date_fr($s['limite'])) : ($s['etat'] === 'envoye' ? 'envoyé le ' . e(date_fr($s['cahier']['cree_le'])) : ($s['etat'] === 'libre' ? '—' : 'samedi ' . e(date_fr($s['limite'])))) ?></td>
          <td><?php if ($s['cahier']): ?><div class="thumbs"><?php foreach (photos_de('cahier', (int)$s['cahier']['id']) as $ph): ?><button type="button" class="thumb" data-full="<?= e(photo_url($ph['fichier'], 'cahiers')) ?>" aria-label="Agrandir"><img src="<?= e(photo_url($ph['fichier'], 'cahiers')) ?>" alt=""></button><?php endforeach; ?></div><?php endif; ?></td>
          <td><?php if ($s['cahier']): [$dl, $dc] = $DEC[$s['cahier']['statut']]; ?><span class="pill <?= $dc ?>"><?= e($dl) ?></span><?php if ($s['cahier']['commentaire_suivi']): ?><p class="small" style="margin-top:4px">« <?= e($s['cahier']['commentaire_suivi']) ?> »</p><?php endif; ?><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

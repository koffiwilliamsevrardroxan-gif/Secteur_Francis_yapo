<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$edit = get('id') ? one('SELECT * FROM nouvelles WHERE id = ?', [(int)get('id')]) : null;

if (is_post()) {
    require_post();
    $a = post('action');
    if ($a === 'enregistrer') {
        $titre = mb_substr(post('titre'), 0, 200);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) ? post('date') : date('Y-m-d');
        $type = in_array(post('type'), ['a_venir', 'realisee', 'annonce'], true) ? post('type') : 'a_venir';
        $statut = post('statut') === 'brouillon' ? 'brouillon' : 'en_ligne';
        if ($titre === '') {
            flash('Le titre est obligatoire.', 'err');
            redirect('admin/nouvelles.php');
        }
        try {
            $img = enregistrer_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'nouvelles');
        } catch (Throwable $e) {
            flash($e->getMessage(), 'err');
            redirect('admin/nouvelles.php');
        }
        $id = (int)post('id');
        if ($id) {
            q('UPDATE nouvelles SET titre = ?, date_evt = ?, lieu = ?, type = ?, description = ?, statut = ?' . ($img ? ', image = ?' : '') . ' WHERE id = ?',
                array_merge([$titre, $date, mb_substr(post('lieu'), 0, 200), $type, post('description'), $statut], $img ? [$img] : [], [$id]));
            flash('Nouvelle modifiée.');
        } else {
            q('INSERT INTO nouvelles (titre, date_evt, lieu, type, description, image, statut, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$titre, $date, mb_substr(post('lieu'), 0, 200), $type, post('description'), $img, $statut, now()]);
            flash($statut === 'en_ligne' ? 'Nouvelle mise en ligne.' : 'Nouvelle enregistrée en brouillon.');
        }
    } elseif ($a === 'supprimer') {
        $n = one('SELECT * FROM nouvelles WHERE id = ?', [(int)post('id')]);
        if ($n) {
            if ($n['image'] && is_file(ROOT_DIR . '/uploads/nouvelles/' . $n['image'])) @unlink(ROOT_DIR . '/uploads/nouvelles/' . $n['image']);
            q('DELETE FROM nouvelles WHERE id = ?', [$n['id']]);
            flash('Nouvelle supprimée.');
        }
    } elseif ($a === 'basculer') {
        q("UPDATE nouvelles SET statut = IF(statut = 'en_ligne', 'brouillon', 'en_ligne') WHERE id = ?", [(int)post('id')]);
        flash('Statut modifié.');
    }
    redirect('admin/nouvelles.php');
}

$liste = all('SELECT * FROM nouvelles ORDER BY date_evt DESC');
page_header('Nouvelles', ['zone' => 'admin']);
$v = $edit ?? ['id' => 0, 'titre' => '', 'date_evt' => date('Y-m-d'), 'lieu' => '', 'type' => 'a_venir', 'description' => '', 'statut' => 'en_ligne'];
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Nouvelles du secteur', 'Annoncez une activité ou racontez un événement. Les trois dernières nouvelles en ligne apparaissent aussi sur la page d’accueil.', 'Site public', '<a class="btn btn-ghost btn-sm" href="' . e(url('nouvelles.php')) . '" target="_blank" rel="noopener">' . icone('oeil', 16) . ' Voir la page Nouvelles</a>') ?>
  <form method="post" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
    <h2><?= $edit ? 'Modifier la nouvelle' : 'Ajouter une nouvelle' ?></h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:2 1 280px"><label for="ti">Titre</label><input id="ti" name="titre" value="<?= e($v['titre']) ?>" required maxlength="200" placeholder="Ex. : Récollection sectorielle des servants de messe"></div>
      <div class="field"><label for="da">Date</label><input id="da" type="date" name="date" value="<?= e($v['date_evt']) ?>"></div>
      <div class="field" style="flex:1 1 200px"><label for="li">Lieu</label><input id="li" name="lieu" value="<?= e($v['lieu']) ?>" placeholder="Paroisse ou lieu"></div>
      <div class="field"><label for="ty">Type</label><select id="ty" name="type"><?php foreach (['a_venir' => 'À venir', 'realisee' => 'Réalisée', 'annonce' => 'Annonce'] as $k => $t): ?><option value="<?= $k ?>"<?= $v['type'] === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="de">Description</label><textarea id="de" name="description" rows="4"><?= e($v['description']) ?></textarea></div>
    <div class="row" style="align-items:flex-end">
      <label class="drop" style="flex:1 1 280px"><?= icone('photo', 26) ?><span>Photo ou affiche (JPG, PNG, WEBP · 5 Mo max)</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
      <div class="field"><label for="st">Publication</label><select id="st" name="statut"><option value="en_ligne"<?= $v['statut'] === 'en_ligne' ? ' selected' : '' ?>>Mettre en ligne</option><option value="brouillon"<?= $v['statut'] === 'brouillon' ? ' selected' : '' ?>>Brouillon (invisible)</option></select></div>
      <button class="btn"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('admin/nouvelles.php')) ?>">Annuler</a><?php endif; ?>
    </div>
  </form>
  <section class="card">
    <div class="card-head"><h2>Nouvelles enregistrées</h2></div>
    <?php if (!$liste): ?><p class="muted">Aucune nouvelle.</p><?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Titre</th><th>Type</th><th>Statut</th><th style="text-align:right">Actions</th></tr></thead><tbody>
      <?php foreach ($liste as $n): ?>
        <tr><td><?= e(date_fr($n['date_evt'])) ?></td><td class="strong"><?= e($n['titre']) ?></td><td><?= ['a_venir' => 'À venir', 'realisee' => 'Réalisée', 'annonce' => 'Annonce'][$n['type']] ?></td>
          <td><?= $n['statut'] === 'en_ligne' ? '<span class="pill pill-ok">En ligne</span>' : '<span class="pill pill-grey">Brouillon</span>' ?></td>
          <td style="text-align:right;white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="?id=<?= (int)$n['id'] ?>">Modifier</a>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="basculer"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $n['statut'] === 'en_ligne' ? 'Retirer' : 'Mettre en ligne' ?></button></form>
            <form method="post" style="display:inline" data-confirm="Supprimer définitivement cette nouvelle ?"><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-danger btn-sm">Supprimer</button></form>
          </td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
</main>
<?php page_footer();

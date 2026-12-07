<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

if (is_post()) {
    require_post();
    $a = post('action');
    try {
        if ($a === 'modifier') {
            $p = one('SELECT * FROM paroisses WHERE id = ?', [(int)post('id')]);
            if ($p) {
                $code = strtoupper(preg_replace('/[^A-Za-z]/', '', post('code')));
                if (strlen($code) !== 3) throw new RuntimeException('Le code doit faire exactement 3 lettres.');
                q('UPDATE paroisses SET nom = ?, code = ?, aumonier = ? WHERE id = ?', [mb_substr(post('nom'), 0, 150), $code, mb_substr(post('aumonier'), 0, 120), $p['id']]);
                flash('Paroisse « ' . post('nom') . ' » enregistrée.');
            }
        } elseif ($a === 'photo') {
            $p = one('SELECT * FROM paroisses WHERE id = ?', [(int)post('id')]);
            $photo = $p ? enregistrer_image($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'paroisses') : null;
            if (!$photo) throw new RuntimeException('Choisissez la nouvelle photo avant d’enregistrer.');
            q('UPDATE paroisses SET photo = ? WHERE id = ?', [$photo, $p['id']]);
            retirer_fichier($p['photo'], 'paroisses');
            flash('Photo de la paroisse « ' . $p['nom'] . ' » changée.');
        } elseif ($a === 'photo_sup') {
            $p = one('SELECT * FROM paroisses WHERE id = ?', [(int)post('id')]);
            if ($p && $p['photo']) {
                q('UPDATE paroisses SET photo = NULL WHERE id = ?', [$p['id']]);
                retirer_fichier($p['photo'], 'paroisses');
                flash('Photo retirée : « ' . $p['nom'] . ' » s’affiche maintenant avec un dégradé bleu.', 'warn');
            }
        } elseif ($a === 'mdp') {
            $pw = post('mdp');
            if (strlen($pw) < 8) throw new RuntimeException('Le mot de passe doit contenir au moins 8 caractères.');
            q('UPDATE paroisses SET mdp_hash = ?, mdp_change_le = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), now(), (int)post('id')]);
            journal('Administrateur', 'mot de passe formateurs réinitialisé', (string)post('id'));
            flash('Nouveau mot de passe des formateurs enregistré. Communiquez-le aux formateurs de la paroisse.');
        } elseif ($a === 'ajouter') {
            $code = strtoupper(preg_replace('/[^A-Za-z]/', '', post('code')));
            if (strlen($code) !== 3) throw new RuntimeException('Le code doit faire exactement 3 lettres.');
            if (strlen(post('mdp')) < 8) throw new RuntimeException('Le mot de passe doit contenir au moins 8 caractères.');
            $photo = enregistrer_image($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'paroisses');
            q('INSERT INTO paroisses (nom, code, photo, aumonier, mdp_hash, ordre) VALUES (?, ?, ?, ?, ?, ?)', [mb_substr(post('nom'), 0, 150), $code, $photo, mb_substr(post('aumonier'), 0, 120), password_hash(post('mdp'), PASSWORD_DEFAULT), (int)val('SELECT COALESCE(MAX(ordre), 0) + 1 FROM paroisses')]);
            flash('Paroisse ajoutée.');
        } elseif ($a === 'supprimer') {
            $p = one('SELECT * FROM paroisses WHERE id = ?', [(int)post('id')]);
            if ($p && post('confirmation') === $p['code']) {
                q('DELETE FROM paroisses WHERE id = ?', [$p['id']]);
                journal('Administrateur', 'paroisse supprimée', $p['nom']);
                flash('Paroisse supprimée avec ses membres et leurs notes.', 'warn');
            } else {
                flash('Suppression annulée : tapez le code de la paroisse pour confirmer.', 'err');
            }
        }
    } catch (PDOException $e) {
        flash('Ce nom ou ce code existe déjà.', 'err');
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/paroisses.php' . (post('id') !== '' && post('action') !== 'supprimer' ? '#paroisse-' . (int)post('id') : ''));
}

$recherche = get('q');
$trouves = $recherche !== '' ? all("SELECT m.*, p.nom AS paroisse FROM membres m JOIN paroisses p ON p.id = m.paroisse_id WHERE m.nom LIKE ? OR m.prenoms LIKE ? OR m.identifiant LIKE ? ORDER BY m.nom LIMIT 30", ['%' . $recherche . '%', '%' . $recherche . '%', '%' . $recherche . '%']) : [];
$counts = [];
foreach (all("SELECT paroisse_id, COUNT(*) c FROM membres WHERE statut = 'actif' GROUP BY paroisse_id") as $r) $counts[$r['paroisse_id']] = (int)$r['c'];
page_header('Paroisses', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Paroisses', 'Pour chaque paroisse : sa photo (affichée sur l’accueil, sa fiche et l’espace des formateurs), son nom, son code de 3 lettres (utilisé dans les identifiants), son aumônier et le mot de passe commun des formateurs.', 'Formation') ?>

  <form method="get" class="card row" style="align-items:flex-end">
    <div class="field" style="flex:1 1 320px"><label for="q">Retrouver un membre ou son identifiant</label><input id="q" name="q" value="<?= e($recherche) ?>" placeholder="Nom, prénom ou identifiant"></div>
    <button class="btn">Rechercher</button>
  </form>
  <?php if ($recherche !== ''): ?>
    <section class="card"><?php if (!$trouves): ?><p class="muted">Aucun membre trouvé.</p><?php else: ?>
      <div class="table-wrap"><table class="t"><thead><tr><th>Membre</th><th>Paroisse</th><th>Niveau</th><th>Identifiant</th><th>Statut</th></tr></thead><tbody>
      <?php foreach ($trouves as $m): ?><tr><td class="strong"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></td><td><?= e($m['paroisse']) ?></td><td><?= e(NIVEAUX_COURTS[$m['niveau']]) ?></td><td class="code"><?= e($m['identifiant']) ?></td><td><?= e(['actif' => 'Actif', 'renvoye' => 'Renvoyé', 'retire' => 'Retiré'][$m['statut']]) ?></td></tr><?php endforeach; ?>
      </tbody></table></div><?php endif; ?></section>
  <?php endif; ?>

  <?php foreach (paroisses() as $p): ?>
    <?php $i = (int)$p['id']; ?>
    <section class="card stack" style="gap:18px" id="paroisse-<?= $i ?>">
      <div class="apercu-photo">
        <div class="vignette"><?= visuel_paroisse($p, 'parish-visual', true, true) ?></div>
        <div class="vignette apercu-nouvelle" id="ap-<?= $i ?>"><img alt="Aperçu de la nouvelle photo"></div>
        <div class="stack" style="gap:8px;flex:1 1 260px">
          <h2 style="margin:0"><span class="code muted"><?= e($p['code']) ?></span> <?= e($p['nom']) ?></h2>
          <form method="post" enctype="multipart/form-data" class="row" style="gap:8px;align-items:center"><?= csrf_field() ?><input type="hidden" name="action" value="photo"><input type="hidden" name="id" value="<?= $i ?>">
            <label class="btn btn-ghost btn-sm" style="cursor:pointer"><?= icone('photo', 16) ?> <?= $p['photo'] ? 'Changer la photo' : 'Ajouter une photo' ?><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required data-apercu="ap-<?= $i ?>" class="sr-only"></label>
            <button class="btn btn-sm">Enregistrer la photo</button>
          </form>
          <?php if ($p['photo']): ?>
          <form method="post" data-confirm="Retirer la photo de cette paroisse ? Elle s’affichera avec un dégradé bleu."><?= csrf_field() ?><input type="hidden" name="action" value="photo_sup"><input type="hidden" name="id" value="<?= $i ?>"><button class="btn btn-danger btn-sm"><?= icone('corbeille', 16) ?> Retirer la photo</button></form>
          <?php endif; ?>
        </div>
      </div>
      <div class="row" style="align-items:flex-start;gap:20px">
      <form method="post" class="stack" style="flex:2 1 420px;gap:10px">
        <?= csrf_field() ?><input type="hidden" name="action" value="modifier"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <div class="row" style="align-items:flex-end">
          <div class="field" style="flex:2 1 260px"><label for="n-<?= $i ?>">Nom</label><input id="n-<?= $i ?>" name="nom" value="<?= e($p['nom']) ?>" required></div>
          <div class="field" style="width:90px"><label for="c-<?= $i ?>">Code</label><input id="c-<?= $i ?>" name="code" value="<?= e($p['code']) ?>" maxlength="3" required class="code" style="text-transform:uppercase"></div>
        </div>
        <div class="row" style="align-items:flex-end">
          <div class="field" style="flex:1 1 220px"><label for="a-<?= $i ?>">Aumônier de paroisse (pour les signatures)</label><input id="a-<?= $i ?>" name="aumonier" value="<?= e((string)$p['aumonier']) ?>" placeholder="Nom de l’aumônier"></div>
          <button class="btn btn-sm">Enregistrer</button>
        </div>
        <span class="muted small"><?= $counts[$p['id']] ?? 0 ?> membres actifs · mot de passe changé <?= $p['mdp_change_le'] ? 'le ' . e(date_fr($p['mdp_change_le'])) : 'jamais' ?></span>
      </form>
      <div class="stack" style="flex:1 1 240px;gap:10px">
        <form method="post" class="row" style="align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="action" value="mdp"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <div class="field" style="flex:1 1 160px"><label for="m-<?= $i ?>">Nouveau mot de passe des formateurs</label><input id="m-<?= $i ?>" name="mdp" minlength="8" required autocomplete="off"></div><button class="btn btn-sm">Changer</button></form>
        <form method="post" class="row" style="align-items:flex-end" data-confirm="Supprimer la paroisse, ses membres et toutes leurs notes ? Action définitive."><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <div class="field" style="flex:1 1 140px"><label for="s-<?= $i ?>">Supprimer : tapez <span class="code"><?= e($p['code']) ?></span></label><input id="s-<?= $i ?>" name="confirmation" autocomplete="off"></div><button class="btn btn-danger btn-sm">Supprimer</button></form>
      </div>
      </div>
    </section>
  <?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="ajouter">
    <h2>Ajouter une paroisse</h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:2 1 260px"><label>Nom</label><input name="nom" required></div>
      <div class="field" style="width:90px"><label>Code</label><input name="code" maxlength="3" required class="code" style="text-transform:uppercase"></div>
      <div class="field" style="flex:1 1 200px"><label>Aumônier</label><input name="aumonier"></div>
      <div class="field" style="flex:1 1 200px"><label>Mot de passe des formateurs</label><input name="mdp" minlength="8" required autocomplete="off"></div>
      <div class="field" style="flex:1 1 200px"><label>Photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="padding:8px"></div>
      <button class="btn">Ajouter</button>
    </div>
  </form>
</main>
<?php page_footer();

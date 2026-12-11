<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$annees = annees();
$annee = get('a', post('a'));
if ($annee !== 'toutes' && !in_array($annee, $annees, true)) $annee = $annees[0] ?? 'toutes';
$retour = function (string $ancre = '') use (&$annee): never { redirect('admin/activites.php?a=' . urlencode($annee) . $ancre); };
$date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', post($k)) ? post($k) : null;

if (is_post()) {
    require_post();
    $act = post('action');
    if ($act === 'enregistrer') {
        $nom = mb_substr(post('nom'), 0, 200);
        $debut = $date('date_debut');
        $fin = $date('date_fin');
        $lieu = mb_substr(post('lieu'), 0, 200);
        if ($nom === '' || !$debut || $lieu === '') {
            flash('Le nom, la date et le lieu de l’activité sont obligatoires.', 'err');
            $retour('#formulaire');
        }
        if ($fin && $fin < $debut) $fin = null;
        $org = post('organisateur');
        $pid = ctype_digit($org) && one('SELECT id FROM paroisses WHERE id = ?', [(int)$org]) ? (int)$org : null;
        $type = in_array(post('type'), TYPES_ACTIVITE, true) ? post('type') : 'Autre';
        $part = post('participants') !== '' && ctype_digit(post('participants')) ? (int)post('participants') : null;
        $vals = [$nom, $type, $debut, $fin, $lieu, $pid, mb_substr(post('responsable'), 0, 150), $part, mb_substr(post('public_vise'), 0, 150), post('description'), post('bilan')];
        $id = (int)post('id');
        if ($id) {
            q('UPDATE activites SET nom = ?, type = ?, date_debut = ?, date_fin = ?, lieu = ?, paroisse_id = ?, responsable = ?, participants = ?, public_vise = ?, description = ?, bilan = ? WHERE id = ?', array_merge($vals, [$id]));
        } else {
            q('INSERT INTO activites (nom, type, date_debut, date_fin, lieu, paroisse_id, responsable, participants, public_vise, description, bilan, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($vals, [now()]));
            $id = (int)db()->lastInsertId();
        }
        $ajout = 0;
        foreach (fichiers_multiples('photos') as $fi) {
            if ($fi['error'] === UPLOAD_ERR_NO_FILE) continue;
            try {
                if ($nomF = enregistrer_image($fi, 'activites', 20)) {
                    q('INSERT INTO activite_photos (activite_id, fichier) VALUES (?, ?)', [$id, $nomF]);
                    $ajout++;
                }
            } catch (Throwable $e) {
                flash($fi['name'] . ' : ' . $e->getMessage(), 'err');
            }
        }
        journal('Administrateur', 'activité enregistrée', $nom);
        flash((post('id') ? 'Activité modifiée' : 'Activité ajoutée') . ($ajout ? " avec $ajout photo(s)" : '') . '.');
        $annee = 'toutes';
        foreach ($annees as $an) { [$du, $au] = bornes_annee($an); if ($debut >= $du && $debut <= $au) { $annee = $an; break; } }
        $retour('#a' . $id);
    } elseif ($act === 'supprimer') {
        $a = one('SELECT * FROM activites WHERE id = ?', [(int)post('id')]);
        if ($a) {
            foreach (all('SELECT fichier FROM activite_photos WHERE activite_id = ?', [$a['id']]) as $ph) @unlink(ROOT_DIR . '/uploads/activites/' . $ph['fichier']);
            q('DELETE FROM activites WHERE id = ?', [$a['id']]);
            journal('Administrateur', 'activité supprimée', $a['nom']);
            flash('Activité supprimée.');
        }
    } elseif ($act === 'photo_sup') {
        $ph = one('SELECT * FROM activite_photos WHERE id = ?', [(int)post('photo')]);
        if ($ph) {
            @unlink(ROOT_DIR . '/uploads/activites/' . $ph['fichier']);
            q('DELETE FROM activite_photos WHERE id = ?', [$ph['id']]);
            flash('Photo retirée.');
            $retour('&id=' . (int)$ph['activite_id'] . '#formulaire');
        }
    }
    $retour();
}

[$du, $au] = $annee === 'toutes' ? ['1900-01-01', '2999-12-31'] : bornes_annee($annee);
$filtres = ['org' => get('o'), 'type' => get('t'), 'comptes_rendus' => get('cr', '1') === '1'];
$liste = activites_periode($du, $au, $filtres);
$edit = get('id') ? one('SELECT * FROM activites WHERE id = ?', [(int)get('id')]) : null;
$v = $edit ?? ['id' => 0, 'nom' => '', 'type' => 'Formation', 'date_debut' => date('Y-m-d'), 'date_fin' => '', 'lieu' => '', 'paroisse_id' => null, 'responsable' => '', 'participants' => '', 'public_vise' => '', 'description' => '', 'bilan' => ''];
$nbSecteur = count(array_filter($liste, fn($a) => $a['source'] === 'registre' && !$a['paroisse_id']));
$nbPart = array_sum(array_map(fn($a) => (int)$a['participants'], $liste));
$photosDe = function (array $a): array {
    if ($a['source'] === 'registre') {
        return array_map(fn($p) => ['id' => (int)$p['id'], 'url' => photo_url($p['fichier'], 'activites')], all('SELECT * FROM activite_photos WHERE activite_id = ? ORDER BY id', [$a['id']]));
    }
    return array_map(fn($p) => ['id' => 0, 'url' => photo_url($p['fichier'], 'comptes-rendus')], all("SELECT * FROM photos_envoyees WHERE type = 'cr' AND ref_id = ? ORDER BY id", [$a['id']]));
};
$q = fn(array $x) => e('?' . http_build_query(array_filter(array_merge(['a' => $annee, 'o' => get('o'), 't' => get('t'), 'cr' => get('cr')], $x), fn($y) => $y !== '' && $y !== null)));

page_header('Activités réalisées', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Activités réalisées', 'Le registre de toutes les activités : nom, date, lieu, organisateur, responsable, participants, description, bilan et photos. Les comptes rendus envoyés par les paroisses s’y ajoutent automatiquement.', 'Suivi',
      '<a class="btn btn-sm" href="#formulaire">' . icone('plus', 16) . ' Ajouter une activité</a>') ?>

  <form method="get" class="filters">
    <label>Année de formation<select name="a" onchange="this.form.submit()">
      <?php foreach ($annees as $an): ?><option value="<?= e($an) ?>"<?= $an === $annee ? ' selected' : '' ?>><?= e($an) ?></option><?php endforeach; ?>
      <option value="toutes"<?= $annee === 'toutes' ? ' selected' : '' ?>>Toutes les années</option>
    </select></label>
    <label>Organisée par<select name="o" onchange="this.form.submit()"><option value="">Tous</option><option value="secteur"<?= get('o') === 'secteur' ? ' selected' : '' ?>>Le secteur</option>
      <?php foreach (paroisses() as $p): ?><option value="<?= (int)$p['id'] ?>"<?= get('o') === (string)$p['id'] ? ' selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></label>
    <label>Type<select name="t" onchange="this.form.submit()"><option value="">Tous</option><?php foreach (array_merge(TYPES_ACTIVITE, ['Compte rendu']) as $t): ?><option<?= get('t') === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label>Comptes rendus des paroisses<select name="cr" onchange="this.form.submit()"><option value="1">Inclus</option><option value="0"<?= get('cr') === '0' ? ' selected' : '' ?>>Masqués</option></select></label>
    <noscript><button class="btn btn-sm">Filtrer</button></noscript>
  </form>

  <section class="grid g4">
    <div class="stat" style="margin:0"><strong><?= count($liste) ?></strong><span>activités sur la période</span></div>
    <div class="stat"><strong><?= $nbSecteur ?></strong><span>organisées par le secteur</span></div>
    <div class="stat"><strong><?= count($liste) - $nbSecteur ?></strong><span>dans les paroisses</span></div>
    <div class="stat"><strong><?= $nbPart ?></strong><span>participants au total</span></div>
  </section>

  <div class="row" style="gap:10px">
    <a class="btn btn-ghost" href="<?= e(url('imprimer/activites.php?' . http_build_query(array_filter(['a' => $annee, 'o' => get('o'), 't' => get('t'), 'cr' => get('cr')])))) ?>"><?= icone('imprimer', 18) ?> Rapport des activités (PDF)</a>
    <a class="btn btn-ghost" href="<?= e(url('admin/export.php?' . http_build_query(array_filter(['type' => 'activites', 'a' => $annee, 'o' => get('o'), 't' => get('t')])))) ?>"><?= icone('excel', 18) ?> Registre des activités (Excel)</a>
  </div>

  <section class="stack">
    <?php if (!$liste): ?><div class="empty"><h2>Aucune activité sur cette période</h2><p>Ajoutez la première activité avec le formulaire ci-dessous.</p></div><?php endif; ?>
    <?php foreach ($liste as $a): $photos = $photosDe($a); ?>
      <article class="card stack activite" id="<?= $a['source'] === 'registre' ? 'a' . (int)$a['id'] : 'cr' . (int)$a['id'] ?>" style="gap:10px">
        <div class="row between" style="align-items:flex-start">
          <div class="stack" style="gap:4px">
            <div class="row" style="gap:6px"><span class="pill pill-info"><?= e($a['type']) ?></span><span class="pill pill-grey"><?= e($a['organisateur']) ?></span><?= $a['source'] === 'compte_rendu' ? '<span class="pill ' . ($a['statut'] === 'approuve' ? 'pill-ok">Compte rendu approuvé' : 'pill-warn">Compte rendu en attente') . '</span>' : '' ?></div>
            <h3 style="margin:0;font-size:1.15rem"><?= e($a['nom']) ?></h3>
            <div class="row small muted" style="gap:14px"><span><?= icone('calendrier', 14) ?> <?= e(dates_activite($a)) ?></span><span><?= icone('lieu', 14) ?> <?= e($a['lieu'] ?: '—') ?></span>
              <?php if ($a['responsable']): ?><span><?= icone('utilisateur', 14) ?> <?= e($a['responsable']) ?></span><?php endif; ?>
              <?php if ($a['participants'] !== null && $a['participants'] !== ''): ?><span><?= (int)$a['participants'] ?> participant(s)<?= $a['public_vise'] ? ' · ' . e($a['public_vise']) : '' ?></span><?php endif; ?></div>
          </div>
          <?php if ($a['source'] === 'registre'): ?>
          <div class="row" style="gap:6px">
            <a class="btn btn-ghost btn-sm" href="<?= $q(['id' => $a['id']]) ?>#formulaire">Modifier</a>
            <form method="post" data-confirm="Supprimer l’activité « <?= e($a['nom']) ?> » et ses photos ?"><?= csrf_field() ?><input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-ghost btn-sm" aria-label="Supprimer <?= e($a['nom']) ?>"><?= icone('corbeille', 14) ?></button></form>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($a['description']): ?><p style="margin:0"><?= nl2br(e($a['description'])) ?></p><?php endif; ?>
        <?php if ($a['bilan']): ?><p style="margin:0"><strong>Bilan :</strong> <?= nl2br(e($a['bilan'])) ?></p><?php endif; ?>
        <?php if ($photos): ?><div class="thumbs"><?php foreach ($photos as $ph): ?><button type="button" class="thumb" data-full="<?= e($ph['url']) ?>" aria-label="Agrandir la photo"><img src="<?= e($ph['url']) ?>" alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>

  <form method="post" enctype="multipart/form-data" class="card stack" id="formulaire">
    <?= csrf_field() ?><input type="hidden" name="action" value="enregistrer"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><input type="hidden" name="a" value="<?= e($annee) ?>">
    <div><h2><?= $edit ? 'Modifier l’activité' : 'Ajouter une activité réalisée' ?></h2><p class="muted">Les champs marqués d’un astérisque sont obligatoires.</p></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:2 1 300px"><label for="an">Nom de l’activité *</label><input id="an" name="nom" value="<?= e($v['nom']) ?>" required maxlength="200" placeholder="Ex. : Camp sectoriel des servants de messe"></div>
      <div class="field" style="flex:1 1 180px"><label for="at">Type</label><select id="at" name="type"><?php foreach (TYPES_ACTIVITE as $t): ?><option<?= $v['type'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="row" style="align-items:flex-end">
      <div class="field"><label for="ad">Date *</label><input id="ad" type="date" name="date_debut" value="<?= e($v['date_debut']) ?>" required></div>
      <div class="field"><label for="af">Date de fin (si plusieurs jours)</label><input id="af" type="date" name="date_fin" value="<?= e((string)$v['date_fin']) ?>"></div>
      <div class="field" style="flex:1 1 240px"><label for="al">Lieu *</label><input id="al" name="lieu" value="<?= e($v['lieu']) ?>" required maxlength="200" placeholder="Ex. : Paroisse Saint-Jacques de Moapé"></div>
    </div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 240px"><label for="ao">Organisée par</label><select id="ao" name="organisateur"><option value="">Le secteur</option><?php foreach (paroisses() as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$v['paroisse_id'] === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field" style="flex:1 1 220px"><label for="ar">Responsable</label><input id="ar" name="responsable" value="<?= e((string)$v['responsable']) ?>" maxlength="150" placeholder="Ex. : Formateur sectoriel"></div>
      <div class="field" style="max-width:150px"><label for="ap">Participants</label><input id="ap" name="participants" value="<?= e((string)$v['participants']) ?>" inputmode="numeric" pattern="\d*"></div>
      <div class="field" style="flex:1 1 200px"><label for="apv">Public</label><input id="apv" name="public_vise" value="<?= e((string)$v['public_vise']) ?>" maxlength="150" placeholder="Ex. : Tous les niveaux"></div>
    </div>
    <div class="field"><label for="ade">Description : déroulement, intervenants, thèmes</label><textarea id="ade" name="description" rows="4"><?= e((string)$v['description']) ?></textarea></div>
    <div class="field"><label for="abi">Bilan : résultats, points forts, points à améliorer</label><textarea id="abi" name="bilan" rows="3"><?= e((string)$v['bilan']) ?></textarea></div>
    <?php $phEdit = $edit ? all('SELECT * FROM activite_photos WHERE activite_id = ?', [$edit['id']]) : []; if ($phEdit): ?>
      <div class="stack" style="gap:8px"><strong>Photos actuelles</strong><div class="row" style="gap:10px">
        <?php foreach ($phEdit as $p): ?><div class="stack" style="gap:4px;align-items:center"><img src="<?= e(photo_url($p['fichier'], 'activites')) ?>" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:10px"><button class="btn btn-ghost btn-sm" form="sup<?= (int)$p['id'] ?>">Retirer</button></div><?php endforeach; ?>
      </div></div>
    <?php endif; ?>
    <div class="field"><label for="aph">Ajouter des photos (plusieurs possibles)</label><input id="aph" type="file" name="photos[]" accept="image/*" multiple></div>
    <div class="row"><button class="btn"><?= icone('check', 18) ?> <?= $edit ? 'Enregistrer les modifications' : 'Ajouter l’activité' ?></button><?php if ($edit): ?><a class="btn btn-ghost" href="<?= $q([]) ?>">Annuler</a><?php endif; ?></div>
  </form>
  <?php foreach ($phEdit as $p): ?><form method="post" id="sup<?= (int)$p['id'] ?>" hidden><?= csrf_field() ?><input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="action" value="photo_sup"><input type="hidden" name="photo" value="<?= (int)$p['id'] ?>"></form><?php endforeach; ?>
</main>
<?php page_footer();

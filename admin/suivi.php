<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

if (is_post()) {
    require_post();
    $a = post('action');
    if ($a === 'cr_vu') {
        q('UPDATE comptes_rendus SET lu_le = COALESCE(lu_le, ?) WHERE id = ?', [now(), (int)post('id')]);
    } elseif ($a === 'cr_publier') {
        $c = one('SELECT c.*, p.nom AS paroisse FROM comptes_rendus c JOIN paroisses p ON p.id = c.paroisse_id WHERE c.id = ?', [(int)post('id')]);
        if ($c) {
            $img = null;
            $ph = photos_de('cr', (int)$c['id']);
            if ($ph) {
                $src = ROOT_DIR . '/uploads/comptes-rendus/' . $ph[0]['fichier'];
                $img = bin2hex(random_bytes(12)) . '.' . pathinfo($src, PATHINFO_EXTENSION);
                if (!@copy($src, ROOT_DIR . '/uploads/nouvelles/' . $img)) $img = null;
            }
            q("INSERT INTO nouvelles (titre, date_evt, lieu, type, description, image, statut, cree_le) VALUES (?, ?, ?, 'realisee', ?, ?, 'en_ligne', ?)",
                [$c['titre'], $c['date_activite'], trim(($c['lieu'] ? $c['lieu'] . ' · ' : '') . 'Paroisse ' . $c['paroisse']), $c['description'], $img, now()]);
            q('UPDATE comptes_rendus SET lu_le = COALESCE(lu_le, ?) WHERE id = ?', [now(), $c['id']]);
            flash('Compte rendu publié dans les Nouvelles du site.');
        }
    } elseif ($a === 'cahier_vu') {
        q('UPDATE cahiers SET lu_le = COALESCE(lu_le, ?) WHERE id = ?', [now(), (int)post('id')]);
    } elseif ($a === 'tout_vu') {
        q('UPDATE cahiers SET lu_le = ? WHERE lu_le IS NULL', [now()]);
        q('UPDATE comptes_rendus SET lu_le = ? WHERE lu_le IS NULL', [now()]);
        flash('Tout est marqué comme vu.');
    } elseif ($a === 'libre') {
        $d = post('samedi');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || (int)date('N', strtotime($d)) !== 6) {
            flash('Choisissez un samedi.', 'err');
        } else {
            q('INSERT INTO samedis_libres (samedi, paroisse_id, motif) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE motif = VALUES(motif)', [$d, (int)post('paroisse'), mb_substr(post('motif'), 0, 150) ?: null]);
            flash('Samedi ' . date_fr($d) . ' marqué sans séance : aucun cahier n’est exigé.');
        }
    } elseif ($a === 'libre_sup') {
        q('DELETE FROM samedis_libres WHERE samedi = ? AND paroisse_id = ?', [post('samedi'), (int)post('paroisse')]);
        flash('Samedi retiré : le cahier est de nouveau exigé.', 'warn');
    } elseif ($a === 'debut') {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', post('debut'))) {
            set_reglage('cahier_debut', post('debut'));
            flash('Date de début du suivi enregistrée.');
        }
    }
    redirect('admin/suivi.php' . (post('ancre') ? '#' . post('ancre') : ''));
}

$par = paroisses();
$crs = all('SELECT c.*, p.nom AS paroisse, p.code FROM comptes_rendus c JOIN paroisses p ON p.id = c.paroisse_id ORDER BY (c.lu_le IS NULL) DESC, c.cree_le DESC LIMIT 60');
$voir = get('cahier') ? one('SELECT c.*, p.nom AS paroisse FROM cahiers c JOIN paroisses p ON p.id = c.paroisse_id WHERE c.id = ?', [(int)get('cahier')]) : null;
if ($voir && !$voir['lu_le']) q('UPDATE cahiers SET lu_le = ? WHERE id = ?', [now(), $voir['id']]);
$libres = all('SELECT l.*, p.nom FROM samedis_libres l LEFT JOIN paroisses p ON p.id = l.paroisse_id ORDER BY l.samedi DESC');
$ETAT = ['envoye' => ['✓ Envoyé', 'pill-ok'], 'libre' => ['Sans séance', 'pill-grey'], 'aujourdhui' => ['Aujourd’hui', 'pill-info'], 'retard' => ['En retard', 'pill-warn'], 'bloquant' => ['Bloqué', 'pill-err']];

// Grille : 6 derniers samedis
$grille = [];
$colonnes = [];
foreach ($par as $p) {
    $s = samedis_paroisse((int)$p['id'], 6);
    $grille[$p['id']] = array_column($s, null, 'samedi');
    foreach ($s as $x) $colonnes[$x['samedi']] = true;
}
krsort($colonnes);
$colonnes = array_slice(array_keys($colonnes), 0, 6);

page_header('Cahiers et comptes rendus', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <div class="row between" style="align-items:flex-end">
    <div class="page-title" style="margin:0"><span class="kicker">Suivi des paroisses</span><h1>Cahiers de suivi et comptes rendus</h1><p>Chaque samedi, chaque paroisse envoie la photo de son cahier de suivi. Sans envoi avant le samedi suivant, son espace des notes est bloqué automatiquement.</p></div>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="tout_vu"><button class="btn btn-ghost btn-sm"><?= icone('check', 16) ?> Tout marquer comme vu</button></form>
  </div>

  <?php if ($voir): ?>
  <section class="card stack" id="voir">
    <div class="row between"><h2>Cahier du <?= e(date_longue($voir['samedi'])) ?> · <?= e($voir['paroisse']) ?></h2><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/suivi.php')) ?>">Fermer</a></div>
    <p class="muted small">Envoyé le <?= e(date_fr($voir['cree_le'], true)) ?></p>
    <?php if ($voir['commentaire']): ?><p><?= nl2br(e($voir['commentaire'])) ?></p><?php endif; ?>
    <div class="gallery"><?php foreach (photos_de('cahier', (int)$voir['id']) as $ph): ?><figure><a href="<?= e(photo_url($ph['fichier'], 'cahiers')) ?>" target="_blank" rel="noopener"><img src="<?= e(photo_url($ph['fichier'], 'cahiers')) ?>" alt="Photo du cahier"></a></figure><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <section class="card stack" id="cahiers">
    <div class="card-head" style="margin:0"><h2>Cahiers de suivi · 6 derniers samedis</h2><span class="muted small">Cliquez sur « Envoyé » pour voir les photos</span></div>
    <?php if (!$colonnes): ?><p class="muted">Aucun samedi à suivre pour l’instant (pas de semestre en cours, ou suivi pas encore commencé : début le <?= e(date_fr(reglage('cahier_debut'))) ?>).</p><?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><?php foreach ($colonnes as $c): ?><th style="text-align:center"><?= e(date('d/m', strtotime($c))) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($par as $p): $bl = paroisse_bloquee((int)$p['id']); ?>
        <tr><td class="strong"><?= e($p['nom']) ?><?= $bl ? ' <span class="pill pill-err">' . icone('cadenas', 11) . ' bloquée</span>' : '' ?></td>
        <?php foreach ($colonnes as $c): $x = $grille[$p['id']][$c] ?? null; ?>
          <td style="text-align:center"><?php if (!$x): ?><span class="muted">—</span><?php elseif ($x['etat'] === 'envoye'): ?><a class="pill <?= $x['cahier']['lu_le'] ? 'pill-ok' : 'pill-info' ?>" style="text-decoration:none" href="?cahier=<?= (int)$x['cahier']['id'] ?>#voir"><?= $x['cahier']['lu_le'] ? '✓ Vu' : '● Nouveau' ?></a><?php else: [$tl, $tc] = $ETAT[$x['etat']]; ?><span class="pill <?= $tc ?>"><?= e($tl) ?></span><?php endif; ?></td>
        <?php endforeach; ?></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="stack" id="cr">
    <div class="row between"><h2>Comptes rendus d’activité</h2><span class="muted small"><?= count(array_filter($crs, fn($c) => !$c['lu_le'])) ?> non lu(s)</span></div>
    <?php if (!$crs): ?><div class="empty"><p>Aucun compte rendu reçu.</p></div><?php endif; ?>
    <div class="grid g3">
      <?php foreach ($crs as $c): $ph = photos_de('cr', (int)$c['id']); ?>
        <article class="news">
          <div class="news-img"><?php if ($ph): ?><a href="<?= e(photo_url($ph[0]['fichier'], 'comptes-rendus')) ?>" target="_blank" rel="noopener" style="display:block;width:100%;height:100%"><img src="<?= e(photo_url($ph[0]['fichier'], 'comptes-rendus')) ?>" alt=""></a><?php else: ?><?= icone('photo', 36) ?><?php endif; ?><span class="pill <?= $c['lu_le'] ? 'pill-ok' : 'pill-orange' ?>"><?= $c['lu_le'] ? 'Vu' : 'Nouveau' ?></span></div>
          <div class="news-body">
            <span class="news-date"><?= icone('calendrier', 14) ?> <?= e(date_longue($c['date_activite'])) ?></span>
            <h3><?= e($c['titre']) ?></h3>
            <span class="muted small"><strong><?= e($c['paroisse']) ?></strong><?= $c['lieu'] ? ' · ' . e($c['lieu']) : '' ?></span>
            <?php if ($c['description']): ?><p class="small" style="color:var(--ink-2)"><?= nl2br(e($c['description'])) ?></p><?php endif; ?>
            <?php if (count($ph) > 1): ?><div class="row" style="gap:6px"><?php foreach (array_slice($ph, 1) as $x): ?><a href="<?= e(photo_url($x['fichier'], 'comptes-rendus')) ?>" target="_blank" rel="noopener"><img src="<?= e(photo_url($x['fichier'], 'comptes-rendus')) ?>" alt="" style="width:52px;height:52px;object-fit:cover;border-radius:8px"></a><?php endforeach; ?></div><?php endif; ?>
            <div class="row" style="gap:6px;margin-top:6px">
              <?php if (!$c['lu_le']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cr_vu"><input type="hidden" name="ancre" value="cr"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-ghost btn-sm">Marquer comme vu</button></form><?php endif; ?>
              <form method="post" data-confirm="Publier ce compte rendu dans les Nouvelles (visible par tous) ?"><?= csrf_field() ?><input type="hidden" name="action" value="cr_publier"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm">Publier dans Nouvelles</button></form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card stack" id="libres">
    <div><h2>Samedis sans séance</h2><p class="muted small">Vacances, fêtes, activité commune… : aucun cahier n’est exigé ces samedis-là, et personne n’est bloqué.</p></div>
    <form method="post" class="row" style="align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="action" value="libre"><input type="hidden" name="ancre" value="libres">
      <div class="field"><label for="sl">Samedi</label><input id="sl" type="date" name="samedi" required></div>
      <div class="field" style="flex:1 1 220px"><label for="sp">Pour</label><select id="sp" name="paroisse"><option value="0">Tout le secteur</option><?php foreach ($par as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field" style="flex:1 1 200px"><label for="sm">Motif</label><input id="sm" name="motif" placeholder="Ex. : vacances de Noël"></div>
      <button class="btn">Ajouter</button>
    </form>
    <?php if ($libres): ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Samedi</th><th>Pour</th><th>Motif</th><th></th></tr></thead><tbody>
      <?php foreach ($libres as $l): ?><tr><td class="strong"><?= e(date_longue($l['samedi'])) ?></td><td><?= e($l['paroisse_id'] ? $l['nom'] : 'Tout le secteur') ?></td><td><?= e((string)$l['motif']) ?></td>
        <td style="text-align:right"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="libre_sup"><input type="hidden" name="ancre" value="libres"><input type="hidden" name="samedi" value="<?= e($l['samedi']) ?>"><input type="hidden" name="paroisse" value="<?= (int)$l['paroisse_id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <form method="post" class="row" style="align-items:flex-end;border-top:1px solid var(--line);padding-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="debut"><input type="hidden" name="ancre" value="libres">
      <div class="field"><label for="db">Le suivi du cahier commence le</label><input id="db" type="date" name="debut" value="<?= e((string)reglage('cahier_debut', date('Y-m-d'))) ?>"></div>
      <button class="btn btn-ghost">Enregistrer</button>
    </form>
  </section>
</main>
<?php page_footer();

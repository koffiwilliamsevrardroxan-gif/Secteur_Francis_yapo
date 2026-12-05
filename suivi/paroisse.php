<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_suivi();

$p = one('SELECT * FROM paroisses WHERE id = ?', [(int)get('p', post('p'))]);
if (!$p) redirect('suivi/index.php');
$pid = (int)$p['id'];
$onglet = get('o', post('o', 'activites')) === 'cahiers' ? 'cahiers' : 'activites';
$du = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('du')) ? get('du') : '';
$au = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('au')) ? get('au') : '';
$st = in_array(get('st'), ['en_attente', 'approuve', 'rejete'], true) ? get('st') : '';

if (is_post()) {
    require_post();
    $table = post('type') === 'cahier' ? 'cahiers' : 'comptes_rendus';
    $id = (int)post('id');
    $ligne = one("SELECT * FROM $table WHERE id = ? AND paroisse_id = ?", [$id, $pid]);
    if ($ligne) {
        $a = post('action');
        if ($a === 'approuver') {
            q("UPDATE $table SET statut = 'approuve', commentaire_suivi = ?, decide_le = ?, lu_le = COALESCE(lu_le, ?) WHERE id = ?", [mb_substr(post('commentaire'), 0, 1000) ?: null, now(), now(), $id]);
            flash('Approuvé. La paroisse le voit dans son espace.');
        } elseif ($a === 'rejeter') {
            if (trim(post('commentaire')) === '') {
                flash('Pour rejeter, écrivez un commentaire : il est envoyé à la paroisse.', 'err');
            } else {
                q("UPDATE $table SET statut = 'rejete', commentaire_suivi = ?, decide_le = ?, lu_le = COALESCE(lu_le, ?) WHERE id = ?", [mb_substr(post('commentaire'), 0, 1000), now(), now(), $id]);
                flash($table === 'cahiers' ? 'Rejeté. La paroisse reçoit votre commentaire et doit renvoyer le cahier sous 7 jours.' : 'Rejeté. La paroisse reçoit votre commentaire.', 'warn');
            }
        } elseif ($a === 'vu') {
            q("UPDATE $table SET lu_le = COALESCE(lu_le, ?) WHERE id = ?", [now(), $id]);
        } elseif ($a === 'annuler') {
            q("UPDATE $table SET statut = 'en_attente', commentaire_suivi = NULL, decide_le = NULL WHERE id = ?", [$id]);
            flash('Décision annulée.', 'warn');
        }
        journal(suivi_nom(), ($table === 'cahiers' ? 'cahier ' : 'compte rendu ') . $a, $p['code'] . ' #' . $id);
    }
    redirect('suivi/paroisse.php?p=' . $pid . '&o=' . $onglet . '&du=' . urlencode(post('du')) . '&au=' . urlencode(post('au')) . '&st=' . urlencode(post('st')));
}

// Données filtrées
$w = 'paroisse_id = ?';
$prm = [$pid];
$col = $onglet === 'cahiers' ? 'samedi' : 'date_activite';
if ($du) { $w .= " AND $col >= ?"; $prm[] = $du; }
if ($au) { $w .= " AND $col <= ?"; $prm[] = $au; }
if ($st) { $w .= ' AND statut = ?'; $prm[] = $st; }
$lignes = $onglet === 'cahiers'
    ? all("SELECT * FROM cahiers WHERE $w ORDER BY samedi DESC", $prm)
    : all("SELECT * FROM comptes_rendus WHERE $w ORDER BY date_activite DESC, id DESC", $prm);
$nCr = (int)val("SELECT COUNT(*) FROM comptes_rendus WHERE paroisse_id = ? AND statut = 'en_attente'", [$pid]);
$nCa = (int)val("SELECT COUNT(*) FROM cahiers WHERE paroisse_id = ? AND statut = 'en_attente'", [$pid]);
$manquants = array_filter(samedis_paroisse($pid), fn($s) => in_array($s['etat'], ['retard', 'bloquant', 'aujourdhui', 'rejete'], true));
$STATUT = ['en_attente' => ['En attente', 'pill-orange'], 'approuve' => ['Approuvé', 'pill-ok'], 'rejete' => ['Rejeté', 'pill-err']];
$type = $onglet === 'cahiers' ? 'cahier' : 'cr';
$dossier = $onglet === 'cahiers' ? 'cahiers' : 'comptes-rendus';
$garde = fn() => '<input type="hidden" name="p" value="' . $pid . '"><input type="hidden" name="o" value="' . $onglet . '"><input type="hidden" name="du" value="' . e($du) . '"><input type="hidden" name="au" value="' . e($au) . '"><input type="hidden" name="st" value="' . e($st) . '">';

page_header($p['nom'] . ' · Suivi', ['zone' => 'suivi']);
?>
<main class="wrap section stack" style="gap:20px">
  <a href="<?= e(url('suivi/index.php')) ?>" class="small" style="font-weight:700;text-decoration:none">← Toutes les paroisses</a>
  <section class="card row" style="gap:18px;padding:16px">
    <div style="width:92px;height:72px;border-radius:12px;overflow:hidden;background:var(--sky-100);color:var(--blue-600);display:flex;align-items:center;justify-content:center;flex:none"><?php if ($p['photo']): ?><img src="<?= e(photo_url($p['photo'], 'paroisses')) ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><?= icone('eglise', 32) ?><?php endif; ?></div>
    <div class="stack" style="gap:4px;flex:1 1 300px">
      <h1 style="font-size:1.7rem"><?= e($p['nom']) ?></h1>
      <span class="muted small"><?= paroisse_bloquee($pid) ? '<span class="pill pill-err">' . icone('cadenas', 11) . ' Espace des notes bloqué</span> ' : '' ?><?= $manquants ? count($manquants) . ' samedi(s) sans cahier valide : ' . e(implode(', ', array_map(fn($s) => date_fr($s['samedi']), $manquants))) : 'Tous les cahiers attendus sont envoyés.' ?></span>
    </div>
  </section>

  <nav class="tabs" aria-label="Rubriques">
    <a class="tab" href="?p=<?= $pid ?>&o=activites"<?= $onglet === 'activites' ? ' aria-current="page"' : '' ?>>Activités (comptes rendus)<?= $nCr ? ' · ' . $nCr . ' en attente' : '' ?></a>
    <a class="tab" href="?p=<?= $pid ?>&o=cahiers"<?= $onglet === 'cahiers' ? ' aria-current="page"' : '' ?>>Cahiers du samedi<?= $nCa ? ' · ' . $nCa . ' en attente' : '' ?></a>
  </nav>

  <form method="get" class="card filters">
    <input type="hidden" name="p" value="<?= $pid ?>"><input type="hidden" name="o" value="<?= $onglet ?>">
    <label>Du<input type="date" name="du" value="<?= e($du) ?>"></label>
    <label>Au<input type="date" name="au" value="<?= e($au) ?>"></label>
    <label>Statut<select name="st"><option value="">Tous</option><?php foreach ($STATUT as $k => [$t]): ?><option value="<?= $k ?>"<?= $st === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></label>
    <button class="btn btn-sm">Filtrer</button>
    <?php if ($du || $au || $st): ?><a class="btn btn-ghost btn-sm" href="?p=<?= $pid ?>&o=<?= $onglet ?>">Effacer</a><?php endif; ?>
    <span class="muted small" style="margin-left:auto"><?= count($lignes) ?> résultat(s)</span>
  </form>

  <?php if (!$lignes): ?>
    <div class="empty"><p>Aucun envoi pour cette période.</p></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="t">
      <thead><tr><th><?= $onglet === 'cahiers' ? 'Samedi' : 'Date' ?></th><?php if ($onglet === 'activites'): ?><th>Activité</th><?php endif; ?><th>Photos</th><th>Envoyé le</th><th>Statut</th><th style="min-width:300px">Décision</th></tr></thead>
      <tbody>
      <?php foreach ($lignes as $l): [$tl, $tc] = $STATUT[$l['statut']]; $photos = photos_de($type, (int)$l['id']); ?>
        <tr<?= $l['lu_le'] ? '' : ' style="background:#FFFBF2"' ?>>
          <td class="strong" style="white-space:nowrap"><?= e(date_fr($onglet === 'cahiers' ? $l['samedi'] : $l['date_activite'])) ?><?= $l['lu_le'] ? '' : '<br><span class="pill pill-info">Nouveau</span>' ?></td>
          <?php if ($onglet === 'activites'): ?>
            <td style="max-width:280px"><strong><?= e($l['titre']) ?></strong><?= $l['lieu'] ? '<br><span class="muted small">' . e($l['lieu']) . '</span>' : '' ?><?= $l['description'] ? '<p class="small" style="margin-top:4px;color:var(--ink-2)">' . nl2br(e($l['description'])) . '</p>' : '' ?></td>
          <?php endif; ?>
          <td>
            <div class="thumbs" data-galerie="g<?= (int)$l['id'] ?>">
              <?php foreach ($photos as $ph): $u = photo_url($ph['fichier'], $dossier); ?><button type="button" class="thumb" data-full="<?= e($u) ?>" aria-label="Agrandir la photo"><img src="<?= e($u) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
            </div>
            <?php if ($onglet === 'cahiers' && $l['commentaire']): ?><p class="small muted" style="margin-top:6px;max-width:260px"><?= nl2br(e($l['commentaire'])) ?></p><?php endif; ?>
          </td>
          <td class="small" style="white-space:nowrap"><?= e(date_fr($l['cree_le'], true)) ?></td>
          <td><span class="pill <?= $tc ?>"><?= e($tl) ?></span><?php if ($l['commentaire_suivi']): ?><p class="small" style="margin-top:6px;max-width:220px">« <?= e($l['commentaire_suivi']) ?> »</p><?php endif; ?></td>
          <td>
            <?php if ($l['statut'] === 'en_attente'): ?>
              <form method="post" class="stack" style="gap:6px"><?= csrf_field() ?><?= $garde() ?><input type="hidden" name="type" value="<?= $type ?>"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                <textarea name="commentaire" rows="2" placeholder="Commentaire (obligatoire pour rejeter)" aria-label="Commentaire"></textarea>
                <div class="row" style="gap:6px">
                  <button class="btn btn-sm" name="action" value="approuver"><?= icone('check', 15) ?> Approuver</button>
                  <button class="btn btn-danger btn-sm" name="action" value="rejeter">Rejeter</button>
                  <?php if (!$l['lu_le']): ?><button class="btn btn-ghost btn-sm" name="action" value="vu">Marquer comme vu</button><?php endif; ?>
                </div>
              </form>
            <?php else: ?>
              <span class="muted small">Décidé le <?= e(date_fr($l['decide_le'], true)) ?></span>
              <form method="post" style="margin-top:6px"><?= csrf_field() ?><?= $garde() ?><input type="hidden" name="type" value="<?= $type ?>"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="btn btn-ghost btn-sm" name="action" value="annuler">Annuler la décision</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</main>
<?php page_footer();

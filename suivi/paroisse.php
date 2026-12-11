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
        $quoi = $table === 'cahiers' ? 'Cahier du samedi ' . date_fr($ligne['samedi']) : 'Compte rendu « ' . $ligne['titre'] . ' »';
        $lienParoisse = $table === 'cahiers' ? 'formateur/cahier.php' : 'formateur/comptes-rendus.php';
        if ($a === 'approuver') {
            q("UPDATE $table SET statut = 'approuve', commentaire_suivi = ?, decide_le = ?, lu_le = COALESCE(lu_le, ?) WHERE id = ?", [mb_substr(post('commentaire'), 0, 1000) ?: null, now(), now(), $id]);
            envoyer_message($pid, 'vers_paroisse', auteur_suivi(), $quoi . ' : validé', trim(post('commentaire')), 'decision', $lienParoisse);
            flash('Approuvé. La paroisse reçoit la validation dans ses messages.');
        } elseif ($a === 'rejeter') {
            if (trim(post('commentaire')) === '') {
                flash('Pour rejeter, écrivez un commentaire : il est envoyé à la paroisse.', 'err');
            } else {
                q("UPDATE $table SET statut = 'rejete', commentaire_suivi = ?, decide_le = ?, lu_le = COALESCE(lu_le, ?) WHERE id = ?", [mb_substr(post('commentaire'), 0, 1000), now(), now(), $id]);
                envoyer_message($pid, 'vers_paroisse', auteur_suivi(), $quoi . ' : non validé', trim(post('commentaire')), 'decision', $lienParoisse);
                flash($table === 'cahiers' ? 'Rejeté. La paroisse reçoit votre commentaire et doit renvoyer le cahier sous ' . delai_cahier_rejete() . ' jour(s).' : 'Rejeté. La paroisse reçoit votre commentaire.', 'warn');
            }
        } elseif ($a === 'vu') {
            q("UPDATE $table SET lu_le = COALESCE(lu_le, ?) WHERE id = ?", [now(), $id]);
        } elseif ($a === 'annuler') {
            q("UPDATE $table SET statut = 'en_attente', commentaire_suivi = NULL, decide_le = NULL" . ($table === 'comptes_rendus' ? ', publie_le = NULL' : '') . " WHERE id = ?", [$id]);
            envoyer_message($pid, 'vers_paroisse', auteur_suivi(), $quoi . ' : décision annulée, de nouveau en attente', '', 'decision', $lienParoisse);
            flash('Décision annulée.', 'warn');
        } elseif ($a === 'publier' && $table === 'comptes_rendus' && $ligne['statut'] === 'approuve') {
            q('UPDATE comptes_rendus SET publie_le = ? WHERE id = ?', [$ligne['publie_le'] ? null : now(), $id]);
            flash($ligne['publie_le'] ? 'Activité retirée du site.' : 'Activité publiée : elle apparaît parmi « Nos dernières activités » de l’accueil.', $ligne['publie_le'] ? 'warn' : 'ok');
        }
        journal(auteur_suivi(), ($table === 'cahiers' ? 'cahier ' : 'compte rendu ') . $a, $p['code'] . ' #' . $id);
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
$manquants = array_filter(samedis_paroisse($pid), fn($s) => in_array($s['etat'], ['retard', 'bloquant', 'aujourdhui', 'rejete', 'manquant'], true));
$STATUT = ['en_attente' => ['En attente', 'pill-orange'], 'approuve' => ['Approuvé', 'pill-ok'], 'rejete' => ['Rejeté', 'pill-err']];
$type = $onglet === 'cahiers' ? 'cahier' : 'cr';
$dossier = $onglet === 'cahiers' ? 'cahiers' : 'comptes-rendus';
$garde = fn() => '<input type="hidden" name="p" value="' . $pid . '"><input type="hidden" name="o" value="' . $onglet . '"><input type="hidden" name="du" value="' . e($du) . '"><input type="hidden" name="au" value="' . e($au) . '"><input type="hidden" name="st" value="' . e($st) . '">';

page_header($p['nom'] . ' · Suivi', ['zone' => 'suivi']);
$bloquee = paroisse_bloquee($pid);
$pastille = fn(string $d): string => '<span class="dossier-jour">' . date('j', strtotime($d)) . '</span><span class="dossier-mois">' . e(mois_court($d)) . '</span><span class="dossier-an">' . date('Y', strtotime($d)) . '</span>';
?>
<main class="wrap section stack suivi-page" style="gap:22px">
  <a href="<?= e(url('suivi/index.php')) ?>" class="lien-retour"><?= icone('fleche', 15) ?> Toutes les paroisses</a>
  <section class="bandeau-paroisse">
    <div class="bandeau-paroisse-photo"><?= visuel_paroisse($p, 'parish-visual', false) ?></div>
    <div class="bandeau-paroisse-texte">
      <span class="kicker">Suivi de la paroisse</span>
      <h1><?= e($p['nom']) ?></h1>
      <div class="row" style="gap:8px">
        <?php if ($bloquee): ?><span class="pill pill-err"><?= icone('cadenas', 11) ?> Espace des notes bloqué</span><?php endif; ?>
        <?php if ($nCr + $nCa): ?><span class="pill pill-orange"><?= $nCr + $nCa ?> envoi(s) à traiter</span><?php else: ?><span class="pill pill-ok">Rien à traiter</span><?php endif; ?>
      </div>
      <p class="muted small"><?= $manquants ? count($manquants) . ' samedi(s) sans cahier valide : ' . e(implode(', ', array_map(fn($s) => date_fr($s['samedi']), $manquants))) : 'Tous les cahiers attendus sont envoyés.' ?></p>
    </div>
  </section>

  <nav class="tabs" aria-label="Rubriques">
    <a class="tab" href="?p=<?= $pid ?>&o=activites"<?= $onglet === 'activites' ? ' aria-current="page"' : '' ?>>Comptes rendus d’activité<?= $nCr ? ' <b class="tab-compte">' . $nCr . '</b>' : '' ?></a>
    <a class="tab" href="?p=<?= $pid ?>&o=cahiers"<?= $onglet === 'cahiers' ? ' aria-current="page"' : '' ?>>Cahiers du samedi<?= $nCa ? ' <b class="tab-compte">' . $nCa . '</b>' : '' ?></a>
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
    <div class="empty"><?= icone($onglet === 'cahiers' ? 'photo' : 'calendrier', 40) ?><h2>Aucun envoi</h2><p>Rien n’a été envoyé pour cette période.</p></div>
  <?php else: ?>
  <ol class="dossiers" role="list">
    <?php foreach ($lignes as $l): [$tl, $tc] = $STATUT[$l['statut']]; $photos = photos_de($type, (int)$l['id']); $date = $onglet === 'cahiers' ? $l['samedi'] : $l['date_activite']; ?>
      <li class="dossier etat-<?= e($l['statut']) ?><?= $l['lu_le'] ? '' : ' nouveau' ?>">
        <div class="dossier-date"><?= $pastille($date) ?></div>
        <div class="dossier-corps">
          <div class="dossier-tete">
            <h2><?= $onglet === 'cahiers' ? 'Cahier du ' . e(date_longue($date)) : e($l['titre']) ?></h2>
            <span class="pill <?= $tc ?>"><?= e($tl) ?></span>
            <?php if (!$l['lu_le']): ?><span class="pill pill-info">Nouveau</span><?php endif; ?>
          </div>
          <p class="muted small">Envoyé le <?= e(date_fr($l['cree_le'], true)) ?><?= $onglet === 'activites' && $l['lieu'] ? ' · ' . e($l['lieu']) : '' ?></p>
          <?php if ($onglet === 'activites' && $l['description']): ?><p class="dossier-texte"><?= nl2br(e($l['description'])) ?></p><?php endif; ?>
          <?php if ($onglet === 'cahiers' && $l['commentaire']): ?><p class="dossier-texte"><?= nl2br(e($l['commentaire'])) ?></p><?php endif; ?>
          <?php if ($photos): ?>
          <div class="thumbs dossier-photos" data-galerie="g<?= (int)$l['id'] ?>">
            <?php foreach ($photos as $ph): $u = photo_url($ph['fichier'], $dossier); ?><button type="button" class="thumb" data-full="<?= e($u) ?>" aria-label="Agrandir la photo"><img src="<?= e($u) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
          </div>
          <?php endif; ?>
          <?php if ($l['commentaire_suivi']): ?><blockquote class="dossier-avis">« <?= e($l['commentaire_suivi']) ?> »</blockquote><?php endif; ?>
        </div>
        <div class="dossier-decision">
          <?php if ($l['statut'] === 'en_attente'): ?>
            <form method="post" class="stack" style="gap:8px"><?= csrf_field() ?><?= $garde() ?><input type="hidden" name="type" value="<?= $type ?>"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
              <label class="small strong" for="c<?= (int)$l['id'] ?>">Votre réponse</label>
              <textarea id="c<?= (int)$l['id'] ?>" name="commentaire" rows="3" placeholder="Commentaire (obligatoire pour rejeter)"></textarea>
              <div class="row" style="gap:6px">
                <button class="btn btn-sm" name="action" value="approuver"><?= icone('check', 15) ?> Approuver</button>
                <button class="btn btn-danger btn-sm" name="action" value="rejeter">Rejeter</button>
              </div>
              <?php if (!$l['lu_le']): ?><button class="lien-discret" name="action" value="vu">Marquer comme vu</button><?php endif; ?>
            </form>
          <?php else: ?>
            <p class="small"><span class="strong"><?= e($tl) ?></span> le <?= e(date_fr($l['decide_le'], true)) ?></p>
            <?php if ($onglet === 'activites' && $l['statut'] === 'approuve'): ?>
              <form method="post"><?= csrf_field() ?><?= $garde() ?><input type="hidden" name="type" value="cr"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                <?php if ($l['publie_le']): ?><span class="pill pill-ok"><?= icone('oeil', 12) ?> Sur le site depuis le <?= e(date_fr($l['publie_le'])) ?></span><button class="lien-discret" name="action" value="publier">Retirer du site</button>
                <?php elseif ($photos): ?><button class="btn btn-sm" name="action" value="publier"><?= icone('maison', 15) ?> Publier sur le site</button>
                <?php else: ?><span class="muted small">Sans photo : ne peut pas être publiée sur l’accueil.</span><?php endif; ?>
              </form>
            <?php endif; ?>
            <form method="post"><?= csrf_field() ?><?= $garde() ?><input type="hidden" name="type" value="<?= $type ?>"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="btn btn-ghost btn-sm" name="action" value="annuler">Annuler la décision</button></form>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</main>
<?php page_footer();

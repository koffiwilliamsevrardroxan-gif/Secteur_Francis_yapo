<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$p = exiger_formateur();

if (is_post() && post('action') === 'mdp') {
    require_post();
    if (!password_verify(post('actuel'), $p['mdp_hash'])) {
        flash('Mot de passe actuel incorrect.', 'err');
    } elseif (strlen(post('nouveau')) < 8) {
        flash('Le nouveau mot de passe doit contenir au moins 8 caractères.', 'err');
    } else {
        q('UPDATE paroisses SET mdp_hash = ?, mdp_change_le = ? WHERE id = ?', [password_hash(post('nouveau'), PASSWORD_DEFAULT), now(), $p['id']]);
        journal('Formateurs ' . $p['code'], 'mot de passe changé');
        connecter_formateur(one('SELECT * FROM paroisses WHERE id = ?', [$p['id']]));
        flash('Mot de passe des formateurs changé. Communiquez-le aux autres formateurs de la paroisse.');
    }
    redirect('formateur/index.php');
}

$sem = semestre((int)get('s')) ?? semestre_courant();
$bloque = paroisse_bloquee((int)$p['id']);
page_header('Espace formateurs', ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:24px">
  <section class="card row" style="gap:20px;padding:0;overflow:hidden">
    <div style="flex:0 1 280px;min-height:170px;background:var(--sky-100);color:var(--blue-600);display:flex;align-items:center;justify-content:center;align-self:stretch">
      <?php if ($p['photo']): ?><img src="<?= e(photo_url($p['photo'], 'paroisses')) ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><?= icone('eglise', 56) ?><?php endif; ?>
    </div>
    <div class="stack" style="flex:1 1 380px;padding:22px;gap:10px">
      <span class="pill pill-info" style="align-self:flex-start"><?= icone('cadenas', 13) ?> Espace privé des formateurs</span>
      <h1 style="font-size:1.9rem"><?= e($p['nom']) ?></h1>
      <?= $sem ? select_semestre($sem) : '<p class="muted">Aucun semestre défini par l’administrateur.</p>' ?>
    </div>
  </section>

<?php if ($sem):
    $sid = (int)$sem['id'];
    if ($sem['statut'] === 'cloture'): ?>
    <div class="notice"><?= icone('cadenas', 22) ?><div><strong>Semestre clôturé par l’administration.</strong> Plus de saisie possible. Les bulletins sont imprimables dans chaque niveau.</div></div>
  <?php elseif ($sem['statut'] === 'a_venir'): ?>
    <div class="notice warn"><div><strong>Ce semestre n’a pas encore commencé</strong> (début le <?= e(date_fr($sem['date_debut'])) ?>).</div></div>
  <?php endif; ?>

  <?php
  $decisions = array_merge(
      array_map(fn($r) => $r + ['quoi' => 'Activité « ' . $r['titre'] . ' »', 'lien' => 'formateur/comptes-rendus.php'], all("SELECT titre, statut, commentaire_suivi, decide_le FROM comptes_rendus WHERE paroisse_id = ? AND decide_le >= ? ORDER BY decide_le DESC", [$p['id'], date('Y-m-d', time() - 30 * 86400)])),
      array_map(fn($r) => $r + ['quoi' => 'Cahier du samedi ' . date_fr($r['samedi']), 'lien' => 'formateur/cahier.php'], all("SELECT samedi, statut, commentaire_suivi, decide_le FROM cahiers WHERE paroisse_id = ? AND decide_le >= ? ORDER BY decide_le DESC", [$p['id'], date('Y-m-d', time() - 30 * 86400)]))
  );
  usort($decisions, fn($a, $b) => strcmp($b['decide_le'], $a['decide_le']));
  if ($decisions): ?>
  <section class="card stack">
    <h2>Réponses du responsable du suivi</h2>
    <?php foreach (array_slice($decisions, 0, 6) as $d): ?>
      <div class="row" style="gap:10px;align-items:flex-start;border-top:1px solid var(--line);padding-top:10px">
        <span class="pill <?= $d['statut'] === 'approuve' ? 'pill-ok' : 'pill-err' ?>"><?= $d['statut'] === 'approuve' ? 'Approuvé' : 'Rejeté' ?></span>
        <div style="flex:1 1 300px"><a href="<?= e(url($d['lien'])) ?>" style="font-weight:700;text-decoration:none"><?= e($d['quoi']) ?></a> <span class="muted small">· <?= e(date_fr($d['decide_le'], true)) ?></span><?php if ($d['commentaire_suivi']): ?><br><span class="small">« <?= e($d['commentaire_suivi']) ?> »</span><?php endif; ?></div>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <section class="grid g2">
    <a class="tile" href="<?= e(url('formateur/cahier.php')) ?>"><span class="tag"><?= icone('photo', 12) ?> Chaque samedi</span><strong>Cahier de suivi</strong><span class="muted small">Envoyer la photo du cahier après la séance</span></a>
    <a class="tile" href="<?= e(url('formateur/comptes-rendus.php')) ?>"><span class="tag">Activités</span><strong>Comptes rendus d’activité</strong><span class="muted small">Signaler une activité avec des photos</span></a>
  </section>

  <?php if ($bloque): ?>
    <div class="notice warn"><?= icone('cadenas', 22) ?><div><strong>Espace des notes bloqué.</strong> La photo du cahier de suivi n’a pas été envoyée à temps. <a href="<?= e(url('formateur/cahier.php')) ?>">Envoyez-la maintenant</a> pour débloquer les niveaux.</div></div>
  <?php endif; ?>
  <section class="stack"<?= $bloque ? ' style="opacity:.45;pointer-events:none" aria-disabled="true"' : '' ?>>
    <div class="row between">
      <div><h2>Les 4 niveaux de la paroisse</h2><p class="muted">Dans chaque niveau : saisir, enregistrer, valider, envoyer aux membres, imprimer le classement, puis les bulletins.</p></div>
      <div class="row"><a class="btn btn-ghost" href="<?= e(url('admin/export.php?type=identifiants')) ?>"><?= icone('excel', 18) ?> Identifiants des membres</a><a class="btn" href="<?= e(url('formateur/import.php')) ?>"><?= icone('upload', 18) ?> Importer la liste des membres</a></div>
    </div>
    <div class="grid g4">
      <?php foreach (NIVEAUX as $code => $nom):
          $ms = classer(membres_avec_notes($sid, ['paroisse' => $p['id'], 'niveau' => $code]));
          $etat = etat_niveau((int)$p['id'], $code, $sid);
          $classes = array_values(array_filter($ms, fn($x) => $x['rang'] !== null));
          $moys = array_column($classes, 'moyenne');
      ?>
        <article class="card lvl">
          <div class="row between"><h3 style="font-size:1.15rem"><?= e($nom) ?></h3><span class="pill pill-grey"><?= count($ms) ?> membres</span></div>
          <?= badge_etat($etat) ?>
          <dl>
            <dt>Membres classés</dt><dd><?= count($classes) ?> / <?= count($ms) ?></dd>
            <dt>Moyenne du niveau</dt><dd><?= $moys ? fmt_note(array_sum($moys) / count($moys)) : '—' ?></dd>
            <dt>1er</dt><dd><?= $classes ? e($classes[0]['nom']) : '—' ?></dd>
          </dl>
          <a class="btn" href="<?= e(url('formateur/niveau.php?n=' . $code . '&s=' . $sid)) ?>">Ouvrir le niveau <?= icone('fleche', 16) ?></a>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

  <details class="card">
    <summary style="cursor:pointer;font-weight:700">Changer le mot de passe des formateurs (commun à tous les formateurs de la paroisse)</summary>
    <form method="post" class="row" style="margin-top:16px;align-items:flex-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="mdp">
      <div class="field" style="flex:1 1 220px"><label for="actuel">Mot de passe actuel</label><input id="actuel" type="password" name="actuel" required autocomplete="current-password"></div>
      <div class="field" style="flex:1 1 220px"><label for="nouveau">Nouveau mot de passe (8 caractères min.)</label><input id="nouveau" type="password" name="nouveau" required minlength="8" autocomplete="new-password"></div>
      <button class="btn">Changer</button>
    </form>
  </details>
</main>
<?php page_footer();

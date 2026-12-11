<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$nouvelleCle = null;
if (is_post()) {
    require_post();
    $a = post('action');
    try {
        if ($a === 'signatures') {
            set_reglage('nom_aumonier_sectoriel', mb_substr(post('aumonier'), 0, 120));
            set_reglage('nom_formateur_sectoriel', mb_substr(post('formateur'), 0, 120));
            flash('Noms des signataires enregistrés : ils apparaîtront sur les prochains bulletins et diplômes.');
        } elseif ($a === 'suivi_code') {
            if (strlen(post('code')) < 6) throw new RuntimeException('Le code de l’espace suivi doit contenir au moins 6 caractères.');
            set_reglage('suivi_code_hash', password_hash(post('code'), PASSWORD_DEFAULT));
            journal('Administrateur', 'code de l’espace suivi défini');
            flash('Code de l’espace suivi enregistré. Transmettez-le à la personne chargée du suivi.');
        } elseif ($a === 'mdp') {
            if (!password_verify(post('actuel'), (string)reglage('admin_mdp_hash'))) throw new RuntimeException('Mot de passe actuel incorrect.');
            if (strlen(post('nouveau')) < 8) throw new RuntimeException('Le nouveau mot de passe doit contenir au moins 8 caractères.');
            $h = password_hash(post('nouveau'), PASSWORD_DEFAULT);
            set_reglage('admin_mdp_hash', $h);
            $_SESSION['admin_v'] = substr($h, -16);
            journal('Administrateur', 'mot de passe administrateur changé');
            flash('Mot de passe administrateur changé.');
        } elseif ($a === 'cle') {
            $cle = bin2hex(random_bytes(24));
            set_reglage('admin_cle_hash', hash('sha256', $cle));
            $actuel = appareil_admin();
            q('DELETE FROM admin_appareils WHERE id <> ?', [$actuel['id'] ?? 0]);
            journal('Administrateur', 'nouvelle clé secrète', 'autres appareils déconnectés');
            $_SESSION['nouvelle_cle'] = $cle;
            flash('Nouvelle clé créée : les autres appareils ne voient plus l’onglet Administration.', 'warn');
        } elseif ($a === 'appareil_sup') {
            q('DELETE FROM admin_appareils WHERE id = ? AND id <> ?', [(int)post('id'), appareil_admin()['id'] ?? 0]);
            flash('Appareil retiré : il ne voit plus l’administration.');
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/reglages.php#' . post('action'));
}
if (!empty($_SESSION['nouvelle_cle'])) {
    $nouvelleCle = $_SESSION['nouvelle_cle'];
    unset($_SESSION['nouvelle_cle']);
}
$appareils = all('SELECT * FROM admin_appareils ORDER BY derniere_visite DESC');
$journal = all('SELECT * FROM journal ORDER BY id DESC LIMIT 40');
$moi = appareil_admin();
page_header('Sécurité et réglages', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Sécurité et réglages', 'Accès à l’administration, code de l’espace suivi, noms imprimés sur les documents et journal des modifications. Les textes et photos du site se règlent dans « Site public ».', 'Sécurité') ?>

  <form method="post" class="card stack" id="signatures">
    <?= csrf_field() ?><input type="hidden" name="action" value="signatures">
    <div><h2>Noms imprimés sous les signatures</h2><p class="muted small">Diplômes, attestations, tableaux d’honneur. Les bulletins portent la signature de l’aumônier et du responsable de chaque paroisse : les formateurs les renseignent eux-mêmes dans leur espace.</p></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 240px"><label for="as">Aumônier sectoriel</label><input id="as" name="aumonier" value="<?= e((string)reglage('nom_aumonier_sectoriel', '')) ?>"></div>
      <div class="field" style="flex:1 1 240px"><label for="fs">Formateur sectoriel</label><input id="fs" name="formateur" value="<?= e((string)reglage('nom_formateur_sectoriel', '')) ?>"></div>
      <button class="btn">Enregistrer</button>
    </div>
  </form>

  <form method="post" class="card stack" id="suivi_code">
    <?= csrf_field() ?><input type="hidden" name="action" value="suivi_code">
    <div><h2>Espace « Suivi des paroisses »</h2><p class="muted small">Espace à part, hors administration : cahiers du samedi, comptes rendus d’activité, samedis sans séance. On y entre par <a href="<?= e(url('suivi/connexion.php')) ?>"><?= e(url('suivi/connexion.php')) ?></a> avec son propre code, que vous pouvez confier à quelqu’un. <?= reglage('suivi_code_hash') ? 'Responsable actuel : <strong>' . e(suivi_nom()) . '</strong>.' : '<strong>Pas encore de code : définissez-le ici.</strong>' ?></p></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 240px"><label for="sc"><?= reglage('suivi_code_hash') ? 'Nouveau code (remplace l’ancien)' : 'Code de l’espace suivi' ?> — 6 caractères minimum</label><input id="sc" name="code" minlength="6" required autocomplete="off"></div>
      <button class="btn">Enregistrer le code</button>
    </div>
  </form>

  <section class="card stack" id="cle">
    <h2>Ma clé secrète et mes appareils</h2>
    <p class="muted small">Seuls les appareils reconnus voient l’administration. Retirez un appareil perdu, ou créez une nouvelle clé pour déconnecter tous les autres.</p>
    <?php if ($nouvelleCle): ?>
      <div class="notice warn"><div><strong>Votre nouveau lien secret (affiché une seule fois) :</strong><br><span class="code" style="word-break:break-all"><?= e((IS_HTTPS ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . url('admin/acces.php?cle=' . $nouvelleCle)) ?></span><br>Ouvrez-le sur chaque appareil à autoriser. Ne le transmettez à personne.</div></div>
    <?php endif; ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Appareil</th><th>Reconnu le</th><th>Dernière visite</th><th></th></tr></thead><tbody>
      <?php foreach ($appareils as $ap): ?><tr><td class="strong"><?= e($ap['nom']) ?><?= $moi && (int)$moi['id'] === (int)$ap['id'] ? ' <span class="pill pill-info">cet appareil</span>' : '' ?></td><td><?= e(date_fr($ap['reconnu_le'])) ?></td><td><?= e(date_fr($ap['derniere_visite'], true)) ?></td>
        <td style="text-align:right"><?php if (!$moi || (int)$moi['id'] !== (int)$ap['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="appareil_sup"><input type="hidden" name="id" value="<?= (int)$ap['id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <form method="post" data-confirm="Créer une nouvelle clé ? Tous les autres appareils perdront l’accès."><?= csrf_field() ?><input type="hidden" name="action" value="cle"><button class="btn btn-ghost"><?= icone('cle', 18) ?> Créer une nouvelle clé (déconnecte les autres appareils)</button></form>
  </section>

  <form method="post" class="card stack" id="mdp">
    <?= csrf_field() ?><input type="hidden" name="action" value="mdp">
    <h2>Mot de passe administrateur</h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 220px"><label for="ac">Mot de passe actuel</label><input id="ac" type="password" name="actuel" required autocomplete="current-password"></div>
      <div class="field" style="flex:1 1 220px"><label for="nv">Nouveau mot de passe</label><input id="nv" type="password" name="nouveau" required minlength="8" autocomplete="new-password"></div>
      <button class="btn">Changer</button>
    </div>
  </form>

  <section class="card">
    <div class="card-head"><h2>Journal des modifications</h2><span class="muted small">40 dernières actions</span></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Qui</th><th>Action</th><th>Détails</th></tr></thead><tbody>
      <?php foreach ($journal as $j): ?><tr><td style="white-space:nowrap"><?= e(date_fr($j['quand'], true)) ?></td><td><?= e($j['qui']) ?></td><td><?= e($j['action']) ?></td><td class="small"><?= e((string)$j['details']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
</main>
<?php page_footer();

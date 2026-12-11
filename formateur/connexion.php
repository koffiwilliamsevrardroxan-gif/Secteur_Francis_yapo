<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$p = one('SELECT * FROM paroisses WHERE id = ?', [(int)get('p', post('p'))]);
if (!$p) {
    redirect('paroisses.php');
}
if (formateur_paroisse() && (int)formateur_paroisse()['id'] === (int)$p['id']) {
    redirect('formateur/index.php');
}
if (is_post() && formateurs_bloques()) {
    require_post();
    flash(message_formateurs_bloques(), 'err');
    redirect('formateur/connexion.php?p=' . $p['id']);
}
if (is_post()) {
    require_post();
    $cle = 'formateur:' . $p['id'] . ':' . ip();
    if (trop_de_tentatives($cle, 10)) {
        flash('Trop de tentatives. Réessayez dans 15 minutes.', 'err');
        redirect('formateur/connexion.php?p=' . $p['id']);
    }
    if (password_verify(post('mdp'), $p['mdp_hash'])) {
        connecter_formateur($p);
        redirect('formateur/index.php');
    }
    noter_echec($cle);
    flash('Mot de passe incorrect.', 'err');
    redirect('formateur/connexion.php?p=' . $p['id']);
}
page_header('Espace formateurs', ['actif' => 'paroisses']);
?>
<main class="auth">
  <div class="auth-card">
    <div class="auth-top">
      <?php if ($p['photo']): ?><img src="<?= e(photo_url($p['photo'], 'paroisses')) ?>" alt=""><?php else: ?><span style="width:96px;height:96px;border-radius:18px;background:var(--sky-100);color:var(--blue-600);display:flex;align-items:center;justify-content:center"><?= icone('eglise', 44) ?></span><?php endif; ?>
      <span class="kicker"><?= icone('cadenas', 14) ?> Espace formateurs</span>
      <h1 style="font-size:1.5rem"><?= e($p['nom']) ?></h1>
      <p class="muted">Entrez le mot de passe des formateurs de la paroisse.</p>
      <?php if (formateurs_bloques()): ?><div class="notice warn" style="text-align:left"><?= icone('cadenas', 20) ?><div><?= e(message_formateurs_bloques()) ?></div></div><?php endif; ?>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="p" value="<?= (int)$p['id'] ?>">
      <div class="field"><label for="mdp">Mot de passe des formateurs</label><input id="mdp" type="password" name="mdp" required autocomplete="current-password" autofocus></div>
      <button class="btn">Entrer dans l’espace</button>
      <a class="btn btn-ghost" href="<?= e(url('paroisses.php')) ?>">Choisir une autre paroisse</a>
      <p class="muted small center">Mot de passe oublié ? Contactez l’administrateur du secteur.</p>
    </form>
  </div>
</main>
<?php page_footer();

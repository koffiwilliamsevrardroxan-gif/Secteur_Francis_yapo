<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$a = appareil_admin();
if (!$a) not_found();
if (admin_connecte()) redirect('admin/index.php');

if (is_post()) {
    require_post();
    $k = 'admin:' . ip();
    if (trop_de_tentatives($k, 5)) {
        flash('Trop de tentatives. Réessayez dans 15 minutes.', 'err');
        redirect('admin/connexion.php');
    }
    $h = (string)reglage('admin_mdp_hash');
    if (password_verify(post('mdp'), $h)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = (int)$a['id'];
        $_SESSION['admin_v'] = substr($h, -16);
        redirect('admin/index.php');
    }
    noter_echec($k);
    flash('Mot de passe incorrect.', 'err');
    redirect('admin/connexion.php');
}
page_header('Administration', ['zone' => 'admin']);
?>
<main class="auth">
  <div class="auth-card">
    <div class="auth-top">
      <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" style="object-fit:contain">
      <span class="kicker"><?= icone('cle', 14) ?> Administration</span>
      <h1 style="font-size:1.5rem">Entrez votre mot de passe</h1>
      <p class="muted small">Appareil reconnu : <?= e($a['nom']) ?></p>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label for="mdp">Mot de passe administrateur</label><input id="mdp" type="password" name="mdp" required autocomplete="current-password" autofocus></div>
      <button class="btn">Entrer</button>
      <p class="muted small center">5 essais maximum, puis blocage de 15 minutes.</p>
    </form>
  </div>
</main>
<?php page_footer();

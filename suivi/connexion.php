<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if (suivi_connecte()) redirect('suivi/index.php');
$h = (string)reglage('suivi_code_hash', '');
if (is_post() && $h !== '') {
    require_post();
    $k = 'suivi:' . ip();
    if (trop_de_tentatives($k, 8)) {
        flash('Trop de tentatives. Réessayez dans 15 minutes.', 'err');
        redirect('suivi/connexion.php');
    }
    if (password_verify(post('code'), $h)) {
        session_regenerate_id(true);
        $_SESSION['suivi'] = substr($h, -16);
        redirect('suivi/index.php');
    }
    noter_echec($k);
    flash('Code incorrect.', 'err');
    redirect('suivi/connexion.php');
}
page_header('Espace suivi des paroisses', ['zone' => 'suivi']);
?>
<main class="auth">
  <div class="auth-card">
    <div class="auth-top">
      <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" style="object-fit:contain">
      <span class="kicker"><?= icone('photo', 14) ?> Espace suivi des paroisses</span>
      <h1 style="font-size:1.5rem">Cahiers du samedi et comptes rendus</h1>
      <p class="muted small">Espace réservé au responsable du suivi.</p>
    </div>
    <?php if ($h === ''): ?>
      <form><div class="notice warn"><div>Cet espace n’est pas encore activé : l’administrateur doit définir son code dans <em>Administration › Réglages</em>.</div></div></form>
    <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label for="code">Code d’accès</label><input id="code" type="password" name="code" required autocomplete="current-password" autofocus></div>
      <button class="btn">Entrer</button>
      <p class="muted small center">Code oublié ? L’administrateur peut en définir un nouveau.</p>
    </form>
    <?php endif; ?>
  </div>
</main>
<?php page_footer();

<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_suivi();

if (is_post()) {
    require_post();
    if (post('action') === 'profil') {
        set_reglage('suivi_nom', mb_substr(post('nom'), 0, 120));
        set_reglage('suivi_tel', mb_substr(post('tel'), 0, 40));
        set_reglage('suivi_mail', mb_substr(post('mail'), 0, 120));
        flash('Profil enregistré.');
    } elseif (post('action') === 'code') {
        if (!password_verify(post('actuel'), (string)reglage('suivi_code_hash'))) {
            flash('Code actuel incorrect.', 'err');
        } elseif (strlen(post('nouveau')) < 6) {
            flash('Le nouveau code doit contenir au moins 6 caractères.', 'err');
        } else {
            $h = password_hash(post('nouveau'), PASSWORD_DEFAULT);
            set_reglage('suivi_code_hash', $h);
            $_SESSION['suivi'] = substr($h, -16);
            journal(suivi_nom(), 'code de l’espace suivi changé');
            flash('Code changé.');
        }
    }
    redirect('suivi/profil.php');
}
page_header('Mon profil', ['zone' => 'suivi']);
?>
<main class="wrap section stack" style="gap:22px;max-width:900px">
  <div class="page-title" style="margin:0"><span class="kicker">Espace suivi des paroisses</span><h1>Mon profil</h1><p>Le responsable du suivi reçoit les cahiers du samedi et les comptes rendus d’activité des paroisses. Pour confier cet espace à quelqu’un d’autre, changez le nom ci-dessous et donnez-lui le code.</p></div>
  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="profil">
    <h2>Responsable du suivi</h2>
    <div class="field"><label for="nm">Nom et prénoms</label><input id="nm" name="nom" value="<?= e((string)reglage('suivi_nom', '')) ?>" placeholder="Ex. : KOUAMÉ Joseph"></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 220px"><label for="tl">Téléphone</label><input id="tl" name="tel" value="<?= e((string)reglage('suivi_tel', '')) ?>" placeholder="+225 …"></div>
      <div class="field" style="flex:1 1 220px"><label for="ml">E-mail</label><input id="ml" type="email" name="mail" value="<?= e((string)reglage('suivi_mail', '')) ?>"></div>
    </div>
    <div><button class="btn">Enregistrer</button></div>
  </form>
  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="code">
    <h2>Changer le code d’accès</h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 220px"><label for="ac">Code actuel</label><input id="ac" type="password" name="actuel" required autocomplete="current-password"></div>
      <div class="field" style="flex:1 1 220px"><label for="nv">Nouveau code (6 caractères min.)</label><input id="nv" type="password" name="nouveau" required minlength="6" autocomplete="new-password"></div>
      <button class="btn">Changer</button>
    </div>
  </form>
</main>
<?php page_footer();

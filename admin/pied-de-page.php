<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

const CHAMPS_PIED = [
    'identite' => ['Nom affiché', [
        'pied_nom' => ['Nom en gras', 120, 'text'],
        'pied_ligne1' => ['Première ligne', 120, 'text'],
        'pied_ligne2' => ['Deuxième ligne', 120, 'text'],
    ]],
    'contact' => ['Contact', [
        'contact_adresse' => ['Adresse', 160, 'text'],
        'contact_tel' => ['Téléphone', 40, 'tel'],
        'contact_mail' => ['E-mail', 120, 'email'],
        'contact_horaires' => ['Horaires ou permanence', 300, 'textarea'],
    ]],
    'reseaux' => ['Réseaux sociaux', [
        'reseau_facebook' => ['Page Facebook', 300, 'url'],
        'reseau_whatsapp' => ['Groupe ou chaîne WhatsApp', 300, 'url'],
        'reseau_youtube' => ['Chaîne YouTube', 300, 'url'],
        'reseau_tiktok' => ['Compte TikTok', 300, 'url'],
    ]],
    'bas' => ['Bas de page', [
        'pied_copyright' => ['Texte après le symbole © et l’année', 200, 'text'],
    ]],
];

if (is_post()) {
    require_post();
    $groupe = post('groupe');
    try {
        if (!isset(CHAMPS_PIED[$groupe])) throw new RuntimeException('Groupe de réglages inconnu.');
        foreach (CHAMPS_PIED[$groupe][1] as $cle => [$label, $max, $type]) {
            $v = mb_substr(trim(post($cle)), 0, $max);
            if ($v !== '' && $type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('L’adresse e-mail « ' . $v . ' » n’est pas valide.');
            if ($v !== '' && $type === 'url' && !preg_match('#^https?://\S+$#i', $v)) throw new RuntimeException($label . ' : collez l’adresse complète, qui commence par https://');
            set_reglage($cle, $v);
        }
        flash(CHAMPS_PIED[$groupe][0] . ' : modifications enregistrées.');
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/pied-de-page.php#' . $groupe);
}

page_header('Pied de page et contacts', ['zone' => 'admin']);
$icones = ['identite' => 'eglise', 'contact' => 'telephone', 'reseaux' => 'envoyer', 'bas' => 'pied'];
$aides = [
    'identite' => 'Le nom et les deux lignes à côté du logo, en bas de chaque page.',
    'contact' => 'Seules les informations remplies s’affichent. Le téléphone et l’e-mail deviennent des liens cliquables.',
    'reseaux' => 'Collez l’adresse complète de chaque page (elle commence par https://). Un réseau laissé vide n’apparaît pas.',
    'bas' => 'La toute dernière ligne du site. L’année se met à jour toute seule.',
];
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Pied de page et contacts', 'Le pied de page apparaît en bas de toutes les pages publiques. Chaque bloc ci-dessous s’enregistre séparément.', 'Site public', '<a class="btn btn-ghost btn-sm" href="' . e(url('index.php')) . '#contenu" target="_blank" rel="noopener">' . icone('oeil', 16) . ' Voir le site</a>') ?>

  <?php foreach (CHAMPS_PIED as $g => [$titre, $champs]): ?>
  <form method="post" class="card config-groupe" id="<?= $g ?>">
    <?= csrf_field() ?><input type="hidden" name="groupe" value="<?= $g ?>">
    <h2><?= icone($icones[$g], 22) ?> <?= e($titre) ?></h2>
    <p class="muted small" style="margin-top:-8px"><?= e($aides[$g]) ?></p>
    <div class="reglage-grille">
      <?php foreach ($champs as $cle => [$label, $max, $type]): $id = 'f-' . $cle; ?>
        <div class="field"<?= $type === 'textarea' || $cle === 'pied_copyright' ? ' style="grid-column:1/-1"' : '' ?>>
          <label for="<?= $id ?>"><?= e($label) ?></label>
          <?php if ($type === 'textarea'): ?>
            <textarea id="<?= $id ?>" name="<?= $cle ?>" rows="2" maxlength="<?= $max ?>" placeholder="Ex. : Samedi, 9 h – 12 h"><?= e(texte($cle)) ?></textarea>
          <?php else: ?>
            <input id="<?= $id ?>" type="<?= $type ?>" name="<?= $cle ?>" value="<?= e(texte($cle)) ?>" maxlength="<?= $max ?>"<?= $type === 'url' ? ' placeholder="https://…"' : ($type === 'tel' ? ' placeholder="+225 …"' : '') ?>>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div><button class="btn"><?= icone('check', 18) ?> Enregistrer</button></div>
  </form>
  <?php endforeach; ?>
</main>
<?php page_footer();

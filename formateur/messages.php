<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$p = exiger_formateur();
$pid = (int)$p['id'];

if (is_post()) {
    require_post();
    $sujet = trim(post('sujet'));
    $corps = trim(post('corps'));
    if ($corps === '') {
        flash('Écrivez votre message avant de l’envoyer.', 'err');
    } else {
        envoyer_message($pid, 'vers_suivi', 'Formateurs · ' . $p['nom'], $sujet !== '' ? $sujet : 'Message de la paroisse', $corps);
        journal('Formateurs ' . $p['code'], 'message envoyé au suivi', mb_substr($sujet, 0, 80));
        flash('Message envoyé au responsable du suivi.');
    }
    redirect('formateur/messages.php');
}

$etiquettes = array_column(all('SELECT DISTINCT archive FROM messages WHERE paroisse_id = ? AND archive IS NOT NULL ORDER BY archive DESC', [$pid]), 'archive');
$arch = in_array(get('arch'), $etiquettes, true) ? get('arch') : '';
$fil = $arch !== ''
    ? all('SELECT * FROM messages WHERE paroisse_id = ? AND archive = ? ORDER BY cree_le DESC, id DESC', [$pid, $arch])
    : all('SELECT * FROM messages WHERE paroisse_id = ? AND archive IS NULL ORDER BY cree_le DESC, id DESC LIMIT 200', [$pid]);
$nonLus = array_column(array_filter($fil, fn($m) => $m['sens'] === 'vers_paroisse' && !$m['lu_le']), 'id');
if ($nonLus) {
    q('UPDATE messages SET lu_le = ? WHERE id IN (' . implode(',', array_map('intval', $nonLus)) . ')', [now()]);
}
page_header('Messages', ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:22px">
  <?= entete_page('Messages du suivi', 'Les validations et les rejets de vos comptes rendus et de vos cahiers arrivent ici, avec les messages du responsable du suivi. Vous pouvez lui répondre ou lui écrire.', 'Boîte d’échanges · ' . $p['nom']) ?>

  <div class="messagerie">
    <form method="post" class="card stack messagerie-ecrire">
      <?= csrf_field() ?>
      <h2>Écrire au responsable du suivi</h2>
      <div class="field"><label for="sujet">Sujet</label><input id="sujet" name="sujet" maxlength="200" placeholder="Ex. Activité du 14 décembre"></div>
      <div class="field"><label for="corps">Message</label><textarea id="corps" name="corps" rows="6" required maxlength="5000"></textarea></div>
      <div><button class="btn"><?= icone('envoyer', 18) ?> Envoyer</button></div>
    </form>

    <section class="stack messagerie-fil" aria-label="Messages reçus et envoyés">
      <div class="row between" style="align-items:flex-end">
        <h2><?= $arch !== '' ? 'Archives · ' . e($arch) : 'Boîte de réception' ?> <?= $nonLus ? '<span class="pill pill-orange">' . count($nonLus) . ' nouveau(x)</span>' : '' ?></h2>
        <?php if ($etiquettes): ?><form method="get" class="filters" style="padding:0"><label>Voir<select name="arch" onchange="this.form.submit()"><option value="">Messages en cours</option><?php foreach ($etiquettes as $et): ?><option<?= $et === $arch ? ' selected' : '' ?>><?= e($et) ?></option><?php endforeach; ?></select></label><noscript><button class="btn btn-sm">Voir</button></noscript></form><?php endif; ?>
      </div>
      <?php if (!$fil): ?>
        <div class="empty"><?= icone('mail', 36) ?><p>Aucun message pour l’instant. Les décisions sur vos comptes rendus et vos cahiers apparaîtront ici.</p></div>
      <?php endif; ?>
      <ol class="messages" role="list">
        <?php foreach ($fil as $m): $recu = $m['sens'] === 'vers_paroisse'; ?>
          <li class="message <?= $recu ? 'recu' : 'envoye' ?> genre-<?= e($m['genre']) ?><?= in_array($m['id'], $nonLus) ? ' nouveau' : '' ?>">
            <div class="message-tete">
              <strong><?= e($m['sujet']) ?></strong>
              <span class="muted small"><?= $recu ? 'De ' . e($m['auteur']) : 'Envoyé par la paroisse' ?> · <?= e(date_fr($m['cree_le'], true)) ?></span>
            </div>
            <?php if ($m['corps']): ?><p><?= nl2br(e($m['corps'])) ?></p><?php endif; ?>
            <?php if ($m['lien']): ?><a class="lien-discret" href="<?= e(url($m['lien'])) ?>">Voir l’envoi concerné</a><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>
</main>
<?php page_footer();

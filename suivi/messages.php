<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_suivi();

$par = paroisses();
$ids = array_map(fn($p) => (int)$p['id'], $par);
$vue = (int)get('p');
if ($vue && !in_array($vue, $ids, true)) $vue = 0;

$etiquettes = array_column(all('SELECT DISTINCT archive FROM messages WHERE archive IS NOT NULL ORDER BY archive DESC'), 'archive');
$arch = in_array(get('arch'), $etiquettes, true) ? get('arch') : '';

if (is_post() && post('action') === 'archiver') {
    require_post();
    $sem = semestre((int)post('semestre'));
    if ($sem) {
        // Range les échanges du semestre (jusqu’à sa date de fin) sous l’étiquette « Semestre N · année »
        $n = q('UPDATE messages SET archive = ?, lu_le = COALESCE(lu_le, ?) WHERE archive IS NULL AND cree_le <= ?', [semestre_label($sem), now(), $sem['date_fin'] . ' 23:59:59'])->rowCount();
        journal(auteur_suivi(), 'messages archivés', semestre_label($sem) . " : $n message(s)");
        flash("$n message(s) archivé(s) sous « " . semestre_label($sem) . ' ». Ils restent consultables dans les archives, pour vous et pour les paroisses.');
    }
    redirect('suivi/messages.php');
}
if (is_post()) {
    require_post();
    $dest = post('dest');
    $sujet = trim(post('sujet'));
    $corps = trim(post('corps'));
    if ($corps === '') {
        flash('Écrivez votre message avant de l’envoyer.', 'err');
        redirect('suivi/messages.php' . ($vue ? '?p=' . $vue : ''));
    }
    $cibles = $dest === 'toutes' ? $ids : (in_array((int)$dest, $ids, true) ? [(int)$dest] : []);
    if (!$cibles) {
        flash('Choisissez à qui envoyer le message.', 'err');
        redirect('suivi/messages.php');
    }
    foreach ($cibles as $pid) {
        envoyer_message($pid, 'vers_paroisse', auteur_suivi(), $sujet !== '' ? $sujet : 'Message du suivi', $corps);
    }
    journal(auteur_suivi(), 'message aux paroisses', ($dest === 'toutes' ? 'toutes les paroisses' : 'paroisse #' . $dest) . ' · ' . mb_substr($sujet, 0, 80));
    flash($dest === 'toutes' ? 'Message envoyé aux ' . count($cibles) . ' paroisses.' : 'Message envoyé à la paroisse.');
    redirect('suivi/messages.php' . ($dest === 'toutes' ? '' : '?p=' . (int)$dest));
}

$nonLus = [];
foreach (all("SELECT paroisse_id, COUNT(*) n FROM messages WHERE sens = 'vers_suivi' AND lu_le IS NULL AND archive IS NULL GROUP BY paroisse_id") as $r) $nonLus[(int)$r['paroisse_id']] = (int)$r['n'];
$derniers = [];
foreach (all('SELECT paroisse_id, MAX(cree_le) d FROM messages WHERE archive IS NULL GROUP BY paroisse_id') as $r) $derniers[(int)$r['paroisse_id']] = $r['d'];

$condArch = $arch !== '' ? 'm.archive = ?' : 'm.archive IS NULL';
$pArch = $arch !== '' ? [$arch] : [];
if ($vue) {
    $fil = all("SELECT m.* FROM messages m WHERE m.paroisse_id = ? AND $condArch ORDER BY m.cree_le DESC, m.id DESC LIMIT 300", array_merge([$vue], $pArch));
    q("UPDATE messages SET lu_le = ? WHERE paroisse_id = ? AND sens = 'vers_suivi' AND lu_le IS NULL", [now(), $vue]);
} else {
    // Réception : ce que les paroisses ont écrit (ou les archives d’un semestre), du plus récent au plus ancien
    $fil = all("SELECT m.*, p.nom AS paroisse_nom FROM messages m JOIN paroisses p ON p.id = m.paroisse_id WHERE " . ($arch !== '' ? '' : "m.sens = 'vers_suivi' AND ") . "$condArch ORDER BY m.cree_le DESC, m.id DESC LIMIT 300", $pArch);
}
$qa = $arch !== '' ? '&arch=' . urlencode($arch) : '';
$nomVue = '';
foreach ($par as $p) if ((int)$p['id'] === $vue) $nomVue = $p['nom'];

page_header('Messages · Suivi', ['zone' => 'suivi']);
?>
<main class="wrap section stack" style="gap:22px">
  <?= entete_page('Échanges avec les paroisses', 'Écrivez à toutes les paroisses à la fois ou à une seule. Les formateurs vous répondent d’ici, et reçoivent aussi vos décisions sur leurs comptes rendus et leurs cahiers.', 'Espace suivi · ' . auteur_suivi()) ?>

  <div class="messagerie messagerie-suivi">
    <aside class="stack" style="gap:14px">
      <form method="post" class="card stack messagerie-ecrire">
        <?= csrf_field() ?>
        <h2>Nouveau message</h2>
        <div class="field"><label for="dest">Destinataire</label>
          <select id="dest" name="dest" required>
            <option value="toutes"<?= $vue ? '' : ' selected' ?>>Toutes les paroisses</option>
            <?php foreach ($par as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)$p['id'] === $vue ? ' selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label for="sujet">Sujet</label><input id="sujet" name="sujet" maxlength="200"></div>
        <div class="field"><label for="corps">Message</label><textarea id="corps" name="corps" rows="5" required maxlength="5000"></textarea></div>
        <div><button class="btn"><?= icone('envoyer', 18) ?> Envoyer</button></div>
      </form>
      <nav class="card stack messagerie-paroisses" aria-label="Conversations par paroisse" style="gap:4px">
        <a href="<?= e(url('suivi/messages.php' . ($arch !== '' ? '?arch=' . urlencode($arch) : ''))) ?>"<?= $vue ? '' : ' aria-current="page"' ?>><span><?= $arch !== '' ? 'Toutes les paroisses' : 'Réception (toutes)' ?></span><?= array_sum($nonLus) ? '<b class="tab-compte">' . array_sum($nonLus) . '</b>' : '' ?></a>
        <?php foreach ($par as $p): ?>
          <a href="?p=<?= (int)$p['id'] ?><?= e($qa) ?>"<?= (int)$p['id'] === $vue ? ' aria-current="page"' : '' ?>><span><?= e($p['nom']) ?><?php if (isset($derniers[(int)$p['id']])): ?><small class="muted"> · <?= e(date_fr($derniers[(int)$p['id']])) ?></small><?php endif; ?></span><?= !empty($nonLus[(int)$p['id']]) ? '<b class="tab-compte">' . $nonLus[(int)$p['id']] . '</b>' : '' ?></a>
        <?php endforeach; ?>
      </nav>
      <section class="card stack" style="gap:10px">
        <h2 style="font-size:1.05rem">Archives par semestre</h2>
        <form method="get" class="filters" style="padding:0"><?php if ($vue): ?><input type="hidden" name="p" value="<?= $vue ?>"><?php endif; ?>
          <label>Voir<select name="arch" onchange="this.form.submit()"><option value="">Messages en cours</option><?php foreach ($etiquettes as $et): ?><option<?= $et === $arch ? ' selected' : '' ?>><?= e($et) ?></option><?php endforeach; ?></select></label><noscript><button class="btn btn-sm">Voir</button></noscript></form>
        <form method="post" class="stack" style="gap:8px" data-confirm="Archiver les messages de ce semestre ? Ils quittent la boîte de réception et restent dans les archives.">
          <?= csrf_field() ?><input type="hidden" name="action" value="archiver">
          <div class="field"><label for="sem-arch">À la fin du semestre, archiver ses messages</label>
            <select id="sem-arch" name="semestre"><?php foreach (semestres() as $sm): ?><option value="<?= (int)$sm['id'] ?>"<?= $sm['statut'] === 'cloture' && !isset($dejaChoisi) && ($dejaChoisi = true) ? ' selected' : '' ?>><?= e(semestre_label($sm)) ?></option><?php endforeach; ?></select></div>
          <button class="btn btn-ghost btn-sm"><?= icone('journal', 15) ?> Archiver les messages</button>
        </form>
      </section>
    </aside>

    <section class="stack messagerie-fil" aria-label="Messages">
      <h2><?= $arch !== '' ? 'Archives · ' . e($arch) . ($vue ? ' · ' . e($nomVue) : '') : ($vue ? 'Conversation avec ' . e($nomVue) : 'Messages reçus des paroisses') ?></h2>
      <?php if (!$fil): ?><div class="empty"><?= icone('mail', 36) ?><p><?= $vue ? 'Aucun échange avec cette paroisse.' : 'Aucun message reçu pour l’instant.' ?></p></div><?php endif; ?>
      <ol class="messages" role="list">
        <?php foreach ($fil as $m): $recu = $m['sens'] === 'vers_suivi'; ?>
          <li class="message <?= $recu ? 'recu' : 'envoye' ?> genre-<?= e($m['genre']) ?><?= $recu && !$m['lu_le'] ? ' nouveau' : '' ?>">
            <div class="message-tete">
              <strong><?= e($m['sujet']) ?></strong>
              <span class="muted small"><?= $recu ? 'De ' . e($m['auteur']) : 'Envoyé par ' . e($m['auteur']) ?> · <?= e(date_fr($m['cree_le'], true)) ?><?= !$vue && $arch === '' ? ' · <a href="?p=' . (int)$m['paroisse_id'] . '">Répondre</a>' : '' ?><?= !$vue && $arch !== '' ? ' · ' . e($m['paroisse_nom']) : '' ?></span>
            </div>
            <?php if ($m['corps']): ?><p><?= nl2br(e($m['corps'])) ?></p><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>
</main>
<?php page_footer();

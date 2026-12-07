<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$p = exiger_formateur();
$pid = (int)$p['id'];

if (is_post()) {
    require_post();
    $titre = mb_substr(post('titre'), 0, 200);
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('date')) ? post('date') : date('Y-m-d');
    if ($titre === '') {
        flash('Donnez un titre à l’activité.', 'err');
        redirect('formateur/comptes-rendus.php');
    }
    try {
        db()->beginTransaction();
        q('INSERT INTO comptes_rendus (paroisse_id, titre, date_activite, lieu, description, cree_le) VALUES (?, ?, ?, ?, ?, ?)', [$pid, $titre, $date, mb_substr(post('lieu'), 0, 200), mb_substr(post('description'), 0, 5000), now()]);
        $id = (int)db()->lastInsertId();
        $n = enregistrer_photos('photos', 'cr', $id, 'comptes-rendus');
        db()->commit();
        journal('Formateurs ' . $p['code'], 'compte rendu envoyé', $titre . " · $n photo(s)");
        flash("Compte rendu envoyé au responsable du suivi ($n photo(s)).");
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash($e->getMessage(), 'err');
    }
    redirect('formateur/comptes-rendus.php');
}

$liste = all('SELECT * FROM comptes_rendus WHERE paroisse_id = ? ORDER BY date_activite DESC, id DESC', [$pid]);
page_header('Comptes rendus d’activité', ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:22px">
  <div class="page-title" style="margin:0">
    <span class="kicker">Activités de la paroisse</span>
    <h1>Comptes rendus d’activité</h1>
    <p>Signalez au responsable du suivi chaque activité réalisée (messe, récollection, sortie, formation…) avec une ou plusieurs photos. Les comptes rendus restent archivés ici ; la validation ou le rejet arrive dans vos <a href="<?= e(url('formateur/messages.php')) ?>">messages</a>.</p>
  </div>
  <form method="post" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?>
    <h2>Nouveau compte rendu</h2>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:2 1 280px"><label for="ti">Activité</label><input id="ti" name="titre" required maxlength="200" placeholder="Ex. : Service de la messe de la Toussaint"></div>
      <div class="field"><label for="da">Date</label><input id="da" type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
      <div class="field" style="flex:1 1 200px"><label for="li">Lieu</label><input id="li" name="lieu" placeholder="Église, quartier…"></div>
    </div>
    <div class="field"><label for="de">Ce qui s’est passé</label><textarea id="de" name="description" rows="3" placeholder="Nombre de servants présents, déroulement, remarques…"></textarea></div>
    <label class="drop"><?= icone('photo', 28) ?><span>Photos de l’activité (une ou plusieurs)</span><input type="file" name="photos[]" accept="image/*" multiple></label>
    <div><button class="btn"><?= icone('envoyer', 18) ?> Envoyer au responsable du suivi</button></div>
  </form>

  <section class="stack">
    <h2>Comptes rendus envoyés</h2>
    <?php if (!$liste): ?><div class="empty"><p>Aucun compte rendu pour l’instant.</p></div><?php endif; ?>
    <div class="grid g3">
      <?php foreach ($liste as $c): $ph = photos_de('cr', (int)$c['id']); ?>
        <article class="news">
          <div class="news-img"><?php if ($ph): ?><img src="<?= e(photo_url($ph[0]['fichier'], 'comptes-rendus')) ?>" alt=""><?php else: ?><?= icone('photo', 36) ?><?php endif; ?><span class="pill <?= ['en_attente' => 'pill-info', 'approuve' => 'pill-ok', 'rejete' => 'pill-err'][$c['statut']] ?>"><?= ['en_attente' => $c['lu_le'] ? 'Vu, en attente' : 'Envoyé', 'approuve' => 'Approuvé', 'rejete' => 'Rejeté'][$c['statut']] ?></span></div>
          <div class="news-body">
            <span class="news-date"><?= icone('calendrier', 14) ?> <?= e(date_longue($c['date_activite'])) ?></span>
            <h3><?= e($c['titre']) ?></h3>
            <?php if ($c['lieu']): ?><span class="muted small"><?= e($c['lieu']) ?></span><?php endif; ?>
            <?php if (!empty($c['publie_le'])): ?><span class="pill pill-ok" style="align-self:flex-start"><?= icone('maison', 12) ?> Publiée sur le site</span><?php endif; ?>
            <?php if ($c['description']): ?><p class="small" style="color:var(--ink-2)"><?= nl2br(e($c['description'])) ?></p><?php endif; ?>
            <?php if ($ph): ?><div class="thumbs"><?php foreach ($ph as $x): ?><button type="button" class="thumb" data-full="<?= e(photo_url($x['fichier'], 'comptes-rendus')) ?>" aria-label="Agrandir"><img src="<?= e(photo_url($x['fichier'], 'comptes-rendus')) ?>" alt=""></button><?php endforeach; ?></div><?php endif; ?>
            <?php if ($c['commentaire_suivi']): ?><div class="notice <?= $c['statut'] === 'rejete' ? 'warn' : 'ok' ?>" style="padding:10px 12px"><div class="small"><strong>Responsable du suivi :</strong> « <?= e($c['commentaire_suivi']) ?> »</div></div><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php page_footer();

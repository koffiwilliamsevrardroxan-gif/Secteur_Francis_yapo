<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$nouvelleCle = null;
if (is_post()) {
    require_post();
    $a = post('action');
    try {
        if ($a === 'accueil') {
            set_reglage('accueil_texte', mb_substr(post('texte'), 0, 5000));
            set_reglage('contact_tel', mb_substr(post('tel'), 0, 40));
            set_reglage('contact_mail', mb_substr(post('mail'), 0, 120));
            flash('Page d’accueil enregistrée.');
        } elseif ($a === 'signatures') {
            set_reglage('nom_aumonier_sectoriel', mb_substr(post('aumonier'), 0, 120));
            set_reglage('nom_formateur_sectoriel', mb_substr(post('formateur'), 0, 120));
            flash('Noms des signataires enregistrés.');
        } elseif ($a === 'photos') {
            $n = 0;
            foreach (fichiers_multiples('photos') as $f) {
                if ($nom = enregistrer_image($f, 'galerie')) {
                    q('INSERT INTO galerie (fichier, legende, cree_le) VALUES (?, ?, ?)', [$nom, mb_substr(post('legende'), 0, 150) ?: null, now()]);
                    $n++;
                }
            }
            flash("$n photo(s) ajoutée(s) à la galerie.");
        } elseif ($a === 'bandeau_ajout') {
            $n = 0;
            $ordre = (int)val('SELECT COALESCE(MAX(ordre), 0) FROM bandeau');
            foreach (fichiers_multiples('photos') as $f) {
                if ($nom = enregistrer_image($f, 'bandeau', 20)) {
                    q('INSERT INTO bandeau (fichier, legende, ordre, cree_le) VALUES (?, ?, ?, ?)', [$nom, mb_substr(post('legende'), 0, 150) ?: null, ++$ordre, now()]);
                    $n++;
                }
            }
            flash("$n photo(s) ajoutée(s) au bandeau d’accueil.");
        } elseif ($a === 'bandeau_legende') {
            q('UPDATE bandeau SET legende = ? WHERE id = ?', [mb_substr(post('legende'), 0, 150) ?: null, (int)post('id')]);
            flash('Légende enregistrée.');
        } elseif ($a === 'bandeau_deplacer') {
            $liste = array_map('intval', array_column(all('SELECT id FROM bandeau ORDER BY ordre, id'), 'id'));
            $i = array_search((int)post('id'), $liste, true);
            $j = $i === false ? false : $i + (post('sens') === 'haut' ? -1 : 1);
            if ($j !== false && isset($liste[$j])) {
                [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
                foreach ($liste as $k => $id) q('UPDATE bandeau SET ordre = ? WHERE id = ?', [$k + 1, $id]);
            }
        } elseif ($a === 'bandeau_sup') {
            $b = one('SELECT * FROM bandeau WHERE id = ?', [(int)post('id')]);
            if ($b) {
                @unlink(ROOT_DIR . '/uploads/bandeau/' . $b['fichier']);
                q('DELETE FROM bandeau WHERE id = ?', [$b['id']]);
                flash('Photo retirée du bandeau.');
            }
        } elseif ($a === 'photo_sup') {
            $ph = one('SELECT * FROM galerie WHERE id = ?', [(int)post('id')]);
            if ($ph) {
                @unlink(ROOT_DIR . '/uploads/galerie/' . $ph['fichier']);
                q('DELETE FROM galerie WHERE id = ?', [$ph['id']]);
                flash('Photo retirée.');
            }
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
            flash('Appareil retiré.');
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/reglages.php' . (str_starts_with((string)post('action'), 'bandeau') ? '#bandeau' : ''));
}
if (!empty($_SESSION['nouvelle_cle'])) {
    $nouvelleCle = $_SESSION['nouvelle_cle'];
    unset($_SESSION['nouvelle_cle']);
}
$photos = all('SELECT * FROM galerie ORDER BY cree_le DESC');
$bandeau = all('SELECT * FROM bandeau ORDER BY ordre, id');
$appareils = all('SELECT * FROM admin_appareils ORDER BY derniere_visite DESC');
$journal = all('SELECT * FROM journal ORDER BY id DESC LIMIT 40');
$moi = appareil_admin();
page_header('Réglages', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <div class="page-title" style="margin:0"><span class="kicker">Administration</span><h1>Réglages</h1></div>

  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="accueil">
    <div class="row between"><h2>Page d’accueil et contact</h2><a href="<?= e(url('index.php')) ?>">Voir l’accueil →</a></div>
    <div class="field"><label for="tx">Texte « Qui sommes-nous ? » (laissez une ligne vide entre deux paragraphes)</label><textarea id="tx" name="texte" rows="7"><?= e((string)reglage('accueil_texte', '')) ?></textarea></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 220px"><label for="te">Téléphone</label><input id="te" name="tel" value="<?= e((string)reglage('contact_tel', '')) ?>" placeholder="+225 …"></div>
      <div class="field" style="flex:1 1 220px"><label for="ma">E-mail</label><input id="ma" type="email" name="mail" value="<?= e((string)reglage('contact_mail', '')) ?>" placeholder="contact@…"></div>
      <button class="btn">Enregistrer</button>
    </div>
  </form>

  <section class="card stack" id="bandeau">
    <div class="row between"><div><h2>Bandeau d’accueil : photos en arrière-plan</h2><p class="muted small">Elles défilent derrière le logo, en haut de la page d’accueil, avec le nom indiqué en légende. Choisissez des photos à l’horizontale, nettes et lumineuses. Sans photo ici, le site utilise les photos des paroisses.</p></div><a href="<?= e(url('index.php')) ?>">Voir l’accueil</a></div>
    <form method="post" enctype="multipart/form-data" class="row" style="align-items:flex-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="bandeau_ajout">
      <label class="drop" style="flex:2 1 300px"><?= icone('photo', 26) ?><span>Choisir une ou plusieurs photos</span><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
      <div class="field" style="flex:1 1 240px"><label for="bl">Légende (nom de la paroisse ou de l’événement)</label><input id="bl" name="legende" list="noms-paroisses" placeholder="Ex. : Saint-Charles-Borromée d’Adzopé"></div>
      <button class="btn">Ajouter au bandeau</button>
    </form>
    <datalist id="noms-paroisses"><?php foreach (paroisses() as $p): ?><option value="<?= e($p['nom']) ?>"><?php endforeach; ?></datalist>
    <?php if ($bandeau): ?>
    <div class="stack" style="gap:8px">
      <?php foreach ($bandeau as $k => $b): ?>
        <div class="row" style="gap:12px;border:1px solid var(--line);border-radius:12px;padding:8px 10px">
          <img src="<?= e(photo_url($b['fichier'], 'bandeau')) ?>" alt="" style="width:120px;height:68px;object-fit:cover;border-radius:8px">
          <form method="post" class="row" style="flex:1 1 280px;gap:8px"><?= csrf_field() ?><input type="hidden" name="action" value="bandeau_legende"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <input name="legende" value="<?= e((string)$b['legende']) ?>" list="noms-paroisses" aria-label="Légende" style="flex:1 1 200px"><button class="btn btn-ghost btn-sm">Enregistrer</button></form>
          <div class="row" style="gap:6px">
            <?php foreach (['haut' => '↑', 'bas' => '↓'] as $sens => $fl): if (($sens === 'haut' && $k === 0) || ($sens === 'bas' && $k === count($bandeau) - 1)) continue; ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="bandeau_deplacer"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="sens" value="<?= $sens ?>"><button class="btn btn-ghost btn-sm" aria-label="Déplacer vers le <?= $sens ?>"><?= $fl ?></button></form>
            <?php endforeach; ?>
            <form method="post" data-confirm="Retirer cette photo du bandeau ?"><?= csrf_field() ?><input type="hidden" name="action" value="bandeau_sup"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="card stack">
    <h2>Galerie « En images » de l’accueil</h2>
    <form method="post" enctype="multipart/form-data" class="row" style="align-items:flex-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="photos">
      <label class="drop" style="flex:2 1 300px"><?= icone('photo', 26) ?><span>Choisir une ou plusieurs photos (JPG, PNG, WEBP)</span><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
      <div class="field" style="flex:1 1 200px"><label for="lg">Légende (facultative)</label><input id="lg" name="legende" placeholder="Ex. : Messe sectorielle"></div>
      <button class="btn">Ajouter</button>
    </form>
    <?php if ($photos): ?>
    <div class="gallery">
      <?php foreach ($photos as $ph): ?>
        <figure><img src="<?= e(photo_url($ph['fichier'], 'galerie')) ?>" alt=""><figcaption class="row between"><span><?= e((string)$ph['legende']) ?></span>
          <form method="post" data-confirm="Retirer cette photo ?"><?= csrf_field() ?><input type="hidden" name="action" value="photo_sup"><input type="hidden" name="id" value="<?= (int)$ph['id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form></figcaption></figure>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="signatures">
    <div><h2>Noms imprimés sous les signatures</h2><p class="muted small">Bulletins, diplômes, attestations. L’aumônier de chaque paroisse se règle dans « Paroisses ».</p></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 240px"><label for="as">Aumônier sectoriel</label><input id="as" name="aumonier" value="<?= e((string)reglage('nom_aumonier_sectoriel', '')) ?>"></div>
      <div class="field" style="flex:1 1 240px"><label for="fs">Formateur sectoriel</label><input id="fs" name="formateur" value="<?= e((string)reglage('nom_formateur_sectoriel', '')) ?>"></div>
      <button class="btn">Enregistrer</button>
    </div>
  </form>

  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="suivi_code">
    <div><h2>Espace « Suivi des paroisses »</h2><p class="muted small">Espace à part, hors administration : cahiers du samedi, comptes rendus d’activité, samedis sans séance. On y entre par <a href="<?= e(url('suivi/connexion.php')) ?>"><?= e(url('suivi/connexion.php')) ?></a> avec son propre code, que vous pouvez confier à quelqu’un. <?= reglage('suivi_code_hash') ? 'Responsable actuel : <strong>' . e(suivi_nom()) . '</strong>.' : '<strong>Pas encore de code : définissez-le ici.</strong>' ?></p></div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 240px"><label for="sc"><?= reglage('suivi_code_hash') ? 'Nouveau code (remplace l’ancien)' : 'Code de l’espace suivi' ?> — 6 caractères minimum</label><input id="sc" name="code" minlength="6" required autocomplete="off"></div>
      <button class="btn">Enregistrer le code</button>
    </div>
  </form>

  <section class="card stack">
    <h2>Ma clé secrète et mes appareils</h2>
    <?php if ($nouvelleCle): ?>
      <div class="notice warn"><div><strong>Votre nouveau lien secret (affiché une seule fois) :</strong><br><span class="code" style="word-break:break-all"><?= e((IS_HTTPS ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . url('admin/acces.php?cle=' . $nouvelleCle)) ?></span><br>Ouvrez-le sur chaque appareil à autoriser. Ne le transmettez à personne.</div></div>
    <?php endif; ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Appareil</th><th>Reconnu le</th><th>Dernière visite</th><th></th></tr></thead><tbody>
      <?php foreach ($appareils as $ap): ?><tr><td class="strong"><?= e($ap['nom']) ?><?= $moi && (int)$moi['id'] === (int)$ap['id'] ? ' <span class="pill pill-info">cet appareil</span>' : '' ?></td><td><?= e(date_fr($ap['reconnu_le'])) ?></td><td><?= e(date_fr($ap['derniere_visite'], true)) ?></td>
        <td style="text-align:right"><?php if (!$moi || (int)$moi['id'] !== (int)$ap['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="appareil_sup"><input type="hidden" name="id" value="<?= (int)$ap['id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <form method="post" data-confirm="Créer une nouvelle clé ? Tous les autres appareils perdront l’accès."><?= csrf_field() ?><input type="hidden" name="action" value="cle"><button class="btn btn-ghost"><?= icone('cle', 18) ?> Créer une nouvelle clé (déconnecte les autres appareils)</button></form>
  </section>

  <form method="post" class="card stack">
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

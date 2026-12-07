<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

/* Onglets : le bandeau, puis les sections dans l’ordre de la page */
$ONGLETS = ['bandeau' => 'Bandeau'] + SECTIONS_ACCUEIL;
$INTROS = ['bureau' => 'bureau_intro', 'activites' => 'activites_intro', 'aubes' => 'aubes_intro', 'paroisses' => 'paroisses_intro'];
$AVEC_VEDETTE = []; // plus de photo « en grand » : toutes les photos ont la même place

$onglet = get('onglet', 'bandeau');
if (!isset($ONGLETS[$onglet])) $onglet = 'bandeau';

if (is_post()) {
    require_post();
    $a = post('action');
    $onglet = post('onglet', $onglet);
    if (!isset($ONGLETS[$onglet])) $onglet = 'bandeau';
    $nomSection = $ONGLETS[$onglet];
    $photo = fn() => one('SELECT * FROM accueil_photos WHERE id = ? AND section = ?', [(int)post('id'), $onglet]);
    try {
        if ($a === 'textes') {
            if ($onglet === 'bandeau') {
                foreach (['bandeau_titre' => 160, 'bandeau_sous_titre' => 200, 'bandeau_bouton1' => 60, 'bandeau_bouton2' => 60] as $cle => $max) {
                    set_reglage($cle, mb_substr(trim(post($cle)), 0, $max));
                }
                if (trim(post('bandeau_titre')) === '') set_reglage('bandeau_titre', null);
                set_reglage('bandeau_duree', (string)max(3, min(20, (int)post('bandeau_duree'))));
                flash('Textes du bandeau enregistrés.');
            } else {
                $visible = post('visible') === '1';
                set_reglage('accueil_' . $onglet . '_visible', $visible ? '1' : '0');
                $t = mb_substr(trim(post('titre')), 0, 120);
                set_reglage('accueil_' . $onglet . '_titre', $t === '' ? null : $t);
                if (isset($INTROS[$onglet])) set_reglage($INTROS[$onglet], mb_substr(trim(post('intro')), 0, 600));
                if ($onglet === 'qui') {
                    set_reglage('accueil_texte', mb_substr(post('texte'), 0, 5000));
                    $p = [];
                    foreach ((array)($_POST['pilier_titre'] ?? []) as $i => $titre) {
                        $titre = mb_substr(trim((string)$titre), 0, 60);
                        $desc = mb_substr(trim((string)($_POST['pilier_texte'][$i] ?? '')), 0, 240);
                        if ($titre !== '') $p[] = [$titre, $desc];
                    }
                    set_reglage('qui_piliers', json_encode($p, JSON_UNESCAPED_UNICODE));
                }
                if ($onglet === 'chiffres') {
                    $c = [];
                    foreach ((array)($_POST['chiffre_type'] ?? []) as $i => $type) {
                        $type = in_array($type, ['paroisses', 'servants', 'fixe'], true) ? $type : 'fixe';
                        $lib = mb_substr(trim((string)($_POST['chiffre_libelle'][$i] ?? '')), 0, 80);
                        $val = mb_substr(trim((string)($_POST['chiffre_valeur'][$i] ?? '')), 0, 12);
                        if ($lib === '') continue;
                        if ($type === 'fixe' && $val === '') throw new RuntimeException('Le chiffre « ' . $lib . ' » n’a pas de valeur : écrivez un nombre ou retirez son libellé.');
                        $c[] = ['type' => $type, 'valeur' => $type === 'fixe' ? $val : '', 'libelle' => $lib];
                    }
                    set_reglage('accueil_chiffres', json_encode($c, JSON_UNESCAPED_UNICODE));
                }
                flash('Section « ' . $nomSection . ' » enregistrée' . ($visible ? ' : elle est affichée sur l’accueil.' : ' : elle est masquée sur l’accueil.'));
            }
        } elseif ($a === 'photo_ajout' && isset(SECTIONS_PHOTOS[$onglet])) {
            $n = 0;
            $ordre = (int)val('SELECT COALESCE(MAX(ordre), 0) FROM accueil_photos WHERE section = ?', [$onglet]);
            foreach (fichiers_multiples('photos') as $f) {
                if ($nom = enregistrer_image($f, 'accueil', 20)) {
                    q('INSERT INTO accueil_photos (section, fichier, legende, ordre, cree_le) VALUES (?, ?, ?, ?, ?)', [$onglet, $nom, mb_substr(trim(post('legende')), 0, 200) ?: null, ++$ordre, now()]);
                    $n++;
                }
            }
            if (!$n) throw new RuntimeException('Aucune photo reçue : choisissez au moins une image JPG, PNG ou WEBP.');
            flash($n === 1 ? 'Photo ajoutée.' : "$n photos ajoutées.");
        } elseif ($a === 'photo_legende' && ($ph = $photo())) {
            q('UPDATE accueil_photos SET legende = ? WHERE id = ?', [mb_substr(trim(post('legende')), 0, 200) ?: null, $ph['id']]);
            flash('Légende enregistrée.');
        } elseif ($a === 'photo_deplacer' && ($ph = $photo())) {
            $liste = array_map('intval', array_column(photos_section($onglet), 'id'));
            $i = array_search((int)$ph['id'], $liste, true);
            $j = $i + (post('sens') === 'haut' ? -1 : 1);
            if (isset($liste[$j])) {
                [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
                foreach ($liste as $k => $id) q('UPDATE accueil_photos SET ordre = ? WHERE id = ?', [$k + 1, $id]);
                flash(post('sens') === 'haut' ? 'Photo déplacée vers le haut.' : 'Photo déplacée vers le bas.');
            }
        } elseif ($a === 'photo_vedette' && ($ph = $photo())) {
            q('UPDATE accueil_photos SET mise_en_avant = 0 WHERE section = ?', [$onglet]);
            q('UPDATE accueil_photos SET mise_en_avant = 1 WHERE id = ?', [$ph['id']]);
            flash('Photo mise en avant.');
        } elseif ($a === 'photo_remplacer' && ($ph = $photo())) {
            $nom = enregistrer_image($_FILES['photo'] ?? [], 'accueil', 20);
            if (!$nom) throw new RuntimeException('Choisissez la nouvelle photo avant d’enregistrer.');
            q('UPDATE accueil_photos SET fichier = ? WHERE id = ?', [$nom, $ph['id']]);
            retirer_fichier($ph['fichier'], 'accueil');
            flash('Photo remplacée.');
        } elseif ($a === 'photo_sup' && ($ph = $photo())) {
            q('DELETE FROM accueil_photos WHERE id = ?', [$ph['id']]);
            retirer_fichier($ph['fichier'], 'accueil');
            flash('Photo supprimée.');
        } elseif ($a === 'photos_defaut' && isset(SECTIONS_PHOTOS[$onglet])) {
            $n = semer_photos_defaut($onglet);
            flash($n ? "$n photo(s) d’origine remise(s) dans la section." : 'Toutes les photos d’origine sont déjà dans la section.', $n ? 'ok' : 'warn');
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/accueil.php?onglet=' . $onglet . (str_starts_with($a, 'photo') ? '#photos' : ''));
}

$photos = isset(SECTIONS_PHOTOS[$onglet]) ? photos_section($onglet) : [];
page_header('Page d’accueil', ['zone' => 'admin']);

/** Champ texte simple. */
function champ(string $nom, string $label, string $valeur, string $aide = '', string $attr = ''): string
{
    return '<div class="field"><label for="f-' . e($nom) . '">' . e($label) . ($aide !== '' ? ' <span class="aide">' . e($aide) . '</span>' : '') . '</label>'
        . '<input id="f-' . e($nom) . '" name="' . e($nom) . '" value="' . e($valeur) . '" ' . $attr . '></div>';
}
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Page d’accueil', 'Choisissez une section : vous pouvez l’afficher ou la masquer, changer son titre et son texte, et gérer ses photos. Les changements sont visibles tout de suite sur le site.', 'Site public', '<a class="btn btn-ghost btn-sm" href="' . e(url('index.php')) . '" target="_blank" rel="noopener">' . icone('oeil', 16) . ' Voir l’accueil</a>') ?>

  <nav class="onglets" aria-label="Sections de la page d’accueil">
    <?php foreach ($ONGLETS as $k => $t): ?>
      <a href="<?= e(url('admin/accueil.php?onglet=' . $k)) ?>"<?= $k === $onglet ? ' aria-current="page"' : '' ?>><?= e($t) ?><?php if ($k !== 'bandeau' && !section_visible($k)): ?> <span class="masquee">(masquée)</span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>

  <form method="post" class="card stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="textes"><input type="hidden" name="onglet" value="<?= e($onglet) ?>">
    <?php if ($onglet === 'bandeau'): ?>
      <div><h2>Textes du bandeau</h2><p class="muted small">Le grand titre apparaît mot à mot au-dessus des photos qui défilent. Laissez un bouton vide pour le cacher.</p></div>
      <?= champ('bandeau_titre', 'Grand titre', texte('bandeau_titre'), '', 'maxlength="160"') ?>
      <?= champ('bandeau_sous_titre', 'Ligne sous le titre', texte('bandeau_sous_titre'), '', 'maxlength="200"') ?>
      <div class="reglage-grille">
        <?= champ('bandeau_bouton1', 'Bouton orange (vers les paroisses)', texte('bandeau_bouton1'), '', 'maxlength="60"') ?>
        <?= champ('bandeau_bouton2', 'Bouton clair (vers les nouvelles)', texte('bandeau_bouton2'), '', 'maxlength="60"') ?>
        <?= champ('bandeau_duree', 'Durée de chaque photo', (string)reglage_int('bandeau_duree', 3, 20), 'en secondes, de 3 à 20', 'type="number" min="3" max="20" required') ?>
      </div>
    <?php else: ?>
      <div class="row between" style="align-items:flex-start">
        <div><h2>Affichage et textes</h2><p class="muted small">Une section masquée disparaît de l’accueil, mais son contenu est conservé.</p></div>
        <label class="interrupteur"><input type="checkbox" name="visible" value="1"<?= section_visible($onglet) ? ' checked' : '' ?>> Afficher sur l’accueil</label>
      </div>
      <?= champ('titre', 'Titre de la section', titre_section($onglet), 'vide = titre d’origine', 'maxlength="120"') ?>
      <?php if (isset($INTROS[$onglet])): ?>
        <div class="field"><label for="f-intro">Phrase d’introduction <span class="aide">sous le titre</span></label><textarea id="f-intro" name="intro" rows="2" maxlength="600"><?= e(texte($INTROS[$onglet])) ?></textarea></div>
      <?php endif; ?>

      <?php if ($onglet === 'qui'): ?>
        <div class="field"><label for="f-texte">Texte de présentation <span class="aide">laissez une ligne vide entre deux paragraphes</span></label><textarea id="f-texte" name="texte" rows="8"><?= e(texte('accueil_texte')) ?></textarea></div>
        <fieldset class="stack" style="gap:12px;border:0;padding:0;margin:0">
          <legend class="strong" style="margin-bottom:8px">Les trois repères <span class="aide muted small">laissez un titre vide pour retirer un repère</span></legend>
          <?php $pil = array_pad(piliers(), 3, ['', '']); foreach (array_slice($pil, 0, 4) as $i => [$t, $d]): ?>
            <div class="chiffre-ligne" style="grid-template-columns:minmax(0,1fr) minmax(0,2fr)">
              <div class="field"><label for="pt<?= $i ?>">Titre <?= $i + 1 ?></label><input id="pt<?= $i ?>" name="pilier_titre[]" value="<?= e((string)$t) ?>" maxlength="60"></div>
              <div class="field"><label for="pd<?= $i ?>">Texte</label><input id="pd<?= $i ?>" name="pilier_texte[]" value="<?= e((string)$d) ?>" maxlength="240"></div>
            </div>
          <?php endforeach; ?>
        </fieldset>
      <?php elseif ($onglet === 'chiffres'): ?>
        <fieldset class="stack" style="gap:12px;border:0;padding:0;margin:0">
          <legend class="strong" style="margin-bottom:4px">Les chiffres affichés</legend>
          <p class="muted small" style="margin:0 0 6px">« Nombre de paroisses » et « Nombre de servants » se calculent tout seuls à partir de la base. Choisissez « Valeur fixe » pour écrire vous-même le nombre. Videz le libellé pour retirer un chiffre (6 au maximum).</p>
          <?php $ch = array_pad(chiffres_reglages(), 6, ['type' => 'fixe', 'valeur' => '', 'libelle' => '']); foreach (array_slice($ch, 0, 6) as $i => $c): $type = $c['type'] ?? 'fixe'; ?>
            <div class="chiffre-ligne">
              <div class="field"><label for="ct<?= $i ?>">Chiffre <?= $i + 1 ?> : type</label>
                <select id="ct<?= $i ?>" name="chiffre_type[]" data-type-chiffre="cv<?= $i ?>">
                  <?php foreach (['paroisses' => 'Nombre de paroisses (auto)', 'servants' => 'Nombre de servants (auto)', 'fixe' => 'Valeur fixe'] as $v => $l): ?><option value="<?= $v ?>"<?= $type === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                </select></div>
              <div class="field"><label for="cv<?= $i ?>">Valeur</label><input id="cv<?= $i ?>" name="chiffre_valeur[]" value="<?= e((string)($c['valeur'] ?? '')) ?>" maxlength="12" inputmode="numeric" placeholder="Ex. : 4"></div>
              <div class="field"><label for="cl<?= $i ?>">Libellé sous le chiffre</label><input id="cl<?= $i ?>" name="chiffre_libelle[]" value="<?= e((string)($c['libelle'] ?? '')) ?>" maxlength="80" placeholder="Ex. : niveaux de formation"></div>
            </div>
          <?php endforeach; ?>
        </fieldset>
      <?php elseif ($onglet === 'paroisses'): ?>
        <div class="notice"><?= icone('eglise', 22) ?><p>Le cadre animé montre la photo de chaque paroisse. Pour changer une photo, allez dans <a href="<?= e(url('admin/paroisses.php')) ?>">Formation › Paroisses</a>. Une paroisse sans photo s’affiche avec un dégradé bleu.</p></div>
      <?php elseif ($onglet === 'nouvelles'): ?>
        <div class="notice"><?= icone('calendrier', 22) ?><p>Les trois dernières nouvelles en ligne s’affichent ici. Pour les écrire ou les retirer, allez dans <a href="<?= e(url('admin/nouvelles.php')) ?>">Site public › Nouvelles</a>.</p></div>
      <?php endif; ?>
    <?php endif; ?>
    <div><button class="btn"><?= icone('check', 18) ?> Enregistrer</button></div>
  </form>

  <?php if (isset(SECTIONS_PHOTOS[$onglet])): ?>
  <section class="card stack" id="photos">
    <div class="row between" style="align-items:flex-start">
      <div><h2>Photos de la section (<?= count($photos) ?>)</h2>
        <p class="muted small"><?= match ($onglet) {
            'bandeau' => 'Elles défilent derrière le logo, en haut de l’accueil. La première s’affiche dès l’ouverture de la page : choisissez une photo horizontale, nette et lumineuse.',
            'bureau' => 'Les membres défilent dans l’ordre de cette liste : placez le 1er responsable en haut. Légende : « Nom Prénom, rôle » (le rôle s’affiche sous le nom).',
            'activites' => 'Chaque photo s’affiche dans sa carte, avec sa légende en dessous. Sur téléphone, les cartes se font glisser du doigt.',
            'aubes' => 'Les photos défilent en bande continue, avec leur légende en dessous.',
            default => 'Elles défilent en bande continue. Un clic ouvre la photo en grand avec sa légende.',
        } ?></p></div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="photos_defaut"><input type="hidden" name="onglet" value="<?= e($onglet) ?>"><button class="btn btn-ghost btn-sm">Remettre les photos d’origine</button></form>
    </div>

    <form method="post" enctype="multipart/form-data" class="row" style="align-items:flex-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="photo_ajout"><input type="hidden" name="onglet" value="<?= e($onglet) ?>">
      <label class="drop" style="flex:2 1 300px"><?= icone('photo', 26) ?><span>Choisir une ou plusieurs photos (JPG, PNG, WEBP)</span><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
      <div class="field" style="flex:1 1 240px"><label for="nl">Légende</label><input id="nl" name="legende" maxlength="200" placeholder="<?= $onglet === 'bureau' ? 'Ex. : Nom Prénom, trésorier' : 'Ex. : Récollection sectorielle 2026' ?>"></div>
      <button class="btn"><?= icone('plus', 18) ?> Ajouter</button>
    </form>

    <?php if (!$photos): ?>
      <div class="empty"><?= icone('photo', 36) ?><p>Aucune photo dans cette section : elle n’apparaît pas sur l’accueil. Ajoutez une photo ou remettez les photos d’origine.</p></div>
    <?php else: ?>
    <ol class="liste-photos" role="list" style="list-style:none;margin:0;padding:0">
      <?php foreach ($photos as $k => $ph): $id = (int)$ph['id']; $cache = '<input type="hidden" name="onglet" value="' . e($onglet) . '"><input type="hidden" name="id" value="' . $id . '">'; ?>
      <li class="ligne-photo<?= (int)$ph['mise_en_avant'] === 1 && isset($AVEC_VEDETTE[$onglet]) ? ' en-avant' : '' ?>">
        <img src="<?= e(url_photo_accueil($ph['fichier'])) ?>" alt="" loading="lazy" decoding="async">
        <div class="stack" style="gap:8px;min-width:0">
          <form method="post" class="row" style="gap:8px;flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="action" value="photo_legende"><?= $cache ?>
            <input name="legende" value="<?= e((string)$ph['legende']) ?>" maxlength="200" aria-label="Légende de la photo <?= $k + 1 ?>" placeholder="Légende" style="flex:1 1 auto;min-width:0"><button class="btn btn-ghost btn-sm">Enregistrer</button></form>
          <span class="muted small"><?= $k + 1 ?>ᵉ photo<?= est_defaut($ph['fichier']) ? ' · photo d’origine' : '' ?><?= (int)$ph['mise_en_avant'] === 1 && isset($AVEC_VEDETTE[$onglet]) ? ' · <strong>en grand</strong>' : '' ?></span>
        </div>
        <div class="ligne-photo-actions">
          <?php foreach (['haut' => ['haut', 'Monter'], 'bas' => ['bas', 'Descendre']] as $sens => [$ic, $lab]): if (($sens === 'haut' && $k === 0) || ($sens === 'bas' && $k === count($photos) - 1)) continue; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="photo_deplacer"><input type="hidden" name="sens" value="<?= $sens ?>"><?= $cache ?><button class="btn btn-ghost btn-sm" aria-label="<?= $lab ?> la photo <?= $k + 1 ?>" title="<?= $lab ?>"><?= icone($ic, 16) ?></button></form>
          <?php endforeach; ?>
          <?php if (isset($AVEC_VEDETTE[$onglet]) && (int)$ph['mise_en_avant'] !== 1): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="photo_vedette"><?= $cache ?><button class="btn btn-ghost btn-sm"><?= icone('etoile', 16) ?> Mettre en grand</button></form>
          <?php endif; ?>
          <details class="remplacer">
            <summary class="btn btn-ghost btn-sm"><?= icone('photo', 16) ?> Remplacer</summary>
            <form method="post" enctype="multipart/form-data" class="stack" style="gap:8px;margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="photo_remplacer"><?= $cache ?>
              <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required data-apercu="ap<?= $id ?>" aria-label="Nouvelle photo">
              <div class="vignette apercu-nouvelle" id="ap<?= $id ?>" style="border:1px solid var(--line);border-radius:10px;overflow:hidden;width:160px"><img alt="Aperçu de la nouvelle photo" style="width:160px;height:100px;object-fit:cover"></div>
              <button class="btn btn-sm">Enregistrer la nouvelle photo</button></form>
          </details>
          <form method="post" data-confirm="Supprimer cette photo de la section ?"><?= csrf_field() ?><input type="hidden" name="action" value="photo_sup"><?= $cache ?><button class="btn btn-danger btn-sm"><?= icone('corbeille', 16) ?> Supprimer</button></form>
        </div>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$par = paroisses();
if (is_post()) {
    require_post();
    $a = post('action');
    try {
        if ($a === 'creer') {
            $membre = null;
            $ident = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', post('identifiant')));
            if ($ident !== '') {
                $membre = one('SELECT m.*, p.nom AS paroisse_nom FROM membres m JOIN paroisses p ON p.id = m.paroisse_id WHERE m.identifiant = ?', [$ident]);
                if (!$membre) throw new RuntimeException("Aucun membre n’a l’identifiant $ident. Laissez ce champ vide pour une personne hors liste.");
            }
            $nom = majuscules(post('nom') ?: (string)($membre['nom'] ?? ''));
            $prenoms = prenoms_propres(post('prenoms') ?: (string)($membre['prenoms'] ?? ''));
            $pid = (int)post('paroisse') ?: (int)($membre['paroisse_id'] ?? 0);
            $pNom = '';
            foreach ($par as $p) if ((int)$p['id'] === $pid) $pNom = $p['nom'];
            $motif = trim(post('motif'));
            $annee = post('annee');
            $date = post('date');
            if ($nom === '' || $prenoms === '') throw new RuntimeException('Le nom et les prénoms sont obligatoires : ils sont écrits sur le diplôme.');
            if ($motif === '') throw new RuntimeException('Indiquez le motif de l’attribution du diplôme.');
            if (!preg_match('/^(\d{4})-(\d{4})$/', $annee, $mm) || (int)$mm[2] !== (int)$mm[1] + 1) throw new RuntimeException('Écrivez l’année sous la forme 2026-2027.');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new RuntimeException('Choisissez la date du diplôme.');
            q('INSERT INTO diplomes (membre_id, nom, prenoms, paroisse_id, paroisse_nom, motif, annee, date_diplome, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$membre['id'] ?? null, mb_substr($nom, 0, 80), mb_substr($prenoms, 0, 120), $pid ?: null, $pNom, mb_substr($motif, 0, 255), $annee, $date, now()]);
            $id = (int)db()->lastInsertId();
            journal('Administrateur', 'diplôme créé', "$nom $prenoms · $motif");
            flash('Diplôme créé' . ($membre ? ' : il apparaît aussi dans l’espace du membre.' : '.') . ' Ouvrez-le pour l’imprimer, suivi du badge.');
            redirect('admin/diplomes.php?cree=' . $id . '#liste');
        }
        if ($a === 'supprimer') {
            q('DELETE FROM diplomes WHERE id = ?', [(int)post('id')]);
            journal('Administrateur', 'diplôme supprimé', '#' . (int)post('id'));
            flash('Diplôme supprimé.', 'warn');
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
        $_SESSION['diplome_saisie'] = $_POST;
    }
    redirect('admin/diplomes.php');
}
$v = $_SESSION['diplome_saisie'] ?? [];
unset($_SESSION['diplome_saisie']);
$val = fn(string $k, string $d = '') => e(is_string($v[$k] ?? null) ? $v[$k] : $d);
$courant = semestre_courant();
$diplomes = all('SELECT d.*, m.identifiant FROM diplomes d LEFT JOIN membres m ON m.id = d.membre_id ORDER BY d.date_diplome DESC, d.id DESC');
$membres = all("SELECT m.identifiant, m.nom, m.prenoms, p.nom AS paroisse FROM membres m JOIN paroisses p ON p.id = m.paroisse_id WHERE m.statut IN ('actif', 'termine') ORDER BY m.nom, m.prenoms");
$cree = (int)get('cree');
page_header('Diplômes', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Diplômes', 'Créez un diplôme d’honneur pour un membre ou pour une autre personne. Chaque diplôme s’imprime suivi de son badge, avec sa date. S’il est lié à un membre, celui-ci le retrouve dans son espace.', 'Formation') ?>

  <form method="post" class="card stack" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="creer">
    <h2>Nouveau diplôme</h2>
    <div class="field" style="max-width:420px">
      <label for="ident">Identifiant du membre (facultatif)</label>
      <input id="ident" name="identifiant" list="liste-membres" value="<?= $val('identifiant') ?>" placeholder="Ex. CHAKOUJ4827" class="code" spellcheck="false" autocapitalize="characters">
      <datalist id="liste-membres"><?php foreach ($membres as $m): ?><option value="<?= e($m['identifiant']) ?>"><?= e(trim($m['nom'] . ' ' . $m['prenoms']) . ' · ' . $m['paroisse']) ?></option><?php endforeach; ?></datalist>
      <span class="muted small">Avec l’identifiant, le diplôme s’affiche dans l’espace du membre ; les champs vides sont repris de sa fiche.</span>
    </div>
    <div class="row" style="align-items:flex-end">
      <div class="field" style="flex:1 1 200px"><label for="nom">Nom</label><input id="nom" name="nom" maxlength="80" value="<?= $val('nom') ?>" autocomplete="family-name"></div>
      <div class="field" style="flex:2 1 260px"><label for="prenoms">Prénoms</label><input id="prenoms" name="prenoms" maxlength="120" value="<?= $val('prenoms') ?>" autocomplete="given-name"></div>
      <div class="field" style="flex:1 1 240px"><label for="par">Paroisse</label>
        <select id="par" name="paroisse"><option value="0">Celle du membre / aucune</option><?php foreach ($par as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (string)($v['paroisse'] ?? '') === (string)$p['id'] ? ' selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="motif">Motif de l’attribution</label><input id="motif" name="motif" required maxlength="255" value="<?= $val('motif') ?>" placeholder="Ex. Pour sa fidélité au service de l’autel pendant cinq ans"></div>
    <div class="row" style="align-items:flex-end">
      <div class="field"><label for="annee">Année</label><input id="annee" name="annee" required pattern="\d{4}-\d{4}" value="<?= $val('annee', $courant['annee'] ?? (date('Y') . '-' . (date('Y') + 1))) ?>"></div>
      <div class="field"><label for="date">Date du diplôme</label><input id="date" type="date" name="date" required value="<?= $val('date', date('Y-m-d')) ?>"></div>
      <button class="btn"><?= icone('etoile', 18) ?> Créer le diplôme</button>
    </div>
  </form>

  <section class="card stack" id="liste">
    <div class="card-head" style="margin:0"><h2>Diplômes créés</h2><span class="muted small"><?= count($diplomes) ?> diplôme(s)</span></div>
    <?php if (!$diplomes): ?><p class="muted">Aucun diplôme créé pour l’instant.</p><?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Nom et prénoms</th><th>Paroisse</th><th>Motif</th><th>Année</th><th style="text-align:right">Actions</th></tr></thead><tbody>
      <?php foreach ($diplomes as $d): ?>
        <tr<?= (int)$d['id'] === $cree ? ' class="ligne-nouvelle"' : '' ?>>
          <td style="white-space:nowrap"><?= e(date_fr($d['date_diplome'])) ?></td>
          <td><strong><?= e($d['nom']) ?></strong> <?= e($d['prenoms']) ?><?= $d['identifiant'] ? '<br><span class="code muted small">' . e($d['identifiant']) . '</span>' : '' ?></td>
          <td><?= e($d['paroisse_nom'] ?: '—') ?></td>
          <td class="small"><?= e($d['motif']) ?></td>
          <td><?= e($d['annee']) ?></td>
          <td style="text-align:right;white-space:nowrap">
            <a class="btn btn-sm" href="<?= e(url('imprimer/diplome.php?d=' . $d['id'])) ?>"><?= icone('imprimer', 14) ?> Diplôme et badge</a>
            <form method="post" style="display:inline" data-confirm="Supprimer ce diplôme ?"><?= csrf_field() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn btn-ghost btn-sm" aria-label="Supprimer le diplôme de <?= e($d['nom']) ?>"><?= icone('corbeille', 14) ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
</main>
<?php page_footer();

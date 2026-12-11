<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/xlsx.php';
$p = exiger_formateur();
verifier_blocage($p);
$pid = (int)$p['id'];

if (get('modele') === 'xlsx') {
    envoyer_xlsx('modele-liste-membres.xlsx', [[
        'nom' => 'Membres', 'entetes' => ['NOM', 'PRÉNOMS', 'NIVEAU'], 'largeurs' => [24, 32, 26],
        'lignes' => [['KOUASSI', 'Jean', 'Niveau 2'], ['ASSI', 'Marie-Claire', 'Niveau 1 Préparatoire'], ['YAO', 'Paul', 'Niveau 1 Ancienneté'], ['KONAN', 'Rose', 'Niveau 3']],
    ]]);
}
if (get('modele') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="modele-liste-membres.csv"');
    echo "\xEF\xBB\xBFNOM;PRÉNOMS;NIVEAU\nKOUASSI;Jean;Niveau 2\nASSI;Marie-Claire;Niveau 1 Préparatoire\nYAO;Paul;Niveau 1 Ancienneté\nKONAN;Rose;Niveau 3\n";
    exit;
}

$existants = all("SELECT * FROM membres WHERE paroisse_id = ? AND statut = 'actif'", [$pid]);
$parCle = [];
foreach ($existants as $m) $parCle[cle_nom($m['nom'], $m['prenoms'])] = $m;

if (is_post()) {
    require_post();
    $sem = semestre_courant();
    if (post('action') === 'analyser') {
        $f = $_FILES['fichier'] ?? null;
        try {
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Choisissez un fichier.');
            if ($f['size'] > 3 * 1024 * 1024) throw new RuntimeException('Le fichier dépasse 3 Mo.');
            $rows = lire_tableur($f['tmp_name'], $f['name']);
            if (!$rows) throw new RuntimeException('Le fichier est vide.');
            // Repérer les colonnes à partir de l’en-tête : les 3 colonnes du modèle sont obligatoires
            $head = array_map(fn($h) => strtoupper(sans_accents(trim((string)$h))), $rows[0]);
            $cN = $cP = $cL = null;
            foreach ($head as $i => $h) {
                if ($cP === null && str_contains($h, 'PRENOM')) $cP = $i;
                elseif ($cN === null && str_contains($h, 'NOM')) $cN = $i;
                elseif ($cL === null && (str_contains($h, 'NIVEAU') || str_contains($h, 'CLASSE'))) $cL = $i;
            }
            $manque = array_keys(array_filter(['NOM' => $cN, 'PRÉNOMS' => $cP, 'NIVEAU' => $cL], fn($c) => $c === null));
            if ($manque) {
                journal('Formateurs ' . $p['code'], 'liste refusée', $f['name'] . ' : colonne(s) ' . implode(', ', $manque) . ' absente(s)');
                throw new RuntimeException('Liste refusée : la première ligne doit contenir les colonnes NOM, PRÉNOMS et NIVEAU, comme dans le modèle. Colonne(s) introuvable(s) : ' . implode(', ', $manque) . '.');
            }
            // Membres déjà inscrits sans prénoms : l’import les complète (même nom, un seul candidat)
            $sansPrenoms = [];
            foreach ($existants as $m) if (trim($m['prenoms']) === '') $sansPrenoms[cle_nom($m['nom'], '')][] = $m;
            $lignes = [];
            $vusFichier = [];
            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                $nom = majuscules((string)($r[$cN] ?? ''));
                $pre = prenoms_propres((string)($r[$cP] ?? ''));
                $rawL = trim((string)($r[$cL] ?? ''));
                if ($nom === '' && $pre === '' && $rawL === '') continue;
                $niv = niveau_depuis_texte($rawL);
                $statut = 'nouveau';
                $ancien = null;
                $k = cle_nom($nom, $pre);
                if ($nom === '') $statut = 'err_nom';
                elseif ($pre === '') $statut = 'err_prenoms';
                elseif (preg_match('/[0-9]/', $nom . $pre)) $statut = 'err_chiffres';
                elseif ($niv === null) $statut = 'err_niveau';
                elseif (isset($vusFichier[$k])) $statut = 'err_doublon';
                else {
                    if (isset($parCle[$k])) {
                        $ancien = $parCle[$k];
                        $statut = $ancien['niveau'] === $niv ? 'inchange' : 'niveau';
                    } elseif (count($sansPrenoms[cle_nom($nom, '')] ?? []) === 1) {
                        $ancien = array_shift($sansPrenoms[cle_nom($nom, '')]);
                        $statut = 'prenoms';
                    }
                }
                if ($statut === 'err_doublon') $doublonDe = $vusFichier[$k];
                $vusFichier[$k] ??= $i + 1;
                $lignes[] = ['ligne' => $i + 1, 'nom' => $nom, 'prenoms' => $pre, 'brut' => $rawL, 'niveau' => $niv, 'statut' => $statut, 'doublon' => $statut === 'err_doublon' ? $doublonDe : null, 'ancien_id' => $ancien['id'] ?? null, 'ancien_niveau' => $ancien['niveau'] ?? null];
            }
            if (!$lignes) throw new RuntimeException('Aucune ligne trouvée. Vérifiez les colonnes NOM, PRÉNOMS, NIVEAU.');
            $nbErr = count(array_filter($lignes, fn($l) => str_starts_with($l['statut'], 'err')));
            if ($nbErr) journal('Formateurs ' . $p['code'], 'liste refusée', $f['name'] . " : $nbErr ligne(s) hors modèle");
            $_SESSION['import'] = ['paroisse' => $pid, 'fichier' => $f['name'], 'lignes' => $lignes, 'refusee' => $nbErr > 0];
        } catch (Throwable $e) {
            flash($e->getMessage(), 'err');
        }
        redirect('formateur/import.php');
    }
    if (post('action') === 'appliquer' && !empty($_SESSION['import']['refusee'])) {
        flash('Cette liste est refusée : corrigez les lignes signalées dans le fichier puis renvoyez-le.', 'err');
        redirect('formateur/import.php');
    }
    if (post('action') === 'appliquer' && !empty($_SESSION['import']) && (int)$_SESSION['import']['paroisse'] === $pid) {
        $mode = post('mode') === 'remplacer' ? 'remplacer' : 'maj';
        $lignes = $_SESSION['import']['lignes'];
        $vus = [];
        $aj = $mo = $re = $pr = 0;
        db()->beginTransaction();
        foreach ($lignes as $l) {
            if (str_starts_with($l['statut'], 'err')) continue;
            if ($l['ancien_id']) {
                $vus[] = (int)$l['ancien_id'];
                if ($l['statut'] === 'prenoms') {
                    q('UPDATE membres SET prenoms = ?, niveau = ? WHERE id = ? AND paroisse_id = ?', [mb_substr($l['prenoms'], 0, 120), $l['niveau'], $l['ancien_id'], $pid]);
                    $pr++;
                } elseif ($l['statut'] === 'niveau') {
                    q('UPDATE membres SET niveau = ? WHERE id = ? AND paroisse_id = ?', [$l['niveau'], $l['ancien_id'], $pid]);
                    $mo++;
                }
            } else {
                q('INSERT INTO membres (paroisse_id, niveau, nom, prenoms, identifiant, cree_le) VALUES (?, ?, ?, ?, ?, ?)', [$pid, $l['niveau'], mb_substr($l['nom'], 0, 80), mb_substr($l['prenoms'], 0, 120), generer_identifiant($p['code'], $l['nom'], $l['prenoms']), now()]);
                $vus[] = (int)db()->lastInsertId();
                $aj++;
            }
        }
        if ($mode === 'remplacer') {
            foreach ($existants as $m) {
                if (!in_array((int)$m['id'], $vus, true)) {
                    q("UPDATE membres SET statut = 'retire' WHERE id = ?", [$m['id']]);
                    $re++;
                }
            }
        }
        db()->commit();
        journal('Formateurs ' . $p['code'], 'import liste', "$aj ajoutés, $pr prénoms complétés, $mo niveaux modifiés, $re retirés");
        unset($_SESSION['import']);
        flash("Liste mise à jour : $aj membre(s) ajouté(s) avec leur identifiant, $mo niveau(x) modifié(s)" . ($pr ? ", $pr prénom(s) complété(s)" : '') . ($re ? ", $re membre(s) retiré(s)" : '') . '.');
        redirect('formateur/import.php?fait=1');
    }
    if (post('action') === 'annuler') {
        unset($_SESSION['import']);
        redirect('formateur/import.php');
    }
}

$imp = (!empty($_SESSION['import']) && (int)$_SESSION['import']['paroisse'] === $pid) ? $_SESSION['import'] : null;
$ST = [
    'nouveau' => ['Nouveau membre', 'pill-ok'], 'niveau' => ['Niveau modifié', 'pill-info'], 'inchange' => ['Déjà inscrit', 'pill-grey'],
    'prenoms' => ['Prénoms ajoutés au membre inscrit', 'pill-info'],
    'err_nom' => ['Refusée : nom manquant', 'pill-err'], 'err_prenoms' => ['Refusée : prénoms manquants', 'pill-err'],
    'err_chiffres' => ['Refusée : chiffres dans le nom', 'pill-err'], 'err_niveau' => ['Refusée : niveau inconnu', 'pill-err'],
    'err_doublon' => ['Refusée : en double', 'pill-err'],
];
page_header('Importer la liste des membres', ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:22px">
  <a href="<?= e(url('formateur/index.php')) ?>" class="small" style="font-weight:700;text-decoration:none">← <?= e($p['nom']) ?></a>
  <div class="page-title" style="margin:0">
    <h1>Importer la liste des membres</h1>
    <p>Un fichier Excel ou CSV avec le nom, les prénoms et le niveau de chaque membre. Un clic met à jour les noms et les niveaux, et crée l’identifiant de chaque nouveau membre.</p>
  </div>

<?php if (get('fait')): ?>
  <div class="notice ok"><div><strong>Import terminé.</strong> Les identifiants des membres sont visibles dans chaque niveau, sous leur nom. <a href="<?= e(url('formateur/index.php')) ?>">Retour aux niveaux →</a></div></div>
<?php endif; ?>

<?php if (!$imp): ?>
  <section class="grid g2">
    <div class="card stack">
      <span class="kicker">Étape 1</span>
      <h2>Télécharger le modèle</h2>
      <p class="muted">Trois colonnes obligatoires : NOM, PRÉNOMS, NIVEAU. Une liste qui ne suit pas ce modèle (colonne absente, prénoms vides, niveau inconnu, nom en double) est refusée en entier, avec le motif sur chaque ligne. Niveaux acceptés : « Niveau 1 Préparatoire » (ou « N1 Prépa »), « Niveau 1 Ancienneté » (ou « N1 Anc »), « Niveau 2 » (ou « N2 »), « Niveau 3 » (ou « N3 »).</p>
      <div class="row"><a class="btn btn-ghost" href="?modele=xlsx"><?= icone('excel', 18) ?> Modèle Excel</a><a class="btn btn-ghost" href="?modele=csv">Modèle CSV</a></div>
    </div>
    <form method="post" enctype="multipart/form-data" class="card stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="analyser">
      <span class="kicker">Étape 2</span>
      <h2>Choisir le fichier</h2>
      <label class="drop"><?= icone('upload', 30) ?><span>Fichier .xlsx ou .csv (3 Mo maximum)</span><input type="file" name="fichier" accept=".xlsx,.csv" required></label>
      <div><button class="btn">Vérifier le fichier</button></div>
    </form>
  </section>
<?php else:
    $c = array_count_values(array_column($imp['lignes'], 'statut'));
    $absents = [];
    $vusIds = array_filter(array_column($imp['lignes'], 'ancien_id'));
    foreach ($existants as $m) if (!in_array($m['id'], $vusIds)) $absents[] = $m['nom'] . ' ' . $m['prenoms'];
?>
  <?php if (!empty($imp['refusee'])): $nbE = count(array_filter($imp['lignes'], fn($l) => str_starts_with($l['statut'], 'err'))); ?>
    <div class="notice err" role="alert"><?= icone('cadenas', 22) ?><div><strong>Liste refusée : <?= $nbE ?> ligne(s) ne respectent pas le modèle.</strong> Rien n’a été importé. Le motif est indiqué sur chaque ligne en rouge ci-dessous : corrigez le fichier, puis envoyez-le de nouveau.</div></div>
  <?php endif; ?>
  <form method="post" class="stack" style="gap:18px">
    <?= csrf_field() ?><input type="hidden" name="action" value="appliquer">
    <section class="card stack">
      <div class="row between"><h2>Vérifier avant d’importer · <?= e($imp['fichier']) ?></h2>
        <div class="row" style="gap:6px">
          <span class="pill pill-ok"><?= $c['nouveau'] ?? 0 ?> nouveaux</span><span class="pill pill-info"><?= $c['niveau'] ?? 0 ?> niveaux modifiés</span><span class="pill pill-grey"><?= $c['inchange'] ?? 0 ?> déjà inscrits</span><span class="pill pill-err"><?= ($c['err_nom'] ?? 0) + ($c['err_niveau'] ?? 0) ?> erreurs</span>
        </div>
      </div>
      <div class="table-wrap"><table class="t"><thead><tr><th>Ligne</th><th>Nom</th><th>Prénoms</th><th>Niveau dans le fichier</th><th>Niveau reconnu</th><th>Résultat</th></tr></thead><tbody>
        <?php foreach ($imp['lignes'] as $l): [$tl, $tc] = $ST[$l['statut']]; ?>
          <tr<?= str_starts_with($l['statut'], 'err') ? ' class="ligne-refusee"' : '' ?>><td class="muted"><?= (int)$l['ligne'] ?></td><td class="strong"><?= e($l['nom'] ?: '(vide)') ?></td><td><?= e($l['prenoms']) ?></td><td class="muted"><?= e($l['brut']) ?></td><td><?= $l['niveau'] ? e(NIVEAUX[$l['niveau']]) : '—' ?></td>
            <td><span class="pill <?= $tc ?>"><?= e($tl) ?><?= $l['statut'] === 'niveau' ? ' : ' . e(NIVEAUX_COURTS[$l['ancien_niveau']]) . ' → ' . e(NIVEAUX_COURTS[$l['niveau']]) : '' ?><?= $l['statut'] === 'err_doublon' ? ' (déjà ligne ' . (int)$l['doublon'] . ')' : '' ?></span></td></tr>
        <?php endforeach; ?>
      </tbody></table></div>
    </section>
    <?php if (empty($imp['refusee'])): ?>
    <section class="card stack">
      <h2>Comment mettre à jour ?</h2>
      <label class="row" style="gap:10px;font-weight:500"><input type="radio" name="mode" value="maj" checked style="width:20px;height:20px"> <span><strong>Mettre à jour (conseillé)</strong> : ajoute les nouveaux et corrige les niveaux. Les membres absents du fichier sont gardés.</span></label>
      <label class="row" style="gap:10px;font-weight:500"><input type="radio" name="mode" value="remplacer" style="width:20px;height:20px"> <span><strong>Remplacer toute la liste</strong> : les membres absents du fichier sont retirés de la paroisse<?= $absents ? ' (' . count($absents) . ' : ' . e(implode(', ', array_slice($absents, 0, 6))) . (count($absents) > 6 ? '…' : '') . ')' : '' ?>.</span></label>
      
      <div class="row"><button class="btn"><?= icone('check', 18) ?> Mettre à jour la liste</button></div>
    </section>
    <?php endif; ?>
  </form>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="annuler"><button class="btn btn-ghost btn-sm"><?= !empty($imp['refusee']) ? 'Envoyer le fichier corrigé' : 'Annuler et choisir un autre fichier' ?></button></form>
<?php endif; ?>
</main>
<?php page_footer();

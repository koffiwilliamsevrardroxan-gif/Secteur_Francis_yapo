<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$p = exiger_formateur();
verifier_blocage($p);
$pid = (int)$p['id'];

$niveau = get('n', post('n'));
if (!isset(NIVEAUX[$niveau])) redirect('formateur/index.php');
// Les formateurs ne voient que le semestre en cours
$sem = semestre_courant();
if (!$sem) redirect('formateur/index.php');
$sid = (int)$sem['id'];
$ici = 'formateur/niveau.php?n=' . $niveau . '&s=' . $sid;
$ouvert = $sem['statut'] === 'en_cours';
$etat = etat_niveau($pid, $niveau, $sid);
$qui = 'Formateurs ' . $p['code'];

function note_verrouillee(?array $c): bool
{
    return $c !== null && !$c['abs'] && $c['val'] !== null && strtotime($c['saisie_le']) < time() - VERROU_JOURS * 86400;
}

if (is_post()) {
    require_post();
    $action = post('action');
    $ms = membres_avec_notes($sid, ['paroisse' => $pid, 'niveau' => $niveau]);
    $byId = array_column($ms, null, 'id');

    if (in_array($action, ['enregistrer', 'valider', 'envoyer', 'corriger', 'ajouter', 'supprimer'], true) && !$ouvert) {
        flash('Le semestre n’est pas ouvert : aucune modification possible.', 'err');
        redirect($ici);
    }

    if ($action === 'enregistrer') {
        if (!in_array($etat, ['saisie', 'enregistre'], true)) {
            flash('Ce niveau est validé : repassez-le en saisie pour corriger.', 'warn');
            redirect($ici);
        }
        $g = $_POST['g'] ?? [];
        $erreurs = 0; $bloquees = 0; $changes = 0; $fautes = [];
        db()->beginTransaction();
        foreach ($g as $key => $cells) {
            $mid = (int)substr((string)$key, 1);
            if (!isset($byId[$mid]) || !is_array($cells)) continue;
            foreach (['I' => NB_INTERROS, 'D' => NB_DEVOIRS] as $t => $nb) {
                for ($i = 1; $i <= $nb; $i++) {
                    if (!array_key_exists($t . $i, $cells)) continue;
                    $old = $byId[$mid][$t][$i];
                    $r = parse_note((string)$cells[$t . $i]);
                    if (!$r['ok']) { $erreurs++; $fautes[] = $byId[$mid]['nom'] . ' ' . $t . $i . ' « ' . mb_substr((string)$cells[$t . $i], 0, 10) . ' »'; continue; }
                    $oldTxt = $old === null ? '' : ($old['abs'] ? 'ABS' : fmt_saisie($old['val']));
                    $newTxt = !empty($r['vide']) ? '' : (!empty($r['abs']) ? 'ABS' : fmt_saisie($r['val']));
                    if ($oldTxt === $newTxt) continue;
                    if (note_verrouillee($old)) { $bloquees++; continue; }
                    if (!empty($r['vide'])) {
                        q('DELETE FROM notes WHERE membre_id = ? AND semestre_id = ? AND type = ? AND numero = ?', [$mid, $sid, $t, $i]);
                    } elseif (!empty($r['abs'])) {
                        q('INSERT INTO notes (membre_id, semestre_id, type, numero, valeur, absent, absent_le, saisie_le) VALUES (?, ?, ?, ?, NULL, 1, ?, ?)
                           ON DUPLICATE KEY UPDATE valeur = NULL, absent = 1, absent_le = COALESCE(absent_le, VALUES(absent_le)), saisie_le = VALUES(saisie_le)', [$mid, $sid, $t, $i, date('Y-m-d'), now()]);
                    } else {
                        q('INSERT INTO notes (membre_id, semestre_id, type, numero, valeur, absent, absent_le, saisie_le) VALUES (?, ?, ?, ?, ?, 0, NULL, ?)
                           ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), absent = 0, absent_le = NULL, saisie_le = VALUES(saisie_le)', [$mid, $sid, $t, $i, $r['val'], now()]);
                    }
                    $changes++;
                    journal($qui, 'note', $byId[$mid]['identifiant'] . " $t$i " . ($oldTxt ?: '∅') . ' → ' . ($newTxt ?: '∅') . ' (' . semestre_label($sem) . ')');
                }
            }
        }
        if ($erreurs) {
            // Une seule note hors de 0–20 : rien n’est enregistré, le formateur corrige d’abord
            db()->rollBack();
            flash("Aucune note enregistrée : $erreurs valeur(s) refusée(s) (" . implode(', ', array_slice($fautes, 0, 6)) . (count($fautes) > 6 ? '…' : '') . '). Une note va de 0 à 20, 0 et 20 compris, sans nombre négatif ; ou ABS pour un absent.', 'err');
            redirect($ici);
        }
        set_etat_niveau($pid, $niveau, $sid, 'enregistre');
        db()->commit();
        $msg = $changes . ' note(s) enregistrée(s).';
        if ($bloquees) $msg .= " $bloquees note(s) verrouillée(s) (saisies il y a plus de 7 jours) n’ont pas été modifiées.";
        flash($msg, $bloquees ? 'warn' : 'ok');
        redirect($ici);
    }
    if ($action === 'valider') {
        $c = controle_niveau($ms);
        if ($etat !== 'enregistre') { flash('Enregistrez d’abord les notes.', 'warn'); redirect($ici); }
        if (!$c['ok']) { flash('Validation impossible : tous les membres doivent avoir le même nombre de notes, sans absence en attente.', 'err'); redirect($ici); }
        set_etat_niveau($pid, $niveau, $sid, 'valide');
        journal($qui, 'niveau validé', NIVEAUX[$niveau] . ' · ' . semestre_label($sem));
        flash('Niveau validé. Vous pouvez maintenant envoyer les notes aux membres.');
        redirect($ici);
    }
    if ($action === 'envoyer') {
        if ($etat !== 'valide') { flash('Validez d’abord le niveau.', 'warn'); redirect($ici); }
        set_etat_niveau($pid, $niveau, $sid, 'envoye');
        journal($qui, 'notes envoyées', NIVEAUX[$niveau] . ' · ' . semestre_label($sem));
        flash('Notes envoyées : chaque membre voit maintenant ses notes, sa moyenne et son rang dans son espace.');
        redirect($ici);
    }
    if ($action === 'corriger') {
        set_etat_niveau($pid, $niveau, $sid, 'enregistre');
        journal($qui, 'niveau repassé en saisie', NIVEAUX[$niveau] . ' · ' . semestre_label($sem));
        flash('Le niveau est repassé en saisie. Pensez à valider et envoyer à nouveau.', 'warn');
        redirect($ici);
    }
    if ($action === 'ajouter') {
        $n = 0; $refus = [];
        foreach (preg_split('/\R/', post('liste')) as $ligne) {
            $parts = preg_split('/\s+/', trim($ligne));
            if (!$parts || $parts[0] === '') continue;
            // Nom et prénoms obligatoires : une ligne sans prénom est refusée
            if (count($parts) < 2) { $refus[] = trim($ligne); continue; }
            $nom = majuscules(array_shift($parts));
            $prenoms = prenoms_propres(implode(' ', $parts));
            q('INSERT INTO membres (paroisse_id, niveau, nom, prenoms, identifiant, cree_le) VALUES (?, ?, ?, ?, ?, ?)', [$pid, $niveau, mb_substr($nom, 0, 80), mb_substr($prenoms, 0, 120), generer_identifiant($p['code'], $nom, $prenoms), now()]);
            $n++;
        }
        flash("$n membre(s) ajouté(s). Leurs identifiants ont été créés.");
        if ($refus) flash('Refusé(s), prénoms manquants : ' . implode(', ', array_slice($refus, 0, 8)) . '. Écrivez le NOM puis les prénoms sur la même ligne.', 'err');
        redirect($ici);
    }
    if ($action === 'prenoms') {
        $n = 0;
        foreach (($_POST['pr'] ?? []) as $key => $v) {
            $mid = (int)substr((string)$key, 1);
            $v = prenoms_propres((string)$v);
            if (!isset($byId[$mid]) || $v === '') continue;
            q('UPDATE membres SET prenoms = ? WHERE id = ? AND paroisse_id = ?', [mb_substr($v, 0, 120), $mid, $pid]);
            $n++;
        }
        journal($qui, 'prénoms complétés', "$n membre(s)");
        flash("Prénoms enregistrés pour $n membre(s).");
        redirect($ici);
    }
    if ($action === 'supprimer') {
        $mid = (int)post('membre');
        if (isset($byId[$mid])) {
            q('DELETE FROM membres WHERE id = ? AND paroisse_id = ?', [$mid, $pid]);
            journal($qui, 'membre supprimé', $byId[$mid]['identifiant'] . ' ' . $byId[$mid]['nom'] . ' ' . $byId[$mid]['prenoms']);
            flash('Membre supprimé.');
        }
        redirect($ici);
    }
    if ($action === 'rattrapage') {
        foreach (($_POST['r'] ?? []) as $key => $v) {
            $mid = (int)substr((string)$key, 1);
            $r = parse_note((string)$v);
            if (!isset($byId[$mid])) continue;
            if (!$r['ok'] || isset($r['abs'])) { flash('Rattrapage de ' . $byId[$mid]['nom'] . ' refusé : une note va de 0 à 20, 0 et 20 compris.', 'err'); continue; }
            if (!empty($r['vide'])) {
                q('DELETE FROM rattrapages WHERE membre_id = ? AND annee = ?', [$mid, $sem['annee']]);
            } else {
                q('INSERT INTO rattrapages (membre_id, annee, note, saisie_le) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note), saisie_le = VALUES(saisie_le)', [$mid, $sem['annee'], $r['val'], now()]);
                journal($qui, 'rattrapage', $byId[$mid]['identifiant'] . ' ' . $sem['annee'] . ' = ' . fmt_saisie($r['val']));
            }
        }
        flash('Notes de rattrapage enregistrées.');
        redirect($ici);
    }
    redirect($ici);
}

$ms = classer(membres_avec_notes($sid, ['paroisse' => $pid, 'niveau' => $niveau]));
usort($ms, fn($a, $b) => strcmp(strtoupper(sans_accents($a['nom'] . ' ' . $a['prenoms'])), strtoupper(sans_accents($b['nom'] . ' ' . $b['prenoms']))));
$ctrl = controle_niveau($ms);
$saisie = $ouvert && in_array($etat, ['saisie', 'enregistre'], true);
$imprimable = $etat === 'envoye';
$bulletins = $etat === 'envoye' && $sem['statut'] === 'cloture';

page_header(NIVEAUX[$niveau], ['zone' => 'formateur', 'actif' => 'paroisses']);
?>
<main class="wrap section stack" style="gap:20px">
  <a href="<?= e(url('formateur/index.php?s=' . $sid)) ?>" class="small" style="font-weight:700;text-decoration:none">← <?= e($p['nom']) ?></a>
  <div class="row between" style="align-items:flex-end">
    <div class="stack" style="gap:6px">
      <h1 style="font-size:2rem"><?= e(NIVEAUX[$niveau]) ?></h1>
      <div class="row" style="gap:8px"><span class="muted"><?= e(semestre_label($sem)) ?></span><?= badge_etat($etat) ?><?= $sem['statut'] === 'cloture' ? '<span class="pill pill-grey">Semestre clôturé</span>' : '' ?></div>
    </div>
    <nav class="tabs" aria-label="Niveaux">
      <?php foreach (NIVEAUX_COURTS as $c => $t): ?><a class="tab" href="<?= e(url('formateur/niveau.php?n=' . $c . '&s=' . $sid)) ?>"<?= $c === $niveau ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?>
    </nav>
  </div>

  <div class="legend">
    <span class="pill pill-info">I1 à I5 : interrogations · coef. 1</span>
    <span class="pill pill-orange">D1 à D4 : devoirs · coef. 2</span>
    <span class="pill pill-grey"><?= icone('cadenas', 12) ?> Note verrouillée 7 jours après sa saisie</span>
    <span class="pill pill-warn">ABS : 2 semaines pour rattraper, sinon 0</span>
    <span class="pill pill-grey">Classé : 2 interrogations et 1 devoir minimum</span>
    <span class="pill pill-grey">Notes de 0 à 20 (0 et 20 compris), jamais négatives</span>
  </div>

  <?php if (!$ms): ?>
    <div class="empty"><h2>Aucun membre dans ce niveau</h2><p>Ajoutez des membres ci-dessous ou importez la liste de la paroisse.</p><a class="btn" href="<?= e(url('formateur/import.php')) ?>"><?= icone('upload', 18) ?> Importer la liste</a></div>
  <?php else: ?>
  <form method="post" data-grades id="__grades">
    <?= csrf_field() ?>
    <input type="hidden" name="n" value="<?= e($niveau) ?>"><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="enregistrer">
    <div class="table-wrap">
      <table class="t grade-table">
        <thead><tr>
          <th>Nom et prénoms</th>
          <?php for ($i = 1; $i <= NB_INTERROS; $i++): ?><th class="ci" style="text-align:center">I<?= $i ?></th><?php endfor; ?>
          <?php for ($i = 1; $i <= NB_DEVOIRS; $i++): ?><th class="cd" style="text-align:center">D<?= $i ?></th><?php endfor; ?>
          <th style="text-align:center">Notes</th><th class="num">Moyenne</th><th class="num">Rang</th>
        </tr></thead>
        <tbody>
        <?php foreach ($ms as $m): $incomplet = ($ctrl['tI'] - $m['nI']) + ($ctrl['tD'] - $m['nD']) > 0 || $m['absents'] > 0; ?>
          <tr data-row>
            <td style="white-space:nowrap"><strong><?= e($m['nom']) ?></strong> <?= e($m['prenoms']) ?><br><span class="code muted small"><?= e($m['identifiant']) ?></span></td>
            <?php foreach (['I' => NB_INTERROS, 'D' => NB_DEVOIRS] as $t => $nb): for ($i = 1; $i <= $nb; $i++):
                $c = $m[$t][$i];
                $v = $c === null ? '' : ($c['abs'] ? 'ABS' : fmt_saisie($c['val']));
                $lock = !$saisie || note_verrouillee($c);
                $tip = $c && $c['abs'] ? 'Absent : rattrapage jusqu’au ' . date_fr(date('Y-m-d', strtotime($c['absent_le']) + RATTRAPAGE_JOURS * 86400)) . ', sinon 0' : ($c && note_verrouillee($c) ? 'Saisie le ' . date_fr($c['saisie_le']) . ' : verrouillée' : '');
            ?>
              <td class="<?= $t === 'I' ? 'ci' : 'cd' ?>" style="text-align:center">
                <input class="note" name="g[m<?= (int)$m['id'] ?>][<?= $t . $i ?>]" value="<?= e($v) ?>" data-type="<?= $t ?>" inputmode="decimal" maxlength="5" autocomplete="off" aria-label="<?= e($m['nom'] . ' ' . $m['prenoms'] . ' — ' . ($t === 'I' ? 'interrogation ' : 'devoir ') . $i) ?>"<?= $lock ? ' disabled' : '' ?><?= $tip ? ' title="' . e($tip) . '"' : '' ?>>
              </td>
            <?php endfor; endforeach; ?>
            <td style="text-align:center"><span class="pill <?= $incomplet ? 'pill-warn' : 'pill-ok' ?>"><?= $m['nI'] ?> I · <?= $m['nD'] ?> D<?= $m['absents'] ? ' · ' . $m['absents'] . ' ABS' : '' ?></span></td>
            <td class="num strong" data-avg><?= fmt_note($m['moyenne']) ?></td>
            <td class="num"><?= rang_label($m['rang'], $m['exaequo']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </form>

  <?php if ($saisie): ?>
    <div class="notice <?= $ctrl['ok'] ? 'ok' : 'warn' ?>">
      <div>
        <?php if ($ctrl['ok']): ?>
          <strong>Toutes les notes sont complètes</strong> : <?= $ctrl['tI'] ?> interrogation(s) et <?= $ctrl['tD'] ?> devoir(s) par membre. Le niveau peut être validé.
        <?php else: ?>
          <strong>Validation impossible pour l’instant : tout le monde doit avoir le même nombre de notes.</strong>
          Attendu : <?= $ctrl['tI'] ?> interrogation(s) et <?= $ctrl['tD'] ?> devoir(s). À compléter :
          <?= e(implode(', ', array_map(fn($x) => $x['membre']['nom'] . ' ' . $x['membre']['prenoms'] . ($x['manque'] ? ' (' . $x['manque'] . ' manquante' . ($x['manque'] > 1 ? 's' : '') . ')' : '') . ($x['absents'] ? ' (absent : en attente de rattrapage)' : ''), $ctrl['manquants']))) ?>.
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <section class="card stack">
    <h2><?= $sem['statut'] === 'cloture' ? 'Semestre clôturé : impressions' : 'Quand les notes sont remplies, dans l’ordre :' ?></h2>
    <div class="steps">
      <?php
      $st = ['saisie' => 0, 'enregistre' => 1, 'valide' => 2, 'envoye' => 3][$etat];
      $btn = function (int $n, string $titre, string $sous, string $classe, ?string $action, ?string $href = null, bool $form = false) use ($niveau, $sid) {
          $inner = '<b><span class="n">' . ($classe === 'done' ? '✓' : $n) . '</span>' . e($titre) . '</b><small>' . e($sous) . '</small>';
          if ($href && in_array($classe, ['on', 'ready'], true)) {
              return '<a class="step ' . $classe . '" href="' . e($href) . '">' . $inner . '</a>';
          }
          if ($action && in_array($classe, ['on', 'ready'], true)) {
              $f = $form ? ' form="' . $form . '"' : '';
              return '<form method="post">' . csrf_field() . '<input type="hidden" name="n" value="' . e($niveau) . '"><input type="hidden" name="s" value="' . $sid . '"><input type="hidden" name="action" value="' . e($action) . '"><button class="step ' . $classe . '">' . $inner . '</button></form>';
          }
          return '<div class="step ' . $classe . '">' . $inner . '</div>';
      };
      // 1. Enregistrer : soumet le tableau
      if ($saisie) {
          echo '<button class="step ' . ($st >= 1 ? 'ready' : 'on') . '" type="submit" form="__grades"><b><span class="n">1</span>Enregistrer</b><small>' . ($st >= 1 ? 'Enregistré · ré-enregistrer après modification' : 'Sauvegarde les notes saisies') . '</small></button>';
      } else {
          echo $btn(1, 'Enregistrer', $st >= 1 ? 'Notes enregistrées' : 'Semestre non ouvert', $st >= 1 ? 'done' : '', null);
      }
      echo $btn(2, 'Valider le niveau', $st >= 2 ? 'Niveau validé' : ($ctrl['ok'] ? 'Toutes les notes sont complètes' : 'Bloqué : notes incomplètes'), $st >= 2 ? 'done' : ($st === 1 && $ctrl['ok'] && $ouvert ? 'on' : ''), 'valider');
      echo $btn(3, 'Envoyer aux membres', $st >= 3 ? 'Envoyé : chaque membre voit ses notes' : 'Notes, moyenne et rang dans l’espace membre', $st >= 3 ? 'done' : ($st === 2 && $ouvert ? 'on' : ''), 'envoyer');
      echo $btn(4, 'Imprimer le classement', $imprimable ? 'Ouvre la fiche A4 (PDF) à afficher' : 'Après l’envoi aux membres', $imprimable ? 'ready' : '', null, url('imprimer/fiche-classement.php?n=' . $niveau . '&s=' . $sid));
      echo $btn(5, 'Imprimer les bulletins', $bulletins ? 'Un bulletin par membre (PDF)' : 'Après l’envoi et la clôture du semestre', $bulletins ? 'ready' : '', null, url('imprimer/bulletin.php?n=' . $niveau . '&s=' . $sid));
      ?>
    </div>
    <?php if ($ouvert && in_array($etat, ['valide', 'envoye'], true)): ?>
      <form method="post" data-confirm="Repasser ce niveau en saisie pour corriger des notes ?"><?= csrf_field() ?><input type="hidden" name="n" value="<?= e($niveau) ?>"><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="corriger"><button class="btn btn-ghost btn-sm">Corriger une note (repasser en saisie)</button></form>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($bulletins): ?>
  <section class="card">
    <div class="card-head"><h2>Bulletin de chaque membre</h2></div>
    <div class="chips">
      <?php foreach ($ms as $m): ?><a class="chip" href="<?= e(url('imprimer/bulletin.php?m=' . $m['id'] . '&s=' . $sid)) ?>"><?= icone('imprimer', 14) ?> <?= e($m['nom'] . ' ' . $m['prenoms']) ?></a><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php
  // Rattrapage annuel : après la clôture du semestre 2, pour les membres sous 11
  if ((int)$sem['numero'] === 2 && $sem['statut'] === 'cloture' && $ms):
      $sous = [];
      foreach ($ms as $m) { $a = annuel_membre($m, $sem['annee']); if ($a['annuelle'] !== null && $a['annuelle'] < moyenne_passage()) $sous[] = [$m, $a]; }
      if ($sous): ?>
  <section class="card stack">
    <div><h2>Rattrapage annuel</h2><p class="muted">Membres avec une moyenne annuelle inférieure à <?= fmt_saisie(moyenne_passage()) ?>. La note de rattrapage remplace la moyenne annuelle.</p></div>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="n" value="<?= e($niveau) ?>"><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="rattrapage">
      <div class="table-wrap"><table class="t"><thead><tr><th>Membre</th><th class="num">Moyenne annuelle</th><th>Note de rattrapage</th></tr></thead><tbody>
        <?php foreach ($sous as [$m, $a]): ?><tr><td class="strong"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></td><td class="num"><?= fmt_note($a['annuelle']) ?></td><td><input class="note-seule" data-sans-abs name="r[m<?= (int)$m['id'] ?>]" value="<?= e(fmt_saisie($a['rattrapage'])) ?>" inputmode="decimal" maxlength="5" autocomplete="off" style="max-width:120px" aria-label="Rattrapage de <?= e($m['nom']) ?>"></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <div><button class="btn">Enregistrer les rattrapages</button></div>
    </form>
  </section>
  <?php endif; endif; ?>

  <?php $sansPrenoms = array_values(array_filter($ms, fn($m) => trim($m['prenoms']) === '')); if ($sansPrenoms): ?>
  <form method="post" class="card stack" id="prenoms">
    <?= csrf_field() ?><input type="hidden" name="n" value="<?= e($niveau) ?>"><input type="hidden" name="action" value="prenoms">
    <div class="notice warn" style="margin:0"><div><strong><?= count($sansPrenoms) ?> membre(s) sans prénoms.</strong> Les prénoms sont obligatoires : ils sont imprimés sur les bulletins, diplômes et badges. Complétez-les ici, ou réimportez la liste de la paroisse.</div></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Nom</th><th>Identifiant</th><th>Prénoms</th></tr></thead><tbody>
      <?php foreach ($sansPrenoms as $m): ?><tr><td class="strong"><?= e($m['nom']) ?></td><td class="code small"><?= e($m['identifiant']) ?></td><td><input name="pr[m<?= (int)$m['id'] ?>]" maxlength="120" autocomplete="off" aria-label="Prénoms de <?= e($m['nom']) ?>"></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div><button class="btn">Enregistrer les prénoms</button></div>
  </form>
  <?php endif; ?>

  <?php if ($ouvert): ?>
  <section class="grid g2">
    <form method="post" class="card stack">
      <?= csrf_field() ?><input type="hidden" name="n" value="<?= e($niveau) ?>"><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="ajouter">
      <div class="row between"><h2>Ajouter des membres</h2><a class="small" href="<?= e(url('formateur/import.php')) ?>">ou importer un fichier Excel →</a></div>
      <div class="field"><label for="liste">Un membre par ligne : « NOM Prénoms » (nom et prénoms obligatoires)</label><textarea id="liste" name="liste" rows="4" placeholder="KOUAKOU Serge&#10;ASSI Marie-Claire" required></textarea></div>
      <div><button class="btn">Ajouter au niveau</button></div>
    </form>
    <?php if ($ms): ?>
    <div class="card stack">
      <h2>Supprimer un membre</h2>
      <form method="post" class="row" style="align-items:flex-end" data-confirm="Supprimer ce membre et toutes ses notes ? Cette action est définitive.">
        <?= csrf_field() ?><input type="hidden" name="n" value="<?= e($niveau) ?>"><input type="hidden" name="s" value="<?= $sid ?>"><input type="hidden" name="action" value="supprimer">
        <div class="field" style="flex:1 1 240px"><label for="sup">Membre</label><select id="sup" name="membre"><?php foreach ($ms as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-danger"><?= icone('corbeille', 16) ?> Supprimer</button>
      </form>
      <p class="muted small">Pour un renvoi (exclusion), utilisez plutôt « Servants renvoyés » : l’administrateur valide et publie.</p>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

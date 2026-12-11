<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (is_post() && isset($_POST['identifiant'])) {
    require_post();
    $cle = 'membre:' . ip();
    if (trop_de_tentatives($cle, 15)) {
        flash('Trop de tentatives. Réessayez dans 15 minutes.', 'err');
        redirect('membre.php');
    }
    $id = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', post('identifiant')));
    $m = $id ? one("SELECT * FROM membres WHERE identifiant = ? AND statut IN ('actif', 'termine')", [$id]) : null;
    if (!$m) {
        noter_echec($cle);
        flash('Identifiant inconnu. Vérifiez-le ou demandez-le à votre formateur.', 'err');
        redirect('membre.php');
    }
    session_regenerate_id(true);
    $_SESSION['membre'] = (int)$m['id'];
    redirect('membre.php');
}

$m = membre_connecte();
if (!$m) {
    page_header('Espace membre', ['actif' => 'membre']);
    ?>
    <main class="auth">
      <div class="auth-card">
        <div class="auth-top">
          <img src="<?= e(asset('assets/img/logo.jpg')) ?>" alt="" width="96" height="96" style="object-fit:contain">
          <span class="kicker">Espace membre</span>
          <h1 style="font-size:1.6rem">Consulter mes notes</h1>
          <p class="muted">Entrez l’identifiant unique remis par votre formateur.</p>
        </div>
        <form method="post">
          <?= csrf_field() ?>
          <div class="field"><label for="ident">Identifiant</label><input id="ident" name="identifiant" required autocomplete="username" placeholder="Ex. CHAKOUJ4827" style="font-size:1.2rem;letter-spacing:.08em;text-transform:uppercase" class="code"></div>
          <button class="btn">Entrer dans mon espace</button>
        </form>
      </div>
    </main>
    <?php
    page_footer();
    exit;
}

// Semestres dont les notes du niveau ont été envoyées aux membres
// (niveau de l’année : celui gardé à l’archivage, sinon le niveau actuel)
$sems = all("SELECT s.* FROM semestres s JOIN niveaux_etat ne ON ne.semestre_id = s.id AND ne.paroisse_id = ? AND ne.etat = 'envoye'
    LEFT JOIN inscriptions i ON i.membre_id = ? AND i.annee = s.annee WHERE ne.niveau = COALESCE(i.niveau, ?) ORDER BY s.annee DESC, s.numero DESC", [$m['paroisse_id'], $m['id'], $m['niveau']]);

// Distinctions : tableaux d’honneur publiés, lauréats de l’année (archivée) et diplômes remis par l’administration
$distinctions = [];
foreach (semestres() as $s) {
    if (!publie((int)$s['id'], 'honneur')) continue;
    $xs = membres_avec_notes((int)$s['id'], ['membre' => $m['id']]);
    if ($xs && ($rg = rang_laureat($xs[0], (int)$s['id']))) {
        $distinctions[] = ['type' => 'semestre', 'rang' => $rg, 'titre' => ($rg === 1 ? 'Major' : rang_label($rg)) . ' du ' . NIVEAUX[$xs[0]['niveau']], 'quand' => semestre_label($s), 'sid' => (int)$s['id']];
    }
}
foreach (all('SELECT annee FROM archives_annee ORDER BY annee DESC') as $ar) {
    foreach (bilan_annee($ar['annee'])['laureats'] as $niv => $liste) {
        foreach ($liste as $l) if ((int)$l['id'] === (int)$m['id']) {
            $distinctions[] = ['type' => 'annee', 'rang' => (int)$l['rang'], 'titre' => ($l['rang'] === 1 ? 'Major' : rang_label((int)$l['rang'])) . ' de l’année au ' . NIVEAUX[$niv], 'quand' => 'Année ' . $ar['annee'] . ' · semestres 1 et 2'];
        }
    }
}
foreach (all('SELECT * FROM diplomes WHERE membre_id = ? ORDER BY date_diplome DESC', [$m['id']]) as $d) {
    $distinctions[] = ['type' => 'diplome', 'rang' => 0, 'titre' => $d['motif'], 'quand' => 'Diplôme du ' . date_longue($d['date_diplome']), 'did' => (int)$d['id']];
}
$vue = get('v');
$sem = null;
foreach ($sems as $s) if ((string)$s['id'] === $vue) $sem = $s;
if (!$sem && $vue !== 'annee') $sem = $sems[0] ?? null;
$initiales = mb_substr($m['prenoms'], 0, 1) . mb_substr($m['nom'], 0, 1);

page_header('Mon espace', ['actif' => 'membre', 'zone' => 'membre']);
?>
<main class="wrap section stack" style="gap:22px">
  <section class="card row" style="gap:20px">
    <div style="width:84px;height:84px;border-radius:50%;background:linear-gradient(135deg,var(--sky-400),var(--blue-600));color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:800;flex:none"><?= e(mb_strtoupper($initiales)) ?></div>
    <div class="stack" style="gap:4px;flex:1 1 320px">
      <span class="muted">Bonjour,</span>
      <h1 style="font-size:1.8rem"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></h1>
      <span><?= e($m['paroisse_nom']) ?> · <?= e(NIVEAUX[$m['niveau']]) ?></span>
      <span class="muted small">Identifiant : <strong class="code" style="color:var(--ink)"><?= e($m['identifiant']) ?></strong></span>
    </div>
    <?php if ($distinctions): $d0 = $distinctions[0]; ?>
      <a class="laureat p1" style="box-shadow:none;text-decoration:none;color:inherit" href="#distinctions"><?= medaille($d0['rang'] ?: 1, 48) ?><div><strong style="color:var(--orange-600)"><?= count($distinctions) ?> distinction<?= count($distinctions) > 1 ? 's' : '' ?></strong><br><span class="small"><?= e($d0['titre']) ?></span></div></a>
    <?php endif; ?>
  </section>

  <?php if ($distinctions): ?>
  <section class="stack" id="distinctions">
    <h2>Mes tableaux d’honneur et badges</h2>
    <ul class="distinctions" role="list">
      <?php foreach ($distinctions as $d): ?>
        <li class="distinction distinction-<?= e($d['type']) ?>">
          <span class="distinction-medaille"><?= $d['rang'] ? medaille($d['rang'], 54) : icone('etoile', 34) ?></span>
          <span class="distinction-texte"><strong><?= e($d['titre']) ?></strong><span class="muted small"><?= e($d['quand']) ?></span></span>
          <span class="distinction-liens">
            <?php if ($d['type'] === 'semestre'): ?>
              <a class="btn btn-sm" href="<?= e(url('imprimer/diplome.php?s=' . $d['sid'])) ?>"><?= icone('imprimer', 14) ?> Diplôme et badge</a>
              <a class="btn btn-ghost btn-sm" href="<?= e(url('imprimer/tableau-honneur.php?s=' . $d['sid'])) ?>">Tableau d’honneur</a>
            <?php elseif ($d['type'] === 'diplome'): ?>
              <a class="btn btn-sm" href="<?= e(url('imprimer/diplome.php?d=' . $d['did'])) ?>"><?= icone('imprimer', 14) ?> Diplôme et badge</a>
            <?php else: ?>
              <span class="pill pill-info">Lauréat de l’année</span>
            <?php endif; ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

<?php if (!$sems): ?>
  <div class="empty"><h2>Pas encore de notes</h2><p>Vos notes apparaîtront ici dès que votre formateur les aura envoyées.</p></div>
<?php else: ?>
  <nav class="tabs" aria-label="Période">
    <?php foreach ($sems as $s): ?><a class="tab" href="?v=<?= (int)$s['id'] ?>"<?= $sem && (int)$sem['id'] === (int)$s['id'] ? ' aria-current="page"' : '' ?>><?= e(semestre_label($s)) ?></a><?php endforeach; ?>
    <a class="tab" href="?v=annee"<?= !$sem ? ' aria-current="page"' : '' ?>>Moyenne annuelle</a>
  </nav>

  <?php if ($sem):
      $sid = (int)$sem['id'];
      $x = membres_avec_notes($sid, ['membre' => $m['id']])[0];
      $r = rangs_membre($x, $sid);
      $rl = rang_laureat($x, $sid);
  ?>
    <section class="grid g4">
      <div class="stat" style="box-shadow:var(--shadow);border:2px solid var(--blue-500)"><span class="muted small">Moyenne</span><strong><?= fmt_note($x['moyenne']) ?></strong><span class="small">/ 20 · <?= e(mention($x['moyenne'])) ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Rang dans la paroisse</span><strong style="color:var(--navy-800)"><?= rang_label($r['paroisse'], $r['exaequo']) ?></strong><span class="small">sur <?= (int)$r['paroisse_total'] ?> au <?= e(NIVEAUX[$x['niveau']]) ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Rang dans le secteur</span><strong style="color:var(--navy-800)"><?= rang_label($r['secteur']) ?></strong><span class="small">sur <?= (int)$r['secteur_total'] ?> au <?= e(NIVEAUX[$x['niveau']]) ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Moyenne du niveau</span><strong style="color:var(--navy-800)"><?= fmt_note($r['moy_niveau']) ?></strong><span class="small">dans la paroisse</span></div>
    </section>

    <section class="card">
      <div class="card-head"><h2>Mes notes en détail</h2><span class="muted small">Interrogations coef. 1 · Devoirs coef. 2</span></div>
      <div class="table-wrap"><table class="t"><thead><tr><th>Évaluation</th><th class="num">Coef.</th><th class="num">Note / 20</th><th>Observation</th></tr></thead><tbody>
        <?php foreach (['I' => NB_INTERROS, 'D' => NB_DEVOIRS] as $t => $nb): for ($i = 1; $i <= $nb; $i++): $c = $x[$t][$i]; if ($c === null) continue; ?>
          <tr><td class="strong"><?= $t === 'I' ? 'Interrogation' : 'Devoir' ?> <?= $i ?></td><td class="num"><?= $t === 'I' ? 1 : 2 ?></td>
            <td class="num strong"><?= $c['abs'] ? '<span class="pill pill-warn">ABS</span>' : fmt_saisie($c['val']) ?></td>
            <td class="muted"><?= $c['abs'] ? 'Absent : à rattraper avant le ' . e(date_fr(date('Y-m-d', strtotime($c['absent_le']) + RATTRAPAGE_JOURS * 86400))) . ', sinon 0' : '' ?></td></tr>
        <?php endfor; endforeach; ?>
      </tbody></table></div>
    </section>

    <section class="stack">
      <h2>Mes documents à imprimer</h2>
      <div class="admin-tiles">
        <?php if ($sem['statut'] === 'cloture'): ?>
          <a class="tile" href="<?= e(url('imprimer/bulletin.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Mon bulletin</strong><span class="muted small"><?= e(semestre_label($sem)) ?></span></a>
        <?php else: ?>
          <div class="tile" style="opacity:.7"><span class="tag">PDF</span><strong>Mon bulletin</strong><span class="muted small">Disponible après la clôture du semestre</span></div>
        <?php endif; ?>
        <?php if ($rl): ?>
          <a class="tile" href="<?= e(url('imprimer/diplome.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Mon diplôme d’honneur</strong><span class="muted small"><?= rang_label($rl) ?> du <?= e(NIVEAUX[$x['niveau']]) ?> · suivi du badge</span></a>
          <a class="tile" href="<?= e(url('imprimer/badge.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Mon badge de lauréat</strong><span class="muted small">À imprimer et découper</span></a>
          <a class="tile" href="<?= e(url('imprimer/tableau-honneur.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Tableau d’honneur</strong><span class="muted small">Les 3 lauréats de chaque niveau</span></a>
        <?php endif; ?>
      </div>
    </section>
  <?php else:
      $annee = $sems[0]['annee'];
      $niveauAnnee = (string)(val('SELECT niveau FROM inscriptions WHERE membre_id = ? AND annee = ?', [$m['id'], $annee]) ?: $m['niveau']);
      $a = annuel_membre($m, $annee);
      $dec = $a['finale'] === null ? 'attente' : ($a['passe'] ? 'admis' : 'ajourne');
  ?>
    <section class="grid g4">
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Semestre 1</span><strong style="color:var(--navy-800)"><?= fmt_note($a['s1']) ?></strong></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Semestre 2</span><strong style="color:var(--navy-800)"><?= fmt_note($a['s2']) ?></strong></div>
      <div class="stat" style="box-shadow:var(--shadow);border:2px solid var(--blue-500)"><span class="muted small">Moyenne annuelle <?= e($annee) ?></span><strong><?= fmt_note($a['finale']) ?></strong><span class="small"><?= $a['rattrapage'] !== null ? 'note de rattrapage' : '(S1 + S2) ÷ 2' ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Décision</span><strong style="font-size:1.3rem;color:<?= $a['finale'] === null ? 'var(--muted)' : ($a['passe'] ? 'var(--ok)' : 'var(--err)') ?>"><?= e(libelle_decision($dec, $niveauAnnee)) ?></strong><span class="small"><?= fmt_saisie(moyenne_passage()) ?> de moyenne requis</span></div>
    </section>
    <?php if (annee_cloturee($annee)): ?>
      <a class="tile" style="max-width:340px" href="<?= e(url('imprimer/bulletin-annuel.php?a=' . urlencode($annee))) ?>"><span class="tag">PDF</span><strong>Mon bulletin annuel</strong><span class="muted small">Semestres 1 et 2 · décision finale</span></a>
    <?php endif; ?>
    <?php if ($a['passe'] && $niveauAnnee === 'N3'): ?>
      <a class="tile" style="max-width:340px" href="<?= e(url('imprimer/attestation.php?a=' . urlencode($annee))) ?>"><span class="tag">PDF</span><strong>Mon attestation de fin de formation</strong><span class="muted small">Niveau 3 réussi</span></a>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php page_footer();

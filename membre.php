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
// (le niveau d’une année passée vient de l’historique, enregistré au passage au niveau supérieur)
$sems = all("SELECT s.*, COALESCE(h.niveau, ?) AS niveau_annee FROM semestres s
    LEFT JOIN membres_historique h ON h.membre_id = ? AND h.annee = s.annee
    JOIN niveaux_etat ne ON ne.semestre_id = s.id AND ne.paroisse_id = ? AND ne.niveau = COALESCE(h.niveau, ?) AND ne.etat = 'envoye'
    ORDER BY s.annee DESC, s.numero DESC", [$m['niveau'], $m['id'], $m['paroisse_id'], $m['niveau']]);
$anneesMembre = array_values(array_unique(array_column($sems, 'annee')));
$vue = get('v');
$sem = null;
foreach ($sems as $s) if ((string)$s['id'] === $vue) $sem = $s;
if (!$sem && $vue !== 'annee') $sem = $sems[0] ?? null;
$initiales = mb_substr($m['prenoms'], 0, 1) . mb_substr($m['nom'], 0, 1);
$mActuel = $m;
if ($sem) $m['niveau'] = $sem['niveau_annee'];

page_header('Mon espace', ['actif' => 'membre', 'zone' => 'membre']);
?>
<main class="wrap section stack" style="gap:22px">
  <section class="card row" style="gap:20px">
    <div style="width:84px;height:84px;border-radius:50%;background:linear-gradient(135deg,var(--sky-400),var(--blue-600));color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:800;flex:none"><?= e(mb_strtoupper($initiales)) ?></div>
    <div class="stack" style="gap:4px;flex:1 1 320px">
      <span class="muted">Bonjour,</span>
      <h1 style="font-size:1.8rem"><?= e($m['nom'] . ' ' . $m['prenoms']) ?></h1>
      <span><?= e($m['paroisse_nom']) ?> · <?= e($mActuel['statut'] === 'termine' ? 'Formation terminée' : NIVEAUX[$mActuel['niveau']]) ?></span>
      <span class="muted small">Identifiant : <strong class="code" style="color:var(--ink)"><?= e($m['identifiant']) ?></strong></span>
    </div>
    <?php if ($sem && ($rl = rang_laureat($m, (int)$sem['id']))): ?>
      <div class="laureat p1" style="box-shadow:none"><?= medaille($rl, 48) ?><div><strong style="color:var(--orange-600)">Lauréat du secteur</strong><br><span class="small"><?= rang_label($rl) ?> du <?= e(NIVEAUX[$m['niveau']]) ?></span></div></div>
    <?php endif; ?>
  </section>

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
      $r = rangs_membre($m, $sid);
      $rl = rang_laureat($m, $sid);
  ?>
    <section class="grid g4">
      <div class="stat" style="box-shadow:var(--shadow);border:2px solid var(--blue-500)"><span class="muted small">Moyenne</span><strong><?= fmt_note($x['moyenne']) ?></strong><span class="small">/ 20 · <?= e(mention($x['moyenne'])) ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Rang dans la paroisse</span><strong style="color:var(--navy-800)"><?= rang_label($r['paroisse'], $r['exaequo']) ?></strong><span class="small">sur <?= (int)$r['paroisse_total'] ?> au <?= e(NIVEAUX[$m['niveau']]) ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Rang dans le secteur</span><strong style="color:var(--navy-800)"><?= rang_label($r['secteur']) ?></strong><span class="small">sur <?= (int)$r['secteur_total'] ?> au <?= e(NIVEAUX[$m['niveau']]) ?></span></div>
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
          <a class="tile" href="<?= e(url('imprimer/diplome.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Mon diplôme d’honneur</strong><span class="muted small"><?= rang_label($rl) ?> du <?= e(NIVEAUX[$m['niveau']]) ?></span></a>
          <a class="tile" href="<?= e(url('imprimer/badge.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Mon badge de lauréat</strong><span class="muted small">À imprimer et découper</span></a>
          <a class="tile" href="<?= e(url('imprimer/tableau-honneur.php?s=' . $sid)) ?>"><span class="tag">PDF</span><strong>Tableau d’honneur</strong><span class="muted small">Les 3 lauréats de chaque niveau</span></a>
        <?php endif; ?>
      </div>
    </section>
  <?php else:
      $annee = in_array(get('a'), $anneesMembre, true) ? get('a') : $anneesMembre[0];
      foreach ($sems as $s) if ($s['annee'] === $annee) $m['niveau'] = $s['niveau_annee'];
      $a = annuel_membre($m, $annee);
  ?>
    <?php if (count($anneesMembre) > 1): ?>
      <nav class="tabs" aria-label="Année"><?php foreach ($anneesMembre as $an): ?><a class="tab" href="?v=annee&amp;a=<?= e(urlencode($an)) ?>"<?= $an === $annee ? ' aria-current="page"' : '' ?>><?= e($an) ?></a><?php endforeach; ?></nav>
    <?php endif; ?>
    <section class="grid g4">
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Semestre 1</span><strong style="color:var(--navy-800)"><?= fmt_note($a['s1']) ?></strong></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Semestre 2</span><strong style="color:var(--navy-800)"><?= fmt_note($a['s2']) ?></strong></div>
      <div class="stat" style="box-shadow:var(--shadow);border:2px solid var(--blue-500)"><span class="muted small">Moyenne annuelle <?= e($annee) ?></span><strong><?= fmt_note($a['finale']) ?></strong><span class="small"><?= $a['rattrapage'] !== null ? 'note de rattrapage' : '(S1 + S2) ÷ 2' ?></span></div>
      <div class="stat" style="box-shadow:var(--shadow)"><span class="muted small">Décision</span><strong style="font-size:1.3rem;color:<?= $a['finale'] === null ? 'var(--muted)' : ($a['passe'] ? 'var(--ok)' : 'var(--err)') ?>"><?= $a['finale'] === null ? 'En attente' : ($a['passe'] ? ($m['niveau'] === 'N3' ? 'Formation terminée' : 'Passe au niveau supérieur') : 'Rattrapage') ?></strong><span class="small">11 de moyenne requis</span></div>
    </section>
    <?php if ($a['passe'] && $m['niveau'] === 'N3'): ?>
      <a class="tile" style="max-width:340px" href="<?= e(url('imprimer/attestation.php?a=' . urlencode($annee))) ?>"><span class="tag">PDF</span><strong>Mon attestation de fin de formation</strong><span class="muted small">Niveau 3 réussi</span></a>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php page_footer();

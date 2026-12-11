<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$annees = annees();
$annee = in_array(get('a', post('a')), $annees, true) ? get('a', post('a')) : ($annees[0] ?? '');
$vue = isset(PERIODES[get('v')]) ? get('v') : 'AN';

if (is_post() && $annee !== '') {
    require_post();
    $action = post('action');
    if ($action === 'archiver') {
        if (!annee_terminee($annee)) {
            flash('Clôturez d’abord les deux semestres de ' . $annee . ' pour archiver l’année.', 'err');
        } elseif (passage_fait($annee)) {
            flash('Les servants sont déjà passés au niveau supérieur : l’archive de ' . $annee . ' est définitive.', 'err');
        } else {
            archiver_annee($annee);
            journal('Administrateur', 'année archivée', $annee);
            flash('Année ' . $annee . ' archivée : semestre 1, semestre 2 et résultats de l’année sont enregistrés et consultables à tout moment.');
        }
    } elseif ($action === 'passage') {
        if (!archive_le($annee, 'AN')) {
            flash('Archivez d’abord l’année ' . $annee . '.', 'err');
        } elseif (passage_fait($annee)) {
            flash('Le passage au niveau supérieur de ' . $annee . ' a déjà été fait.', 'err');
        } else {
            $map = [];
            foreach (array_keys(NIVEAUX) as $c) {
                $v = post('vers_' . $c);
                $map[$c] = isset(NIVEAUX[$v]) || $v === 'termine' ? $v : $c;
            }
            $r = passer_niveau_superieur($annee, $map);
            journal('Administrateur', 'passage au niveau supérieur', $annee . ' : ' . json_encode($r));
            flash("Passage fait : {$r['monte']} servant(s) au niveau supérieur, {$r['termine']} formation(s) terminée(s), {$r['reste']} servant(s) restent à leur niveau.");
        }
    }
    redirect('admin/resultats.php?a=' . urlencode($annee) . '&v=AN');
}

page_header('Résultats et archives', ['zone' => 'admin']);
if ($annee === '') {
    echo '<main class="wrap section"><div class="empty"><h2>Aucune année de formation</h2><p>Créez une année dans « Semestres ».</p></div></main>';
    page_footer();
    exit;
}

$sems = semestres_annee($annee);
$terminee = annee_terminee($annee);
$archAn = archive_le($annee, 'AN');
$passage = passage_fait($annee);
$f = ['paroisse' => (int)get('p'), 'niveau' => isset(NIVEAUX[get('n')]) ? get('n') : '', 'decision' => isset(DECISIONS[get('d')]) ? get('d') : ''];
$tous = resultats($annee, $vue);
$liste = resultats($annee, $vue, $f);
$qs = fn(array $x = []) => http_build_query(array_filter(array_merge(['a' => $annee, 'v' => $vue, 'p' => $f['paroisse'] ?: '', 'n' => $f['niveau'], 'd' => $f['decision']], $x), fn($v) => $v !== '' && $v !== null && $v !== 0));
$u = fn(string $p) => e(url($p));
$statutSem = function (?array $s, string $k) use ($annee): string {
    if (!$s) return '<span class="pill pill-grey">Non créé</span>';
    if ($s['statut'] === 'en_cours') return '<span class="pill pill-ok">En cours</span>';
    if ($s['statut'] === 'a_venir') return '<span class="pill pill-info">À venir</span>';
    $a = archive_le($annee, $k);
    return '<span class="pill pill-grey">Clôturé</span>' . ($a ? ' <span class="pill pill-ok">' . icone('archive', 13) . ' Archivé le ' . e(date_fr($a)) . '</span>' : '');
};
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Résultats et archives', 'Les lauréats, le classement complet, les admis et les ajournés de chaque année. Chaque semestre est archivé à sa clôture ; archivez l’année après les rattrapages. Les archives restent consultables à tout moment.', 'Formation') ?>

  <form method="get" class="filters">
    <label>Année de formation<select name="a" onchange="this.form.submit()">
      <?php foreach ($annees as $an): ?><option value="<?= e($an) ?>"<?= $an === $annee ? ' selected' : '' ?>><?= e($an) ?><?= archive_le($an, 'AN') ? ' (archivée)' : '' ?></option><?php endforeach; ?>
    </select></label>
    <noscript><button class="btn btn-sm">Afficher</button></noscript>
  </form>

  <section class="grid g3">
    <div class="card stack" style="gap:8px"><strong>Semestre 1</strong><div class="row" style="gap:6px"><?= $statutSem($sems['S1'] ?? null, 'S1') ?></div></div>
    <div class="card stack" style="gap:8px"><strong>Semestre 2</strong><div class="row" style="gap:6px"><?= $statutSem($sems['S2'] ?? null, 'S2') ?></div></div>
    <div class="card stack" style="gap:8px"><strong>Année <?= e($annee) ?></strong>
      <div class="row" style="gap:6px">
        <?= $archAn ? '<span class="pill pill-ok">' . icone('archive', 13) . ' Archivée le ' . e(date_fr($archAn)) . '</span>' : ($terminee ? '<span class="pill pill-warn">À archiver</span>' : '<span class="pill pill-info">En cours</span>') ?>
        <?= $passage ? '<span class="pill pill-grey">Passage fait le ' . e(date_fr($passage['fait_le'])) . '</span>' : '' ?>
      </div>
    </div>
  </section>

  <?php if ($terminee && !$passage): ?>
  <section class="card stack">
    <div><h2><?= $archAn ? 'Mettre à jour l’archive de l’année' : 'Archiver l’année ' . e($annee) ?></h2>
      <p class="muted">Faites-le après la saisie des notes de rattrapage par les formateurs. L’archive fige le classement des deux semestres et les résultats de l’année (admis, ajournés, lauréats). Vous pouvez la refaire tant que les servants ne sont pas passés au niveau supérieur.</p></div>
    <form method="post" data-confirm="Archiver l’année <?= e($annee) ?> avec les notes actuelles ?"><?= csrf_field() ?><input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="action" value="archiver">
      <button class="btn"><?= icone('archive', 18) ?> <?= $archAn ? 'Mettre à jour l’archive' : 'Archiver l’année' ?></button></form>
  </section>
  <?php endif; ?>

  <?php if ($archAn && !$passage): ?>
  <section class="card stack">
    <div><h2>Passage au niveau supérieur</h2>
      <p class="muted">Dernière étape de l’année : les admis montent au niveau choisi ci-dessous, les ajournés et les non classés restent à leur niveau. Les résultats de <?= e($annee) ?> restent archivés avec l’ancien niveau. Cette opération ne se fait qu’une fois.</p></div>
    <form method="post" class="stack" data-confirm="Faire passer les admis de <?= e($annee) ?> au niveau supérieur ? Cette opération est définitive."><?= csrf_field() ?><input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="action" value="passage">
      <div class="row" style="gap:12px">
        <?php foreach (NIVEAUX as $c => $n): ?>
          <div class="field" style="flex:1 1 200px"><label for="v<?= $c ?>">Admis du <?= e($n) ?> vont en</label>
            <select id="v<?= $c ?>" name="vers_<?= $c ?>">
              <?php foreach (NIVEAUX as $c2 => $n2): ?><option value="<?= $c2 ?>"<?= NIVEAU_SUIVANT[$c] === $c2 ? ' selected' : '' ?>><?= e($n2) ?></option><?php endforeach; ?>
              <option value="termine"<?= NIVEAU_SUIVANT[$c] === 'termine' ? ' selected' : '' ?>>Formation terminée</option>
            </select></div>
        <?php endforeach; ?>
      </div>
      <div><button class="btn btn-ghost"><?= icone('fleche', 18) ?> Faire passer les admis</button></div>
    </form>
  </section>
  <?php endif; ?>

  <nav class="onglets" aria-label="Période">
    <?php foreach (PERIODES as $k => $lab): ?><a href="?<?= e(http_build_query(['a' => $annee, 'v' => $k])) ?>"<?= $vue === $k ? ' aria-current="page"' : '' ?>><?= e($lab) ?></a><?php endforeach; ?>
  </nav>

  <?php if (!$tous): ?>
    <div class="empty"><h2>Aucun résultat pour cette période</h2><p>Les résultats apparaissent dès que les formateurs ont saisi des notes.</p></div>
  <?php else: ?>

  <?php if ($vue === 'AN'): $bil = bilan_paroisses_annee($tous); $tot = ['total' => 0, 'admis' => 0, 'ajourne' => 0, 'incomplet' => 0]; foreach ($bil as $b) foreach ($tot as $k => $_) $tot[$k] += $b[$k]; ?>
    <?php if (!$terminee): ?><p class="flash flash-warn" style="margin:0">Résultats provisoires : les admis et les ajournés seront connus à la clôture du semestre 2.</p><?php endif; ?>
    <section class="grid g4">
      <div class="stat" style="margin:0"><strong><?= $tot['total'] ?></strong><span>servants évalués</span></div>
      <div class="stat"><strong><?= $tot['admis'] ?></strong><span>admis (moyenne ≥ <?= (int)MOYENNE_PASSAGE ?>)</span></div>
      <div class="stat"><strong><?= $tot['ajourne'] ?></strong><span>ajournés</span></div>
      <div class="stat"><strong><?= $tot['total'] - $tot['incomplet'] > 0 && $terminee ? round($tot['admis'] / max(1, $tot['total'] - $tot['incomplet']) * 100) . ' %' : '—' ?></strong><span>de réussite</span></div>
    </section>
  <?php endif; ?>

  <section class="stack">
    <h2><?= $vue === 'AN' ? 'Lauréats de l’année' : 'Lauréats du ' . e(mb_strtolower(PERIODES[$vue])) ?></h2>
    <p class="muted" style="margin:0"><?= $vue === 'AN' ? 'Les 3 meilleures moyennes annuelles de chaque niveau, dans tout le secteur.' : 'Les 3 meilleures moyennes de chaque niveau, dans tout le secteur.' ?></p>
    <div class="grid g4">
      <?php foreach (laureats($tous) as $niv => $ls): ?>
        <div class="card stack" style="gap:10px"><strong><?= e(NIVEAUX[$niv]) ?></strong>
          <?php if (!$ls): ?><span class="muted small">Pas encore de classement.</span><?php endif; ?>
          <?php foreach ($ls as $l): ?>
            <div class="row" style="gap:10px;flex-wrap:nowrap;align-items:center"><span style="flex:none;display:inline-flex"><?= medaille((int)$l['rang'], 40) ?></span><div><strong><?= e($l['nom'] . ' ' . $l['prenoms']) ?></strong><br><span class="small muted"><?= e($l['paroisse_nom']) ?> · <?= fmt_note($l['moyenne']) ?></span></div></div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="stack">
    <h2>Télécharger</h2>
    <div class="admin-tiles">
      <?php if ($vue === 'AN'): ?>
        <a class="tile" href="<?= $u('imprimer/resultats.php?' . http_build_query(['a' => $annee, 'mode' => 'decisions'])) ?>"><span class="tag">PDF</span><strong>Admis et ajournés par paroisse</strong><span class="muted small">Une page par paroisse, à signer</span></a>
        <a class="tile" href="<?= $u('imprimer/resultats.php?' . http_build_query(['a' => $annee, 'mode' => 'decisions', 'd' => 'admis'])) ?>"><span class="tag">PDF</span><strong>Liste des admis</strong><span class="muted small">Par paroisse et par niveau</span></a>
        <a class="tile" href="<?= $u('imprimer/resultats.php?' . http_build_query(['a' => $annee, 'mode' => 'decisions', 'd' => 'ajourne'])) ?>"><span class="tag">PDF</span><strong>Liste des ajournés</strong><span class="muted small">Par paroisse et par niveau</span></a>
        <a class="tile" href="<?= $u('admin/export.php?' . http_build_query(['type' => 'annee_decisions', 'a' => $annee])) ?>"><span class="tag xl">EXCEL</span><strong>Admis et ajournés par paroisse</strong><span class="muted small">Une feuille par paroisse + feuilles « Admis » et « Ajournés »</span></a>
      <?php endif; ?>
      <a class="tile" href="<?= $u('imprimer/resultats.php?' . http_build_query(['a' => $annee, 'v' => $vue, 'mode' => 'classement'])) ?>"><span class="tag">PDF</span><strong>Classement complet</strong><span class="muted small">Du premier au dernier, par niveau</span></a>
      <a class="tile" href="<?= $u('imprimer/resultats.php?' . http_build_query(['a' => $annee, 'v' => $vue, 'mode' => 'laureats'])) ?>"><span class="tag">PDF</span><strong>Tableau des lauréats</strong><span class="muted small">Les 3 premiers de chaque niveau</span></a>
      <a class="tile" href="<?= $u('admin/export.php?' . http_build_query(['type' => 'resultats', 'a' => $annee, 'v' => $vue])) ?>"><span class="tag xl">EXCEL</span><strong>Classement complet</strong><span class="muted small">Une feuille par niveau<?= $vue !== 'AN' ? ', avec les notes' : ', avec S1, S2 et rattrapage' ?></span></a>
      <?php if ($vue !== 'AN' && isset($sems[$vue])): ?>
        <a class="tile" href="<?= $u('imprimer/tableau-honneur.php?s=' . (int)$sems[$vue]['id']) ?>"><span class="tag">PDF</span><strong>Tableau d’honneur</strong><span class="muted small">Diplômes et badges dans « Impressions »</span></a>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($vue === 'AN'): ?>
  <section class="card">
    <div class="card-head"><h2>Bilan par paroisse</h2></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><th class="num">Évalués</th><th class="num">Admis</th><th class="num">Ajournés</th><th class="num">Non classés</th><th>Documents</th></tr></thead><tbody>
      <?php foreach ($bil as $pid => $b): if (!$b['total']) continue; ?>
        <tr><td class="strong"><?= e($b['nom']) ?></td><td class="num"><?= $b['total'] ?></td><td class="num strong"><?= $b['admis'] ?></td><td class="num"><?= $b['ajourne'] ?></td><td class="num"><?= $b['incomplet'] ?></td>
          <td class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/resultats.php?' . http_build_query(['a' => $annee, 'mode' => 'decisions', 'p' => $pid])) ?>"><?= icone('imprimer', 14) ?> PDF</a><a class="btn btn-ghost btn-sm" href="<?= $u('admin/export.php?' . http_build_query(['type' => 'annee_decisions', 'a' => $annee, 'p' => $pid])) ?>"><?= icone('excel', 14) ?> Excel</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>

  <section class="card stack">
    <div class="card-head"><h2>Classement complet</h2><span class="muted small"><?= count($liste) ?> servant(s)</span></div>
    <form method="get" class="filters">
      <input type="hidden" name="a" value="<?= e($annee) ?>"><input type="hidden" name="v" value="<?= e($vue) ?>">
      <label>Paroisse<select name="p" onchange="this.form.submit()"><option value="">Toutes</option><?php foreach (paroisses() as $p): ?><option value="<?= (int)$p['id'] ?>"<?= $f['paroisse'] === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></label>
      <label>Niveau<select name="n" onchange="this.form.submit()"><option value="">Tous</option><?php foreach (NIVEAUX as $c => $n): ?><option value="<?= $c ?>"<?= $f['niveau'] === $c ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></label>
      <?php if ($vue === 'AN'): ?><label>Décision<select name="d" onchange="this.form.submit()"><option value="">Toutes</option><?php foreach (DECISIONS as $c => $n): ?><option value="<?= $c ?>"<?= $f['decision'] === $c ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></label><?php endif; ?>
      <noscript><button class="btn btn-sm">Filtrer</button></noscript>
    </form>
    <div class="table-wrap"><table class="t">
      <thead><tr><th>Rang</th><th>Nom et prénoms</th><th>Paroisse</th><th>Niveau</th>
        <?php if ($vue === 'AN'): ?><th class="num">S1</th><th class="num">S2</th><th class="num">Annuelle</th><th class="num">Rattrapage</th><th>Décision</th>
        <?php else: ?><th class="num">Moyenne</th><th class="num">Rang paroisse</th><th>Mention</th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($liste as $r): ?>
        <tr><td class="strong"><?= rang_label($r['rang'], $r['exaequo']) ?></td><td><strong><?= e($r['nom']) ?></strong> <?= e($r['prenoms']) ?><br><span class="small muted"><?= e($r['identifiant']) ?></span></td><td><?= e($r['paroisse_nom']) ?></td><td><?= e(NIVEAUX_COURTS[$r['niveau']] ?? $r['niveau']) ?></td>
        <?php if ($vue === 'AN'): ?>
          <td class="num"><?= fmt_note($r['s1']) ?></td><td class="num"><?= fmt_note($r['s2']) ?></td><td class="num strong"><?= fmt_note($r['moyenne']) ?></td><td class="num"><?= fmt_note($r['rattrapage']) ?></td>
          <td><?= $r['decision'] === 'admis' ? '<span class="pill pill-ok">Admis</span>' : ($r['decision'] === 'ajourne' ? '<span class="pill pill-err">Ajourné</span>' : ($r['decision'] === 'incomplet' ? '<span class="pill pill-grey">Non classé</span>' : '<span class="pill pill-info">En attente</span>')) ?></td>
        <?php else: ?>
          <td class="num strong"><?= fmt_note($r['moyenne']) ?></td><td class="num"><?= rang_label($r['rang_paroisse']) ?></td><td><?= e($r['rang'] === null ? 'Non classé' : mention($r['moyenne'])) ?></td>
        <?php endif; ?></tr>
      <?php endforeach; ?>
      <?php if (!$liste): ?><tr><td colspan="9" class="muted">Aucun servant ne correspond à ces filtres.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <?php endif; ?>

  <p class="muted small" style="margin:0"><?= icone('calendrier', 14) ?> Les activités de cette année sont dans <a href="<?= $u('admin/activites.php?a=' . urlencode($annee)) ?>">Activités réalisées</a>.</p>
</main>
<?php page_footer();

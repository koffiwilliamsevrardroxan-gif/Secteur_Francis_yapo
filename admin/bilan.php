<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$sem = semestre((int)get('s')) ?? semestre_courant();
page_header('Bilan du semestre', ['zone' => 'admin']);
if (!$sem) { echo '<main class="wrap section"><div class="empty"><h2>Aucun semestre</h2></div></main>'; page_footer(); exit; }
$sid = (int)$sem['id'];
$tous = membres_avec_notes($sid);
$classes = array_values(array_filter($tous, fn($m) => $m['classe'] && $m['moyenne'] !== null));
$moys = array_column($classes, 'moyenne');
$moyS = $moys ? array_sum($moys) / count($moys) : null;
$reussite = $moys ? count(array_filter($moys, fn($v) => $v >= 10)) / count($moys) * 100 : null;
$nbNotes = (int)val('SELECT COUNT(*) FROM notes WHERE semestre_id = ? AND valeur IS NOT NULL', [$sid]);
$envoyes = (int)val("SELECT COUNT(*) FROM niveaux_etat WHERE semestre_id = ? AND etat = 'envoye'", [$sid]);
$cp = classement_paroisses($sid);
$tranches = ['< 8' => 0, '8 – 10' => 0, '10 – 12' => 0, '12 – 14' => 0, '14 – 16' => 0, '16 et +' => 0];
foreach ($moys as $v) {
    $k = $v < 8 ? '< 8' : ($v < 10 ? '8 – 10' : ($v < 12 ? '10 – 12' : ($v < 14 ? '12 – 14' : ($v < 16 ? '14 – 16' : '16 et +'))));
    $tranches[$k]++;
}
$maxT = max(1, max($tranches));
$parNiveau = [];
foreach (NIVEAUX as $c => $n) {
    $v = array_column(array_filter($classes, fn($m) => $m['niveau'] === $c), 'moyenne');
    $parNiveau[$c] = ['n' => count($v), 'moy' => $v ? array_sum($v) / count($v) : null, 'reu' => $v ? count(array_filter($v, fn($x) => $x >= 10)) / count($v) * 100 : null, 'top' => premiers_secteur($sid, $c, 1)];
}
$sous10 = count(array_filter($moys, fn($v) => $v < 10));
?>
<main class="wrap section stack" style="gap:22px">
  <div class="row between no-print" style="align-items:flex-end">
    <div class="page-title" style="margin:0"><span class="kicker">Bilan automatique</span><h1>Bilan du secteur — <?= e(semestre_label($sem)) ?></h1><p>Du <?= e(date_fr($sem['date_debut'])) ?> au <?= e(date_fr($sem['date_fin'])) ?> · généré le <?= date('d/m/Y à H\hi') ?></p></div>
    <div class="row"><?= select_semestre($sem) ?><button class="btn" onclick="window.print()"><?= icone('imprimer', 18) ?> Imprimer / PDF</button><a class="btn btn-ghost" href="<?= e(url('admin/export.php?type=bilan&s=' . $sid)) ?>"><?= icone('excel', 18) ?> Excel</a></div>
  </div>

  <section class="grid g4">
    <div class="stat" style="margin:0"><strong><?= count($classes) ?></strong><span>servants classés sur <?= count($tous) ?></span></div>
    <div class="stat"><strong><?= fmt_note($moyS) ?></strong><span>moyenne du secteur</span></div>
    <div class="stat"><strong><?= $reussite === null ? '—' : round($reussite) . ' %' ?></strong><span>de réussite (moyenne ≥ 10)</span></div>
    <div class="stat"><strong><?= $nbNotes ?></strong><span>notes saisies · <?= $envoyes ?>/<?= count(paroisses()) * 4 ?> niveaux envoyés</span></div>
  </section>

  <section class="card stack">
    <h2>À retenir</h2>
    <ul style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px">
      <?php if ($cp && $cp[0]['rang'] === 1): ?><li>Meilleure paroisse : <strong><?= e($cp[0]['nom']) ?></strong> avec <?= fmt_note($cp[0]['moyenne']) ?> de moyenne.</li><?php endif; ?>
      <?php foreach ($parNiveau as $c => $x): if ($x['top']): ?><li>Major du <?= e(NIVEAUX[$c]) ?> : <strong><?= e($x['top'][0]['nom'] . ' ' . $x['top'][0]['prenoms']) ?></strong> (<?= e($x['top'][0]['paroisse_nom']) ?>) avec <?= fmt_note($x['top'][0]['moyenne']) ?>.</li><?php endif; endforeach; ?>
      <?php $faible = array_filter($parNiveau, fn($x) => $x['moy'] !== null); if ($faible) { uasort($faible, fn($a, $b) => $a['moy'] <=> $b['moy']); $k = array_key_first($faible); ?><li>Niveau le plus fragile : <strong><?= e(NIVEAUX[$k]) ?></strong> (<?= fmt_note($faible[$k]['moy']) ?> de moyenne).</li><?php } ?>
      <li><strong><?= $sous10 ?></strong> servant(s) avec une moyenne inférieure à 10.</li>
    </ul>
  </section>

  <section class="grid g2" style="align-items:start">
    <figure class="card stack" style="margin:0">
      <figcaption><h2>Moyenne par paroisse</h2><span class="muted small">Moyenne des moyennes des servants classés, sur 20</span></figcaption>
      <div class="hbars">
        <?php foreach ($cp as $p): ?>
          <div class="hbar" title="<?= e($p['nom'] . ' : ' . fmt_note($p['moyenne'])) ?>"><span class="lab"><?= e($p['nom']) ?></span><div class="bar"><span style="width:<?= $p['moyenne'] !== null ? round($p['moyenne'] * 5, 1) : 0 ?>%"></span></div><strong><?= fmt_note($p['moyenne']) ?></strong></div>
        <?php endforeach; ?>
      </div>
    </figure>
    <div class="stack">
      <figure class="card stack" style="margin:0">
        <figcaption><h2>Répartition des moyennes</h2><span class="muted small">Nombre de servants par tranche · orange : sous 10</span></figcaption>
        <div class="vbars"><?php $i = 0; foreach ($tranches as $lab => $n): ?><div title="<?= e($lab . ' : ' . $n) ?>"><span><?= $n ?></span><i class="<?= $i++ < 2 ? 'low' : '' ?>" style="height:<?= round($n / $maxT * 150) ?>px"></i></div><?php endforeach; ?></div>
        <div class="vlabels"><?php foreach (array_keys($tranches) as $lab): ?><span><?= e($lab) ?></span><?php endforeach; ?></div>
      </figure>
      <figure class="card stack" style="margin:0">
        <figcaption><h2>Par niveau</h2><span class="muted small">Moyenne et taux de réussite (≥ 10)</span></figcaption>
        <?php foreach ($parNiveau as $c => $x): ?>
          <div class="stack" style="gap:4px"><div class="row between"><strong><?= e(NIVEAUX[$c]) ?></strong><span class="small muted">moyenne <strong style="color:var(--ink)"><?= fmt_note($x['moy']) ?></strong> · <?= $x['n'] ?> classés</span></div>
          <div class="bar"><span style="width:<?= $x['reu'] === null ? 0 : round($x['reu']) ?>%"></span></div><span class="small muted"><?= $x['reu'] === null ? '—' : round($x['reu']) . ' % de réussite' ?></span></div>
        <?php endforeach; ?>
      </figure>
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h2>Tableau récapitulatif des paroisses</h2></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Rang</th><th>Paroisse</th><th class="num">Classés</th><th class="num">Moyenne</th><th class="num">Réussite</th></tr></thead><tbody>
      <?php foreach ($cp as $p): ?><tr><td class="strong"><?= rang_label($p['rang'], $p['exaequo']) ?></td><td><?= e($p['nom']) ?></td><td class="num"><?= (int)$p['n'] ?> / <?= (int)$p['total'] ?></td><td class="num strong"><?= fmt_note($p['moyenne']) ?></td><td class="num"><?= $p['n'] ? round($p['reussite'] / $p['n'] * 100) . ' %' : '—' ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
</main>
<?php page_footer();

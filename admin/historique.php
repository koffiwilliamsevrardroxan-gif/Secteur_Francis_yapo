<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$tous = semestres();
$annees = array_values(array_unique(array_column($tous, 'annee')));
$fa = in_array(get('a'), $annees, true) ? get('a') : '';
$fs = (int)get('s');
$fq = in_array(get('q'), ['tous', 'honneur', 'classement'], true) ? get('q') : 'tous';
// Seuls les semestres où des notes ont été envoyées ont un classement
$liste = array_values(array_filter($tous, fn($s) => (!$fa || $s['annee'] === $fa) && (!$fs || (int)$s['id'] === $fs)
    && val("SELECT 1 FROM niveaux_etat WHERE semestre_id = ? AND etat = 'envoye' LIMIT 1", [$s['id']])));
$u = fn(string $p) => e(url($p));

page_header('Historique des résultats', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Historique des résultats', 'Tous les tableaux d’honneur et classements, semestre par semestre, avec les lauréats de chaque année. Filtrez puis imprimez en PDF.', 'Formation') ?>

  <form method="get" class="card filters">
    <label>Année<select name="a" onchange="this.form.s.value='';this.form.submit()"><option value="">Toutes</option><?php foreach ($annees as $a): ?><option<?= $a === $fa ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></label>
    <label>Semestre<select name="s"><option value="">Tous</option><?php foreach ($tous as $s): if ($fa && $s['annee'] !== $fa) continue; ?><option value="<?= (int)$s['id'] ?>"<?= (int)$s['id'] === $fs ? ' selected' : '' ?>><?= e(semestre_label($s)) ?></option><?php endforeach; ?></select></label>
    <label>Afficher<select name="q"><option value="tous">Tableau d’honneur et classement</option><option value="honneur"<?= $fq === 'honneur' ? ' selected' : '' ?>>Tableaux d’honneur</option><option value="classement"<?= $fq === 'classement' ? ' selected' : '' ?>>Classements des paroisses</option></select></label>
    <button class="btn btn-sm">Filtrer</button>
    <?php if ($fa || $fs || $fq !== 'tous'): ?><a class="btn btn-ghost btn-sm" href="<?= $u('admin/historique.php') ?>">Effacer</a><?php endif; ?>
  </form>

  <?php if (!$liste): ?>
    <div class="empty"><?= icone('journal', 40) ?><h2>Aucun résultat</h2><p>Aucun semestre ne correspond, ou aucune note n’a encore été envoyée aux membres.</p></div>
  <?php endif; ?>

  <?php foreach ($liste as $s): $sid = (int)$s['id']; ?>
    <section class="card stack historique-semestre">
      <div class="card-head" style="margin:0">
        <div><h2><?= e(semestre_label($s)) ?></h2><p class="muted small"><?= $s['statut'] === 'cloture' ? 'Clôturé le ' . e(date_fr($s['cloture_le'])) : 'Semestre en cours : résultats provisoires' ?>
          · Tableau d’honneur <?= publie($sid, 'honneur') ? 'publié' : 'non publié' ?> · Classement <?= publie($sid, 'general') ? 'publié' : 'non publié' ?></p></div>
        <div class="row" style="gap:6px">
          <?php if ($fq !== 'classement'): ?><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/tableau-honneur.php?s=' . $sid) ?>"><?= icone('imprimer', 14) ?> Tableau d’honneur PDF</a><?php endif; ?>
          <?php if ($fq !== 'honneur'): ?><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/classement.php?s=' . $sid) ?>"><?= icone('imprimer', 14) ?> Classement PDF</a><?php endif; ?>
        </div>
      </div>
      <div class="grid g2">
        <?php if ($fq !== 'classement'): ?>
        <div class="stack" style="gap:10px">
          <h3>Tableau d’honneur</h3>
          <?php foreach (NIVEAUX as $code => $nom): $top = premiers_secteur($sid, $code); ?>
            <div class="historique-niveau"><strong class="small"><?= e($nom) ?></strong>
              <?php if (!$top): ?><span class="muted small">Aucun lauréat</span><?php endif; ?>
              <?php foreach ($top as $m): ?><span class="row" style="gap:8px;flex-wrap:nowrap"><?= medaille((int)$m['rang'], 26) ?><span style="flex:1"><?= e(trim($m['nom'] . ' ' . $m['prenoms'])) ?> <span class="muted small">· <?= e($m['paroisse_nom']) ?></span></span><b><?= fmt_note($m['moyenne']) ?></b></span><?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($fq !== 'honneur'): ?>
        <div class="stack" style="gap:10px">
          <h3>Classement des paroisses</h3>
          <div class="table-wrap"><table class="t"><thead><tr><th>Rang</th><th>Paroisse</th><th class="num">Moyenne</th></tr></thead><tbody>
            <?php foreach (classement_paroisses($sid) as $p): ?><tr><td><?= e(rang_label($p['rang'], (bool)$p['exaequo'])) ?></td><td><?= e($p['nom']) ?></td><td class="num strong"><?= fmt_note($p['moyenne']) ?></td></tr><?php endforeach; ?>
          </tbody></table></div>
        </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <?php if ($fq !== 'classement'): foreach ($fa ? [$fa] : $annees as $a): $arch = one('SELECT archive_le FROM archives_annee WHERE annee = ?', [$a]); if (!$arch) continue; $b = bilan_annee($a); ?>
    <section class="card stack">
      <div class="card-head" style="margin:0"><div><h2>Lauréats de l’année <?= e($a) ?></h2><p class="muted small">Semestres 1 et 2 · archivée le <?= e(date_fr($arch['archive_le'])) ?></p></div>
        <a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/annee.php?a=' . urlencode($a) . '&part=laureats') ?>"><?= icone('imprimer', 14) ?> PDF</a></div>
      <div class="grid g4">
        <?php foreach (NIVEAUX as $code => $nom): ?>
          <div class="historique-niveau"><strong class="small"><?= e($nom) ?></strong>
            <?php foreach ($b['laureats'][$code] ?? [] as $m): ?><span class="row" style="gap:8px;flex-wrap:nowrap"><?= medaille((int)$m['rang'], 26) ?><span style="flex:1"><?= e(trim($m['nom'] . ' ' . $m['prenoms'])) ?></span><b><?= fmt_note($m['annuelle']) ?></b></span><?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; endif; ?>
</main>
<?php page_footer();

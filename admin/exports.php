<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$sem = semestre((int)get('s')) ?? semestre_courant();
page_header('Impressions et exports', ['zone' => 'admin']);
if (!$sem) { echo '<main class="wrap section"><div class="empty"><h2>Aucun semestre</h2></div></main>'; page_footer(); exit; }
$sid = (int)$sem['id'];
$u = fn(string $p) => e(url($p));
?>
<main class="wrap section stack" style="gap:24px">
  <div class="row between" style="align-items:flex-end">
    <div class="page-title" style="margin:0"><span class="kicker">Bilan, impressions et téléchargements</span><h1>Impressions et exports</h1><p>Chaque bouton ouvre un document à imprimer (enregistrez-le en PDF) ou télécharge un fichier Excel.</p></div>
    <?= select_semestre($sem) ?>
  </div>

  <p class="flash flash-info" style="margin:0"><?= icone('archive', 18) ?><span>Fin d’année : lauréats, admis et ajournés par paroisse, classement annuel et archives sont dans <a href="<?= $u('admin/resultats.php') ?>">Résultats et archives</a>. Le rapport des activités est dans <a href="<?= $u('admin/activites.php') ?>">Activités réalisées</a>.</span></p>

  <section class="stack">
    <h2>Documents à imprimer (PDF)</h2>
    <div class="admin-tiles">
      <a class="tile" href="<?= $u('admin/bilan.php?s=' . $sid) ?>"><span class="tag">PDF</span><strong>Bilan du semestre</strong><span class="muted small">Statistiques et graphiques</span></a>
      <a class="tile" href="<?= $u('imprimer/tableau-honneur.php?s=' . $sid) ?>"><span class="tag">PDF</span><strong>Tableau d’honneur</strong><span class="muted small">Les 3 lauréats par niveau</span></a>
      <a class="tile" href="<?= $u('imprimer/diplome.php?s=' . $sid) ?>"><span class="tag">PDF</span><strong>Tous les diplômes d’honneur</strong><span class="muted small">Un par lauréat</span></a>
      <a class="tile" href="<?= $u('imprimer/badge.php?s=' . $sid) ?>"><span class="tag">PDF</span><strong>Tous les badges</strong><span class="muted small">8 par page, à découper</span></a>
      <a class="tile" href="<?= $u('imprimer/attestation.php?a=' . urlencode($sem['annee'])) ?>"><span class="tag">PDF</span><strong>Attestations Niveau 3</strong><span class="muted small">Année <?= e($sem['annee']) ?> (après le semestre 2)</span></a>
      <a class="tile" href="<?= $u('imprimer/bulletin.php?s=' . $sid) ?>"><span class="tag">PDF</span><strong>Tous les bulletins du secteur</strong><span class="muted small">Par paroisse et par niveau</span></a>
    </div>
  </section>

  <section class="card stack">
    <h2>Bulletins et fiches de classement d’une paroisse</h2>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><th>Bulletins</th><th>Fiches de classement par niveau</th></tr></thead><tbody>
      <?php foreach (paroisses() as $p): ?>
        <tr><td class="strong"><?= e($p['nom']) ?></td>
          <td><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/bulletin.php?s=' . $sid . '&p=' . $p['id']) ?>"><?= icone('imprimer', 14) ?> Tous</a></td>
          <td class="row" style="gap:6px"><?php foreach (NIVEAUX_COURTS as $c => $t): ?><a class="btn btn-ghost btn-sm" href="<?= $u('imprimer/fiche-classement.php?s=' . $sid . '&p=' . $p['id'] . '&n=' . $c) ?>"><?= e($t) ?></a><?php endforeach; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>

  <section class="stack">
    <h2>Fichiers Excel (non publiés)</h2>
    <div class="admin-tiles">
      <a class="tile" href="<?= $u('admin/export.php?type=classement_niveau&s=' . $sid) ?>"><span class="tag xl">EXCEL</span><strong>Classement complet par niveau</strong><span class="muted small">Du premier au dernier, tout le secteur</span></a>
      <a class="tile" href="<?= $u('admin/export.php?type=classement_paroisse&s=' . $sid) ?>"><span class="tag xl">EXCEL</span><strong>Classement de chaque paroisse</strong><span class="muted small">Une feuille par paroisse, avec les notes</span></a>
      <a class="tile" href="<?= $u('admin/export.php?type=notes&s=' . $sid) ?>"><span class="tag xl">EXCEL</span><strong>Toutes les notes du semestre</strong><span class="muted small">I1 à I5, D1 à D4, moyenne</span></a>
      <a class="tile" href="<?= $u('admin/export.php?type=identifiants') ?>"><span class="tag xl">EXCEL</span><strong>Identifiants des membres</strong><span class="muted small">Une feuille par paroisse</span></a>
    </div>
  </section>

  <form method="get" action="<?= $u('admin/export.php') ?>" class="card stack">
    <input type="hidden" name="type" value="devoir"><input type="hidden" name="s" value="<?= $sid ?>">
    <div><h2>Notes d’une évaluation, pour le diocèse</h2><p class="muted">Classement général du secteur + une feuille par paroisse, au format Excel.</p></div>
    <div class="row" style="align-items:flex-end">
      <div class="field"><label for="ev">Évaluation</label><select id="ev" name="e"><?php for ($i = 1; $i <= NB_DEVOIRS; $i++): ?><option value="D<?= $i ?>">Devoir <?= $i ?></option><?php endfor; for ($i = 1; $i <= NB_INTERROS; $i++): ?><option value="I<?= $i ?>">Interrogation <?= $i ?></option><?php endfor; ?></select></div>
      <div class="field"><label for="nv">Niveau</label><select id="nv" name="n"><option value="">Tous les niveaux</option><?php foreach (NIVEAUX as $c => $n): ?><option value="<?= $c ?>"><?= e($n) ?></option><?php endforeach; ?></select></div>
      <button class="btn"><?= icone('excel', 18) ?> Télécharger le fichier Excel</button>
    </div>
  </form>
</main>
<?php page_footer();

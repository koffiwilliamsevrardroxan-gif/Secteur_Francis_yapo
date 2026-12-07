<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

$courant = semestre_courant();
$par = paroisses();
$bloquees = array_values(array_filter($par, fn($p) => paroisse_bloquee((int)$p['id'])));
$enAttente = (int)val("SELECT COUNT(*) FROM cahiers WHERE statut = 'en_attente'") + (int)val("SELECT COUNT(*) FROM comptes_rendus WHERE statut = 'en_attente'");
$masquees = array_filter(array_keys(SECTIONS_ACCUEIL), fn($s) => !section_visible($s));
$joursRestants = $courant ? (int)floor((strtotime($courant['date_fin']) - strtotime(date('Y-m-d'))) / 86400) : null;
page_header('Administration', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:28px">
  <?= entete_page('Tableau de bord', 'Ce qui demande votre attention aujourd’hui, puis l’avancement des notes dans chaque paroisse.', 'Administration du secteur') ?>

  <section class="alertes" aria-label="Alertes">
    <a class="alerte <?= $courant ? ($joursRestants !== null && $joursRestants <= 14 ? 'orange' : 'verte') : 'rouge' ?>" href="<?= e(url('admin/semestres.php')) ?>">
      <span class="small strong"><?= icone('calendrier', 16) ?> Semestre en cours</span>
      <strong><?= $courant ? e(semestre_label($courant)) : 'Aucun' ?></strong>
      <span class="small muted"><?= $courant ? ($joursRestants >= 0 ? 'Clôture le ' . e(date_fr($courant['date_fin'])) . ' (dans ' . $joursRestants . ' jour(s))' : 'Date de fin dépassée') : 'Ouvrez un semestre pour que les formateurs saisissent les notes.' ?></span>
    </a>
    <a class="alerte <?= $bloquees ? 'rouge' : 'verte' ?>" href="<?= e(url('admin/cahiers.php#paroisses')) ?>">
      <span class="small strong"><?= icone('cadenas', 16) ?> Paroisses bloquées</span>
      <strong><?= count($bloquees) ?></strong>
      <span class="small muted"><?= $bloquees ? e(implode(', ', array_column($bloquees, 'code'))) . ' : cahier non envoyé. Ouvrir pour débloquer.' : (blocage_actif() ? 'Tous les cahiers exigés sont envoyés.' : 'Blocage automatique désactivé.') ?></span>
    </a>
    <a class="alerte <?= $enAttente ? 'orange' : 'verte' ?>" href="<?= e(url('suivi/index.php')) ?>">
      <span class="small strong"><?= icone('cahier', 16) ?> Envois à valider</span>
      <strong><?= $enAttente ?></strong>
      <span class="small muted">Cahiers du samedi et comptes rendus en attente dans l’espace suivi.</span>
    </a>
    <a class="alerte<?= $masquees ? ' orange' : ' verte' ?>" href="<?= e(url('admin/accueil.php')) ?>">
      <span class="small strong"><?= icone('maison', 16) ?> Page d’accueil</span>
      <strong><?= count(SECTIONS_ACCUEIL) - count($masquees) ?>/<?= count(SECTIONS_ACCUEIL) ?></strong>
      <span class="small muted"><?= $masquees ? 'Section(s) masquée(s) : ' . e(implode(', ', array_map(fn($s) => SECTIONS_ACCUEIL[$s], $masquees))) . '.' : 'Toutes les sections sont affichées.' ?></span>
    </a>
  </section>

  <section class="stack" style="gap:12px">
    <h2>Raccourcis</h2>
    <div class="admin-tiles">
      <a class="tile" href="<?= e(url('admin/publications.php')) ?>"><span class="tag">Publier</span><strong>Publications</strong><span class="muted small">Classement général, tableau d’honneur, renvoyés</span></a>
      <a class="tile" href="<?= e(url('admin/exports.php')) ?>"><span class="tag xl">PDF · Excel</span><strong>Impressions et exports</strong><span class="muted small">Bulletins, diplômes, classements, notes</span></a>
      <a class="tile" href="<?= e(url('admin/nouvelles.php')) ?>"><span class="tag">Site</span><strong>Écrire une nouvelle</strong><span class="muted small">Activités et annonces de l’accueil</span></a>
      <a class="tile" href="<?= e(url('admin/bilan.php')) ?>"><span class="tag">PDF</span><strong>Bilan du semestre</strong><span class="muted small">Statistiques et graphiques</span></a>
    </div>
  </section>

  <?php if ($courant): $sid = (int)$courant['id']; if (get('s') && ($x = semestre((int)get('s')))) { $courant = $x; $sid = (int)$x['id']; } ?>
  <section class="card stack">
    <div class="card-head" style="margin:0"><div><h2>Suivi des paroisses</h2><p class="muted small"><?= e(semestre_label($courant)) ?> · où en est chaque niveau</p></div><?= select_semestre($courant) ?></div>
    <?php
    $etats = [];
    foreach (all('SELECT * FROM niveaux_etat WHERE semestre_id = ?', [$sid]) as $r) $etats[$r['paroisse_id']][$r['niveau']] = $r['etat'];
    $nb = [];
    foreach (all("SELECT paroisse_id, niveau, COUNT(*) c FROM membres WHERE statut = 'actif' GROUP BY paroisse_id, niveau") as $r) $nb[$r['paroisse_id']][$r['niveau']] = (int)$r['c'];
    ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><?php foreach (NIVEAUX_COURTS as $t): ?><th style="text-align:center"><?= e($t) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($par as $p): ?>
        <tr><td class="strong"><span class="code muted"><?= e($p['code']) ?></span> <?= e($p['nom']) ?></td>
        <?php foreach (array_keys(NIVEAUX) as $n): $c = $nb[$p['id']][$n] ?? 0; ?>
          <td style="text-align:center"><?= $c ? badge_etat($etats[$p['id']][$n] ?? 'saisie') . '<br><span class="muted small">' . $c . ' membres</span>' : '<span class="muted small">—</span>' ?></td>
        <?php endforeach; ?></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

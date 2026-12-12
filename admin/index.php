<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

if (is_post() && post('action') === 'formateurs') {
    require_post();
    $fermer = !formateurs_bloques();
    set_reglage('formateurs_bloques', $fermer ? '1' : '');
    if ($fermer) set_reglage('formateurs_bloques_motif', mb_substr(post('motif'), 0, 150));
    journal('Administrateur', $fermer ? 'espace des formateurs fermé' : 'espace des formateurs rouvert', $fermer ? post('motif') : '');
    flash($fermer ? 'Espace des formateurs fermé : plus personne n’y entre jusqu’à ce que vous le rouvriez. Les formateurs connectés ont été déconnectés.' : 'Espace des formateurs rouvert : chaque paroisse peut de nouveau s’y connecter.', $fermer ? 'warn' : 'ok');
    redirect('admin/index.php#formateurs');
}

$courant = semestre_courant();
$par = paroisses();
$bloquees = array_values(array_filter($par, fn($p) => paroisse_bloquee((int)$p['id'])));
$enAttente = (int)val("SELECT COUNT(*) FROM cahiers WHERE statut = 'en_attente'") + (int)val("SELECT COUNT(*) FROM comptes_rendus WHERE statut = 'en_attente'");
$masquees = array_filter(array_keys(SECTIONS_ACCUEIL), fn($s) => !section_visible($s));
require_once APP_DIR . '/sauvegarde.php';
$joursSauv = jours_depuis_sauvegarde();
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
    <a class="alerte <?= $joursSauv === null ? 'rouge' : ($joursSauv > 7 ? 'orange' : 'verte') ?>" href="<?= e(url('admin/sauvegarde.php')) ?>">
      <span class="small strong"><?= icone('bas', 16) ?> Sauvegarde</span>
      <strong><?= $joursSauv === null ? 'Jamais' : ($joursSauv === 0 ? 'Aujourd’hui' : 'Il y a ' . $joursSauv . ' j') ?></strong>
      <span class="small muted"><?= $joursSauv !== null && $joursSauv <= 7 ? 'Sauvegarde récente. Pensez à la refaire chaque semaine.' : 'Téléchargez une copie complète du site (base et photos).' ?></span>
    </a>
  </section>

  <?php $ferme = formateurs_bloques(); $msgSuivi = messages_non_lus('vers_suivi'); ?>
  <form method="post" class="card acces-formateurs<?= $ferme ? ' ferme' : '' ?>" id="formateurs" <?= $ferme ? '' : 'data-confirm="Fermer l’espace des formateurs ? Aucune paroisse ne pourra s’y connecter jusqu’à la réouverture."' ?>>
    <?= csrf_field() ?><input type="hidden" name="action" value="formateurs">
    <span class="acces-icone" aria-hidden="true"><?= icone($ferme ? 'cadenas' : 'deverrouiller', 26) ?></span>
    <div class="acces-texte">
      <h2><?= $ferme ? 'Espace des formateurs fermé' : 'Espace des formateurs ouvert' ?></h2>
      <p class="muted small"><?= $ferme ? 'Personne ne peut entrer dans l’espace privé des paroisses' . (reglage('formateurs_bloques_motif') ? ' (' . e((string)reglage('formateurs_bloques_motif')) . ')' : '') . '. Rouvrez-le à la reprise.' : 'Pendant les vacances, fermez-le : aucun formateur ne pourra entrer tant que vous ne le rouvrez pas.' ?></p>
      <?php if (!$ferme): ?><div class="field" style="max-width:340px"><label for="motif-fermeture">Motif affiché aux formateurs (facultatif)</label><input id="motif-fermeture" name="motif" maxlength="150" placeholder="Ex. vacances de Noël"></div><?php endif; ?>
    </div>
    <button class="btn <?= $ferme ? '' : 'btn-danger' ?>"><?= $ferme ? 'Rouvrir l’espace des formateurs' : 'Fermer l’espace des formateurs' ?></button>
  </form>

  <section class="stack" style="gap:12px">
    <h2>Raccourcis</h2>
    <div class="admin-tiles">
      <a class="tile" href="<?= e(url('admin/publications.php')) ?>"><span class="tag">Publier</span><strong>Publications</strong><span class="muted small">Classement général, tableau d’honneur, renvoyés</span></a>
      <a class="tile" href="<?= e(url('admin/exports.php')) ?>"><span class="tag xl">PDF · Excel</span><strong>Impressions et exports</strong><span class="muted small">Bulletins, diplômes, classements, notes</span></a>
      <a class="tile" href="<?= e(url('admin/nouvelles.php')) ?>"><span class="tag">Site</span><strong>Écrire une nouvelle</strong><span class="muted small">Activités et annonces de l’accueil</span></a>
      <a class="tile" href="<?= e(url('admin/bilan.php')) ?>"><span class="tag">PDF</span><strong>Bilan du semestre</strong><span class="muted small">Statistiques et graphiques</span></a>
      <a class="tile<?= $msgSuivi ? ' tile-alerte' : '' ?>" href="<?= e(url('suivi/messages.php')) ?>"><span class="tag"><?= $msgSuivi ? $msgSuivi . ' non lu(s)' : 'Messages' ?></span><strong>Messages aux paroisses</strong><span class="muted small">Écrire à toutes les paroisses ou à une seule</span></a>
      <a class="tile" href="<?= e(url('admin/fin-annee.php')) ?>"><span class="tag">Année</span><strong>Fin d’année</strong><span class="muted small">Admis, ajournés, lauréats, archivage</span></a>
      <a class="tile" href="<?= e(url('admin/diplomes.php')) ?>"><span class="tag">PDF</span><strong>Créer un diplôme</strong><span class="muted small">Diplôme suivi du badge</span></a>
      <a class="tile" href="<?= e(url('admin/historique.php')) ?>"><span class="tag">PDF</span><strong>Historique des résultats</strong><span class="muted small">Tableaux d’honneur et classements</span></a>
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

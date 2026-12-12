<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once APP_DIR . '/minizip.php';
require_once APP_DIR . '/sauvegarde.php';
exiger_admin();

if (is_post()) {
    require_post();
    envoyer_sauvegarde();
}

$derniere = reglage('derniere_sauvegarde');
$jours = jours_depuis_sauvegarde();
$nbFichiers = count(fichiers_uploads());
$nbMembres = (int)val('SELECT COUNT(*) FROM membres');
$nbNotes = (int)val('SELECT COUNT(*) FROM notes');
$nbAnnees = (int)val('SELECT COUNT(*) FROM archives_annee');
$historique = all("SELECT quand, details FROM journal WHERE action = 'sauvegarde téléchargée' ORDER BY quand DESC LIMIT 8");

page_header('Sauvegarde', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Sauvegarde du site', 'Téléchargez une copie complète du site : membres, notes, archives des années, activités et photos. Avec elle, vous pouvez tout remettre en place si un problème arrive.', 'Sécurité') ?>

  <section class="alertes" aria-label="État des sauvegardes">
    <div class="alerte <?= $jours === null ? 'rouge' : ($jours > 7 ? 'orange' : 'verte') ?>">
      <span class="small strong"><?= icone('horloge', 16) ?> Dernière sauvegarde</span>
      <strong><?= $derniere ? e(date_fr($derniere)) : 'Jamais' ?></strong>
      <span class="small muted"><?= $jours === null ? 'Aucune sauvegarde n’a encore été téléchargée.' : ($jours === 0 ? 'Aujourd’hui.' : 'Il y a ' . $jours . ' jour(s).' . ($jours > 7 ? ' Pensez à en refaire une.' : '')) ?></span>
    </div>
    <div class="alerte">
      <span class="small strong"><?= icone('utilisateur', 16) ?> Ce qui sera sauvegardé</span>
      <strong><?= $nbMembres ?> membres</strong>
      <span class="small muted"><?= $nbNotes ?> notes · <?= $nbAnnees ?> année(s) archivée(s) · <?= $nbFichiers ?> photo(s) et fichier(s)</span>
    </div>
  </section>

  <form method="post" class="card stack" style="gap:14px">
    <?= csrf_field() ?>
    <h2>Télécharger une sauvegarde</h2>
    <p>Vous recevez un fichier <b>.zip</b> qui contient :</p>
    <ul class="stack" style="gap:4px;margin:0;padding-left:20px">
      <li><b>base.sql</b> : toute la base de données (membres, notes, semestres, archives et lauréats de chaque année, activités, messages, réglages) ;</li>
      <li><b>uploads/</b> : les photos et fichiers envoyés sur le site ;</li>
      <li><b>LISEZ-MOI.txt</b> : la marche à suivre pour restaurer.</li>
    </ul>
    <div><button class="btn"><?= icone('bas', 18) ?> Télécharger la sauvegarde complète</button></div>
    <p class="muted small">La préparation peut prendre quelques secondes s’il y a beaucoup de photos. Le fichier contient les données personnelles des membres : gardez-le en lieu sûr et ne le partagez pas.</p>
  </form>

  <section class="card stack" style="gap:10px">
    <h2>Quand faire une sauvegarde ?</h2>
    <ul class="stack" style="gap:4px;margin:0;padding-left:20px">
      <li>Chaque semaine pendant la saisie des notes ;</li>
      <li>avant et après une clôture de semestre, l’archivage de fin d’année ou un import de membres ;</li>
      <li>avant de changer d’hébergeur.</li>
    </ul>
    <p class="muted small">Gardez toujours deux copies : sur votre ordinateur et sur une clé USB ou un Drive privé.</p>
  </section>

  <section class="card stack" style="gap:10px">
    <h2>Restaurer une sauvegarde</h2>
    <ol class="stack" style="gap:4px;margin:0;padding-left:20px">
      <li>Ouvrez <b>phpMyAdmin</b> chez l’hébergeur, cliquez sur la base du site puis sur <b>Importer</b>.</li>
      <li>Choisissez le fichier <b>base.sql</b> de la sauvegarde et validez : les tables sont remplacées.</li>
      <li>Remplacez le dossier <b>uploads</b> du site par celui de la sauvegarde (FTP ou gestionnaire de fichiers).</li>
    </ol>
    <p class="muted small">Le site revient exactement à la date de la sauvegarde : ce qui a été saisi après est perdu.</p>
  </section>

  <?php if ($historique): ?>
  <section class="card stack" style="gap:10px">
    <h2>Sauvegardes téléchargées</h2>
    <div class="table-wrap"><table class="t"><thead><tr><th>Date</th><th>Contenu</th></tr></thead><tbody>
      <?php foreach ($historique as $h): ?><tr><td><?= e(date_fr($h['quand'], true)) ?></td><td class="small"><?= e($h['details']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>
</main>
<?php page_footer();

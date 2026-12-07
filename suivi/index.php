<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_suivi();

if (is_post()) {
    require_post();
    $a = post('action');
    if ($a === 'libre') {
        $d = post('samedi');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || (int)date('N', strtotime($d)) !== 6) {
            flash('Choisissez un samedi.', 'err');
        } else {
            q('INSERT INTO samedis_libres (samedi, paroisse_id, motif) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE motif = VALUES(motif)', [$d, (int)post('paroisse'), mb_substr(post('motif'), 0, 150) ?: null]);
            flash('Samedi ' . date_fr($d) . ' marqué sans séance : aucun cahier n’est exigé.');
        }
    } elseif ($a === 'libre_sup') {
        q('DELETE FROM samedis_libres WHERE samedi = ? AND paroisse_id = ?', [post('samedi'), (int)post('paroisse')]);
        flash('Samedi retiré : le cahier est de nouveau exigé.', 'warn');
    } elseif ($a === 'publier') {
        $cr = one("SELECT * FROM comptes_rendus WHERE id = ? AND statut = 'approuve'", [(int)post('id')]);
        if ($cr) {
            q('UPDATE comptes_rendus SET publie_le = ? WHERE id = ?', [$cr['publie_le'] ? null : now(), $cr['id']]);
            journal(auteur_suivi(), $cr['publie_le'] ? 'activité retirée du site' : 'activité publiée sur le site', $cr['titre']);
            flash($cr['publie_le'] ? 'Activité retirée du site.' : 'Activité publiée : elle apparaît sur la page d’accueil.', $cr['publie_le'] ? 'warn' : 'ok');
        }
        redirect('suivi/index.php#publication');
    } elseif ($a === 'debut' && preg_match('/^\d{4}-\d{2}-\d{2}$/', post('debut'))) {
        set_reglage('cahier_debut', post('debut'));
        flash('Date de début du suivi enregistrée.');
    }
    redirect('suivi/index.php#libres');
}

$par = paroisses();
$stat = [];
foreach (all("SELECT paroisse_id, SUM(statut = 'en_attente') att, SUM(statut = 'rejete') rej, COUNT(*) n FROM comptes_rendus GROUP BY paroisse_id") as $r) $stat[$r['paroisse_id']]['cr'] = $r;
foreach (all("SELECT paroisse_id, SUM(statut = 'en_attente') att, SUM(statut = 'rejete') rej, COUNT(*) n FROM cahiers GROUP BY paroisse_id") as $r) $stat[$r['paroisse_id']]['ca'] = $r;
$libres = all('SELECT l.*, p.nom FROM samedis_libres l LEFT JOIN paroisses p ON p.id = l.paroisse_id ORDER BY l.samedi DESC');
$aPublier = all("SELECT c.*, p.nom AS paroisse_nom, (SELECT fichier FROM photos_envoyees ph WHERE ph.type = 'cr' AND ph.ref_id = c.id ORDER BY ph.id LIMIT 1) AS photo
    FROM comptes_rendus c JOIN paroisses p ON p.id = c.paroisse_id WHERE c.statut = 'approuve' ORDER BY c.publie_le IS NULL, c.date_activite DESC LIMIT 24");
$msgNonLus = messages_non_lus('vers_suivi');
$totAtt = 0;
foreach ($stat as $s) $totAtt += (int)($s['cr']['att'] ?? 0) + (int)($s['ca']['att'] ?? 0);

page_header('Suivi des paroisses', ['zone' => 'suivi']);
?>
<main class="wrap section stack" style="gap:24px">
  <div class="page-title" style="margin:0">
    <span class="kicker">Espace suivi · <?= e(auteur_suivi()) ?></span>
    <h1>Suivi des paroisses</h1>
    <p>Choisissez une paroisse pour voir ses activités et ses cahiers du samedi, les approuver ou les rejeter avec un commentaire. <?= $totAtt ? '<strong>' . $totAtt . ' envoi(s) attendent votre réponse.</strong>' : 'Tout est à jour.' ?></p>
  </div>

  <section class="suivi-grille" aria-label="Paroisses">
    <?php foreach ($par as $p):
        $cr = $stat[$p['id']]['cr'] ?? ['att' => 0, 'rej' => 0, 'n' => 0];
        $ca = $stat[$p['id']]['ca'] ?? ['att' => 0, 'rej' => 0, 'n' => 0];
        $bl = paroisse_bloquee((int)$p['id']);
        $att = (int)$cr['att'] + (int)$ca['att'];
        $etat = $bl ? 'bloquee' : ($att ? 'attente' : 'ajour');
    ?>
      <a class="suivi-carte etat-<?= $etat ?>" href="<?= e(url('suivi/paroisse.php?p=' . $p['id'])) ?>">
        <span class="suivi-carte-photo"><?= visuel_paroisse($p) ?></span>
        <span class="suivi-carte-corps">
          <strong><?= e($p['nom']) ?></strong>
          <span class="row" style="gap:6px">
            <?php if ($att): ?><span class="pill pill-orange"><?= $att ?> à traiter</span><?php endif; ?>
            <?php if ($bl): ?><span class="pill pill-err"><?= icone('cadenas', 11) ?> bloquée</span><?php endif; ?>
            <?php if (!$att && !$bl): ?><span class="pill pill-ok">À jour</span><?php endif; ?>
          </span>
          <span class="muted small"><?= (int)$cr['n'] ?> compte(s) rendu(s) · <?= (int)$ca['n'] ?> cahier(s)</span>
        </span>
        <span class="suivi-carte-fleche" aria-hidden="true"><?= icone('fleche', 18) ?></span>
      </a>
    <?php endforeach; ?>
  </section>

  <section class="stack" id="messages-raccourci">
    <a class="tile<?= $msgNonLus ? ' tile-alerte' : '' ?>" href="<?= e(url('suivi/messages.php')) ?>"><span class="tag"><?= icone('mail', 12) ?> <?= $msgNonLus ? $msgNonLus . ' non lu(s)' : 'Boîte d’échanges' ?></span><strong>Messages avec les paroisses</strong><span class="muted small">Écrire à toutes les paroisses ou à une seule, lire leurs réponses</span></a>
  </section>

  <section class="card stack" id="publication">
    <div><h2>Publication sur le site</h2><p class="muted small">Les activités approuvées que vous publiez apparaissent sur la page d’accueil, dans « Nos dernières activités » : les 4 plus récentes, mises à jour toutes seules.</p></div>
    <?php if (!$aPublier): ?><p class="muted">Aucune activité approuvée pour l’instant. Approuvez un compte rendu dans la paroisse concernée.</p><?php else: ?>
    <ul class="publication-liste" role="list">
      <?php foreach ($aPublier as $c): ?>
        <li class="<?= $c['publie_le'] ? 'publiee' : '' ?>">
          <span class="publication-photo"><?php if ($c['photo']): ?><img src="<?= e(photo_url($c['photo'], 'comptes-rendus')) ?>" alt="" loading="lazy"><?php else: ?><?= icone('photo', 22) ?><?php endif; ?></span>
          <span class="publication-texte"><strong><?= e($c['titre']) ?></strong><span class="muted small"><?= e($c['paroisse_nom']) ?> · <?= e(date_fr($c['date_activite'])) ?><?= $c['lieu'] ? ' · ' . e($c['lieu']) : '' ?></span></span>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="publier"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <?php if ($c['publie_le']): ?><span class="pill pill-ok">Sur le site</span> <button class="lien-discret">Retirer</button>
            <?php elseif ($c['photo']): ?><button class="btn btn-sm"><?= icone('maison', 14) ?> Publier</button>
            <?php else: ?><span class="muted small">Sans photo</span><?php endif; ?>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <section class="card stack" id="libres">
    <div><h2>Samedis sans séance</h2><p class="muted small">Vacances, fêtes, activité commune… : aucun cahier n’est exigé ces samedis-là, et personne n’est bloqué.</p></div>
    <form method="post" class="row" style="align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="action" value="libre">
      <div class="field"><label for="sl">Samedi</label><input id="sl" type="date" name="samedi" required></div>
      <div class="field" style="flex:1 1 220px"><label for="sp">Pour</label><select id="sp" name="paroisse"><option value="0">Tout le secteur</option><?php foreach ($par as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field" style="flex:1 1 200px"><label for="sm">Motif</label><input id="sm" name="motif" placeholder="Ex. : vacances de Noël"></div>
      <button class="btn">Ajouter</button>
    </form>
    <?php if ($libres): ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Samedi</th><th>Pour</th><th>Motif</th><th></th></tr></thead><tbody>
      <?php foreach ($libres as $l): ?><tr><td class="strong"><?= e(date_longue($l['samedi'])) ?></td><td><?= e($l['paroisse_id'] ? $l['nom'] : 'Tout le secteur') ?></td><td><?= e((string)$l['motif']) ?></td>
        <td style="text-align:right"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="libre_sup"><input type="hidden" name="samedi" value="<?= e($l['samedi']) ?>"><input type="hidden" name="paroisse" value="<?= (int)$l['paroisse_id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
    <form method="post" class="row" style="align-items:flex-end;border-top:1px solid var(--line);padding-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="debut">
      <p class="muted small" style="flex-basis:100%;margin:0">Premier samedi suivi : <strong><?= ($ps = premier_samedi_suivi()) ? e(date_longue($ps)) : 'aucun semestre en cours' ?></strong>. Pour commencer plus tôt (tests), choisissez une date passée : les samedis depuis cette date seront exigés.</p>
      <div class="field"><label for="db">Le suivi du cahier commence le</label><input id="db" type="date" name="debut" value="<?= e((string)reglage('cahier_debut', date('Y-m-d'))) ?>"></div>
      <button class="btn btn-ghost">Enregistrer</button>
    </form>
  </section>
</main>
<?php page_footer();

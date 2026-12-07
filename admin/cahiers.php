<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
exiger_admin();

if (is_post()) {
    require_post();
    $a = post('action');
    $ancre = 'regles';
    try {
        if ($a === 'regles') {
            $actif = post('blocage') === '1';
            set_reglage('cahier_blocage_actif', $actif ? '1' : '0');
            set_reglage('cahier_delai_manque', (string)max(1, min(60, (int)post('delai_manque'))));
            set_reglage('cahier_delai_rejete', (string)max(1, min(60, (int)post('delai_rejete'))));
            $msg = mb_substr(trim(post('message')), 0, 400);
            set_reglage('cahier_message_blocage', $msg === '' ? null : $msg);
            journal('Administrateur', 'règles du cahier de suivi', ($actif ? 'blocage actif' : 'blocage désactivé') . ', délais ' . (int)post('delai_manque') . ' j / ' . (int)post('delai_rejete') . ' j');
            flash($actif ? 'Règles enregistrées : le blocage automatique est actif.' : 'Règles enregistrées : le blocage automatique est désactivé, aucune paroisse n’est bloquée.');
        } elseif ($a === 'debut') {
            $ancre = 'debut';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', post('debut'))) throw new RuntimeException('Choisissez une date valide.');
            set_reglage('cahier_debut', post('debut'));
            flash('Date de début du suivi enregistrée : ' . date_fr(post('debut')) . '.');
        } elseif ($a === 'libre') {
            $ancre = 'libres';
            $d = post('samedi');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || (int)date('N', strtotime($d)) !== 6) throw new RuntimeException('Choisissez un samedi.');
            q('INSERT INTO samedis_libres (samedi, paroisse_id, motif) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE motif = VALUES(motif)', [$d, (int)post('paroisse'), mb_substr(post('motif'), 0, 150) ?: null]);
            flash('Samedi ' . date_fr($d) . ' ajouté sans séance : aucun cahier n’est exigé ce jour-là.');
        } elseif ($a === 'libre_sup') {
            $ancre = 'libres';
            q('DELETE FROM samedis_libres WHERE samedi = ? AND paroisse_id = ?', [post('samedi'), (int)post('paroisse')]);
            flash('Samedi retiré : le cahier est de nouveau exigé.', 'warn');
        } elseif ($a === 'debloquer') {
            $ancre = 'paroisses';
            $p = one('SELECT * FROM paroisses WHERE id = ?', [(int)post('id')]);
            $motif = mb_substr(trim(post('motif')), 0, 200);
            if (!$p) throw new RuntimeException('Paroisse introuvable.');
            if ($motif === '') throw new RuntimeException('Écrivez la raison du déblocage : elle est gardée dans le journal.');
            q('UPDATE paroisses SET debloque_le = ? WHERE id = ?', [now(), $p['id']]);
            journal('Administrateur', 'paroisse débloquée', $p['nom'] . ' — ' . $motif);
            flash('« ' . $p['nom'] . ' » débloquée : les samedis manqués jusqu’à aujourd’hui sont excusés.');
        }
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('admin/cahiers.php#' . $ancre);
}

$par = paroisses();
$libres = all('SELECT l.*, p.nom FROM samedis_libres l LEFT JOIN paroisses p ON p.id = l.paroisse_id ORDER BY l.samedi DESC');
$journal = all("SELECT * FROM journal WHERE action = 'paroisse débloquée' ORDER BY id DESC LIMIT 10");
page_header('Suivi des cahiers', ['zone' => 'admin']);
?>
<main class="wrap section stack" style="gap:24px">
  <?= entete_page('Suivi des cahiers', 'Chaque samedi de séance, les formateurs envoient la photo du cahier de suivi. Réglez ici les délais, le blocage de l’espace des notes et les samedis sans séance, et débloquez une paroisse si besoin.', 'Suivi', '<a class="btn btn-ghost btn-sm" href="' . e(url('suivi/index.php')) . '">' . icone('oeil', 16) . ' Ouvrir l’espace suivi</a>') ?>

  <form method="post" class="card config-groupe" id="regles">
    <?= csrf_field() ?><input type="hidden" name="action" value="regles">
    <div class="row between" style="align-items:flex-start">
      <div><h2><?= icone('cadenas', 22) ?> Blocage automatique</h2><p class="muted small">Si le cahier n’est pas envoyé dans le délai, l’espace des notes de la paroisse se ferme ; le cahier et les comptes rendus restent accessibles.</p></div>
      <label class="interrupteur"><input type="checkbox" name="blocage" value="1"<?= blocage_actif() ? ' checked' : '' ?>> Blocage actif</label>
    </div>
    <div class="reglage-grille">
      <div class="field"><label for="dm">Délai pour un cahier manqué <span class="aide">en jours après le samedi, de 1 à 60</span></label><input id="dm" type="number" name="delai_manque" min="1" max="60" value="<?= delai_cahier_manque() ?>" required></div>
      <div class="field"><label for="dr">Délai pour renvoyer un cahier rejeté <span class="aide">en jours après le rejet, de 1 à 60</span></label><input id="dr" type="number" name="delai_rejete" min="1" max="60" value="<?= delai_cahier_rejete() ?>" required></div>
    </div>
    <div class="field"><label for="mb">Message affiché aux formateurs bloqués <span class="aide">vide = message d’origine</span></label><textarea id="mb" name="message" rows="2" maxlength="400"><?= e(texte('cahier_message_blocage')) ?></textarea></div>
    <div><button class="btn"><?= icone('check', 18) ?> Enregistrer les règles</button></div>
  </form>

  <form method="post" class="card config-groupe" id="debut">
    <?= csrf_field() ?><input type="hidden" name="action" value="debut">
    <h2><?= icone('calendrier', 22) ?> Début du suivi</h2>
    <p class="muted small" style="margin-top:-8px">Premier samedi suivi : <strong><?= ($ps = premier_samedi_suivi()) ? e(date_longue($ps)) : 'aucun semestre en cours' ?></strong>. Les samedis avant cette date ne sont jamais exigés.</p>
    <div class="row" style="align-items:flex-end">
      <div class="field"><label for="db">Le suivi du cahier commence le</label><input id="db" type="date" name="debut" value="<?= e((string)reglage('cahier_debut', date('Y-m-d'))) ?>" required></div>
      <button class="btn"><?= icone('check', 18) ?> Enregistrer la date</button>
    </div>
  </form>

  <section class="card config-groupe" id="libres">
    <h2><?= icone('horloge', 22) ?> Samedis sans séance</h2>
    <p class="muted small" style="margin-top:-8px">Vacances, fêtes, activité commune… : aucun cahier n’est exigé ces samedis-là et personne n’est bloqué.</p>
    <form method="post" class="row" style="align-items:flex-end"><?= csrf_field() ?><input type="hidden" name="action" value="libre">
      <div class="field"><label for="sl">Samedi</label><input id="sl" type="date" name="samedi" required></div>
      <div class="field" style="flex:1 1 220px"><label for="sp">Pour</label><select id="sp" name="paroisse"><option value="0">Tout le secteur</option><?php foreach ($par as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
      <div class="field" style="flex:1 1 200px"><label for="sm">Motif</label><input id="sm" name="motif" maxlength="150" placeholder="Ex. : vacances de Noël"></div>
      <button class="btn"><?= icone('plus', 18) ?> Ajouter</button>
    </form>
    <?php if (!$libres): ?>
      <p class="muted small">Aucun samedi sans séance pour l’instant : tous les samedis du semestre sont exigés.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="t"><thead><tr><th>Samedi</th><th>Pour</th><th>Motif</th><th></th></tr></thead><tbody>
      <?php foreach ($libres as $l): ?><tr><td class="strong"><?= e(date_longue($l['samedi'])) ?></td><td><?= e($l['paroisse_id'] ? (string)$l['nom'] : 'Tout le secteur') ?></td><td><?= e((string)$l['motif']) ?></td>
        <td style="text-align:right"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="libre_sup"><input type="hidden" name="samedi" value="<?= e($l['samedi']) ?>"><input type="hidden" name="paroisse" value="<?= (int)$l['paroisse_id'] ?>"><button class="btn btn-danger btn-sm">Retirer</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="card config-groupe" id="paroisses">
    <h2><?= icone('deverrouiller', 22) ?> État des paroisses et déblocage</h2>
    <p class="muted small" style="margin-top:-8px">Débloquer une paroisse excuse tous ses samedis manqués jusqu’à aujourd’hui. Les samedis suivants restent exigés. La raison est gardée dans le journal.</p>
    <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><th>Situation</th><th style="min-width:280px">Débloquer</th></tr></thead><tbody>
      <?php foreach ($par as $p): $sam = samedis_paroisse((int)$p['id']);
          $bloq = array_filter($sam, fn($s) => $s['etat'] === 'bloquant');
          $ret = array_filter($sam, fn($s) => in_array($s['etat'], ['retard', 'rejete', 'manquant'], true)); ?>
        <tr>
          <td class="strong"><span class="code muted"><?= e($p['code']) ?></span> <?= e($p['nom']) ?></td>
          <td><?php if ($bloq): ?><span class="pill pill-err"><?= icone('cadenas', 11) ?> Bloquée</span> <span class="small muted"><?= count($bloq) ?> samedi(s) : <?= e(implode(', ', array_map(fn($s) => date_fr($s['samedi']), $bloq))) ?></span>
            <?php elseif ($ret): ?><span class="pill pill-warn"><?= count($ret) ?> cahier(s) en attente</span>
            <?php else: ?><span class="pill pill-ok">À jour</span><?php endif; ?>
            <?php if ($p['debloque_le']): ?><br><span class="small muted">Dernier déblocage : <?= e(date_fr($p['debloque_le'], true)) ?></span><?php endif; ?></td>
          <td><?php if ($bloq): ?>
            <form method="post" class="row" style="gap:6px;flex-wrap:nowrap" data-confirm="Débloquer cette paroisse ? Ses samedis manqués seront excusés."><?= csrf_field() ?><input type="hidden" name="action" value="debloquer"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <input name="motif" required maxlength="200" placeholder="Raison du déblocage" aria-label="Raison du déblocage de <?= e($p['nom']) ?>" style="min-width:0"><button class="btn btn-sm"><?= icone('deverrouiller', 15) ?> Débloquer</button></form>
          <?php else: ?><span class="muted small">—</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php if ($journal): ?>
      <details><summary class="small strong">Derniers déblocages (<?= count($journal) ?>)</summary>
        <ul class="small" style="margin:8px 0 0;padding-left:18px"><?php foreach ($journal as $j): ?><li><?= e(date_fr($j['quand'], true)) ?> : <?= e((string)$j['details']) ?></li><?php endforeach; ?></ul></details>
    <?php endif; ?>
  </section>
</main>
<?php page_footer();

<?php
declare(strict_types=1);

/*
 * Résultats de fin d’année, archives et passage au niveau supérieur.
 *
 * Une « période » est S1, S2 (classement d’un semestre) ou AN (résultats de l’année).
 * Tant qu’une période n’est pas archivée, ses résultats sont calculés en direct ;
 * une fois archivée, on lit la copie figée de la table archive_resultats.
 */

const PERIODES = ['S1' => 'Semestre 1', 'S2' => 'Semestre 2', 'AN' => 'Résultats de l’année'];
const DECISIONS = ['admis' => 'Admis', 'ajourne' => 'Ajourné', 'incomplet' => 'Non classé'];
const TYPES_ACTIVITE = ['Formation', 'Récollection', 'Retraite', 'Camp', 'Pèlerinage', 'Concours', 'Célébration', 'Inspection ou visite', 'Réunion', 'Sport et loisirs', 'Action de charité', 'Autre'];

/** Années de formation connues, la plus récente d’abord. */
function annees(): array
{
    return array_column(all('SELECT DISTINCT annee FROM semestres UNION SELECT DISTINCT annee FROM archives ORDER BY annee DESC'), 'annee');
}

function semestres_annee(string $annee): array
{
    $out = [];
    foreach (all('SELECT * FROM semestres WHERE annee = ? ORDER BY numero', [$annee]) as $s) {
        $out['S' . $s['numero']] = $s;
    }
    return $out;
}

function archive_le(string $annee, string $periode): ?string
{
    return val('SELECT archive_le FROM archives WHERE annee = ? AND periode = ?', [$annee, $periode]);
}

function passage_fait(string $annee): ?array
{
    return one('SELECT * FROM passages WHERE annee = ?', [$annee]);
}

/** L’année est terminée quand ses deux semestres sont clôturés. */
function annee_terminee(string $annee): bool
{
    $s = semestres_annee($annee);
    return isset($s['S1'], $s['S2']) && $s['S1']['statut'] === 'cloture' && $s['S2']['statut'] === 'cloture';
}

function decision_pour(?float $annuelle, ?float $finale): string
{
    if ($annuelle === null && $finale === null) return 'incomplet';
    return $finale !== null && $finale >= MOYENNE_PASSAGE ? 'admis' : 'ajourne';
}

/** Ajoute rang (secteur, par niveau) et rang_paroisse (paroisse + niveau) aux lignes. */
function ranger(array $rows): array
{
    $parNiveau = [];
    foreach ($rows as $r) $parNiveau[$r['niveau']][] = $r;
    $out = [];
    foreach (array_keys(NIVEAUX) as $niv) {
        if (empty($parNiveau[$niv])) continue;
        $cl = classer($parNiveau[$niv]);
        $parP = [];
        foreach ($cl as $r) $parP[$r['paroisse_id']][] = $r;
        $rp = [];
        foreach ($parP as $liste) {
            foreach (classer($liste) as $x) $rp[$x['id']] = $x['rang'];
        }
        foreach ($cl as $r) {
            $r['rang_paroisse'] = $rp[$r['id']] ?? null;
            $out[] = $r;
        }
    }
    return $out;
}

/** Résultats calculés en direct d’un semestre. */
function resultats_semestre_direct(array $sem): array
{
    $rows = [];
    foreach (membres_avec_notes((int)$sem['id']) as $m) {
        // Semestre clôturé : on ne garde que les servants qui ont au moins une note.
        if ($sem['statut'] === 'cloture' && $m['nI'] + $m['nD'] + $m['absents'] === 0) continue;
        $notes = [];
        foreach (['I' => NB_INTERROS, 'D' => NB_DEVOIRS] as $t => $nb) for ($i = 1; $i <= $nb; $i++) {
            $c = $m[$t][$i];
            $notes[$t . $i] = $c === null ? null : ($c['abs'] ? 'ABS' : $c['val']);
        }
        $rows[] = [
            'id' => (int)$m['id'], 'identifiant' => $m['identifiant'], 'nom' => $m['nom'], 'prenoms' => $m['prenoms'],
            'paroisse_id' => (int)$m['paroisse_id'], 'paroisse_code' => $m['paroisse_code'], 'paroisse_nom' => $m['paroisse_nom'],
            'niveau' => $m['niveau'], 'notes' => $notes, 'moyenne' => $m['moyenne'], 'classe' => $m['classe'] && $m['moyenne'] !== null,
            's1' => null, 's2' => null, 'rattrapage' => null, 'finale' => null, 'decision' => null,
        ];
    }
    return ranger($rows);
}

/** Résultats de l’année calculés en direct : (S1 + S2) ÷ 2, remplacée par la note de rattrapage. */
function resultats_annee_direct(string $annee): array
{
    $sems = semestres_annee($annee);
    $parSem = [];
    foreach ($sems as $k => $s) {
        foreach (resultats_semestre_direct($s) as $r) $parSem[$k][$r['id']] = $r;
    }
    $ratt = [];
    foreach (all('SELECT membre_id, note FROM rattrapages WHERE annee = ?', [$annee]) as $r) {
        $ratt[(int)$r['membre_id']] = $r['note'] === null ? null : (float)$r['note'];
    }
    $complet = annee_terminee($annee);
    $ids = array_unique(array_merge(array_keys($parSem['S1'] ?? []), array_keys($parSem['S2'] ?? [])));
    $rows = [];
    foreach ($ids as $id) {
        $base = $parSem['S2'][$id] ?? $parSem['S1'][$id];
        $s1 = isset($parSem['S1'][$id]) && $parSem['S1'][$id]['classe'] ? $parSem['S1'][$id]['moyenne'] : null;
        $s2 = isset($parSem['S2'][$id]) && $parSem['S2'][$id]['classe'] ? $parSem['S2'][$id]['moyenne'] : null;
        $annuelle = $complet && $s1 !== null && $s2 !== null ? ($s1 + $s2) / 2 : null;
        $r = $ratt[$id] ?? null;
        $finale = $r !== null ? $r : $annuelle;
        $rows[] = array_merge($base, [
            'notes' => null, 's1' => $s1, 's2' => $s2, 'moyenne' => $annuelle, 'classe' => $annuelle !== null,
            'rattrapage' => $r, 'finale' => $finale,
            'decision' => $complet ? decision_pour($annuelle, $finale) : null,
        ]);
    }
    return ranger($rows);
}

/** Lit une période archivée. */
function resultats_archives(string $annee, string $periode): array
{
    $rows = [];
    foreach (all('SELECT * FROM archive_resultats WHERE annee = ? AND periode = ? ORDER BY FIELD(niveau,\'N1P\',\'N1A\',\'N2\',\'N3\'), rang IS NULL, rang, nom, prenoms', [$annee, $periode]) as $a) {
        $f = fn($v) => $v === null ? null : (float)$v;
        $rows[] = [
            'id' => (int)($a['membre_id'] ?? 0) ?: -(int)$a['id'], 'identifiant' => $a['identifiant'], 'nom' => $a['nom'], 'prenoms' => $a['prenoms'],
            'paroisse_id' => (int)$a['paroisse_id'], 'paroisse_code' => $a['paroisse_code'], 'paroisse_nom' => $a['paroisse_nom'],
            'niveau' => $a['niveau'], 'notes' => $a['notes'] ? json_decode($a['notes'], true) : null,
            'moyenne' => $f($a['moyenne']), 'classe' => $a['rang'] !== null, 's1' => $f($a['s1']), 's2' => $f($a['s2']),
            'rattrapage' => $f($a['rattrapage']), 'finale' => $f($a['finale']), 'rang' => $a['rang'] === null ? null : (int)$a['rang'],
            'exaequo' => (bool)$a['exaequo'], 'rang_paroisse' => $a['rang_paroisse'] === null ? null : (int)$a['rang_paroisse'],
            'decision' => $a['decision'],
        ];
    }
    return $rows;
}

/**
 * Résultats d’une période, archivés si possible, sinon en direct.
 * Filtres : paroisse (id), niveau, decision.
 */
function resultats(string $annee, string $periode, array $f = []): array
{
    if (archive_le($annee, $periode)) {
        $rows = resultats_archives($annee, $periode);
    } elseif ($periode === 'AN') {
        $rows = resultats_annee_direct($annee);
    } else {
        $s = semestres_annee($annee)[$periode] ?? null;
        $rows = $s ? resultats_semestre_direct($s) : [];
    }
    return array_values(array_filter($rows, fn($r) => (empty($f['paroisse']) || (int)$r['paroisse_id'] === (int)$f['paroisse'])
        && (empty($f['niveau']) || $r['niveau'] === $f['niveau'])
        && (empty($f['decision']) || $r['decision'] === $f['decision'])));
}

/** Les n premiers de chaque niveau (lauréats). */
function laureats(array $rows, int $n = 3): array
{
    $out = [];
    foreach (array_keys(NIVEAUX) as $niv) {
        $out[$niv] = array_values(array_filter($rows, fn($r) => $r['niveau'] === $niv && $r['rang'] !== null && $r['rang'] <= $n));
    }
    return $out;
}

/** Bilan par paroisse des résultats de l’année : inscrits, admis, ajournés, non classés. */
function bilan_paroisses_annee(array $rows): array
{
    $out = [];
    foreach (paroisses() as $p) {
        $out[$p['id']] = ['nom' => $p['nom'], 'code' => $p['code'], 'total' => 0, 'admis' => 0, 'ajourne' => 0, 'incomplet' => 0, 'en_attente' => 0];
    }
    foreach ($rows as $r) {
        $pid = (int)$r['paroisse_id'];
        if (!isset($out[$pid])) $out[$pid] = ['nom' => $r['paroisse_nom'], 'code' => $r['paroisse_code'], 'total' => 0, 'admis' => 0, 'ajourne' => 0, 'incomplet' => 0, 'en_attente' => 0];
        $out[$pid]['total']++;
        $out[$pid][$r['decision'] ?? 'en_attente']++;
    }
    return $out;
}

function enregistrer_archive(string $annee, string $periode, array $rows): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('DELETE FROM archive_resultats WHERE annee = ? AND periode = ?', [$annee, $periode]);
        $st = $pdo->prepare('INSERT INTO archive_resultats (annee, periode, membre_id, identifiant, nom, prenoms, paroisse_id, paroisse_code, paroisse_nom, niveau, notes, moyenne, s1, s2, rattrapage, finale, rang, exaequo, rang_paroisse, decision)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $r2 = fn($v) => $v === null ? null : round((float)$v, 2);
        foreach ($rows as $r) {
            $st->execute([$annee, $periode, $r['id'] > 0 ? $r['id'] : null, $r['identifiant'], $r['nom'], $r['prenoms'], $r['paroisse_id'], $r['paroisse_code'], $r['paroisse_nom'], $r['niveau'],
                $r['notes'] === null ? null : json_encode($r['notes']), $r2($r['moyenne']), $r2($r['s1']), $r2($r['s2']), $r2($r['rattrapage']), $r2($r['finale']),
                $r['rang'], $r['exaequo'] ? 1 : 0, $r['rang_paroisse'], $r['decision']]);
        }
        q('INSERT INTO archives (annee, periode, archive_le) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE archive_le = VALUES(archive_le)', [$annee, $periode, now()]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Archive le classement d’un semestre clôturé (appelé à chaque clôture). */
function archiver_semestre(array $sem): void
{
    if (passage_fait($sem['annee'])) return; // les niveaux ont changé : on garde l’archive existante
    $s = semestre((int)$sem['id']);
    if (!$s || $s['statut'] !== 'cloture') return;
    enregistrer_archive($s['annee'], 'S' . $s['numero'], resultats_semestre_direct($s));
}

/** Archive toute l’année : les deux semestres et les résultats annuels (après les rattrapages). */
function archiver_annee(string $annee): void
{
    foreach (semestres_annee($annee) as $s) {
        enregistrer_archive($annee, 'S' . $s['numero'], resultats_semestre_direct($s));
    }
    // On recalcule l’année en direct, sans passer par une ancienne archive.
    q("DELETE FROM archives WHERE annee = ? AND periode = 'AN'", [$annee]);
    enregistrer_archive($annee, 'AN', resultats_annee_direct($annee));
}

/** Niveau d’un servant pendant une année donnée (historique, sinon niveau actuel). */
function niveau_membre_annee(array $m, string $annee): string
{
    return (string)(val('SELECT niveau FROM membres_historique WHERE membre_id = ? AND annee = ?', [$m['id'], $annee]) ?? $m['niveau']);
}

/** Niveau suivant par défaut ; « termine » = formation achevée (après le Niveau 3). */
const NIVEAU_SUIVANT = ['N1P' => 'N1A', 'N1A' => 'N2', 'N2' => 'N3', 'N3' => 'termine'];

/**
 * Fait passer les admis de l’année au niveau choisi. Les ajournés et non classés restent à leur niveau.
 * Garde l’ancien niveau dans membres_historique pour que les résultats passés restent justes.
 */
function passer_niveau_superieur(string $annee, array $correspondance): array
{
    $admis = resultats_archives($annee, 'AN');
    $compte = ['monte' => 0, 'termine' => 0, 'reste' => 0];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (all("SELECT id, niveau FROM membres WHERE statut = 'actif'") as $m) {
            q('INSERT IGNORE INTO membres_historique (membre_id, annee, niveau) VALUES (?, ?, ?)', [$m['id'], $annee, $m['niveau']]);
        }
        foreach ($admis as $r) {
            if ($r['decision'] !== 'admis' || $r['id'] <= 0) { $compte['reste']++; continue; }
            $cible = $correspondance[$r['niveau']] ?? '';
            if ($cible === 'termine') {
                q("UPDATE membres SET statut = 'termine' WHERE id = ? AND statut = 'actif'", [$r['id']]);
                $compte['termine']++;
            } elseif (isset(NIVEAUX[$cible]) && $cible !== $r['niveau']) {
                q("UPDATE membres SET niveau = ? WHERE id = ? AND statut = 'actif'", [$cible, $r['id']]);
                $compte['monte']++;
            } else {
                $compte['reste']++;
            }
        }
        q('INSERT INTO passages (annee, fait_le, details) VALUES (?, ?, ?)', [$annee, now(), json_encode(['correspondance' => $correspondance, 'compte' => $compte])]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $compte;
}

/* ---------- Activités réalisées ---------- */

/** Bornes d’une année de formation : du début du S1 à la fin du S2 (sinon 1er sept. → 31 août). */
function bornes_annee(string $annee): array
{
    $s = semestres_annee($annee);
    if ($s) {
        return [min(array_column($s, 'date_debut')), max(array_column($s, 'date_fin'))];
    }
    $a = (int)substr($annee, 0, 4);
    return [$a . '-09-01', ($a + 1) . '-08-31'];
}

/**
 * Activités du secteur et des paroisses (registre de l’administrateur)
 * + comptes rendus envoyés par les paroisses, sur une période.
 */
function activites_periode(string $du, string $au, array $f = []): array
{
    $w = ['a.date_debut BETWEEN ? AND ?'];
    $p = [$du, $au];
    if (($f['org'] ?? '') === 'secteur') { $w[] = 'a.paroisse_id IS NULL'; }
    elseif (!empty($f['org'])) { $w[] = 'a.paroisse_id = ?'; $p[] = (int)$f['org']; }
    if (!empty($f['type'])) { $w[] = 'a.type = ?'; $p[] = $f['type']; }
    $rows = [];
    foreach (all('SELECT a.*, pa.nom AS paroisse_nom, (SELECT COUNT(*) FROM activite_photos ph WHERE ph.activite_id = a.id) AS nb_photos
                  FROM activites a LEFT JOIN paroisses pa ON pa.id = a.paroisse_id WHERE ' . implode(' AND ', $w) . ' ORDER BY a.date_debut DESC, a.id DESC', $p) as $a) {
        $a['source'] = 'registre';
        $a['organisateur'] = $a['paroisse_nom'] ?: 'Secteur';
        $rows[] = $a;
    }
    if (!empty($f['comptes_rendus']) && (empty($f['type']) || $f['type'] === 'Compte rendu') && ($f['org'] ?? '') !== 'secteur') {
        $w = ["c.date_activite BETWEEN ? AND ?", "c.statut <> 'rejete'"];
        $p = [$du, $au];
        if (!empty($f['org'])) { $w[] = 'c.paroisse_id = ?'; $p[] = (int)$f['org']; }
        foreach (all('SELECT c.*, pa.nom AS paroisse_nom, (SELECT COUNT(*) FROM photos_envoyees ph WHERE ph.type = \'cr\' AND ph.ref_id = c.id) AS nb_photos
                      FROM comptes_rendus c JOIN paroisses pa ON pa.id = c.paroisse_id WHERE ' . implode(' AND ', $w), $p) as $c) {
            $rows[] = [
                'id' => (int)$c['id'], 'source' => 'compte_rendu', 'nom' => $c['titre'], 'type' => 'Compte rendu',
                'date_debut' => $c['date_activite'], 'date_fin' => null, 'lieu' => (string)$c['lieu'], 'paroisse_id' => $c['paroisse_id'],
                'paroisse_nom' => $c['paroisse_nom'], 'organisateur' => $c['paroisse_nom'], 'responsable' => 'Formateurs de la paroisse',
                'participants' => null, 'public_vise' => null, 'description' => $c['description'], 'bilan' => null,
                'nb_photos' => (int)$c['nb_photos'], 'statut' => $c['statut'],
            ];
        }
        usort($rows, fn($a, $b) => strcmp($b['date_debut'], $a['date_debut']));
    }
    return $rows;
}

function dates_activite(array $a): string
{
    if (!empty($a['date_fin']) && $a['date_fin'] !== $a['date_debut']) {
        return 'Du ' . date_fr($a['date_debut']) . ' au ' . date_fr($a['date_fin']);
    }
    return date_fr($a['date_debut']);
}

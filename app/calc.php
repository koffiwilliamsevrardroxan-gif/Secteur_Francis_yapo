<?php
declare(strict_types=1);

/**
 * Charge les membres actifs (filtrés) avec leurs notes d’un semestre et calcule :
 *  - I[1..5], D[1..4] : valeur (float|null), abs (bool), saisie_le
 *  - nI, nD : nombre de notes effectives ; absents : nombre d’absences en attente de rattrapage
 *  - moyenne : (Σ interros + 2 × Σ devoirs) / (nI + 2 × nD)
 *  - classe : au moins 2 interrogations et 1 devoir
 */
function membres_avec_notes(int $semestreId, array $f = []): array
{
    // Niveau de l’année du semestre : après un passage au niveau supérieur, l’historique garde l’ancien niveau.
    $annee = (string)val('SELECT annee FROM semestres WHERE id = ?', [$semestreId]);
    $p = [$annee];
    $where = ["(m.statut = 'actif' OR (m.statut = 'termine' AND h.membre_id IS NOT NULL))"];
    if (!empty($f['paroisse'])) { $where[] = 'm.paroisse_id = ?'; $p[] = (int)$f['paroisse']; }
    if (!empty($f['niveau'])) { $where[] = 'COALESCE(h.niveau, m.niveau) = ?'; $p[] = $f['niveau']; }
    if (!empty($f['membre'])) { $where[] = 'm.id = ?'; $p[] = (int)$f['membre']; }
    if (!empty($f['envoyes'])) {
        $where[] = "EXISTS (SELECT 1 FROM niveaux_etat ne WHERE ne.paroisse_id = m.paroisse_id AND ne.niveau = COALESCE(h.niveau, m.niveau) AND ne.semestre_id = ? AND ne.etat = 'envoye')";
        $p[] = $semestreId;
    }
    $membres = all('SELECT m.*, COALESCE(h.niveau, m.niveau) AS niveau, p.nom AS paroisse_nom, p.code AS paroisse_code FROM membres m JOIN paroisses p ON p.id = m.paroisse_id'
        . ' LEFT JOIN membres_historique h ON h.membre_id = m.id AND h.annee = ? WHERE '
        . implode(' AND ', $where) . ' ORDER BY m.nom, m.prenoms', $p);
    $byId = [];
    foreach ($membres as &$m) {
        $m['I'] = array_fill(1, NB_INTERROS, null);
        $m['D'] = array_fill(1, NB_DEVOIRS, null);
        $byId[$m['id']] = &$m;
    }
    unset($m);
    if ($byId) {
        $ids = implode(',', array_map('intval', array_keys($byId)));
        foreach (all("SELECT * FROM notes WHERE semestre_id = ? AND membre_id IN ($ids)", [$semestreId]) as $n) {
            $max = $n['type'] === 'I' ? NB_INTERROS : NB_DEVOIRS;
            if ($n['numero'] < 1 || $n['numero'] > $max) continue;
            $byId[$n['membre_id']][$n['type']][(int)$n['numero']] = [
                'val' => $n['valeur'] === null ? null : (float)$n['valeur'],
                'abs' => (bool)$n['absent'],
                'absent_le' => $n['absent_le'],
                'saisie_le' => $n['saisie_le'],
            ];
        }
    }
    foreach ($membres as &$m) {
        calculer_moyenne($m);
    }
    unset($m);
    return $membres;
}

function calculer_moyenne(array &$m): void
{
    $s = 0.0; $w = 0; $nI = 0; $nD = 0; $abs = 0;
    foreach ($m['I'] as $c) {
        if ($c === null) continue;
        if ($c['abs']) { $abs++; continue; }
        if ($c['val'] !== null) { $s += $c['val']; $w += 1; $nI++; }
    }
    foreach ($m['D'] as $c) {
        if ($c === null) continue;
        if ($c['abs']) { $abs++; continue; }
        if ($c['val'] !== null) { $s += COEF_DEVOIR * $c['val']; $w += COEF_DEVOIR; $nD++; }
    }
    $m['nI'] = $nI;
    $m['nD'] = $nD;
    $m['absents'] = $abs;
    $m['moyenne'] = $w ? $s / $w : null;
    $m['classe'] = $nI >= 2 && $nD >= 1;
}

/** Classe par moyenne décroissante ; ex æquo = même rang, ordre alphabétique. Ajoute rang et exaequo. */
function classer(array $membres): array
{
    $cl = array_values(array_filter($membres, fn($m) => $m['classe'] && $m['moyenne'] !== null));
    $nc = array_values(array_filter($membres, fn($m) => !($m['classe'] && $m['moyenne'] !== null)));
    usort($cl, function ($a, $b) {
        $d = round($b['moyenne'], 2) <=> round($a['moyenne'], 2);
        return $d ?: strcmp(strtoupper(sans_accents($a['nom'] . ' ' . $a['prenoms'])), strtoupper(sans_accents($b['nom'] . ' ' . $b['prenoms'])));
    });
    $rang = 0; $prev = null; $compte = [];
    foreach ($cl as $i => &$m) {
        $k = (string)round($m['moyenne'], 2);
        if ($k !== $prev) { $rang = $i + 1; $prev = $k; }
        $m['rang'] = $rang;
        $compte[$rang] = ($compte[$rang] ?? 0) + 1;
    }
    unset($m);
    foreach ($cl as &$m) {
        $m['exaequo'] = $compte[$m['rang']] > 1;
    }
    unset($m);
    foreach ($nc as &$m) {
        $m['rang'] = null;
        $m['exaequo'] = false;
    }
    unset($m);
    return array_merge($cl, $nc);
}

/** Vérifie la règle « même nombre de notes pour tous » d’un niveau. */
function controle_niveau(array $membres): array
{
    if (!$membres) {
        return ['ok' => false, 'message' => 'Aucun membre dans ce niveau.', 'manquants' => [], 'tI' => 0, 'tD' => 0];
    }
    $tI = max(array_column($membres, 'nI'));
    $tD = max(array_column($membres, 'nD'));
    $manq = [];
    foreach ($membres as $m) {
        $miss = ($tI - $m['nI']) + ($tD - $m['nD']);
        if ($miss > 0 || $m['absents'] > 0) {
            $manq[] = ['membre' => $m, 'manque' => $miss, 'absents' => $m['absents']];
        }
    }
    $ok = !$manq && ($tI + $tD) > 0;
    return ['ok' => $ok, 'manquants' => $manq, 'tI' => $tI, 'tD' => $tD];
}

function etat_niveau(int $paroisseId, string $niveau, int $semestreId): string
{
    return (string)(val('SELECT etat FROM niveaux_etat WHERE paroisse_id = ? AND niveau = ? AND semestre_id = ?', [$paroisseId, $niveau, $semestreId]) ?? 'saisie');
}

function set_etat_niveau(int $paroisseId, string $niveau, int $semestreId, string $etat): void
{
    q('INSERT INTO niveaux_etat (paroisse_id, niveau, semestre_id, etat, maj_le) VALUES (?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE etat = VALUES(etat), maj_le = VALUES(maj_le)', [$paroisseId, $niveau, $semestreId, $etat, now()]);
}

/** Les 3 premiers du secteur pour un niveau (membres classés). */
function premiers_secteur(int $semestreId, string $niveau, int $n = 3): array
{
    $cl = classer(membres_avec_notes($semestreId, ['niveau' => $niveau, 'envoyes' => true]));
    return array_values(array_filter($cl, fn($m) => $m['rang'] !== null && $m['rang'] <= $n));
}

/** Classement des paroisses : moyenne des moyennes de leurs membres classés. */
function classement_paroisses(int $semestreId): array
{
    $ms = membres_avec_notes($semestreId, ['envoyes' => true]);
    $par = [];
    foreach (paroisses() as $p) {
        $par[$p['id']] = ['id' => $p['id'], 'nom' => $p['nom'], 'prenoms' => '', 'code' => $p['code'], 'somme' => 0, 'n' => 0, 'total' => 0, 'reussite' => 0];
    }
    foreach ($ms as $m) {
        if (!isset($par[$m['paroisse_id']])) continue;
        $par[$m['paroisse_id']]['total']++;
        if ($m['classe'] && $m['moyenne'] !== null) {
            $par[$m['paroisse_id']]['somme'] += $m['moyenne'];
            $par[$m['paroisse_id']]['n']++;
            if ($m['moyenne'] >= 10) $par[$m['paroisse_id']]['reussite']++;
        }
    }
    foreach ($par as &$p) {
        $p['moyenne'] = $p['n'] ? $p['somme'] / $p['n'] : null;
        $p['classe'] = $p['n'] > 0;
    }
    unset($p);
    return classer(array_values($par));
}

/** Rang d’un membre dans sa paroisse/son niveau et dans le secteur/son niveau. */
function rangs_membre(array $m, int $semestreId): array
{
    $par = classer(membres_avec_notes($semestreId, ['paroisse' => $m['paroisse_id'], 'niveau' => $m['niveau'], 'envoyes' => true]));
    $sec = classer(membres_avec_notes($semestreId, ['niveau' => $m['niveau'], 'envoyes' => true]));
    $out = ['paroisse' => null, 'paroisse_total' => count($par), 'secteur' => null, 'secteur_total' => count($sec), 'exaequo' => false, 'moy_niveau' => null, 'max' => null, 'min' => null];
    foreach ($par as $x) {
        if ((int)$x['id'] === (int)$m['id']) { $out['paroisse'] = $x['rang']; $out['exaequo'] = $x['exaequo']; }
    }
    foreach ($sec as $x) {
        if ((int)$x['id'] === (int)$m['id']) { $out['secteur'] = $x['rang']; }
    }
    $moys = array_filter(array_column($par, 'moyenne'), fn($v) => $v !== null);
    if ($moys) {
        $out['moy_niveau'] = array_sum($moys) / count($moys);
        $out['max'] = max($moys);
        $out['min'] = min($moys);
    }
    return $out;
}

/** Moyenne annuelle d’un membre : (S1 + S2) / 2, remplacée par la note de rattrapage si elle existe. */
function annuel_membre(array $m, string $annee): array
{
    $sems = all('SELECT * FROM semestres WHERE annee = ? ORDER BY numero', [$annee]);
    $moys = [];
    foreach ($sems as $s) {
        $x = membres_avec_notes((int)$s['id'], ['membre' => $m['id']]);
        $moys[(int)$s['numero']] = $x ? $x[0]['moyenne'] : null;
    }
    $complet = isset($moys[1], $moys[2]) && $moys[1] !== null && $moys[2] !== null && count($sems) >= 2
        && $sems[1]['statut'] === 'cloture';
    $annuelle = $complet ? ($moys[1] + $moys[2]) / 2 : null;
    $ratt = val('SELECT note FROM rattrapages WHERE membre_id = ? AND annee = ?', [$m['id'], $annee]);
    $finale = $ratt !== null ? (float)$ratt : $annuelle;
    return [
        's1' => $moys[1] ?? null, 's2' => $moys[2] ?? null, 'annuelle' => $annuelle,
        'rattrapage' => $ratt !== null ? (float)$ratt : null, 'finale' => $finale, 'complet' => $complet,
        'passe' => $finale !== null && $finale >= MOYENNE_PASSAGE,
    ];
}

function publie(int $semestreId, string $type): ?string
{
    return val('SELECT publie_le FROM publications WHERE semestre_id = ? AND type = ?', [$semestreId, $type]);
}

/** Lauréat ? Renvoie le rang (1..3) dans le secteur pour son niveau si le tableau d’honneur est publié. */
function rang_laureat(array $m, int $semestreId): ?int
{
    if (!publie($semestreId, 'honneur')) {
        return null;
    }
    foreach (premiers_secteur($semestreId, $m['niveau']) as $x) {
        if ((int)$x['id'] === (int)$m['id']) {
            return (int)$x['rang'];
        }
    }
    return null;
}

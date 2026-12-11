<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/xlsx.php';

$type = get('type');
$formateur = formateur_paroisse();
if ($type === 'identifiants' && $formateur && !admin_connecte()) {
    $pids = [(int)$formateur['id']];
} else {
    exiger_admin();
    $pids = get('p') ? [(int)get('p')] : array_map(fn($p) => (int)$p['id'], paroisses());
}

if ($type === 'identifiants') {
    $f = [];
    foreach ($pids as $pid) {
        $p = one('SELECT * FROM paroisses WHERE id = ?', [$pid]);
        if (!$p) continue;
        $rows = [];
        foreach (all("SELECT * FROM membres WHERE paroisse_id = ? AND statut = 'actif' ORDER BY FIELD(niveau,'N1P','N1A','N2','N3'), nom, prenoms", [$pid]) as $m) {
            $rows[] = [NIVEAUX[$m['niveau']], $m['nom'], $m['prenoms'], $m['identifiant']];
        }
        $f[] = ['nom' => $p['code'] . ' ' . $p['nom'], 'titre' => 'Identifiants des membres · ' . $p['nom'], 'entetes' => ['Niveau', 'Nom', 'Prénoms', 'Identifiant'], 'largeurs' => [24, 22, 28, 18], 'lignes' => $rows];
    }
    envoyer_xlsx('identifiants-membres.xlsx', $f);
}

// ---------- Fin d’année : admis et ajournés, classement annuel ----------
if (in_array($type, ['annee_decisions', 'annee_classement'], true)) {
    $annee = get('a');
    if (!in_array($annee, annees(), true)) not_found();
    $bilan = bilan_annee($annee);
    $rows = array_values(array_filter($bilan['resultats'], fn($r) => !get('p') || (int)$r['paroisse_id'] === (int)get('p')));
    $codes = array_column(paroisses(), 'code', 'id');
    $note = fn($v) => $v === null ? '' : round((float)$v, 2);
    $ordreNiv = fn($n) => array_search($n, array_keys(NIVEAUX));
    $f = [];
    if ($type === 'annee_classement') {
        foreach (NIVEAUX as $c => $n) {
            $liste = array_map(fn($r) => $r + ['moyenne' => $r['finale'], 'classe' => $r['finale'] !== null], array_values(array_filter($rows, fn($r) => $r['niveau'] === $c)));
            $lignes = [];
            foreach (classer($liste) as $r) {
                $lignes[] = [rang_label($r['rang'], $r['exaequo']), $r['nom'], $r['prenoms'], $r['identifiant'], $r['paroisse_nom'], $note($r['s1']), $note($r['s2']), $note($r['annuelle']), $note($r['rattrapage']), $note($r['finale']), libelle_decision($r['decision'], $r['niveau'])];
            }
            $f[] = ['nom' => $n, 'titre' => 'Classement annuel · ' . $n . ' · ' . $annee, 'entetes' => ['Rang', 'Nom', 'Prénoms', 'Identifiant', 'Paroisse', 'Semestre 1', 'Semestre 2', 'Annuelle', 'Rattrapage', 'Moyenne retenue', 'Décision'],
                'largeurs' => [10, 18, 24, 15, 34, 11, 11, 11, 11, 14, 28], 'lignes' => $lignes];
        }
        envoyer_xlsx('classement-annuel-' . $annee . '.xlsx', $f);
    }
    // Feuilles « Admis » et « Ajournés » pour tout le secteur, puis une feuille par paroisse
    $ent = ['Paroisse', 'Niveau', 'Nom', 'Prénoms', 'Identifiant', 'Semestre 1', 'Semestre 2', 'Annuelle', 'Rattrapage', 'Moyenne retenue', 'Décision'];
    $larg = [34, 22, 18, 24, 15, 11, 11, 11, 11, 14, 28];
    $ligne = fn($r) => [$r['paroisse_nom'], NIVEAUX[$r['niveau']] ?? $r['niveau'], $r['nom'], $r['prenoms'], $r['identifiant'], $note($r['s1']), $note($r['s2']), $note($r['annuelle']), $note($r['rattrapage']), $note($r['finale']), libelle_decision($r['decision'], $r['niveau'])];
    usort($rows, fn($a, $b) => [$a['paroisse_nom'], $ordreNiv($a['niveau']), $a['nom'], $a['prenoms']] <=> [$b['paroisse_nom'], $ordreNiv($b['niveau']), $b['nom'], $b['prenoms']]);
    foreach (['admis' => 'Admis', 'ajourne' => 'Ajournés'] as $d => $lab) {
        $f[] = ['nom' => $lab, 'titre' => $lab . ' · Année ' . $annee . ' · moyenne de passage ' . fmt_saisie($bilan['seuil']), 'entetes' => $ent, 'largeurs' => $larg,
            'lignes' => array_map($ligne, array_values(array_filter($rows, fn($r) => $r['decision'] === $d)))];
    }
    $parP = [];
    foreach ($rows as $r) $parP[$r['paroisse_id']][] = $r;
    foreach ($parP as $pid => $ls) {
        usort($ls, fn($a, $b) => [$a['decision'] === 'admis' ? 0 : 1, $ordreNiv($a['niveau']), $a['nom']] <=> [$b['decision'] === 'admis' ? 0 : 1, $ordreNiv($b['niveau']), $b['nom']]);
        $f[] = ['nom' => ($codes[$pid] ?? '') . ' ' . $ls[0]['paroisse_nom'], 'titre' => 'Résultats de l’année ' . $annee . ' · ' . $ls[0]['paroisse_nom'], 'entetes' => $ent, 'largeurs' => $larg, 'lignes' => array_map($ligne, $ls)];
    }
    envoyer_xlsx('admis-et-ajournes-' . $annee . (get('p') ? '-' . ($codes[(int)get('p')] ?? '') : '') . '.xlsx', $f);
}

// ---------- Registre des activités réalisées ----------
if ($type === 'activites') {
    $annee = get('a');
    [$du, $au] = in_array($annee, annees(), true) ? bornes_annee($annee) : ['1900-01-01', '2999-12-31'];
    $lignes = [];
    foreach (activites_periode($du, $au, ['org' => get('o'), 'type' => get('t'), 'comptes_rendus' => true]) as $a) {
        $lignes[] = [date_fr($a['date_debut']), $a['date_fin'] ? date_fr($a['date_fin']) : '', $a['nom'], $a['type'], $a['lieu'], $a['organisateur'], (string)$a['responsable'], $a['participants'] === null ? '' : (int)$a['participants'], (string)$a['public_vise'], (string)$a['description'], (string)$a['bilan'], (int)$a['nb_photos']];
    }
    envoyer_xlsx('activites-realisees' . ($annee && $annee !== 'toutes' ? '-' . $annee : '') . '.xlsx', [[
        'nom' => 'Activités', 'titre' => 'Activités réalisées' . ($annee && $annee !== 'toutes' ? ' · Année ' . $annee : ''),
        'entetes' => ['Date', 'Fin', 'Activité', 'Type', 'Lieu', 'Organisée par', 'Responsable', 'Participants', 'Public', 'Description', 'Bilan', 'Photos'],
        'largeurs' => [12, 12, 36, 18, 26, 30, 24, 12, 20, 50, 40, 8], 'lignes' => $lignes,
    ]]);
}

$sem = semestre((int)get('s')) ?? semestre_courant();
if (!$sem) not_found();
$sid = (int)$sem['id'];
$lab = semestre_label($sem);
$fichier = str_replace([' · ', ' '], ['-', '-'], $lab);

$ligneNotes = function (array $m): array {
    $out = [];
    foreach (['I' => NB_INTERROS, 'D' => NB_DEVOIRS] as $t => $nb) for ($i = 1; $i <= $nb; $i++) {
        $c = $m[$t][$i];
        $out[] = $c === null ? '' : ($c['abs'] ? 'ABS' : $c['val']);
    }
    return $out;
};
$entNotes = array_merge(array_map(fn($i) => 'I' . $i, range(1, NB_INTERROS)), array_map(fn($i) => 'D' . $i, range(1, NB_DEVOIRS)));

switch ($type) {
    case 'classement_niveau':
        $f = [];
        foreach (NIVEAUX as $c => $n) {
            $rows = [];
            foreach (classer(membres_avec_notes($sid, ['niveau' => $c])) as $m) {
                $rows[] = [rang_label($m['rang'], $m['exaequo']), $m['nom'], $m['prenoms'], $m['paroisse_nom'], $m['moyenne'] === null ? '' : round($m['moyenne'], 2), mention($m['moyenne'])];
            }
            $f[] = ['nom' => $n, 'titre' => "Classement complet du secteur · $n · $lab", 'entetes' => ['Rang', 'Nom', 'Prénoms', 'Paroisse', 'Moyenne', 'Mention'], 'largeurs' => [12, 20, 26, 40, 11, 14], 'lignes' => $rows];
        }
        envoyer_xlsx("classement-complet-par-niveau-$fichier.xlsx", $f);

    case 'classement_paroisse':
        $f = [];
        foreach ($pids as $pid) {
            $p = one('SELECT * FROM paroisses WHERE id = ?', [$pid]);
            $rows = [];
            foreach (NIVEAUX as $c => $n) {
                foreach (classer(membres_avec_notes($sid, ['paroisse' => $pid, 'niveau' => $c])) as $m) {
                    $rows[] = array_merge([$n, rang_label($m['rang'], $m['exaequo']), $m['nom'], $m['prenoms']], $ligneNotes($m), [$m['moyenne'] === null ? '' : round($m['moyenne'], 2), mention($m['moyenne'])]);
                }
            }
            $f[] = ['nom' => $p['code'] . ' ' . $p['nom'], 'titre' => 'Classement · ' . $p['nom'] . " · $lab", 'entetes' => array_merge(['Niveau', 'Rang', 'Nom', 'Prénoms'], $entNotes, ['Moyenne', 'Mention']), 'largeurs' => array_merge([22, 12, 18, 24], array_fill(0, NB_INTERROS + NB_DEVOIRS, 7), [10, 13]), 'lignes' => $rows];
        }
        envoyer_xlsx("classement-par-paroisse-$fichier.xlsx", $f);

    case 'devoir':
        $ev = strtoupper(get('e', 'D1'));
        if (!preg_match('/^([ID])([1-9])$/', $ev, $mm) || (int)$mm[2] > ($mm[1] === 'I' ? NB_INTERROS : NB_DEVOIRS)) not_found();
        [$t, $i] = [$mm[1], (int)$mm[2]];
        $libelle = ($t === 'I' ? 'Interrogation ' : 'Devoir ') . $i;
        $niv = get('n') && isset(NIVEAUX[get('n')]) ? get('n') : null;
        $tous = membres_avec_notes($sid, $niv ? ['niveau' => $niv] : []);
        $avec = array_values(array_filter($tous, fn($m) => $m[$t][$i] !== null && !$m[$t][$i]['abs'] && $m[$t][$i]['val'] !== null));
        usort($avec, fn($a, $b) => ($b[$t][$i]['val'] <=> $a[$t][$i]['val']) ?: strcmp($a['nom'] . $a['prenoms'], $b['nom'] . $b['prenoms']));
        $rangs = [];
        $r = 0; $prev = null;
        foreach ($avec as $k => $m) { if ($m[$t][$i]['val'] !== $prev) { $r = $k + 1; $prev = $m[$t][$i]['val']; } $rangs[$m['id']] = $r; }
        $f = [];
        $rows = [];
        foreach ($avec as $m) $rows[] = [rang_label($rangs[$m['id']]), $m['nom'], $m['prenoms'], $m['paroisse_nom'], NIVEAUX[$m['niveau']], $m[$t][$i]['val']];
        $f[] = ['nom' => 'Classement général', 'titre' => "$libelle · $lab · secteur Père Francis Yapo Yapo" . ($niv ? ' · ' . NIVEAUX[$niv] : ''), 'entetes' => ['Rang', 'Nom', 'Prénoms', 'Paroisse', 'Niveau', "$ev / 20"], 'largeurs' => [10, 20, 26, 40, 24, 10], 'lignes' => $rows];
        foreach (paroisses() as $p) {
            $rows = [];
            foreach ($avec as $m) if ((int)$m['paroisse_id'] === (int)$p['id']) $rows[] = [rang_label($rangs[$m['id']]), $m['nom'], $m['prenoms'], NIVEAUX[$m['niveau']], $m[$t][$i]['val']];
            $f[] = ['nom' => $p['code'] . ' ' . $p['nom'], 'titre' => "$libelle · " . $p['nom'] . " · $lab", 'entetes' => ['Rang secteur', 'Nom', 'Prénoms', 'Niveau', "$ev / 20"], 'largeurs' => [13, 20, 26, 24, 10], 'lignes' => $rows];
        }
        envoyer_xlsx(str_replace(' ', '-', $libelle) . "-$fichier-Secteur.xlsx", $f);

    case 'notes':
        $rows = [];
        foreach (membres_avec_notes($sid) as $m) {
            $rows[] = array_merge([$m['paroisse_nom'], NIVEAUX[$m['niveau']], $m['nom'], $m['prenoms'], $m['identifiant']], $ligneNotes($m), [$m['moyenne'] === null ? '' : round($m['moyenne'], 2)]);
        }
        envoyer_xlsx("toutes-les-notes-$fichier.xlsx", [['nom' => 'Notes', 'titre' => "Toutes les notes · $lab", 'entetes' => array_merge(['Paroisse', 'Niveau', 'Nom', 'Prénoms', 'Identifiant'], $entNotes, ['Moyenne']), 'largeurs' => array_merge([38, 22, 18, 24, 16], array_fill(0, NB_INTERROS + NB_DEVOIRS, 7), [10]), 'lignes' => $rows]]);

    case 'bilan':
        $rows = [];
        foreach (classement_paroisses($sid) as $p) $rows[] = [rang_label($p['rang'], $p['exaequo']), $p['nom'], (int)$p['n'], (int)$p['total'], $p['moyenne'] === null ? '' : round($p['moyenne'], 2), $p['n'] ? round($p['reussite'] / $p['n'] * 100) . ' %' : ''];
        envoyer_xlsx("bilan-$fichier.xlsx", [['nom' => 'Paroisses', 'titre' => "Bilan du secteur · $lab", 'entetes' => ['Rang', 'Paroisse', 'Classés', 'Inscrits', 'Moyenne', 'Réussite'], 'largeurs' => [10, 42, 10, 10, 10, 10], 'lignes' => $rows]]);
}
not_found();

<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();

// Diplôme créé par l’administrateur (?d=) : l’administrateur, ou le membre à qui il est remis
if (get('d') !== '') {
    $d = one('SELECT * FROM diplomes WHERE id = ?', [(int)get('d')]);
    if (!$d) refuser('Diplôme introuvable.');
    if ($qui['role'] !== 'admin' && !($qui['role'] === 'membre' && (int)$d['membre_id'] === (int)$qui['membre']['id'])) {
        refuser('Ce diplôme est réservé à la personne qui l’a reçu.');
    }
    doc_header('Diplôme · ' . nom_complet($d['nom'], $d['prenoms']));
    echo bloc_diplome_libre($d);
    echo page_badge(bloc_badge_libre($d), 'Badge du diplôme · ' . nom_complet($d['nom'], $d['prenoms']));
    doc_footer();
    exit;
}

$sem = semestre_demande();
$sid = (int)$sem['id'];
$liste = [];
if ($qui['role'] === 'admin') {
    foreach (array_keys(NIVEAUX) as $n) {
        foreach (premiers_secteur($sid, $n) as $m) {
            if (!get('m') || (int)get('m') === (int)$m['id']) $liste[] = $m;
        }
    }
} elseif ($qui['role'] === 'membre') {
    // Niveau du membre pendant ce semestre (il a pu monter de niveau depuis)
    $moi = membres_avec_notes($sid, ['membre' => $qui['membre']['id']])[0] ?? null;
    $rang = $moi ? rang_laureat($moi, $sid) : null;
    if (!$rang) refuser('Le diplôme d’honneur est réservé aux lauréats, après publication du tableau d’honneur.');
    foreach (premiers_secteur($sid, $moi['niveau']) as $m) if ((int)$m['id'] === (int)$moi['id']) $liste[] = $m;
} else {
    refuser('Réservé à l’administrateur et aux lauréats.');
}
if (!$liste) refuser('Aucun lauréat pour ce semestre.');
doc_header('Diplômes d’honneur · ' . semestre_label($sem));
foreach ($liste as $m) {
    // Chaque diplôme est suivi du badge du lauréat
    echo bloc_diplome($m, $sem, (int)$m['rang']);
    echo page_badge(bloc_badge($m, $sem, (int)$m['rang']), 'Badge de lauréat · ' . nom_complet($m['nom'], $m['prenoms']));
}
doc_footer();

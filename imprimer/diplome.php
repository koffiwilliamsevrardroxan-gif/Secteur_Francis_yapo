<?php
declare(strict_types=1);
require __DIR__ . '/_commun.php';

$qui = qui_imprime();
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
    $rang = rang_laureat($qui['membre'], $sid);
    if (!$rang) refuser('Le diplôme d’honneur est réservé aux lauréats, après publication du tableau d’honneur.');
    foreach (premiers_secteur($sid, $qui['membre']['niveau']) as $m) if ((int)$m['id'] === (int)$qui['membre']['id']) $liste[] = $m;
} else {
    refuser('Réservé à l’administrateur et aux lauréats.');
}
if (!$liste) refuser('Aucun lauréat pour ce semestre.');
doc_header('Diplômes d’honneur · ' . semestre_label($sem));
foreach ($liste as $m) echo bloc_diplome($m, $sem, (int)$m['rang']);
doc_footer();

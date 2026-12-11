<?php
declare(strict_types=1);

/* ---------- Registre des activités réalisées ---------- */

const TYPES_ACTIVITE = ['Formation', 'Récollection', 'Retraite', 'Camp', 'Pèlerinage', 'Concours', 'Célébration', 'Inspection ou visite', 'Réunion', 'Sport et loisirs', 'Action de charité', 'Autre'];

/** Années de formation connues, la plus récente d’abord. */
function annees(): array
{
    return array_column(all('SELECT DISTINCT annee FROM semestres ORDER BY annee DESC'), 'annee');
}

/** Bornes d’une année de formation : du début du S1 à la fin du S2 (sinon 1er sept. → 31 août). */
function bornes_annee(string $annee): array
{
    $b = one('SELECT MIN(date_debut) d, MAX(date_fin) f FROM semestres WHERE annee = ?', [$annee]);
    if ($b && $b['d']) {
        return [$b['d'], $b['f']];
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

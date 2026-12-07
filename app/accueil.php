<?php
declare(strict_types=1);

/*
 * Page d’accueil et site public : textes, sections, chiffres clés et photos,
 * tous modifiables dans Administration › Site public.
 */

/** Sections de l’accueil qui peuvent être masquées et renommées (dans l’ordre d’affichage). */
const SECTIONS_ACCUEIL = [
    'paroisses' => 'Nos paroisses',
    'activites' => 'Nos activités',
    'bureau' => 'Bureau sectoriel',
    'aubes' => 'Prises d’aubes',
    'qui' => 'Qui sommes-nous',
    'chiffres' => 'Chiffres clés',
    'nouvelles' => 'Dernières nouvelles',
];

/** Sections qui ont leurs propres photos (table accueil_photos). */
const SECTIONS_PHOTOS = [
    'bandeau' => 'Bandeau',
    'bureau' => 'Bureau sectoriel',
    'activites' => 'Nos activités',
    'aubes' => 'Prises d’aubes',
];

/** Valeurs par défaut de tous les textes réglables du site public. */
const REGLAGES_DEFAUT = [
    'bandeau_titre' => 'Coordination Sectorielle des Servants de Messe',
    'bandeau_sous_titre' => 'Secteur Père Francis Yapo Yapo d’Adzopé, Diocèse d’Agboville',
    'bandeau_bouton1' => 'Découvrir nos paroisses',
    'bandeau_bouton2' => 'Lire les nouvelles',
    'bandeau_duree' => '6',
    'accueil_chiffres_titre' => 'Le secteur en chiffres',
    'accueil_qui_titre' => 'Servir, se former, grandir ensemble',
    'accueil_bureau_titre' => 'Le bureau sectoriel',
    'accueil_activites_titre' => 'Nos activités',
    'accueil_aubes_titre' => 'Prises d’aubes',
    'accueil_paroisses_titre' => 'Nos paroisses',
    'accueil_nouvelles_titre' => 'Dernières nouvelles',
    'bureau_intro' => '',
    'activites_intro' => '',
    'aubes_intro' => '',
    'paroisses_intro' => '',
    'contact_adresse' => 'Adzopé, Côte d’Ivoire',
    'contact_tel' => '',
    'contact_mail' => '',
    'contact_horaires' => '',
    'reseau_facebook' => '',
    'reseau_whatsapp' => '',
    'reseau_youtube' => '',
    'reseau_tiktok' => '',
    'pied_nom' => 'Coordination sectorielle des servants de messe',
    'pied_ligne1' => 'Secteur Père Francis Yapo Yapo d’Adzopé',
    'pied_ligne2' => 'Diocèse d’Agboville',
    'pied_copyright' => 'Coordination sectorielle des servants de messe · Secteur Père Francis Yapo Yapo d’Adzopé',
    'cahier_blocage_actif' => '1',
    'cahier_delai_manque' => '7',
    'cahier_delai_rejete' => '7',
    'cahier_message_blocage' => 'Espace des notes bloqué : la photo du cahier de suivi n’a pas été envoyée à temps. Envoyez-la pour débloquer l’espace.',
];

const PILIERS_DEFAUT = [
    ['Servir', 'Assurer avec dignité le service de l’autel dans chaque paroisse.'],
    ['Se former', 'Quatre niveaux de formation, évalués chaque semestre par interrogations et devoirs.'],
    ['Grandir ensemble', 'Récollections, pèlerinages et rencontres entre les paroisses du secteur.'],
];

const CHIFFRES_DEFAUT = [
    ['type' => 'paroisses', 'valeur' => '', 'libelle' => 'paroisses'],
    ['type' => 'servants', 'valeur' => '', 'libelle' => 'servants de messe en formation'],
    ['type' => 'fixe', 'valeur' => '4', 'libelle' => 'niveaux de formation'],
    ['type' => 'fixe', 'valeur' => '2', 'libelle' => 'semestres par an'],
];

/** Photos livrées avec le site (assets/img/accueil), ajoutées à la base au premier chargement. */
const PHOTOS_DEFAUT = [
    'bandeau' => [
        ['st-charles.jpg', 'Paroisse Saint-Charles-Borromée d’Adzopé', 0],
        ['ste-marie.jpg', 'Paroisse Sainte-Marie d’Adzopé', 0],
        ['jean-paul-ii.jpg', 'Paroisse Saint-Jean-Paul II d’Adzopé', 0],
        ['saints-martyrs.jpg', 'Paroisse Saints-Martyrs de l’Ouganda d’Adzopé', 0],
    ],
    'bureau' => [
        ['bureau-amos-kouakou.jpg', 'Amos Kouakou, 1er responsable sectoriel', 0],
        ['bureau-koty-sylvanus.jpg', 'Koty Sylvanus, 1er vice-responsable', 0],
        ['bureau-koffi-williams.jpg', 'Koffi Williams, chargé de la formation et de la spiritualité', 0],
        ['bureau-yapoga-yvan.jpg', 'Yapoga Yvan, 3e vice-formateur et 1er vice-chargé des activités', 0],
        ['bureau-kobenan-simeon.jpg', 'Kobenan Siméon, trésorier général', 0],
        ['bureau-konandi-daniel.jpg', 'Konandi Daniel, secrétaire général et chargé des activités', 0],
        ['bureau-zoundi-mathias.jpg', 'Zoundi Mathias, chargé de l’organisation', 0],
        ['bureau-kouame-boris.jpg', 'Kouamé Boris, 2e vice-organisateur', 0],
    ],
    'activites' => [
        ['aumonier.jpg', 'Formation de l’aumônier sectoriel au camp sectoriel, Moapé', 1],
        ['concours-biblique.jpg', 'Concours biblique 2026, Moapé', 0],
        ['adoration.jpg', 'Servants en adoration', 0],
        ['bon-pasteur.jpg', 'Concours Bon Pasteur 2026, Moapé', 0],
        ['adoration-saint-charles.jpg', 'Adoration à la chapelle de la paroisse Saint-Charles-Borromée', 0],
        ['inspection.jpg', 'Journée d’inspection sectorielle', 0],
        ['bureau-camp.jpg', 'Bureau sectoriel au camp', 0],
        ['match.jpg', 'Équipe de football des servants', 0],
    ],
    'aubes' => [
        ['saints-martyrs.jpg', 'Prise d’aubes à la paroisse Saints-Martyrs de l’Ouganda', 0],
        ['prise-aube-yakasse.jpg', 'Prise d’aubes à Yakassé-Attobrou', 0],
        ['prise-aube-saint-charles.jpg', 'Prise d’aubes à la paroisse Saint-Charles-Borromée d’Adzopé, 2017', 0],
        ['prise-aube-moape.jpg', 'Prise d’aubes à Moapé', 0],
    ],
];

/** Photo par défaut de chaque paroisse qui en a une (par code). */
const PHOTOS_PAROISSES_DEFAUT = [
    'CHA' => 'st-charles.jpg',
    'MAI' => 'ste-marie.jpg',
    'JEA' => 'jean-paul-ii.jpg',
    'MAR' => 'saints-martyrs.jpg',
];

/** Texte réglable du site public : sa valeur par défaut tant que l’administrateur ne l’a pas changé. */
function texte(string $cle): string
{
    $v = reglage($cle);
    return $v === null ? (string)(REGLAGES_DEFAUT[$cle] ?? '') : $v;
}

function reglage_int(string $cle, int $min, int $max): int
{
    return max($min, min($max, (int)texte($cle)));
}

function section_visible(string $s): bool
{
    return reglage('accueil_' . $s . '_visible', '1') === '1';
}

function titre_section(string $s): string
{
    return texte('accueil_' . $s . '_titre') ?: (SECTIONS_ACCUEIL[$s] ?? '');
}

function piliers(): array
{
    $p = json_decode((string)reglage('qui_piliers', ''), true);
    return is_array($p) && $p ? $p : PILIERS_DEFAUT;
}

function chiffres_reglages(): array
{
    $c = json_decode((string)reglage('accueil_chiffres', ''), true);
    return is_array($c) ? $c : CHIFFRES_DEFAUT;
}

/** Chiffres clés prêts à afficher : [['valeur' => '412', 'libelle' => '…'], …]. */
function chiffres_accueil(): array
{
    $out = [];
    foreach (chiffres_reglages() as $c) {
        $lib = trim((string)($c['libelle'] ?? ''));
        if ($lib === '') continue;
        $v = match ($c['type'] ?? 'fixe') {
            'paroisses' => (string)val('SELECT COUNT(*) FROM paroisses'),
            'servants' => (string)val("SELECT COUNT(*) FROM membres WHERE statut = 'actif'"),
            default => trim((string)($c['valeur'] ?? '')),
        };
        if ($v === '') continue;
        $out[] = ['valeur' => $v, 'libelle' => $lib];
    }
    return $out;
}

/* ---------- Photos de l’accueil ---------- */

function est_defaut(?string $f): bool
{
    return $f !== null && str_starts_with($f, 'defaut:');
}

function url_photo_accueil(string $f): string
{
    return est_defaut($f) ? asset('assets/img/accueil/' . substr($f, 7)) : url('uploads/accueil/' . $f);
}

function photos_section(string $section): array
{
    return all('SELECT * FROM accueil_photos WHERE section = ? ORDER BY ordre, id', [$section]);
}

/** Supprime le fichier envoyé (jamais une photo livrée avec le site). */
function retirer_fichier(?string $f, string $dossier): void
{
    if ($f && !est_defaut($f)) {
        @unlink(ROOT_DIR . '/uploads/' . $dossier . '/' . basename($f));
    }
}

/** Ajoute les photos par défaut d’une section qui n’y sont pas encore. Renvoie le nombre ajouté. */
function semer_photos_defaut(string $section): int
{
    $deja = array_column(photos_section($section), 'fichier');
    $ordre = (int)val('SELECT COALESCE(MAX(ordre), 0) FROM accueil_photos WHERE section = ?', [$section]);
    $avant = (bool)val('SELECT 1 FROM accueil_photos WHERE section = ? AND mise_en_avant = 1', [$section]);
    $n = 0;
    foreach (PHOTOS_DEFAUT[$section] ?? [] as [$f, $legende, $enAvant]) {
        if (in_array('defaut:' . $f, $deja, true) || !is_file(ROOT_DIR . '/assets/img/accueil/' . $f)) continue;
        q('INSERT INTO accueil_photos (section, fichier, legende, ordre, mise_en_avant, cree_le) VALUES (?, ?, ?, ?, ?, ?)',
            [$section, 'defaut:' . $f, $legende, ++$ordre, $enAvant && !$avant ? 1 : 0, now()]);
        $n++;
    }
    return $n;
}

/** Donne leur photo par défaut aux paroisses qui n’en ont pas (jamais à la place d’une photo choisie). */
function photos_paroisses_defaut(): void
{
    foreach (PHOTOS_PAROISSES_DEFAUT as $code => $f) {
        q("UPDATE paroisses SET photo = ? WHERE code = ? AND (photo IS NULL OR photo = '')", ['defaut:' . $f, $code]);
    }
}

/** Version 5 de la base : regroupe les photos de l’accueil et pose les photos par défaut. */
function migrer_accueil_v5(): void
{
    $cols = array_column(all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'paroisses'"), 'COLUMN_NAME');
    if (!in_array('debloque_le', $cols, true)) {
        db()->exec('ALTER TABLE paroisses ADD COLUMN debloque_le DATETIME NULL AFTER mdp_change_le');
    }
    if (!val('SELECT 1 FROM accueil_photos LIMIT 1')) {
        $dir = ROOT_DIR . '/uploads/accueil';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        // Anciennes photos du bandeau et de la galerie « En images »
        foreach ([['bandeau', 'bandeau', 'SELECT * FROM bandeau ORDER BY ordre, id'], ['galerie', 'activites', 'SELECT * FROM galerie ORDER BY cree_le']] as [$dossier, $section, $sql]) {
            $o = 0;
            foreach (all($sql) as $r) {
                $src = ROOT_DIR . '/uploads/' . $dossier . '/' . $r['fichier'];
                if (is_file($src) && (@rename($src, $dir . '/' . $r['fichier']) || @copy($src, $dir . '/' . $r['fichier']))) {
                    q('INSERT INTO accueil_photos (section, fichier, legende, ordre, cree_le) VALUES (?, ?, ?, ?, ?)', [$section, $r['fichier'], $r['legende'], ++$o, $r['cree_le']]);
                }
            }
        }
        foreach (array_keys(SECTIONS_PHOTOS) as $s) {
            if ($s !== 'bandeau' || !val("SELECT 1 FROM accueil_photos WHERE section = 'bandeau'")) {
                semer_photos_defaut($s);
            }
        }
    }
    photos_paroisses_defaut();
}

/** Visuel d’une paroisse : sa photo, ou un dégradé bleu avec une église (le code seulement dans l’administration). */
function visuel_paroisse(array $p, string $classe = 'parish-visual', bool $lazy = true, bool $avecCode = false): string
{
    if (!empty($p['photo'])) {
        return '<img class="' . e($classe) . '" src="' . e((string)photo_url($p['photo'], 'paroisses')) . '" alt="" ' . ($lazy ? 'loading="lazy" ' : '') . 'decoding="async">';
    }
    return '<span class="' . e($classe) . ' visuel-defaut" aria-hidden="true">'
        . ($avecCode ? '<span class="visuel-code">' . e($p['code']) . '</span>' . icone('eglise', 28) : icone('eglise', 46)) . '</span>';
}

/** Version 6 : nouvelles photos du bureau sectoriel (retire les photos d’origine qui n’existent plus). */
function migrer_accueil_v6(): void
{
    foreach (all("SELECT id, fichier FROM accueil_photos WHERE fichier LIKE 'defaut:%'") as $r) {
        if (!is_file(ROOT_DIR . '/assets/img/accueil/' . substr($r['fichier'], 7))) {
            q('DELETE FROM accueil_photos WHERE id = ?', [$r['id']]);
        }
    }
    semer_photos_defaut('bureau');
}

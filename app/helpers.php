<?php
declare(strict_types=1);

const NIVEAUX = [
    'N1P' => 'Niveau 1 Préparatoire',
    'N1A' => 'Niveau 1 Ancienneté',
    'N2'  => 'Niveau 2',
    'N3'  => 'Niveau 3',
];
const NIVEAUX_COURTS = ['N1P' => 'N1 Prépa', 'N1A' => 'N1 Ancienneté', 'N2' => 'Niveau 2', 'N3' => 'Niveau 3'];
const NB_INTERROS = 5;
const NB_DEVOIRS = 4;
const COEF_DEVOIR = 2;
const VERROU_JOURS = 7;        // une note n’est plus modifiable 7 jours après sa saisie
const RATTRAPAGE_JOURS = 14;   // un absent a 2 semaines pour rattraper, sinon 0
const MOYENNE_PASSAGE = 11.0;   // valeur par défaut : l’administrateur la règle (moyenne_passage())

const ETATS = [
    'saisie' => ['Saisie en cours', 'warn'],
    'enregistre' => ['Enregistré', 'info'],
    'valide' => ['Validé', 'info'],
    'envoye' => ['Envoyé aux membres', 'ok'],
];

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    global $CONFIG;
    $base = rtrim((string)($CONFIG['base_path'] ?? ''), '/');
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_DIR . '/' . ltrim($path, '/');
    $v = is_file($file) ? (string)filemtime($file) : '1';
    return url($path) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        exit('Requête invalide. Rechargez la page et réessayez.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function post(string $k, string $def = ''): string
{
    $v = $_POST[$k] ?? $def;
    return is_string($v) ? trim($v) : $def;
}

function get(string $k, string $def = ''): string
{
    $v = $_GET[$k] ?? $def;
    return is_string($v) ? trim($v) : $def;
}

function not_found(): never
{
    http_response_code(404);
    page_header('Page introuvable');
    echo '<main class="wrap section"><div class="empty"><h1>Page introuvable</h1><p>Cette page n’existe pas ou n’est plus disponible.</p><p><a class="btn" href="' . e(url('index.php')) . '">Retour à l’accueil</a></p></div></main>';
    page_footer();
    exit;
}

/* ---------- Formatage ---------- */

function fmt_note(?float $n, int $dec = 2): string
{
    if ($n === null) {
        return '—';
    }
    return number_format($n, $dec, ',', ' ');
}

function fmt_saisie(?float $n): string
{
    if ($n === null) {
        return '';
    }
    $s = rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    return $s === '' ? '0' : $s;
}

function rang_label(?int $r, bool $exaequo = false): string
{
    if ($r === null) {
        return 'NC';
    }
    return ($r === 1 ? '1er' : $r . 'e') . ($exaequo ? ' ex æquo' : '');
}

function mention(?float $m): string
{
    if ($m === null) {
        return '—';
    }
    return $m >= 16 ? 'Très bien' : ($m >= 14 ? 'Bien' : ($m >= 12 ? 'Assez bien' : ($m >= 11 ? 'Passable' : 'Insuffisant')));
}

function date_fr(?string $d, bool $heure = false): string
{
    if (!$d) {
        return '—';
    }
    $t = strtotime($d);
    return $heure ? date('d/m/Y à H\hi', $t) : date('d/m/Y', $t);
}

function date_longue(?string $d): string
{
    if (!$d) {
        return '';
    }
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($d);
    return (int)date('j', $t) . ($d && date('j', $t) === '1' ? 'er' : '') . ' ' . $mois[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}

/** Mois abrégé à la française (« déc. », « mai ») pour les pastilles de date. */
function mois_court(string $d): string
{
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int)date('n', strtotime($d)) - 1];
}

function parse_note(string $s): array
{
    $s = trim(str_replace(',', '.', $s));
    if ($s === '') {
        return ['ok' => true, 'vide' => true];
    }
    if (strtoupper($s) === 'ABS') {
        return ['ok' => true, 'abs' => true];
    }
    if (!is_numeric($s)) {
        return ['ok' => false];
    }
    $n = round((float)$s, 2);
    if ($n < 0 || $n > 20) {
        return ['ok' => false];
    }
    return ['ok' => true, 'val' => $n];
}

/* ---------- Texte ---------- */

function sans_accents(string $s): string
{
    // Lettre par lettre : sous Windows, iconv écrit « É » en « 'E » ; on ne garde que la lettre.
    return (string)preg_replace_callback('/[^\x00-\x7F]/u', function ($m) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $m[0]);
        if ($t === false || $t === '') return '';
        return preg_match('/[A-Za-z]/', $t) ? preg_replace('/[^A-Za-z]/', '', $t) : $t;
    }, $s);
}

function cle_nom(string $nom, string $prenoms): string
{
    $s = strtoupper(sans_accents($nom . ' ' . $prenoms));
    return preg_replace('/[^A-Z]/', '', $s);
}

function majuscules(string $s): string
{
    return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $s)));
}

function prenoms_propres(string $s): string
{
    $s = mb_strtolower(trim(preg_replace('/\s+/', ' ', $s)));
    return preg_replace_callback('/(^|[\s\-’\'])(\p{L})/u', fn($m) => $m[1] . mb_strtoupper($m[2]), $s);
}

function niveau_depuis_texte(string $t): ?string
{
    $u = strtoupper(sans_accents($t));
    $u = preg_replace('/\s+/', ' ', trim($u));
    if ($u === '') {
        return null;
    }
    if (in_array($u, ['N1P', 'N1A', 'N2', 'N3'], true)) {
        return $u;
    }
    if (str_contains($u, 'PREP')) {
        return 'N1P';
    }
    if (str_contains($u, 'ANC')) {
        return 'N1A';
    }
    if (preg_match('/(^|[^0-9])3([^0-9]|$)/', $u) || str_contains($u, 'III')) {
        return 'N3';
    }
    if (preg_match('/(^|[^0-9])2([^0-9]|$)/', $u) || str_contains($u, 'II')) {
        return 'N2';
    }
    return null;
}

function generer_identifiant(string $code, string $nom, string $prenoms): string
{
    $n = preg_replace('/[^A-Z]/', '', strtoupper(sans_accents($nom)));
    $p = preg_replace('/[^A-Z]/', '', strtoupper(sans_accents($prenoms)));
    $base = strtoupper($code) . str_pad(substr($n, 0, 3), 3, 'X') . (substr($p, 0, 1) ?: 'X');
    for ($i = 0; $i < 50; $i++) {
        $id = $base . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        if (!val('SELECT 1 FROM membres WHERE identifiant = ?', [$id])) {
            return $id;
        }
    }
    throw new RuntimeException('Impossible de générer un identifiant unique.');
}

/* ---------- Envoi de fichiers ---------- */

function enregistrer_image(array $f, string $dossier, int $maxMo = 15): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('La photo est trop lourde pour le serveur. Réduisez-la ou envoyez-en moins à la fois.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Le fichier n’a pas pu être envoyé.');
    }
    if ($f['size'] > $maxMo * 1024 * 1024) {
        throw new RuntimeException("L’image dépasse {$maxMo} Mo.");
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Formats acceptés : JPG, PNG ou WEBP (photos du téléphone).');
    }
    $nom = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    $dir = ROOT_DIR . '/uploads/' . $dossier;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $dest = $dir . '/' . $nom;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('Impossible d’enregistrer l’image.');
    }
    return optimiser_image($dest, $mime) ?? $nom;
}

/** Réduit les photos de téléphone (1800 px max, JPEG) et les remet à l’endroit. Renvoie le nouveau nom ou null. */
function optimiser_image(string $chemin, string $mime): ?string
{
    if (!function_exists('imagecreatefromjpeg') || $mime === 'image/png') {
        return null;
    }
    $info = @getimagesize($chemin);
    if (!$info) {
        return null;
    }
    [$w, $h] = $info;
    $orient = 1;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($chemin);
        $orient = (int)($exif['Orientation'] ?? 1);
    }
    $max = 1800;
    if ($w <= $max && $h <= $max && $orient === 1 && filesize($chemin) < 1500000) {
        return null;
    }
    $img = $mime === 'image/webp' ? @imagecreatefromwebp($chemin) : @imagecreatefromjpeg($chemin);
    if (!$img) {
        return null;
    }
    $r = min(1, $max / max($w, $h));
    if ($r < 1) {
        $nw = (int)round($w * $r);
        $nh = (int)round($h * $r);
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $dst;
    }
    if ($orient === 3) $img = imagerotate($img, 180, 0);
    if ($orient === 6) $img = imagerotate($img, -90, 0);
    if ($orient === 8) $img = imagerotate($img, 90, 0);
    $nouveau = preg_replace('/\.\w+$/', '.jpg', $chemin);
    imagejpeg($img, $nouveau, 82);
    imagedestroy($img);
    if ($nouveau !== $chemin) {
        @unlink($chemin);
    }
    return basename($nouveau);
}

function fichiers_multiples(string $champ): array
{
    $out = [];
    if (empty($_FILES[$champ]) || !is_array($_FILES[$champ]['name'])) {
        return $out;
    }
    foreach ($_FILES[$champ]['name'] as $i => $n) {
        $out[] = [
            'name' => $n,
            'type' => $_FILES[$champ]['type'][$i],
            'tmp_name' => $_FILES[$champ]['tmp_name'][$i],
            'error' => $_FILES[$champ]['error'][$i],
            'size' => $_FILES[$champ]['size'][$i],
        ];
    }
    return $out;
}

function photo_url(?string $fichier, string $dossier): ?string
{
    if ($fichier && str_starts_with($fichier, 'defaut:')) {
        // Photo livrée avec le site (assets/img/accueil)
        return asset('assets/img/accueil/' . substr($fichier, 7));
    }
    return $fichier ? url('uploads/' . $dossier . '/' . $fichier) : null;
}

/* ---------- Limitation des tentatives ---------- */

function trop_de_tentatives(string $cle, int $max = 10, int $minutes = 15): bool
{
    q('DELETE FROM echecs_connexion WHERE quand < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $n = (int)val('SELECT COUNT(*) FROM echecs_connexion WHERE cle = ? AND quand > ?', [$cle, date('Y-m-d H:i:s', time() - $minutes * 60)]);
    return $n >= $max;
}

function noter_echec(string $cle): void
{
    q('INSERT INTO echecs_connexion (cle, quand) VALUES (?, ?)', [$cle, now()]);
}

function ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 60);
}

/* ---------- Semestres ---------- */

function semestres(): array
{
    return all('SELECT * FROM semestres ORDER BY annee DESC, numero DESC');
}

function semestre(int $id): ?array
{
    return one('SELECT * FROM semestres WHERE id = ?', [$id]);
}

function semestre_courant(): ?array
{
    return one("SELECT * FROM semestres WHERE statut = 'en_cours' ORDER BY date_debut DESC LIMIT 1")
        ?? one("SELECT * FROM semestres WHERE statut = 'cloture' ORDER BY date_fin DESC LIMIT 1")
        ?? one('SELECT * FROM semestres ORDER BY date_debut LIMIT 1');
}

function semestre_label(array $s): string
{
    return 'Semestre ' . $s['numero'] . ' · ' . $s['annee'];
}

function paroisses(): array
{
    return all('SELECT * FROM paroisses ORDER BY ordre, nom');
}

const VERSION_BASE = 9;
/** Numéro de la version des fichiers du site, affiché en bas du menu de l’administration. */
const VERSION_SITE = '4 · 12/12/2026';

/** Met à jour la base d’un site déjà installé (nouvelles tables), une seule fois. */
function migrer_base(): void
{
    try {
        if ((int)reglage('version_base', '1') >= VERSION_BASE || !reglage('installe')) {
            return;
        }
        $sql = file_get_contents(ROOT_DIR . '/install/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            if (preg_match('/^(--[^\n]*\n?\s*)*$/', $stmt)) continue;
            db()->exec($stmt);
        }
        foreach (['comptes_rendus', 'cahiers'] as $t) {
            $cols = array_column(all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", [$t]), 'COLUMN_NAME');
            if (!in_array('statut', $cols, true)) db()->exec("ALTER TABLE $t ADD COLUMN statut ENUM('en_attente','approuve','rejete') NOT NULL DEFAULT 'en_attente'");
            if (!in_array('commentaire_suivi', $cols, true)) db()->exec("ALTER TABLE $t ADD COLUMN commentaire_suivi TEXT NULL");
            if (!in_array('decide_le', $cols, true)) db()->exec("ALTER TABLE $t ADD COLUMN decide_le DATETIME NULL");
        }
        if (!reglage('cahier_debut')) {
            // Le suivi du cahier commence au prochain samedi : personne n’est bloqué d’office.
            set_reglage('cahier_debut', date('Y-m-d', strtotime('next saturday', strtotime('yesterday'))));
        }
        migrer_accueil_v5();
        migrer_accueil_v6();
        migrer_v7();
        migrer_v8();
        set_reglage('version_base', (string)VERSION_BASE);
    } catch (Throwable $e) {
        // base non installée, ou mise à jour interrompue : elle sera retentée au prochain chargement
        error_log('migrer_base : ' . $e->getMessage());
    }
}

/** Tâches automatiques : clôture à la date de fin, ouverture à la date de début, 0 après 2 semaines d’absence. */
function maintenance_automatique(): void
{
    static $fait = false;
    if ($fait) {
        return;
    }
    $fait = true;
    try {
        $auj = date('Y-m-d');
        q("UPDATE semestres SET statut = 'cloture', cloture_le = ? WHERE statut = 'en_cours' AND date_fin < ?", [now(), $auj]);
        if (!val("SELECT 1 FROM semestres WHERE statut = 'en_cours'")) {
            q("UPDATE semestres SET statut = 'en_cours' WHERE statut = 'a_venir' AND date_debut <= ? AND date_fin >= ? ORDER BY date_debut LIMIT 1", [$auj, $auj]);
        }
        $limite = date('Y-m-d', time() - RATTRAPAGE_JOURS * 86400);
        q('UPDATE notes SET valeur = 0, absent = 0, saisie_le = ? WHERE absent = 1 AND absent_le < ?', [now(), $limite]);
    } catch (Throwable $e) {
        // base pas encore installée
    }
}

/** Colonnes ajoutées en version 7 (paroisses.responsable, comptes_rendus.publie_le, statut « termine »). */
function migrer_v7(): void
{
    $cols = fn(string $t) => array_column(all('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$t]), 'COLUMN_NAME');
    if (!in_array('responsable', $cols('paroisses'), true)) db()->exec('ALTER TABLE paroisses ADD COLUMN responsable VARCHAR(120) NULL AFTER aumonier');
    if (!in_array('publie_le', $cols('comptes_rendus'), true)) db()->exec('ALTER TABLE comptes_rendus ADD COLUMN publie_le DATETIME NULL');
    db()->exec("ALTER TABLE membres MODIFY statut ENUM('actif','renvoye','retire','termine') NOT NULL DEFAULT 'actif'");
}

/** Version 8 : messages archivés par semestre (libellé « Semestre 1 · 2026-2027 »). */
function migrer_v8(): void
{
    $cols = array_column(all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'"), 'COLUMN_NAME');
    if (!in_array('archive', $cols, true)) db()->exec('ALTER TABLE messages ADD COLUMN archive VARCHAR(40) NULL AFTER lu_le');
}

/* ---------- Réglages de la formation ---------- */

/** Moyenne annuelle exigée pour passer au niveau supérieur (réglée par l’administrateur). */
function moyenne_passage(): float
{
    $v = (float)str_replace(',', '.', (string)reglage('moyenne_passage', (string)MOYENNE_PASSAGE));
    return $v > 0 && $v <= 20 ? $v : MOYENNE_PASSAGE;
}

/** L’administrateur a fermé l’espace des formateurs (vacances…). */
function formateurs_bloques(): bool
{
    return reglage('formateurs_bloques', '') === '1';
}

function niveau_suivant(string $niveau): ?string
{
    $k = array_keys(NIVEAUX);
    $i = array_search($niveau, $k, true);
    return $i !== false && isset($k[$i + 1]) ? $k[$i + 1] : null;
}

/* ---------- Messagerie suivi ↔ paroisses ---------- */

function envoyer_message(int $pid, string $sens, string $auteur, string $sujet, string $corps = '', string $genre = 'message', ?string $lien = null): void
{
    q('INSERT INTO messages (paroisse_id, sens, genre, auteur, sujet, corps, lien, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$pid, $sens, $genre, mb_substr($auteur, 0, 120), mb_substr($sujet, 0, 200), mb_substr($corps, 0, 5000) ?: null, $lien, now()]);
}

/** Messages non lus : reçus par une paroisse (vers_paroisse) ou par le suivi (vers_suivi, toutes paroisses si $pid = 0). */
function messages_non_lus(string $sens, int $pid = 0): int
{
    try {
        return (int)val('SELECT COUNT(*) FROM messages WHERE sens = ? AND lu_le IS NULL AND archive IS NULL' . ($pid ? ' AND paroisse_id = ?' : ''), $pid ? [$sens, $pid] : [$sens]);
    } catch (Throwable $e) {
        return 0;
    }
}

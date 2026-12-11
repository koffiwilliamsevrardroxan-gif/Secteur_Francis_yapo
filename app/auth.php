<?php
declare(strict_types=1);

const COOKIE_APPAREIL = 'sfy_appareil';

/* ---------- Formateurs (un mot de passe commun par paroisse) ---------- */

function formateur_paroisse(): ?array
{
    $s = $_SESSION['formateur'] ?? null;
    if (!$s) {
        return null;
    }
    if (formateurs_bloques()) {
        // Espace fermé par l’administrateur : personne n’y reste connecté
        unset($_SESSION['formateur']);
        return null;
    }
    $p = one('SELECT * FROM paroisses WHERE id = ?', [$s['id']]);
    if (!$p || substr($p['mdp_hash'], -16) !== $s['v']) {
        unset($_SESSION['formateur']);
        return null;
    }
    return $p;
}

function connecter_formateur(array $p): void
{
    session_regenerate_id(true);
    $_SESSION['formateur'] = ['id' => (int)$p['id'], 'v' => substr($p['mdp_hash'], -16)];
}

function exiger_formateur(): array
{
    $p = formateur_paroisse();
    if (!$p && formateurs_bloques()) {
        flash(message_formateurs_bloques(), 'err');
        redirect('paroisses.php');
    }
    if (!$p) {
        flash('Connectez-vous avec le mot de passe des formateurs de votre paroisse.', 'warn');
        redirect('paroisses.php');
    }
    return $p;
}

function message_formateurs_bloques(): string
{
    $motif = trim((string)reglage('formateurs_bloques_motif', ''));
    return 'L’espace des formateurs est fermé par l’administration' . ($motif !== '' ? ' (' . $motif . ')' : '') . '. Il rouvrira quand l’administrateur lèvera la fermeture.';
}

/* ---------- Membres (identifiant unique) ---------- */

function membre_connecte(): ?array
{
    $id = $_SESSION['membre'] ?? null;
    if (!$id) {
        return null;
    }
    $m = one("SELECT m.*, p.nom AS paroisse_nom, p.code AS paroisse_code FROM membres m JOIN paroisses p ON p.id = m.paroisse_id WHERE m.id = ? AND m.statut IN ('actif', 'termine')", [$id]);
    if (!$m) {
        unset($_SESSION['membre']);
    }
    return $m;
}

/* ---------- Administrateur : clé secrète + mot de passe ---------- */

function appareil_admin(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $jeton = $_COOKIE[COOKIE_APPAREIL] ?? '';
    $cache = null;
    if (is_string($jeton) && strlen($jeton) === 64 && ctype_xdigit($jeton)) {
        try {
            $a = one('SELECT * FROM admin_appareils WHERE jeton_hash = ?', [hash('sha256', $jeton)]);
            if ($a) {
                $cache = $a;
                if (strtotime($a['derniere_visite']) < time() - 3600) {
                    q('UPDATE admin_appareils SET derniere_visite = ? WHERE id = ?', [now(), $a['id']]);
                }
            }
        } catch (Throwable $e) {
            $cache = null;
        }
    }
    return $cache;
}

function poser_cookie_appareil(string $jeton): void
{
    setcookie(COOKIE_APPAREIL, $jeton, [
        'expires' => time() + 400 * 86400,
        'path' => '/',
        'httponly' => true,
        'secure' => IS_HTTPS,
        'samesite' => 'Lax',
    ]);
}

function nom_appareil(): string
{
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $os = str_contains($ua, 'Android') ? 'Téléphone Android' : (str_contains($ua, 'iPhone') ? 'iPhone' : (str_contains($ua, 'iPad') ? 'iPad' : (str_contains($ua, 'Windows') ? 'Ordinateur Windows' : (str_contains($ua, 'Mac') ? 'Mac' : (str_contains($ua, 'Linux') ? 'Ordinateur Linux' : 'Appareil')))));
    $nav = str_contains($ua, 'Edg') ? 'Edge' : (str_contains($ua, 'Chrome') ? 'Chrome' : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Safari') ? 'Safari' : '')));
    return trim($os . ($nav ? ' · ' . $nav : ''));
}

function admin_connecte(): bool
{
    $a = appareil_admin();
    return $a && ($_SESSION['admin'] ?? null) === (int)$a['id'] && ($_SESSION['admin_v'] ?? '') === substr((string)reglage('admin_mdp_hash'), -16);
}

/** Sans appareil reconnu : la page n’existe pas. Appareil reconnu sans mot de passe : formulaire. */
function exiger_admin(): void
{
    if (!appareil_admin()) {
        not_found();
    }
    if (!admin_connecte()) {
        redirect('admin/connexion.php');
    }
}

/* ---------- Espace « Suivi des paroisses » (code à part, délégable) ---------- */

function suivi_connecte(): bool
{
    $h = (string)reglage('suivi_code_hash', '');
    return $h !== '' && ($_SESSION['suivi'] ?? '') === substr($h, -16);
}

/** L’administrateur entre aussi dans l’espace suivi, sans le code. */
function acces_suivi(): bool
{
    return suivi_connecte() || admin_connecte();
}

/** Nom signé sous les messages et décisions envoyés depuis l’espace suivi. */
function auteur_suivi(): string
{
    return suivi_connecte() ? suivi_nom() : 'Administration du secteur';
}

function exiger_suivi(): void
{
    if (!acces_suivi()) {
        redirect('suivi/connexion.php');
    }
}

function suivi_nom(): string
{
    return (string)(reglage('suivi_nom', '') ?: 'Responsable du suivi');
}

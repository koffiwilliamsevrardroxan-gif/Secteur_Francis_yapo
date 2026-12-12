<?php
declare(strict_types=1);

/**
 * Sauvegarde complète : la base (fichier SQL importable dans phpMyAdmin) et le dossier uploads,
 * réunis dans un seul ZIP. Le fichier app/config.php (mots de passe de la base) n’y est jamais mis.
 */

/** Écrit le contenu SQL de toute la base dans $ecrire (appelé par morceaux, pour économiser la mémoire). */
function dump_base(callable $ecrire): array
{
    $pdo = db();
    $tables = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
    $stats = ['tables' => 0, 'lignes' => 0];
    $ecrire("-- Sauvegarde du site des servants de messe\n-- Créée le " . date('d/m/Y H:i') . "\n"
        . "-- Pour restaurer : phpMyAdmin > choisir la base > Importer > ce fichier.\n\n"
        . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\nSET time_zone = '+00:00';\n\n");
    foreach ($tables as [$table, $type]) {
        if ($type !== 'BASE TABLE') continue;
        $t = '`' . str_replace('`', '``', $table) . '`';
        $create = $pdo->query("SHOW CREATE TABLE $t")->fetch(PDO::FETCH_NUM)[1];
        $ecrire("DROP TABLE IF EXISTS $t;\n$create;\n\n");
        $stats['tables']++;
        $st = $pdo->query("SELECT * FROM $t", PDO::FETCH_NUM);
        $lot = [];
        $colonnes = null;
        while ($ligne = $st->fetch()) {
            if ($colonnes === null) {
                $colonnes = [];
                for ($i = 0; $i < $st->columnCount(); $i++) $colonnes[] = '`' . str_replace('`', '``', $st->getColumnMeta($i)['name']) . '`';
            }
            $lot[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $ligne)) . ')';
            $stats['lignes']++;
            if (count($lot) >= 200) {
                $ecrire("INSERT INTO $t (" . implode(',', $colonnes) . ") VALUES\n" . implode(",\n", $lot) . ";\n");
                $lot = [];
            }
        }
        if ($lot) $ecrire("INSERT INTO $t (" . implode(',', $colonnes) . ") VALUES\n" . implode(",\n", $lot) . ";\n");
        $ecrire("\n");
    }
    $ecrire("SET FOREIGN_KEY_CHECKS = 1;\n");
    return $stats;
}

/** Liste des fichiers du dossier uploads : [chemin réel, nom dans le ZIP]. */
function fichiers_uploads(): array
{
    $base = ROOT_DIR . '/uploads';
    $liste = [];
    if (!is_dir($base)) return $liste;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
        if (in_array(basename($rel), ['.gitkeep', '.htaccess'], true)) continue;
        $liste[] = [$f->getPathname(), 'uploads/' . $rel];
    }
    return $liste;
}

function lisez_moi_sauvegarde(array $stats, int $nbFichiers): string
{
    return "SAUVEGARDE DU SITE DES SERVANTS DE MESSE\r\n"
        . "Créée le " . date('d/m/Y à H:i') . "\r\n\r\n"
        . "Contenu :\r\n"
        . "  - base.sql : toute la base ({$stats['tables']} tables, {$stats['lignes']} lignes) : membres, notes,\r\n"
        . "    semestres, archives des années, lauréats, activités, messages, réglages.\r\n"
        . "  - uploads/ : $nbFichiers fichier(s) (photos des activités, des paroisses, cahiers, etc.).\r\n\r\n"
        . "POUR RESTAURER (revenir à cette version) :\r\n"
        . "  1. Ouvrez phpMyAdmin, cliquez sur la base du site, puis sur « Importer ».\r\n"
        . "  2. Choisissez le fichier base.sql et validez. Les tables sont remplacées par celles de la sauvegarde.\r\n"
        . "  3. Envoyez le dossier uploads/ à la place de celui du site (FTP ou gestionnaire de fichiers).\r\n"
        . "  4. Ouvrez le site : tout est revenu comme à la date de la sauvegarde.\r\n\r\n"
        . "ATTENTION : ce fichier contient les données personnelles des membres. Gardez-le en lieu sûr\r\n"
        . "(votre ordinateur + une clé USB ou un Drive privé). Ne l’envoyez pas sur un groupe.\r\n";
}

/** Construit le ZIP et l’envoie au navigateur. */
function envoyer_sauvegarde(): never
{
    @set_time_limit(300);
    $nom = 'sauvegarde-servants-' . date('Y-m-d-His') . '.zip';
    $fichiers = fichiers_uploads();
    $tmp = null;

    if (class_exists('ZipArchive') && !defined('FORCER_MINIZIP')) {
        $dir = sys_get_temp_dir();
        $tmp = @tempnam($dir, 'svg');
        $sql = @tempnam($dir, 'sql');
        if ($tmp && $sql) {
            $h = fopen($sql, 'wb');
            $stats = dump_base(function (string $s) use ($h) { fwrite($h, $s); });
            fclose($h);
            $zip = new ZipArchive();
            $zip->open($tmp, ZipArchive::OVERWRITE);
            $zip->addFile($sql, 'base.sql');
            foreach ($fichiers as [$reel, $dansZip]) $zip->addFile($reel, $dansZip);
            $zip->addFromString('LISEZ-MOI.txt', lisez_moi_sauvegarde($stats, count($fichiers)));
            $zip->close();
            @unlink($sql);
            $taille = filesize($tmp);
        } else {
            $tmp = null;
        }
    }
    if ($tmp === null) {
        // Sans ZipArchive (ou sans dossier temporaire) : tout en mémoire
        $sqlTexte = '';
        $stats = dump_base(function (string $s) use (&$sqlTexte) { $sqlTexte .= $s; });
        $zip = new MiniZipEcriture();
        $zip->addFromString('base.sql', $sqlTexte);
        unset($sqlTexte);
        foreach ($fichiers as [$reel, $dansZip]) $zip->addFromString($dansZip, (string)file_get_contents($reel));
        $zip->addFromString('LISEZ-MOI.txt', lisez_moi_sauvegarde($stats, count($fichiers)));
        $contenu = $zip->contenu();
        $taille = strlen($contenu);
    }

    set_reglage('derniere_sauvegarde', now());
    journal('Administrateur', 'sauvegarde téléchargée', "{$stats['tables']} tables, {$stats['lignes']} lignes, " . count($fichiers) . ' fichier(s)');

    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nom . '"');
    header('Content-Length: ' . $taille);
    header('Cache-Control: no-store');
    if ($tmp !== null) {
        readfile($tmp);
        @unlink($tmp);
    } else {
        echo $contenu;
    }
    exit;
}

/** Nombre de jours depuis la dernière sauvegarde (null = jamais). */
function jours_depuis_sauvegarde(): ?int
{
    $d = reglage('derniere_sauvegarde');
    return $d ? (int)floor((time() - strtotime($d)) / 86400) : null;
}

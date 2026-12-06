<?php
declare(strict_types=1);
require_once __DIR__ . '/minizip.php';

/** Lit un fichier .xlsx (première feuille) ou .csv et renvoie un tableau de lignes. */
function lire_tableur(string $chemin, string $nomOriginal): array
{
    $ext = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
    if ($ext === 'csv' || $ext === 'txt') {
        return lire_csv($chemin);
    }
    if ($ext === 'xlsx') {
        return lire_xlsx($chemin);
    }
    throw new RuntimeException('Format non reconnu : utilisez un fichier Excel (.xlsx) ou CSV. Pour un ancien fichier .xls, faites « Enregistrer sous » › Classeur Excel (.xlsx).');
}

function lire_csv(string $chemin): array
{
    $txt = file_get_contents($chemin);
    if (str_starts_with($txt, "\xEF\xBB\xBF")) {
        $txt = substr($txt, 3);
    }
    if (!mb_check_encoding($txt, 'UTF-8')) {
        $txt = mb_convert_encoding($txt, 'UTF-8', 'Windows-1252');
    }
    $premiere = strtok($txt, "\n");
    $sep = substr_count((string)$premiere, ';') >= substr_count((string)$premiere, ',') ? ';' : ',';
    $rows = [];
    $fh = fopen('php://memory', 'r+');
    fwrite($fh, $txt);
    rewind($fh);
    while (($r = fgetcsv($fh, 0, $sep, '"', '\\')) !== false) {
        $rows[] = array_map(fn($c) => trim((string)$c), $r);
    }
    fclose($fh);
    return $rows;
}

function lire_xlsx(string $chemin): array
{
    if (class_exists('ZipArchive') && !defined('FORCER_MINIZIP')) {
        $zip = new ZipArchive();
        if ($zip->open($chemin) !== true) {
            throw new RuntimeException('Fichier Excel illisible.');
        }
    } else {
        $zip = new MiniZipLecture($chemin);
    }
    $shared = [];
    $ss = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss !== false) {
        $x = simplexml_load_string($ss, 'SimpleXMLElement', LIBXML_NONET);
        foreach ($x->si as $si) {
            if (isset($si->t)) {
                $shared[] = (string)$si->t;
            } else {
                $t = '';
                foreach ($si->r as $r) $t .= (string)$r->t;
                $shared[] = $t;
            }
        }
    }
    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wb = $zip->getFromName('xl/workbook.xml');
    $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($wb !== false && $rels !== false) {
        $w = simplexml_load_string($wb, 'SimpleXMLElement', LIBXML_NONET);
        $w->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $first = $w->xpath('//m:sheets/m:sheet')[0] ?? null;
        if ($first) {
            $rid = (string)$first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $rx = simplexml_load_string($rels, 'SimpleXMLElement', LIBXML_NONET);
            foreach ($rx->Relationship as $rel) {
                if ((string)$rel['Id'] === $rid) {
                    $target = ltrim((string)$rel['Target'], '/');
                    $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                }
            }
        }
    }
    $sheet = $zip->getFromName($sheetPath);
    if ($zip instanceof ZipArchive) $zip->close();
    if ($sheet === false) {
        throw new RuntimeException('Feuille introuvable dans le fichier Excel.');
    }
    $x = simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
    $rows = [];
    foreach ($x->sheetData->row as $row) {
        $line = [];
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            $col = colonne_index(preg_replace('/\d+/', '', $ref));
            $t = (string)$c['t'];
            if ($t === 's') {
                $v = $shared[(int)$c->v] ?? '';
            } elseif ($t === 'inlineStr') {
                $v = (string)$c->is->t;
            } else {
                $v = (string)$c->v;
            }
            $line[$col] = trim($v);
        }
        if ($line) {
            $max = max(array_keys($line));
            $full = [];
            for ($i = 0; $i <= $max; $i++) $full[] = $line[$i] ?? '';
            $rows[] = $full;
        }
    }
    return $rows;
}

function colonne_index(string $lettres): int
{
    $n = 0;
    foreach (str_split(strtoupper($lettres)) as $ch) {
        $n = $n * 26 + (ord($ch) - 64);
    }
    return $n - 1;
}

function colonne_lettres(int $i): string
{
    $s = '';
    $i++;
    while ($i > 0) {
        $m = ($i - 1) % 26;
        $s = chr(65 + $m) . $s;
        $i = intdiv($i - 1, 26);
    }
    return $s;
}

/**
 * Crée un fichier .xlsx et l’envoie au navigateur.
 * @param array $feuilles [ ['nom' => 'Feuille', 'titre' => 'Ligne de titre', 'entetes' => [...], 'lignes' => [[...], ...]], ... ]
 */
function envoyer_xlsx(string $nomFichier, array $feuilles): never
{
    $natif = class_exists('ZipArchive') && !defined('FORCER_MINIZIP');
    $tmp = tempnam(sys_get_temp_dir(), 'xl');
    if ($natif) {
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
    } else {
        $zip = new MiniZipEcriture();
    }
    $n = count($feuilles);
    $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
    $wbSheets = '';
    $wbRels = '';
    $noms = [];
    foreach ($feuilles as $i => $f) {
        $k = $i + 1;
        $ct .= '<Override PartName="/xl/worksheets/sheet' . $k . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $nom = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $f['nom']), 0, 31);
        $base = $nom;
        $j = 2;
        while (in_array(mb_strtolower($nom), $noms, true)) { $nom = mb_substr($base, 0, 28) . ' ' . $j++; }
        $noms[] = mb_strtolower($nom);
        $wbSheets .= '<sheet name="' . xml_esc($nom) . '" sheetId="' . $k . '" r:id="rId' . $k . '"/>';
        $wbRels .= '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $k . '.xml"/>';
        $zip->addFromString('xl/worksheets/sheet' . $k . '.xml', feuille_xml($f));
    }
    $ct .= '</Types>';
    $wbRels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
    $zip->addFromString('[Content_Types].xml', $ct);
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $wbSheets . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '</Relationships>');
    $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="0.00"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="13"/><color rgb="FF0B2A4A"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0D6EDB"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>');
    if ($natif) {
        $zip->close();
    } else {
        file_put_contents($tmp, $zip->contenu());
    }
    $nomFichier = preg_replace('/[^A-Za-z0-9 _\-\.]/', '', sans_accents($nomFichier));
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}

function xml_esc(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function feuille_xml(array $f): string
{
    $rows = '';
    $r = 1;
    $cell = function (int $col, int $row, $v, int $style = 0): string {
        $ref = colonne_lettres($col) . $row;
        if ($v === null || $v === '') return '';
        if (is_int($v) || is_float($v)) {
            return '<c r="' . $ref . '"' . (is_float($v) ? ' s="3"' : ($style ? ' s="' . $style . '"' : '')) . '><v>' . $v . '</v></c>';
        }
        return '<c r="' . $ref . '" t="inlineStr"' . ($style ? ' s="' . $style . '"' : '') . '><is><t xml:space="preserve">' . xml_esc((string)$v) . '</t></is></c>';
    };
    if (!empty($f['titre'])) {
        $rows .= '<row r="' . $r . '">' . $cell(0, $r, $f['titre'], 2) . '</row>';
        $r += 2;
    }
    $rows .= '<row r="' . $r . '">';
    foreach ($f['entetes'] as $i => $h) $rows .= $cell($i, $r, $h, 1);
    $rows .= '</row>';
    $r++;
    foreach ($f['lignes'] as $l) {
        $rows .= '<row r="' . $r . '">';
        foreach (array_values($l) as $i => $v) $rows .= $cell($i, $r, $v);
        $rows .= '</row>';
        $r++;
    }
    $cols = '<cols>';
    foreach ($f['entetes'] as $i => $h) {
        $w = $f['largeurs'][$i] ?? max(10, min(48, mb_strlen((string)$h) + 6));
        $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    }
    $cols .= '</cols>';
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . $cols . '<sheetData>' . $rows . '</sheetData></worksheet>';
}

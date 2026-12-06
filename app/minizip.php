<?php
declare(strict_types=1);

/**
 * Lecture / écriture de fichiers ZIP en PHP pur (sans l’extension « zip »).
 * Suffisant pour les fichiers Excel (.xlsx). Utilisé seulement si ZipArchive est absent.
 */
final class MiniZipEcriture
{
    private array $fichiers = [];

    public function addFromString(string $nom, string $contenu): void
    {
        $this->fichiers[$nom] = $contenu;
    }

    public function contenu(): string
    {
        $out = '';
        $central = '';
        $t = getdate();
        $heure = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
        $date = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
        foreach ($this->fichiers as $nom => $data) {
            $crc = crc32($data);
            $comp = gzdeflate($data, 6);
            $offset = strlen($out);
            $out .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 8, $heure, $date, $crc, strlen($comp), strlen($data), strlen($nom), 0) . $nom . $comp;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 8, $heure, $date, $crc, strlen($comp), strlen($data), strlen($nom), 0, 0, 0, 0, 0, $offset) . $nom;
        }
        $n = count($this->fichiers);
        return $out . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, $n, $n, strlen($central), strlen($out), 0);
    }
}

final class MiniZipLecture
{
    private array $entrees = [];
    private string $data;

    public function __construct(string $chemin)
    {
        $this->data = (string)file_get_contents($chemin);
        $pos = strrpos($this->data, "PK\x05\x06");
        if ($pos === false) {
            throw new RuntimeException('Fichier Excel illisible.');
        }
        $eocd = unpack('Vsig/vdisk/vdisk2/vn1/vn/Vtaille/Voffset', substr($this->data, $pos, 22));
        $p = $eocd['offset'];
        for ($i = 0; $i < $eocd['n']; $i++) {
            $h = unpack('Vsig/vvm/vvn/vflags/vmethod/vtime/vdate/Vcrc/Vcomp/Vtaille/vnlen/velen/vclen/vdisk/viattr/Veattr/Voffset', substr($this->data, $p, 46));
            if ($h['sig'] !== 0x02014b50) break;
            $nom = substr($this->data, $p + 46, $h['nlen']);
            $this->entrees[$nom] = $h;
            $p += 46 + $h['nlen'] + $h['elen'] + $h['clen'];
        }
    }

    public function getFromName(string $nom)
    {
        if (!isset($this->entrees[$nom])) return false;
        $h = $this->entrees[$nom];
        $l = unpack('Vsig/vv/vflags/vmethod/vtime/vdate/Vcrc/Vcomp/Vtaille/vnlen/velen', substr($this->data, $h['offset'], 30));
        $brut = substr($this->data, $h['offset'] + 30 + $l['nlen'] + $l['elen'], $h['comp']);
        if ($h['method'] === 0) return $brut;
        if ($h['method'] === 8) return gzinflate($brut);
        return false;
    }
}

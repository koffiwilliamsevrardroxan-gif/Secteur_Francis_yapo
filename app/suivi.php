<?php
declare(strict_types=1);

/*
 * Cahier de suivi : chaque samedi de séance, la paroisse envoie la photo du cahier.
 *  - le samedi même puis pendant le délai réglé : « à envoyer » puis « en retard » ;
 *  - délai passé sans envoi : l’espace des notes est bloqué
 *    (seuls le cahier de suivi et les comptes rendus restent accessibles).
 * Les délais, le blocage automatique et le message se règlent dans
 * Administration › Suivi des cahiers (valeurs par défaut : 7 jours, blocage actif).
 */

/** Délai (jours) pour envoyer un cahier manqué avant blocage. */
function delai_cahier_manque(): int
{
    return reglage_int('cahier_delai_manque', 1, 60);
}

/** Délai (jours) pour renvoyer un cahier rejeté avant blocage. */
function delai_cahier_rejete(): int
{
    return reglage_int('cahier_delai_rejete', 1, 60);
}

function blocage_actif(): bool
{
    return texte('cahier_blocage_actif') === '1';
}

function samedi_de(string $date): string
{
    $t = strtotime($date);
    $w = (int)date('N', $t); // 6 = samedi
    return date('Y-m-d', $t - (($w + 1) % 7) * 86400);
}

function date_debut_suivi(): ?string
{
    $s = one("SELECT * FROM semestres WHERE statut = 'en_cours' ORDER BY date_debut DESC LIMIT 1");
    if (!$s) {
        return null;
    }
    return max($s['date_debut'], (string)reglage('cahier_debut', $s['date_debut']));
}

/** Premier samedi suivi (ou null s’il n’y a pas de semestre en cours). */
function premier_samedi_suivi(): ?string
{
    $debut = date_debut_suivi();
    if ($debut === null) {
        return null;
    }
    $d = strtotime($debut);
    while ((int)date('N', $d) !== 6) $d += 86400;
    return date('Y-m-d', $d);
}

/**
 * Liste des samedis de séance du semestre en cours (jusqu’à aujourd’hui) avec leur état pour une paroisse.
 * États : envoye, libre, aujourdhui, retard, rejete, bloquant,
 *         manquant (délai passé mais blocage automatique désactivé),
 *         excuse (délai passé avant un déblocage manuel de l’administrateur).
 */
function samedis_paroisse(int $pid, int $limite = 0): array
{
    $debut = date_debut_suivi();
    if ($debut === null) {
        return [];
    }
    $fin = (string)val("SELECT date_fin FROM semestres WHERE statut = 'en_cours' ORDER BY date_debut DESC LIMIT 1");
    $auj = date('Y-m-d');
    $debloque = (string)val('SELECT debloque_le FROM paroisses WHERE id = ?', [$pid]);
    $debloque = $debloque !== '' ? substr($debloque, 0, 10) : '';
    $manque = delai_cahier_manque();
    $rejet = delai_cahier_rejete();
    $bloquer = blocage_actif();
    $libres = [];
    foreach (all('SELECT samedi, motif FROM samedis_libres WHERE paroisse_id IN (0, ?)', [$pid]) as $r) {
        $libres[$r['samedi']] = $r['motif'] ?: 'Pas de séance';
    }
    $envois = [];
    foreach (all('SELECT * FROM cahiers WHERE paroisse_id = ?', [$pid]) as $c) {
        $envois[$c['samedi']] = $c;
    }
    $d = strtotime($debut);
    while ((int)date('N', $d) !== 6) $d += 86400;
    $out = [];
    for (; date('Y-m-d', $d) <= min($auj, $fin); $d += 7 * 86400) {
        $sam = date('Y-m-d', $d);
        $limiteEnvoi = date('Y-m-d', $d + $manque * 86400);
        $c = $envois[$sam] ?? null;
        if ($c && $c['statut'] === 'rejete') {
            // Cahier rejeté : un délai pour le renvoyer, sinon blocage
            $limiteEnvoi = date('Y-m-d', strtotime((string)$c['decide_le']) + $rejet * 86400);
            $etat = $auj <= $limiteEnvoi ? 'rejete' : 'bloquant';
        } elseif ($c) $etat = 'envoye';
        elseif (isset($libres[$sam])) $etat = 'libre';
        elseif ($auj === $sam) $etat = 'aujourdhui';
        elseif ($auj <= $limiteEnvoi) $etat = 'retard';
        else $etat = 'bloquant';
        if ($etat === 'bloquant') {
            if ($debloque !== '' && $limiteEnvoi < $debloque) $etat = 'excuse';
            elseif (!$bloquer) $etat = 'manquant';
        }
        $out[] = ['samedi' => $sam, 'limite' => $limiteEnvoi, 'etat' => $etat, 'cahier' => $envois[$sam] ?? null, 'motif' => $libres[$sam] ?? null];
    }
    $out = array_reverse($out);
    return $limite ? array_slice($out, 0, $limite) : $out;
}

function paroisse_bloquee(int $pid): bool
{
    foreach (samedis_paroisse($pid) as $s) {
        if ($s['etat'] === 'bloquant') return true;
    }
    return false;
}

/** Pour les pages de notes : redirige vers le cahier si l’espace est bloqué. */
function verifier_blocage(array $p): void
{
    if (paroisse_bloquee((int)$p['id'])) {
        flash(texte('cahier_message_blocage'), 'err');
        redirect('formateur/cahier.php');
    }
}

/** Message de rappel affiché aux formateurs. */
function rappel_cahier(int $pid): ?array
{
    $s = samedis_paroisse($pid);
    $bloq = array_filter($s, fn($x) => $x['etat'] === 'bloquant');
    if ($bloq) {
        return ['err', texte('cahier_message_blocage') . ' Samedi(s) concerné(s) : ' . implode(', ', array_map(fn($x) => date_fr($x['samedi']), $bloq)) . '.'];
    }
    $rej = array_filter($s, fn($x) => $x['etat'] === 'rejete');
    if ($rej) {
        $x = reset($rej);
        return ['warn', 'Cahier du samedi ' . date_fr($x['samedi']) . ' rejeté par le responsable du suivi : « ' . trim((string)$x['cahier']['commentaire_suivi']) . ' ». Renvoyez-le avant le ' . date_fr($x['limite']) . (blocage_actif() ? ', sinon l’espace des notes sera bloqué.' : '.')];
    }
    $ret = array_filter($s, fn($x) => $x['etat'] === 'retard');
    if ($ret) {
        $x = end($ret);
        return ['warn', 'Rappel : la photo du cahier de suivi du samedi ' . date_fr($x['samedi']) . ' n’est pas envoyée. Dernier délai : ' . date_fr($x['limite']) . (blocage_actif() ? ', sinon l’espace des notes sera bloqué.' : '.')];
    }
    foreach ($s as $x) {
        if ($x['etat'] === 'aujourdhui') {
            return ['info', 'C’est samedi : pensez à envoyer la photo du cahier de suivi de la séance d’aujourd’hui.'];
        }
    }
    return null;
}

function photos_de(string $type, int $id): array
{
    return all('SELECT * FROM photos_envoyees WHERE type = ? AND ref_id = ? ORDER BY id', [$type, $id]);
}

function enregistrer_photos(string $champ, string $type, int $refId, string $dossier): int
{
    $n = 0;
    foreach (fichiers_multiples($champ) as $f) {
        if ($nom = enregistrer_image($f, $dossier)) {
            q('INSERT INTO photos_envoyees (type, ref_id, fichier) VALUES (?, ?, ?)', [$type, $refId, $nom]);
            $n++;
        }
    }
    return $n;
}

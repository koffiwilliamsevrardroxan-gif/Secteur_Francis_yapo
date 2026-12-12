<?php
declare(strict_types=1);
define('SKIP_MAINTENANCE', true);
require __DIR__ . '/app/bootstrap.php';

$deja = false;
try {
    $deja = (bool)val("SELECT valeur FROM reglages WHERE cle = 'installe'");
} catch (Throwable $e) {
    $deja = false;
}

$PAROISSES = [
    ['CHA', 'Saint-Charles-Borromée d’Adzopé'],
    ['MAI', 'Sainte-Marie d’Adzopé'],
    ['MAR', 'Saints-Martyrs de l’Ouganda d’Adzopé'],
    ['JEA', 'Saint-Jean-Paul II d’Adzopé'],
    ['MIC', 'Saint-Michel-Archange de Yakassé-Attobrou'],
    ['PAU', 'Saint-Paul de Biéby'],
    ['JOS', 'Saint-Joseph Époux d’Assikoi'],
    ['THE', 'Sainte-Thérèse d’Ananguié'],
    ['JAC', 'Saint-Jacques de Moapé'],
    ['IMM', 'Immaculée Conception d’Institut'],
];

function mdp_aleatoire(int $n = 10): string
{
    $c = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < $n; $i++) {
        $s .= $c[random_int(0, strlen($c) - 1)];
    }
    return $s;
}

$resultat = null;
$erreur = '';
if (!$deja && is_post()) {
    require_post();
    $mdp = post('mdp');
    $fichier = null; // codes fournis par le fichier d’accès (lu en mémoire, jamais enregistré)
    $f = $_FILES['acces'] ?? null;
    if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $txt = (string)file_get_contents($f['tmp_name']);
        $txt = preg_replace('/^\xEF\xBB\xBF/', '', str_replace("\r", '', $txt));
        $fichier = ['mdps' => []];
        if (preg_match('/Mot de passe administrateur\s*:\s*(\S+)/u', $txt, $m)) $fichier['admin'] = $m[1];
        if (preg_match('/cle=([0-9a-f]{48})\b/', $txt, $m)) $fichier['cle'] = $m[1];
        if (preg_match('/ESPACE SUIVI.*?Code\s*:\s*(\S+)/su', $txt, $m)) $fichier['suivi'] = $m[1];
        foreach ($PAROISSES as [$code]) if (preg_match('/^' . $code . '\s+(\S{8,})/m', $txt, $m)) $fichier['mdps'][$code] = $m[1];
        $manque = [];
        if (empty($fichier['admin'])) $manque[] = 'le mot de passe administrateur';
        if (empty($fichier['cle'])) $manque[] = 'la clé du lien secret';
        if (empty($fichier['suivi'])) $manque[] = 'le code du suivi';
        if (count($fichier['mdps']) < count($PAROISSES)) $manque[] = 'les mots de passe des 10 paroisses';
        if ($manque) $erreur = 'Le fichier d’accès est incomplet : il manque ' . implode(', ', $manque) . '. Vérifiez que c’est bien le bon fichier TXT.';
        $mdp = $fichier['admin'] ?? '';
        unset($txt);
    }
    if ($erreur) {
        // fichier refusé : rien n’est installé
    } elseif (strlen($mdp) < 8) {
        $erreur = 'Le mot de passe administrateur doit contenir au moins 8 caractères.';
    } elseif (!$fichier && $mdp !== post('mdp2')) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $sql = file_get_contents(__DIR__ . '/install/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            if (preg_match('/^(--[^\n]*\n\s*)*$/', $stmt)) continue;
            db()->exec($stmt);
        }
        $mdps = [];
        $o = 0;
        foreach ($PAROISSES as [$code, $nom]) {
            $pw = $fichier['mdps'][$code] ?? mdp_aleatoire();
            $mdps[] = [$nom, $code, $pw];
            q('INSERT INTO paroisses (nom, code, mdp_hash, ordre) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE mdp_hash = VALUES(mdp_hash)', [$nom, $code, password_hash($pw, PASSWORD_DEFAULT), $o++]);
        }
        $y = (int)date('Y');
        $debut = (int)date('n') >= 8 ? $y : $y - 1;
        $annee = $debut . '-' . ($debut + 1);
        q('INSERT IGNORE INTO semestres (annee, numero, date_debut, date_fin, statut) VALUES (?, 1, ?, ?, ?)', [$annee, "$debut-10-01", ($debut + 1) . '-02-28', 'a_venir']);
        q('INSERT IGNORE INTO semestres (annee, numero, date_debut, date_fin, statut) VALUES (?, 2, ?, ?, ?)', [$annee, ($debut + 1) . '-03-01', ($debut + 1) . '-07-31', 'a_venir']);
        $codeSuivi = $fichier['suivi'] ?? mdp_aleatoire(8);
        set_reglage('suivi_code_hash', password_hash($codeSuivi, PASSWORD_DEFAULT));
        $cle = $fichier['cle'] ?? bin2hex(random_bytes(24));
        set_reglage('admin_mdp_hash', password_hash($mdp, PASSWORD_DEFAULT));
        set_reglage('admin_cle_hash', hash('sha256', $cle));
        set_reglage('accueil_texte', "La Coordination sectorielle des servants de messe rassemble les servants des dix paroisses du secteur Père Francis Yapo Yapo d’Adzopé, dans le diocèse d’Agboville. Elle accompagne chaque paroisse dans la formation des servants, organise des rencontres communes et veille à la qualité du service liturgique.\n\nLa formation se déroule en quatre niveaux, du Niveau 1 Préparatoire au Niveau 3. Chaque année compte deux semestres, avec interrogations et devoirs. Les meilleurs servants sont honorés au tableau d’honneur du secteur, et le parcours se termine par une attestation de fin de formation.");
        migrer_accueil_v5(); // photos par défaut de l’accueil et des paroisses
        migrer_accueil_v6();
        set_reglage('installe', now());
        set_reglage('version_base', (string)VERSION_BASE);
        set_reglage('cahier_debut', date('Y-m-d', strtotime('next saturday', strtotime('yesterday'))));
        maintenance_automatique();
        $scheme = IS_HTTPS ? 'https' : 'http';
        $lien = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'votre-site') . url('admin/acces.php?cle=' . $cle);
        $resultat = ['lien' => $lien, 'mdps' => $mdps, 'suivi' => $codeSuivi, 'suivi_url' => $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'votre-site') . url('suivi/connexion.php')];
        // Récapitulatif à télécharger (fichier TXT créé dans le navigateur, jamais enregistré sur le serveur)
        $site = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'votre-site') . url('index.php');
        $t = "ACCÈS DU SITE DES SERVANTS DE MESSE\r\nSecteur Père Francis Yapo Yapo d’Adzopé\r\nInstallé le " . date('d/m/Y à H:i') . "\r\n\r\n"
           . "GARDEZ CE FICHIER EN LIEU SÛR (clé USB, dossier privé). Ne l’envoyez dans aucun groupe.\r\n\r\n"
           . "Adresse du site : $site\r\n\r\n"
           . "=== 1. ADMINISTRATEUR ===\r\n"
           . "Lien secret (à ouvrir sur chaque appareil de l’administrateur) :\r\n$lien\r\n"
           . "Mot de passe administrateur : $mdp\r\n\r\n"
           . "=== 2. FORMATEURS (un mot de passe par paroisse) ===\r\n"
           . "Connexion : $site puis cliquer sur la paroisse\r\n";
        foreach ($mdps as [$n, $c, $pw]) $t .= str_pad($c, 5) . "$pw   $n\r\n";
        $t .= "\r\n=== 3. ESPACE SUIVI DES PAROISSES ===\r\nAdresse : {$resultat['suivi_url']}\r\nCode : $codeSuivi\r\n\r\n"
           . "Chaque mot de passe peut être changé ensuite depuis l’administration (Sécurité et réglages).\r\n";
        $resultat['txt'] = $t;
    }
}
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation du site</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
</head>
<body>
<main class="wrap section" style="max-width:820px">
  <div class="page-title">
    <span class="kicker">Installation</span>
    <h1>Servants de messe · Secteur Père Francis Yapo Yapo</h1>
  </div>
<?php if ($deja && !$resultat): ?>
  <div class="notice ok"><div><strong>Le site est déjà installé.</strong> Supprimez le fichier <code>install.php</code> du serveur par sécurité.</div></div>
<?php elseif ($resultat): ?>
  <div class="stack">
    <div class="notice warn"><div><strong>Notez tout ce qui suit maintenant : ces informations ne seront plus jamais affichées.</strong> Ensuite, supprimez le fichier <code>install.php</code> du serveur.</div></div>
    <div class="card stack" style="gap:10px">
      <h2>Tout garder dans un fichier</h2>
      <p>Ce fichier contient le lien secret, le mot de passe administrateur, les 10 mots de passe des formateurs et le code du suivi.</p>
      <div><a class="btn" download="acces-site-servants.txt" href="data:text/plain;charset=utf-8;base64,<?= base64_encode("\xEF\xBB\xBF" . $resultat['txt']) ?>">Télécharger le fichier TXT</a></div>
      <p class="muted small">Gardez-le sur une clé USB ou dans un dossier privé. Ne le mettez jamais sur GitHub ni dans un groupe WhatsApp.</p>
    </div>
    <div class="card stack">
      <h2>1. Votre clé secrète d’administrateur</h2>
      <p>Ouvrez ce lien sur votre téléphone puis sur votre ordinateur : l’onglet « Administration » apparaîtra sur ces appareils. Ne le transmettez à personne.</p>
      <p class="code" style="word-break:break-all;background:var(--sky-50);padding:12px;border-radius:10px"><?= e($resultat['lien']) ?></p>
    </div>
    <div class="card stack">
      <h2>2. Mots de passe des formateurs (un par paroisse)</h2>
      <p class="muted">À remettre aux formateurs de chaque paroisse. Ils pourront les changer.</p>
      <div class="table-wrap"><table class="t"><thead><tr><th>Paroisse</th><th>Code</th><th>Mot de passe</th></tr></thead><tbody>
      <?php foreach ($resultat['mdps'] as [$n, $c, $p]): ?>
        <tr><td><?= e($n) ?></td><td class="code"><?= e($c) ?></td><td class="code"><?= e($p) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    </div>
    <div class="card stack">
      <h2>3. Code de l’espace « Suivi des paroisses »</h2>
      <p>Pour recevoir les cahiers du samedi et les comptes rendus des paroisses, hors administration. Vous pouvez confier ce code à une autre personne ; il se change dans son profil.</p>
      <p>Adresse : <span class="code"><?= e($resultat['suivi_url']) ?></span><br>Code : <span class="code" style="font-size:1.2rem"><?= e($resultat['suivi']) ?></span></p>
    </div>
    <p><a class="btn" href="<?= e(url('index.php')) ?>">Ouvrir le site</a></p>
  </div>
<?php else: ?>
  <form method="post" class="card stack" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <p>Cette page crée les tables de la base de données, les 10 paroisses et les 2 semestres de l’année.</p>
    <?php if ($erreur): ?><div class="flash flash-err"><?= e($erreur) ?></div><?php endif; ?>
    <div class="field"><label for="acces">Vous avez déjà votre fichier d’accès (TXT) ? Choisissez-le ici</label><input id="acces" type="file" name="acces" accept=".txt,text/plain">
      <span class="muted small">Le site utilisera exactement les mots de passe et le lien secret écrits dans ce fichier. Le fichier est lu une seule fois et n’est pas enregistré sur le serveur. Dans ce cas, laissez les deux champs ci-dessous vides.</span></div>
    <p class="muted small">Sinon, choisissez le mot de passe administrateur : les autres codes seront créés au hasard.</p>
    <div class="field"><label for="mdp">Mot de passe administrateur (8 caractères minimum)</label><input id="mdp" type="password" name="mdp" minlength="8" autocomplete="new-password"></div>
    <div class="field"><label for="mdp2">Confirmer le mot de passe</label><input id="mdp2" type="password" name="mdp2" minlength="8" autocomplete="new-password"></div>
    <div><button class="btn">Installer le site</button></div>
  </form>
<?php endif; ?>
</main>
</body>
</html>

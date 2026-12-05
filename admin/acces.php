<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Lien secret : https://votre-site/admin/acces.php?cle=XXXXXXXX
$cle = get('cle');
$k = 'cle:' . ip();
if ($cle === '' || trop_de_tentatives($k, 10, 60) || !hash_equals((string)reglage('admin_cle_hash'), hash('sha256', $cle))) {
    if ($cle !== '') noter_echec($k);
    not_found();
}
$jeton = bin2hex(random_bytes(32));
q('INSERT INTO admin_appareils (jeton_hash, nom, reconnu_le, derniere_visite) VALUES (?, ?, ?, ?)', [hash('sha256', $jeton), nom_appareil(), now(), now()]);
poser_cookie_appareil($jeton);
journal('Administrateur', 'appareil reconnu', nom_appareil());
flash('Cet appareil est reconnu : l’onglet « Administration » apparaît maintenant dans le menu.');
redirect('admin/connexion.php');

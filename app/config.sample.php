<?php
// Copiez ce fichier en « config.php » puis remplissez les accès MySQL
// donnés par votre hébergeur (cPanel › Bases de données MySQL).
return [
    'db_host' => 'localhost',
    'db_name' => 'nom_de_la_base',
    'db_user' => 'utilisateur_mysql',
    'db_pass' => 'mot_de_passe_mysql',

    // Adresse du site sans « / » final, ex. https://servants-adzope.ci
    // Laissez vide si le site est à la racine du domaine.
    'base_path' => '',

    // Fuseau horaire de la Côte d'Ivoire
    'timezone' => 'Africa/Abidjan',

    // Mettre true seulement pour chercher une erreur, jamais en production
    'debug' => false,
];

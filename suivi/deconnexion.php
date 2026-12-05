<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_post();
unset($_SESSION['suivi']);
session_regenerate_id(true);
flash('Vous avez quitté l’espace suivi.');
redirect('index.php');

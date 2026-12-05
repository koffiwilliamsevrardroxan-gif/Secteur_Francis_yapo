<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_post();
unset($_SESSION['admin'], $_SESSION['admin_v']);
session_regenerate_id(true);
flash('Vous avez quitté l’administration. L’onglet reste visible sur cet appareil.');
redirect('index.php');

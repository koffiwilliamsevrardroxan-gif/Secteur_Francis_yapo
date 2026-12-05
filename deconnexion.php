<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require_post();
unset($_SESSION['formateur'], $_SESSION['membre']);
session_regenerate_id(true);
flash('Vous êtes déconnecté.');
redirect('index.php');

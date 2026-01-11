<?php

//chargement config
require_once __DIR__ . '/config/config.php';

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/vendor/altoRouter.php';

use controllers\FrontController;



//twig
$loader = new \Twig\Loader\FilesystemLoader('templates/views');
$twig   = new \Twig\Environment($loader, [
    'cache' => false,
]);


$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$path = rtrim($scriptName, '/');
if ($path === '' && str_contains($_SERVER['HTTP_HOST'] ?? '', 'uca.fr')) {
    $path = '/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master-php';
}

var_dump($path);
$cont = new FrontController();


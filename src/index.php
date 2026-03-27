<?php

require_once __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/vendor/altoRouter.php';
require_once __DIR__ . '/helpers/Redirect.php';

use controllers\FrontController;



//twig
$loader = new \Twig\Loader\FilesystemLoader('templates/views');
$twig   = new \Twig\Environment($loader, [
    'cache' => false, ]);


$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$path = rtrim($scriptName, '/');
if ($path == '' ) {
    $path = '/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master-php';
}

$cont = new FrontController();

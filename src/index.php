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

$basePath = $_SERVER['BASE_PATH'] ?? getenv('BASE_PATH');

if ($basePath !== false && $basePath !== null){
    $path = $basePath;
} else {
    $scriptName = dirname($_SERVER['SCRIPT_NAME']);
    $path = rtrim($scriptName, '/');
}
var_dump($path);
$cont = new FrontController();


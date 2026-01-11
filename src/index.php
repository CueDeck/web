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

if (isset($_SERVER['BASE_PATH'])){
    $path = $_SERVER['BASE_PATH'];
} else {
    $scriptName = dirname($_SERVER['SCRIPT_NAME']); // ex: /~elchieze/php/src
    $path = rtrim($scriptName, '/');
}
var_dump($path);
$cont = new FrontController();


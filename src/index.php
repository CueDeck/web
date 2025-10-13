<?php
use controller\Controller;
use controller\UserController;

require_once __DIR__ . '/config/config.php';

require __DIR__ . '/vendor/autoload.php';

$loader = new \Twig\Loader\FilesystemLoader('templates/views');
$twig = new \Twig\Environment($loader, [
    'cache' => false,
    'debug' => true
]);


$cont = new UserController();

session_start();
<?php

declare(strict_types=1);

use Config\CarregarEnv;
use Config\Router;

require_once __DIR__ . '/../vendor/autoload.php';
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
new CarregarEnv();
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Sao_Paulo');

$router = new Router();
require_once __DIR__ . '/../src/Config/routes.php';

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
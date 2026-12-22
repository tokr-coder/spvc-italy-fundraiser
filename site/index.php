<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$router = new App\Router();
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', request_path());

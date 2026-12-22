<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

$email = $argv[1] ?? '';
$password = $argv[2] ?? '';
$name = $argv[3] ?? 'Administrator';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
    fwrite(STDERR, "Usage: php app/bin/install.php admin@example.com 'long-password' 'Admin Name'\n");
    exit(1);
}
(new App\Services\InstallService())->install($email, $password, $name);
echo "Installed.\n";

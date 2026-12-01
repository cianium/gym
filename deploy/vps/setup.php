<?php
declare(strict_types=1);
// CLI only; never publish this file under public_html.
if (PHP_SAPI !== 'cli') { exit(1); }
$root = dirname(__DIR__, 2);
require $root.'/laravel_core/vendor/autoload.php';
$app = require $root.'/laravel_core/bootstrap/app.php';
$app->usePublicPath($root.'/public_html');
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$fields = [];
for ($i = 0; $i < 6; $i++) {
    $line = fgets(STDIN);
    if ($line === false) { throw new RuntimeException('Missing setup input'); }
    $fields[] = rtrim($line, "\r\n");
}
[$brand, $coach, $username, $email, $phone, $password] = $fields;
if (strlen($password) < 16 || !preg_match('/^[a-zA-Z0-9_.-]{3,40}$/D', $username)
    || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^09[0-9]{9}$/D', $phone)
    || trim($brand) === '' || trim($coach) === '') {
    throw new RuntimeException('Invalid owner details; password must be at least 16 characters.');
}
$installer = $app->make(App\Services\Installer\InstallerService::class);
if ($installer->isInstalled()) { throw new RuntimeException('Already installed; refusing reinstallation.'); }
$result = $installer->executeInstallation([
    'setupToken' => $installer->getConfiguredSetupToken(),
    'brandName' => $brand, 'coachName' => $coach, 'adminUsername' => $username,
    'adminEmail' => $email, 'adminPhone' => $phone, 'adminPassword' => $password,
    'canonicalDomain' => 'https://gym.shayran.ir',
], '127.0.0.1', $root.'/public_html');
if (empty($result['installed']) || empty($result['healthVerified'])) { exit(1); }
echo "Owner provisioned; installer locked.\n";

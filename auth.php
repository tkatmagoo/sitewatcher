<?php
require __DIR__ . '/vendor/autoload.php';

use Google\Client;
use Google\Service\Gmail;

$config = require __DIR__ . '/config.php';

$client = new Client();
$client->setApplicationName('SiteWatcher');
$client->setScopes([Gmail::GMAIL_SEND]);
$client->setAuthConfig($config['gmail']['credentials_path']);
$client->setAccessType('offline');
$client->setPrompt('select_account consent');

$authUrl = $client->createAuthUrl();
echo "Open this URL in your browser:\n\n{$authUrl}\n\n";
echo "Paste the authorization code here: ";
$authCode = trim(fgets(STDIN));

$accessToken = $client->fetchAccessTokenWithAuthCode($authCode);
if (isset($accessToken['error'])) {
    fwrite(STDERR, "Authentication failed: " . json_encode($accessToken) . PHP_EOL);
    exit(1);
}

file_put_contents($config['gmail']['token_path'], json_encode($accessToken, JSON_PRETTY_PRINT));
chmod($config['gmail']['token_path'], 0600);

echo "Gmail token saved to {$config['gmail']['token_path']}\n";

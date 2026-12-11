
<?php
session_start();

require_once __DIR__ . '/../config/google.php';
require_once __DIR__ . '/../../vendor/autoload.php';

$client = new Google\Client();

$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);

$client->addScope('email');
$client->addScope('profile');

$state = bin2hex(random_bytes(32));

$_SESSION['google_oauth_state'] = $state;

$client->setState($state);

header('Location: ' . $client->createAuthUrl());
exit;

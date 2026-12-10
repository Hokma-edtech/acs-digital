<?php

/*
| Variante si cPanel impose un document root sous public_html
| (impossible de pointer le sous-domaine vers ~/acs-digital/public).
| Copier UNIQUEMENT le contenu de ~/acs-digital/public dans le dossier
| servi, puis remplacer son index.php par ce fichier.
| Le code, .env, vendor et storage restent hors du webroot.
*/

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$app_path = getenv('HOME').'/acs-digital';

if (file_exists($maintenance = $app_path.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $app_path.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $app_path.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
